<?php

namespace App\Repositories;

use App\Models\Batch;
use App\Models\User;
use App\Models\Student;
use App\Models\CalendarEvent;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class TimetableRepository extends BaseRepository
{
    /**
     * Create a new repository instance
     */
    public function __construct(Batch $model)
    {
        parent::__construct($model);
    }

    /**
     * Get teacher's batches with schedule information
     *
     * @param User $teacher
     * @param array $filters
     * @return Collection
     */
    public function getTeacherBatches(User $teacher, array $filters = []): Collection
    {
        $query = $this->model->newQuery()
            ->where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->with([
                'students' => function ($query) {
                    $query->select('students.id', 'students.name', 'students.email');
                },
                'branch:id,name',
                'attendanceThresholds',
                'calendarEvents' => function ($query) {
                    $query->upcoming(30)->orderBy('start_date');
                }
            ]);

        return $this->applyScheduleFilters($query, $filters)->get();
    }

    /**
     * Get student's batches with schedule information
     *
     * @param User $student
     * @param array $filters
     * @return Collection
     */
    public function getStudentBatches(User $student, array $filters = []): Collection
    {
        $studentRecord = Student::where('email', $student->email)->first();
        
        if (!$studentRecord) {
            return new Collection();
        }

        $query = $studentRecord->batches()
            ->where('batches.status', 'active')
            ->with([
                'teacher:id,name,email',
                'branch:id,name',
                'calendarEvents' => function ($query) {
                    $query->orderBy('start_date');
                }
            ]);

        return $this->applyStudentBatchFilters($query, $filters)->get();
    }

    /**
     * Get batch schedule with detailed information
     *
     * @param Batch $batch
     * @param array $filters
     * @return array
     */
    public function getBatchScheduleDetails(Batch $batch, array $filters = []): array
    {
        $batch->load([
            'teacher:id,name,email',
            'students:id,name,email',
            'branch:id,name',
            'attendanceThresholds',
            'calendarEvents' => function ($query) use ($filters) {
                $query->orderBy('start_date');
                
                if (isset($filters['date_from'])) {
                    $query->where('start_date', '>=', $filters['date_from']);
                }
                
                if (isset($filters['date_to'])) {
                    $query->where('start_date', '<=', $filters['date_to']);
                }
            }
        ]);

        return [
            'batch' => $batch,
            'schedule_data' => $this->generateScheduleData($batch),
            'conflicts' => $this->detectBatchConflicts($batch),
            'upcoming_events' => $batch->calendarEvents,
            'performance_metrics' => $batch->getPerformanceMetrics()
        ];
    }

    /**
     * Find schedule conflicts for a given time period
     *
     * @param array $timeSlot ['start_time', 'end_time', 'days_of_week']
     * @param int|null $excludeBatchId
     * @param int|null $teacherId
     * @param string|null $room
     * @return Collection
     */
    public function findScheduleConflicts(array $timeSlot, ?int $excludeBatchId = null, ?int $teacherId = null, ?string $room = null): Collection
    {
        $query = $this->model->newQuery()
            ->where('status', 'active')
            ->with(['teacher:id,name', 'branch:id,name']);

        if ($excludeBatchId) {
            $query->where('id', '!=', $excludeBatchId);
        }

        if ($teacherId) {
            $query->where('teacher_id', $teacherId);
        }

        if ($room) {
            $query->where('room', $room);
        }

        $batches = $query->get();

        return $batches->filter(function ($batch) use ($timeSlot) {
            return $this->hasTimeConflict($batch, $timeSlot);
        });
    }

    /**
     * Get batches by time period with filtering
     *
     * @param Carbon $startTime
     * @param Carbon $endTime
     * @param array $filters
     * @return Collection
     */
    public function getBatchesByTimePeriod(Carbon $startTime, Carbon $endTime, array $filters = []): Collection
    {
        $query = $this->model->newQuery()
            ->where('status', 'active')
            ->whereTime('start_time', '>=', $startTime->format('H:i:s'))
            ->whereTime('end_time', '<=', $endTime->format('H:i:s'))
            ->with(['teacher:id,name', 'branch:id,name', 'students']);

        return $this->applyScheduleFilters($query, $filters)->get();
    }

    /**
     * Get batches by day of week
     *
     * @param string $dayOfWeek
     * @param array $filters
     * @return Collection
     */
    public function getBatchesByDay(string $dayOfWeek, array $filters = []): Collection
    {
        $query = $this->model->newQuery()
            ->where('status', 'active')
            ->whereJsonContains('days_of_week', strtolower($dayOfWeek))
            ->with(['teacher:id,name', 'branch:id,name', 'students'])
            ->orderBy('start_time');

        return $this->applyScheduleFilters($query, $filters)->get();
    }

    /**
     * Get current active classes
     *
     * @param array $filters
     * @return Collection
     */
    public function getCurrentActiveClasses(array $filters = []): Collection
    {
        $now = now();
        $currentDay = strtolower($now->format('l'));
        $currentTime = $now->format('H:i:s');

        $query = $this->model->newQuery()
            ->where('status', 'active')
            ->whereJsonContains('days_of_week', $currentDay)
            ->whereTime('start_time', '<=', $currentTime)
            ->whereTime('end_time', '>=', $currentTime)
            ->with(['teacher:id,name', 'branch:id,name', 'students']);

        return $this->applyScheduleFilters($query, $filters)->get();
    }

    /**
     * Get upcoming classes within specified hours
     *
     * @param int $hours
     * @param array $filters
     * @return Collection
     */
    public function getUpcomingClasses(int $hours = 24, array $filters = []): Collection
    {
        $now = now();
        $endTime = $now->copy()->addHours($hours);
        
        // Get today's remaining classes
        $todayClasses = $this->getTodayUpcomingClasses($now, $filters);
        
        // Get tomorrow's classes if needed
        $tomorrowClasses = collect();
        if ($hours > ($now->diffInHours($now->copy()->endOfDay()))) {
            $tomorrowClasses = $this->getTomorrowClasses($endTime, $filters);
        }

        return $todayClasses->merge($tomorrowClasses)->sortBy('next_class_time');
    }

    /**
     * Get schedule conflicts for multiple batches
     *
     * @param Collection $batches
     * @return array
     */
    public function detectMultipleBatchConflicts($batches): array
    {
        $conflicts = [];
        $batchArray = $batches->toArray();

        for ($i = 0; $i < count($batchArray); $i++) {
            for ($j = $i + 1; $j < count($batchArray); $j++) {
                $batch1 = $batches->firstWhere('id', $batchArray[$i]['id']);
                $batch2 = $batches->firstWhere('id', $batchArray[$j]['id']);

                if ($batch1 && $batch2 && $this->batchesHaveConflict($batch1, $batch2)) {
                    $conflicts[] = [
                        'batch1' => $batch1,
                        'batch2' => $batch2,
                        'conflict_type' => $this->getConflictType($batch1, $batch2),
                        'conflict_details' => $this->getConflictDetails($batch1, $batch2)
                    ];
                }
            }
        }

        return $conflicts;
    }

    /**
     * Get teacher workload analysis
     *
     * @param User $teacher
     * @param Carbon|null $startDate
     * @param Carbon|null $endDate
     * @return array
     */
    public function getTeacherWorkload(User $teacher, ?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $batches = $this->getTeacherBatches($teacher);
        
        $workload = [
            'total_batches' => $batches->count(),
            'total_students' => $batches->sum(function ($batch) {
                return $batch->students->count();
            }),
            'weekly_hours' => $this->calculateWeeklyHours($batches),
            'daily_breakdown' => $this->getDailyWorkloadBreakdown($batches),
            'conflicts' => $this->detectMultipleBatchConflicts($batches),
            'peak_hours' => $this->getPeakTeachingHours($batches)
        ];

        return $workload;
    }

    /**
     * Get room utilization data
     *
     * @param string|null $room
     * @param array $filters
     * @return array
     */
    public function getRoomUtilization(?string $room = null, array $filters = []): array
    {
        $query = $this->model->newQuery()
            ->where('status', 'active')
            ->whereNotNull('room');

        if ($room) {
            $query->where('room', $room);
        }

        $batches = $this->applyScheduleFilters($query, $filters)->get();

        $utilization = [];
        
        foreach ($batches->groupBy('room') as $roomName => $roomBatches) {
            $utilization[$roomName] = [
                'room' => $roomName,
                'total_batches' => $roomBatches->count(),
                'weekly_hours' => $this->calculateWeeklyHours($roomBatches),
                'conflicts' => $this->detectMultipleBatchConflicts($roomBatches),
                'peak_usage_times' => $this->getPeakUsageTimes($roomBatches),
                'utilization_percentage' => $this->calculateRoomUtilizationPercentage($roomBatches)
            ];
        }

        return $utilization;
    }

    /**
     * Apply schedule-specific filters to query
     *
     * @param Builder $query
     * @param array $filters
     * @return Builder
     */
    protected function applyScheduleFilters(Builder $query, array $filters): Builder
    {
        if (isset($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (isset($filters['teacher_id'])) {
            $query->where('teacher_id', $filters['teacher_id']);
        }

        if (isset($filters['day_of_week'])) {
            $query->whereJsonContains('days_of_week', strtolower($filters['day_of_week']));
        }

        if (isset($filters['time_from'])) {
            $query->whereTime('start_time', '>=', $filters['time_from']);
        }

        if (isset($filters['time_to'])) {
            $query->whereTime('end_time', '<=', $filters['time_to']);
        }

        if (isset($filters['room'])) {
            $query->where('room', $filters['room']);
        }

        if (isset($filters['subject'])) {
            $query->where('subject', 'like', "%{$filters['subject']}%");
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['has_conflicts']) && $filters['has_conflicts']) {
            // This would need to be implemented based on specific conflict detection logic
            $query->whereHas('teacher', function ($q) {
                // Add logic to find batches with conflicts
            });
        }

        return $query;
    }

    /**
     * Apply filters to student batch relationship query
     *
     * @param \Illuminate\Database\Eloquent\Relations\BelongsToMany $query
     * @param array $filters
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    protected function applyStudentBatchFilters($query, array $filters)
    {
        if (isset($filters['branch_id'])) {
            $query->where('batches.branch_id', $filters['branch_id']);
        }

        if (isset($filters['teacher_id'])) {
            $query->where('batches.teacher_id', $filters['teacher_id']);
        }

        if (isset($filters['day_of_week'])) {
            $query->whereJsonContains('batches.days_of_week', strtolower($filters['day_of_week']));
        }

        if (isset($filters['time_from'])) {
            $query->whereTime('batches.start_time', '>=', $filters['time_from']);
        }

        if (isset($filters['time_to'])) {
            $query->whereTime('batches.end_time', '<=', $filters['time_to']);
        }

        if (isset($filters['room'])) {
            $query->where('batches.room', $filters['room']);
        }

        if (isset($filters['subject'])) {
            $query->where('batches.subject', 'like', "%{$filters['subject']}%");
        }

        if (isset($filters['status'])) {
            $query->where('batches.status', $filters['status']);
        }

        return $query;
    }

    /**
     * Generate schedule data for a batch
     *
     * @param Batch $batch
     * @return array
     */
    private function generateScheduleData(Batch $batch): array
    {
        $daysOfWeek = $batch->getDaysOfWeekArray();
        $schedule = [];

        foreach ($daysOfWeek as $day) {
            $schedule[strtolower($day)] = [
                'day' => ucfirst($day),
                'start_time' => $batch->start_time->format('H:i'),
                'end_time' => $batch->end_time->format('H:i'),
                'duration' => $batch->start_time->diffInMinutes($batch->end_time),
                'room' => $batch->room,
                'subject' => $batch->subject,
                'teacher' => $batch->teacher->name ?? null,
                'student_count' => $batch->students->count()
            ];
        }

        return $schedule;
    }

    /**
     * Detect conflicts for a specific batch
     *
     * @param Batch $batch
     * @return array
     */
    private function detectBatchConflicts(Batch $batch): array
    {
        $conflicts = [];

        // Teacher conflicts
        $teacherConflicts = $this->findScheduleConflicts([
            'start_time' => $batch->start_time->format('H:i'),
            'end_time' => $batch->end_time->format('H:i'),
            'days_of_week' => $batch->getDaysOfWeekArray()
        ], $batch->id, $batch->teacher_id);

        foreach ($teacherConflicts as $conflictBatch) {
            $conflicts[] = [
                'type' => 'teacher_conflict',
                'message' => "Teacher {$batch->teacher->name} has overlapping classes",
                'conflicting_batch' => $conflictBatch,
                'severity' => 'high'
            ];
        }

        // Room conflicts
        if ($batch->room) {
            $roomConflicts = $this->model->newQuery()
                ->where('status', 'active')
                ->where('room', $batch->room)
                ->where('id', '!=', $batch->id)
                ->get()
                ->filter(function ($otherBatch) use ($batch) {
                    return $this->hasTimeConflict($otherBatch, [
                        'start_time' => $batch->start_time->format('H:i'),
                        'end_time' => $batch->end_time->format('H:i'),
                        'days_of_week' => $batch->getDaysOfWeekArray()
                    ]);
                });

            foreach ($roomConflicts as $conflictBatch) {
                $conflicts[] = [
                    'type' => 'room_conflict',
                    'message' => "Room {$batch->room} is double-booked",
                    'conflicting_batch' => $conflictBatch,
                    'severity' => 'medium'
                ];
            }
        }

        return $conflicts;
    }

    /**
     * Check if a batch has time conflict with given time slot
     *
     * @param Batch $batch
     * @param array $timeSlot
     * @return bool
     */
    private function hasTimeConflict(Batch $batch, array $timeSlot): bool
    {
        $batchDays = $batch->getDaysOfWeekArray();
        $slotDays = $timeSlot['days_of_week'];

        // Check if there's any overlap in days
        $commonDays = array_intersect(
            array_map('strtolower', $batchDays),
            array_map('strtolower', $slotDays)
        );

        if (empty($commonDays)) {
            return false;
        }

        // Check time overlap - no conflict if one ends exactly when the other starts
        $batchStart = $batch->start_time->format('H:i');
        $batchEnd = $batch->end_time->format('H:i');
        $slotStart = $timeSlot['start_time'];
        $slotEnd = $timeSlot['end_time'];

        return !($batchEnd <= $slotStart || $slotEnd <= $batchStart);
    }

    /**
     * Check if two batches have conflicts
     *
     * @param Batch $batch1
     * @param Batch $batch2
     * @return bool
     */
    private function batchesHaveConflict(Batch $batch1, Batch $batch2): bool
    {
        return $this->hasTimeConflict($batch1, [
            'start_time' => $batch2->start_time->format('H:i'),
            'end_time' => $batch2->end_time->format('H:i'),
            'days_of_week' => $batch2->getDaysOfWeekArray()
        ]);
    }

    /**
     * Get conflict type between two batches
     *
     * @param Batch $batch1
     * @param Batch $batch2
     * @return string
     */
    private function getConflictType(Batch $batch1, Batch $batch2): string
    {
        if ($batch1->teacher_id === $batch2->teacher_id) {
            return 'teacher_conflict';
        }

        if ($batch1->room && $batch2->room && $batch1->room === $batch2->room) {
            return 'room_conflict';
        }

        return 'time_conflict';
    }

    /**
     * Get detailed conflict information
     *
     * @param Batch $batch1
     * @param Batch $batch2
     * @return array
     */
    private function getConflictDetails(Batch $batch1, Batch $batch2): array
    {
        $commonDays = array_intersect(
            $batch1->getDaysOfWeekArray(),
            $batch2->getDaysOfWeekArray()
        );

        return [
            'common_days' => $commonDays,
            'time_overlap' => [
                'batch1_time' => $batch1->start_time->format('H:i') . ' - ' . $batch1->end_time->format('H:i'),
                'batch2_time' => $batch2->start_time->format('H:i') . ' - ' . $batch2->end_time->format('H:i')
            ],
            'overlap_duration' => $this->calculateOverlapDuration($batch1, $batch2)
        ];
    }

    /**
     * Calculate overlap duration between two batches
     *
     * @param Batch $batch1
     * @param Batch $batch2
     * @return int Minutes of overlap
     */
    private function calculateOverlapDuration(Batch $batch1, Batch $batch2): int
    {
        $start1 = Carbon::parse($batch1->start_time->format('H:i'));
        $end1 = Carbon::parse($batch1->end_time->format('H:i'));
        $start2 = Carbon::parse($batch2->start_time->format('H:i'));
        $end2 = Carbon::parse($batch2->end_time->format('H:i'));

        $overlapStart = $start1->gt($start2) ? $start1 : $start2;
        $overlapEnd = $end1->lt($end2) ? $end1 : $end2;

        return $overlapStart->lt($overlapEnd) ? $overlapStart->diffInMinutes($overlapEnd) : 0;
    }

    /**
     * Get today's upcoming classes
     *
     * @param Carbon $now
     * @param array $filters
     * @return Collection
     */
    private function getTodayUpcomingClasses(Carbon $now, array $filters): Collection
    {
        $currentDay = strtolower($now->format('l'));
        $currentTime = $now->format('H:i:s');

        $query = $this->model->newQuery()
            ->where('status', 'active')
            ->whereJsonContains('days_of_week', $currentDay)
            ->whereTime('start_time', '>', $currentTime)
            ->with(['teacher:id,name', 'branch:id,name', 'students'])
            ->orderBy('start_time');

        return $this->applyScheduleFilters($query, $filters)->get()->map(function ($batch) use ($now) {
            $batch->next_class_time = $now->copy()->setTimeFromTimeString($batch->start_time->format('H:i:s'));
            return $batch;
        });
    }

    /**
     * Get tomorrow's classes
     *
     * @param Carbon $endTime
     * @param array $filters
     * @return Collection
     */
    private function getTomorrowClasses(Carbon $endTime, array $filters): Collection
    {
        $tomorrow = now()->addDay();
        $tomorrowDay = strtolower($tomorrow->format('l'));

        $query = $this->model->newQuery()
            ->where('status', 'active')
            ->whereJsonContains('days_of_week', $tomorrowDay)
            ->with(['teacher:id,name', 'branch:id,name', 'students'])
            ->orderBy('start_time');

        return $this->applyScheduleFilters($query, $filters)->get()->map(function ($batch) use ($tomorrow) {
            $batch->next_class_time = $tomorrow->copy()->setTimeFromTimeString($batch->start_time->format('H:i:s'));
            return $batch;
        });
    }

    /**
     * Calculate weekly hours for batches
     *
     * @param Collection $batches
     * @return float
     */
    private function calculateWeeklyHours(Collection $batches): float
    {
        return $batches->sum(function ($batch) {
            $daysCount = count($batch->getDaysOfWeekArray());
            $hoursPerDay = $batch->start_time->diffInHours($batch->end_time);
            return $daysCount * $hoursPerDay;
        });
    }

    /**
     * Get daily workload breakdown
     *
     * @param Collection $batches
     * @return array
     */
    private function getDailyWorkloadBreakdown(Collection $batches): array
    {
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $breakdown = [];

        foreach ($days as $day) {
            $dayBatches = $batches->filter(function ($batch) use ($day) {
                return in_array($day, array_map('strtolower', $batch->getDaysOfWeekArray()));
            });

            $breakdown[$day] = [
                'batch_count' => $dayBatches->count(),
                'total_hours' => $dayBatches->sum(function ($batch) {
                    return $batch->start_time->diffInHours($batch->end_time);
                }),
                'student_count' => $dayBatches->sum(function ($batch) {
                    return $batch->students->count();
                }),
                'batches' => $dayBatches->values()
            ];
        }

        return $breakdown;
    }

    /**
     * Get peak teaching hours
     *
     * @param Collection $batches
     * @return array
     */
    private function getPeakTeachingHours(Collection $batches): array
    {
        $hourCounts = [];

        foreach ($batches as $batch) {
            $startHour = $batch->start_time->hour;
            $endHour = $batch->end_time->hour;
            $daysCount = count($batch->getDaysOfWeekArray());

            for ($hour = $startHour; $hour < $endHour; $hour++) {
                $hourCounts[$hour] = ($hourCounts[$hour] ?? 0) + $daysCount;
            }
        }

        arsort($hourCounts);

        return array_slice($hourCounts, 0, 5, true);
    }

    /**
     * Get peak usage times for room
     *
     * @param Collection $batches
     * @return array
     */
    private function getPeakUsageTimes(Collection $batches): array
    {
        return $this->getPeakTeachingHours($batches);
    }

    /**
     * Calculate room utilization percentage
     *
     * @param Collection $batches
     * @return float
     */
    private function calculateRoomUtilizationPercentage(Collection $batches): float
    {
        $totalPossibleHours = 7 * 12; // 7 days * 12 hours (8 AM to 8 PM)
        $usedHours = $this->calculateWeeklyHours($batches);

        return $totalPossibleHours > 0 ? round(($usedHours / $totalPossibleHours) * 100, 2) : 0;
    }
}