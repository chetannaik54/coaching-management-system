<?php

namespace App\Services;

use App\Contracts\ScheduleServiceInterface;
use App\Repositories\TimetableRepository;
use App\Models\User;
use App\Models\Batch;
use App\Models\Student;
use App\Models\CalendarEvent;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ScheduleService extends BaseService implements ScheduleServiceInterface
{
    protected TimetableRepository $timetableRepository;

    public function __construct(TimetableRepository $timetableRepository)
    {
        $this->timetableRepository = $timetableRepository;
    }
    /**
     * Get teacher's schedule
     *
     * @param User $teacher
     * @return array
     */
    public function getTeacherSchedule(User $teacher): array
    {
        if (!$teacher->isTeacher()) {
            return $this->formatEmptySchedule();
        }

        // Use TimetableRepository to get teacher's batches with enhanced data
        $batches = $this->timetableRepository->getTeacherBatches($teacher);

        // Create weekly schedule
        $schedule = $this->initializeWeeklySchedule();
        
        foreach ($batches as $batch) {
            $daysOfWeek = $this->normalizeDaysOfWeek($batch->days_of_week);
            
            foreach ($daysOfWeek as $day) {
                $schedule[$day][] = $this->formatBatchForSchedule($batch, 'teacher');
            }
        }

        // Sort each day by start time
        foreach ($schedule as $day => $classes) {
            usort($schedule[$day], function($a, $b) {
                return $a['start_time'] <=> $b['start_time'];
            });
        }

        // Use TimetableRepository for enhanced conflict detection
        $conflicts = $this->timetableRepository->detectMultipleBatchConflicts($batches);

        return [
            'schedule' => $schedule,
            'user_type' => 'teacher',
            'user' => $teacher,
            'total_batches' => $batches->count(),
            'total_students' => $batches->sum(function($batch) { 
                return $batch->students->count(); 
            }),
            'conflicts' => $conflicts,
            'workload_analysis' => $this->timetableRepository->getTeacherWorkload($teacher)
        ];
    }

    /**
     * Get student's schedule
     *
     * @param User $student
     * @return array
     */
    public function getStudentSchedule(User $student): array
    {
        if (!$student->isStudent()) {
            return $this->formatEmptySchedule();
        }

        // Use TimetableRepository to get student's batches with enhanced data
        $batches = $this->timetableRepository->getStudentBatches($student);

        if ($batches->isEmpty()) {
            return $this->formatEmptySchedule();
        }

        // Create weekly schedule
        $schedule = $this->initializeWeeklySchedule();
        
        foreach ($batches as $batch) {
            $daysOfWeek = $this->normalizeDaysOfWeek($batch->days_of_week);
            
            foreach ($daysOfWeek as $day) {
                $schedule[$day][] = $this->formatBatchForSchedule($batch, 'student');
            }
        }

        // Sort each day by start time
        foreach ($schedule as $day => $classes) {
            usort($schedule[$day], function($a, $b) {
                return $a['start_time'] <=> $b['start_time'];
            });
        }

        // Get student record for additional data
        $studentRecord = Student::where('email', $student->email)->first();

        return [
            'schedule' => $schedule,
            'user_type' => 'student',
            'user' => $student,
            'student_record' => $studentRecord,
            'total_batches' => $batches->count(),
            'conflicts' => $this->timetableRepository->detectMultipleBatchConflicts($batches)
        ];
    }

    /**
     * Get schedule for a specific batch
     *
     * @param Batch $batch
     * @return array
     */
    public function getBatchSchedule(Batch $batch): array
    {
        if ($batch->status !== 'active') {
            return $this->formatEmptySchedule();
        }

        // Use TimetableRepository to get enhanced batch schedule details
        $scheduleDetails = $this->timetableRepository->getBatchScheduleDetails($batch);

        // Create weekly schedule for this batch
        $schedule = $this->initializeWeeklySchedule();
        $daysOfWeek = $this->normalizeDaysOfWeek($batch->days_of_week);
        
        foreach ($daysOfWeek as $day) {
            $schedule[$day][] = $this->formatBatchForSchedule($batch, 'batch');
        }

        return [
            'schedule' => $schedule,
            'user_type' => 'batch',
            'batch' => $scheduleDetails['batch'],
            'days_of_week' => $daysOfWeek,
            'time_slot' => $this->formatTimeSlot($batch->start_time, $batch->end_time),
            'student_count' => $batch->students->count(),
            'upcoming_events' => $scheduleDetails['upcoming_events'],
            'conflicts' => $scheduleDetails['conflicts'],
            'performance_metrics' => $scheduleDetails['performance_metrics']
        ];
    }

    /**
     * Get current or next upcoming class for a user
     *
     * @param User $user
     * @return array|null
     */
    public function getCurrentOrNextClass(User $user): ?array
    {
        $now = now();
        
        // Use TimetableRepository to get current active classes
        $currentClasses = $this->timetableRepository->getCurrentActiveClasses();
        
        // Filter for user's classes
        $userCurrentClass = $currentClasses->filter(function ($batch) use ($user) {
            if ($user->isTeacher()) {
                return $batch->teacher_id === $user->id;
            } elseif ($user->isStudent()) {
                $studentRecord = Student::where('email', $user->email)->first();
                return $studentRecord && $batch->students->contains($studentRecord->id);
            }
            return false;
        })->first();

        if ($userCurrentClass) {
            return [
                'batch' => $userCurrentClass,
                'type' => 'current',
                'start_time' => $now->copy()->setTimeFromTimeString($userCurrentClass->start_time->format('H:i:s')),
                'end_time' => $now->copy()->setTimeFromTimeString($userCurrentClass->end_time->format('H:i:s')),
                'time_remaining' => $now->copy()->setTimeFromTimeString($userCurrentClass->end_time->format('H:i:s'))->diffForHumans(),
                'is_current' => true
            ];
        }

        // Use TimetableRepository to get upcoming classes
        $upcomingClasses = $this->timetableRepository->getUpcomingClasses(24);
        
        // Filter for user's classes and get the next one
        $userNextClass = $upcomingClasses->filter(function ($batch) use ($user) {
            if ($user->isTeacher()) {
                return $batch->teacher_id === $user->id;
            } elseif ($user->isStudent()) {
                $studentRecord = Student::where('email', $user->email)->first();
                return $studentRecord && $batch->students->contains($studentRecord->id);
            }
            return false;
        })->first();

        if ($userNextClass) {
            return [
                'batch' => $userNextClass,
                'type' => 'next',
                'start_time' => $userNextClass->next_class_time,
                'end_time' => $userNextClass->next_class_time->copy()->setTimeFromTimeString($userNextClass->end_time->format('H:i:s')),
                'time_until' => $userNextClass->next_class_time->diffForHumans(),
                'is_today' => $userNextClass->next_class_time->isToday(),
                'is_current' => false
            ];
        }

        return null;
    }

    /**
     * Detect schedule conflicts
     *
     * @param array $scheduleData
     * @return array
     */
    public function detectConflicts(array $scheduleData): array
    {
        // This method is kept for backward compatibility
        // The enhanced conflict detection is now handled by TimetableRepository
        $conflicts = [];

        foreach ($scheduleData as $day => $classes) {
            if (count($classes) < 2) {
                continue;
            }

            for ($i = 0; $i < count($classes); $i++) {
                for ($j = $i + 1; $j < count($classes); $j++) {
                    $class1 = $classes[$i];
                    $class2 = $classes[$j];

                    if ($this->hasTimeOverlap($class1, $class2)) {
                        $conflicts[] = [
                            'day' => $day,
                            'class1' => $class1,
                            'class2' => $class2,
                            'type' => 'time_overlap'
                        ];
                    }
                }
            }
        }

        return $conflicts;
    }

    /**
     * Format schedule data for tabular display
     *
     * @param array $scheduleData
     * @return array
     */
    public function formatForTable(array $scheduleData): array
    {
        $schedule = $scheduleData['schedule'] ?? [];
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $timeSlots = $this->extractTimeSlots($schedule);

        $table = [];
        
        // Create header row
        $table['header'] = array_merge(['Time'], array_map('ucfirst', $days));
        
        // Create rows for each time slot
        foreach ($timeSlots as $timeSlot) {
            $row = [$timeSlot];
            
            foreach ($days as $day) {
                $classesAtTime = collect($schedule[$day] ?? [])
                    ->filter(function($class) use ($timeSlot) {
                        return $this->formatTimeSlot($class['start_time'], $class['end_time']) === $timeSlot;
                    });

                if ($classesAtTime->isNotEmpty()) {
                    $row[] = $classesAtTime->map(function($class) {
                        return $this->formatClassForTable($class);
                    })->toArray();
                } else {
                    $row[] = null;
                }
            }
            
            $table['rows'][] = $row;
        }

        return $table;
    }

    /**
     * Initialize empty weekly schedule
     *
     * @return array
     */
    private function initializeWeeklySchedule(): array
    {
        return [
            'monday' => [],
            'tuesday' => [],
            'wednesday' => [],
            'thursday' => [],
            'friday' => [],
            'saturday' => [],
            'sunday' => []
        ];
    }

    /**
     * Normalize days of week to consistent format
     *
     * @param mixed $daysOfWeek
     * @return array
     */
    private function normalizeDaysOfWeek($daysOfWeek): array
    {
        if (is_array($daysOfWeek)) {
            return array_map('strtolower', $daysOfWeek);
        }
        
        if (is_string($daysOfWeek)) {
            // Try to decode JSON first
            $decoded = json_decode($daysOfWeek, true);
            if ($decoded && is_array($decoded)) {
                return array_map('strtolower', $decoded);
            }
            
            // Fallback to comma-separated string
            return array_map('trim', array_map('strtolower', explode(',', $daysOfWeek)));
        }
        
        return [];
    }

    /**
     * Format batch data for schedule display
     *
     * @param Batch $batch
     * @param string $viewType
     * @return array
     */
    private function formatBatchForSchedule(Batch $batch, string $viewType): array
    {
        $baseData = [
            'id' => $batch->id,
            'name' => $batch->name,
            'subject' => $batch->subject ?? $batch->name,
            'start_time' => $batch->start_time ? $batch->start_time->format('H:i') : null,
            'end_time' => $batch->end_time ? $batch->end_time->format('H:i') : null,
            'room' => $batch->room,
            'status' => $batch->status,
            'student_count' => $batch->students->count(),
            'max_students' => $batch->max_students
        ];

        switch ($viewType) {
            case 'teacher':
                return array_merge($baseData, [
                    'branch_name' => $batch->branch->name ?? null,
                    'view_type' => 'teacher'
                ]);
                
            case 'student':
                return array_merge($baseData, [
                    'teacher_name' => $batch->teacher->name ?? null,
                    'teacher_id' => $batch->teacher_id,
                    'branch_name' => $batch->branch->name ?? null,
                    'view_type' => 'student'
                ]);
                
            case 'batch':
                return array_merge($baseData, [
                    'teacher_name' => $batch->teacher->name ?? null,
                    'teacher_id' => $batch->teacher_id,
                    'branch_name' => $batch->branch->name ?? null,
                    'description' => $batch->description,
                    'view_type' => 'batch'
                ]);
                
            default:
                return $baseData;
        }
    }

    /**
     * Format time slot for display
     *
     * @param mixed $startTime
     * @param mixed $endTime
     * @return string
     */
    private function formatTimeSlot($startTime, $endTime): string
    {
        if (!$startTime || !$endTime) {
            return 'TBA';
        }

        $start = is_string($startTime) ? Carbon::parse($startTime) : $startTime;
        $end = is_string($endTime) ? Carbon::parse($endTime) : $endTime;

        return $start->format('H:i') . ' - ' . $end->format('H:i');
    }

    /**
     * Find current class happening now
     *
     * @param Collection $batches
     * @param Carbon $now
     * @return array|null
     */
    private function findCurrentClass(Collection $batches, Carbon $now): ?array
    {
        $currentDayName = strtolower($now->format('l'));
        
        foreach ($batches as $batch) {
            $daysOfWeek = $this->normalizeDaysOfWeek($batch->days_of_week);
            
            if (in_array($currentDayName, $daysOfWeek)) {
                $startTime = $now->copy()->setTimeFromTimeString($batch->start_time->format('H:i:s'));
                $endTime = $now->copy()->setTimeFromTimeString($batch->end_time->format('H:i:s'));
                
                if ($now->between($startTime, $endTime)) {
                    return [
                        'batch' => $batch,
                        'type' => 'current',
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'time_remaining' => $endTime->diffForHumans(),
                        'is_current' => true
                    ];
                }
            }
        }
        
        return null;
    }

    /**
     * Find next upcoming class
     *
     * @param Collection $batches
     * @param Carbon $now
     * @return array|null
     */
    private function findNextClass(Collection $batches, Carbon $now): ?array
    {
        $nextClass = null;
        $minTimeDiff = null;

        // Check today's remaining classes first
        $currentDayName = strtolower($now->format('l'));
        
        foreach ($batches as $batch) {
            $daysOfWeek = $this->normalizeDaysOfWeek($batch->days_of_week);
            
            if (in_array($currentDayName, $daysOfWeek)) {
                $classTime = $now->copy()->setTimeFromTimeString($batch->start_time->format('H:i:s'));
                
                if ($classTime->isFuture()) {
                    $timeDiff = $now->diffInMinutes($classTime);
                    
                    if ($minTimeDiff === null || $timeDiff < $minTimeDiff) {
                        $minTimeDiff = $timeDiff;
                        $nextClass = [
                            'batch' => $batch,
                            'type' => 'next',
                            'start_time' => $classTime,
                            'end_time' => $now->copy()->setTimeFromTimeString($batch->end_time->format('H:i:s')),
                            'time_until' => $classTime->diffForHumans(),
                            'is_today' => true,
                            'is_current' => false
                        ];
                    }
                }
            }
        }

        // If no class today, check next 7 days
        if (!$nextClass) {
            for ($i = 1; $i <= 7; $i++) {
                $checkDate = $now->copy()->addDays($i);
                $dayName = strtolower($checkDate->format('l'));
                
                foreach ($batches as $batch) {
                    $daysOfWeek = $this->normalizeDaysOfWeek($batch->days_of_week);
                    
                    if (in_array($dayName, $daysOfWeek)) {
                        $classTime = $checkDate->copy()->setTimeFromTimeString($batch->start_time->format('H:i:s'));
                        
                        $nextClass = [
                            'batch' => $batch,
                            'type' => 'next',
                            'start_time' => $classTime,
                            'end_time' => $checkDate->copy()->setTimeFromTimeString($batch->end_time->format('H:i:s')),
                            'time_until' => $classTime->diffForHumans(),
                            'is_today' => false,
                            'is_current' => false
                        ];
                        break 2; // Break both loops
                    }
                }
            }
        }

        return $nextClass;
    }

    /**
     * Check if two classes have time overlap
     *
     * @param array $class1
     * @param array $class2
     * @return bool
     */
    private function hasTimeOverlap(array $class1, array $class2): bool
    {
        $start1 = $class1['start_time'];
        $end1 = $class1['end_time'];
        $start2 = $class2['start_time'];
        $end2 = $class2['end_time'];

        // No overlap if one ends before the other starts
        return !($end1 <= $start2 || $end2 <= $start1);
    }

    /**
     * Extract unique time slots from schedule
     *
     * @param array $schedule
     * @return array
     */
    private function extractTimeSlots(array $schedule): array
    {
        $timeSlots = [];
        
        foreach ($schedule as $day => $classes) {
            foreach ($classes as $class) {
                $timeSlot = $this->formatTimeSlot($class['start_time'], $class['end_time']);
                if (!in_array($timeSlot, $timeSlots)) {
                    $timeSlots[] = $timeSlot;
                }
            }
        }
        
        // Sort time slots
        usort($timeSlots, function($a, $b) {
            if ($a === 'TBA') return 1;
            if ($b === 'TBA') return -1;
            
            $timeA = Carbon::parse(explode(' - ', $a)[0]);
            $timeB = Carbon::parse(explode(' - ', $b)[0]);
            
            return $timeA->lt($timeB) ? -1 : 1;
        });
        
        return $timeSlots;
    }

    /**
     * Format class data for table display
     *
     * @param array $class
     * @return array
     */
    private function formatClassForTable(array $class): array
    {
        return [
            'id' => $class['id'],
            'name' => $class['name'],
            'subject' => $class['subject'],
            'room' => $class['room'],
            'teacher_name' => $class['teacher_name'] ?? null,
            'student_count' => $class['student_count'],
            'view_type' => $class['view_type']
        ];
    }

    /**
     * Format empty schedule response
     *
     * @return array
     */
    private function formatEmptySchedule(): array
    {
        return [
            'schedule' => $this->initializeWeeklySchedule(),
            'user_type' => 'unknown',
            'user' => null,
            'total_batches' => 0,
            'conflicts' => []
        ];
    }
}