<?php

namespace App\Components;

use App\Contracts\ScheduleServiceInterface;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\View\Component;
use Illuminate\Support\Collection;

class ScheduleTableComponent extends Component
{
    public array $tableData;
    public array $scheduleData;
    public User $user;
    public array $currentClass;
    public array $conflicts;
    public array $timeSlots;
    public array $days;
    public bool $hasConflicts;

    /**
     * Create a new component instance.
     */
    public function __construct(
        array $tableData,
        array $scheduleData,
        User $user,
        ?array $currentClass = null
    ) {
        $this->tableData = $tableData;
        $this->scheduleData = $scheduleData;
        $this->user = $user;
        $this->currentClass = $currentClass ?? [];
        $this->conflicts = $scheduleData['conflicts'] ?? [];
        $this->hasConflicts = count($this->conflicts) > 0;
        
        // Initialize days and time slots
        $this->days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $this->timeSlots = $this->extractTimeSlots();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render()
    {
        return view('components.schedule-table');
    }

    /**
     * Check if a specific time slot and day has the current class
     */
    public function isCurrentClass(string $timeSlot, string $day): bool
    {
        if (empty($this->currentClass) || !isset($this->currentClass['batch'])) {
            return false;
        }

        $currentBatch = $this->currentClass['batch'];
        $currentDay = strtolower(now()->format('l'));
        
        // Check if it's the current day
        if ($day !== $currentDay) {
            return false;
        }

        // Check if the time slot matches the current class
        $batchTimeSlot = $this->formatTimeSlot(
            $currentBatch->start_time ?? null,
            $currentBatch->end_time ?? null
        );

        return $timeSlot === $batchTimeSlot;
    }

    /**
     * Check if a specific time slot and day has the next upcoming class
     */
    public function isNextClass(string $timeSlot, string $day): bool
    {
        if (empty($this->currentClass) || !isset($this->currentClass['batch']) || $this->currentClass['is_current']) {
            return false;
        }

        $nextBatch = $this->currentClass['batch'];
        $nextClassTime = $this->currentClass['start_time'] ?? null;
        
        if (!$nextClassTime) {
            return false;
        }

        $nextDay = strtolower($nextClassTime->format('l'));
        
        // Check if it's the correct day
        if ($day !== $nextDay) {
            return false;
        }

        // Check if the time slot matches the next class
        $batchTimeSlot = $this->formatTimeSlot(
            $nextBatch->start_time ?? null,
            $nextBatch->end_time ?? null
        );

        return $timeSlot === $batchTimeSlot;
    }

    /**
     * Check if a specific class has conflicts
     */
    public function hasConflictAt(string $timeSlot, string $day): bool
    {
        foreach ($this->conflicts as $conflict) {
            if (isset($conflict['day']) && strtolower($conflict['day']) === $day) {
                $conflict1TimeSlot = $this->formatTimeSlot(
                    $conflict['class1']['start_time'] ?? null,
                    $conflict['class1']['end_time'] ?? null
                );
                $conflict2TimeSlot = $this->formatTimeSlot(
                    $conflict['class2']['start_time'] ?? null,
                    $conflict['class2']['end_time'] ?? null
                );

                if ($timeSlot === $conflict1TimeSlot || $timeSlot === $conflict2TimeSlot) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Get conflict details for a specific time slot and day
     */
    public function getConflictDetails(string $timeSlot, string $day): array
    {
        $conflictDetails = [];

        foreach ($this->conflicts as $conflict) {
            if (isset($conflict['day']) && strtolower($conflict['day']) === $day) {
                $conflict1TimeSlot = $this->formatTimeSlot(
                    $conflict['class1']['start_time'] ?? null,
                    $conflict['class1']['end_time'] ?? null
                );
                $conflict2TimeSlot = $this->formatTimeSlot(
                    $conflict['class2']['start_time'] ?? null,
                    $conflict['class2']['end_time'] ?? null
                );

                if ($timeSlot === $conflict1TimeSlot || $timeSlot === $conflict2TimeSlot) {
                    $conflictDetails[] = [
                        'class1' => $conflict['class1'],
                        'class2' => $conflict['class2'],
                        'type' => $conflict['type'] ?? 'time_overlap'
                    ];
                }
            }
        }

        return $conflictDetails;
    }

    /**
     * Get classes for a specific time slot and day
     */
    public function getClassesAt(string $timeSlot, string $day): array
    {
        $classes = [];
        
        if (isset($this->scheduleData['schedule'][$day])) {
            foreach ($this->scheduleData['schedule'][$day] as $class) {
                $classTimeSlot = $this->formatTimeSlot(
                    $class['start_time'] ?? null,
                    $class['end_time'] ?? null
                );

                if ($classTimeSlot === $timeSlot) {
                    $classes[] = $class;
                }
            }
        }

        return $classes;
    }

    /**
     * Get CSS classes for a cell based on its state
     */
    public function getCellClasses(string $timeSlot, string $day): string
    {
        $classes = ['schedule-cell', 'p-2', 'border', 'border-gray-200', 'min-h-[80px]', 'relative'];

        // Current class highlighting
        if ($this->isCurrentClass($timeSlot, $day)) {
            $classes[] = 'bg-green-100';
            $classes[] = 'border-green-300';
            $classes[] = 'current-class';
        }
        // Next class highlighting
        elseif ($this->isNextClass($timeSlot, $day)) {
            $classes[] = 'bg-blue-100';
            $classes[] = 'border-blue-300';
            $classes[] = 'next-class';
        }
        // Conflict highlighting
        elseif ($this->hasConflictAt($timeSlot, $day)) {
            $classes[] = 'bg-red-100';
            $classes[] = 'border-red-300';
            $classes[] = 'conflict-cell';
        }
        // Today highlighting
        elseif ($day === strtolower(now()->format('l'))) {
            $classes[] = 'bg-gray-50';
        }

        return implode(' ', $classes);
    }

    /**
     * Get status badge for a class
     */
    public function getStatusBadge(string $timeSlot, string $day): ?array
    {
        if ($this->isCurrentClass($timeSlot, $day)) {
            return [
                'text' => 'Current',
                'classes' => 'bg-green-500 text-white text-xs px-2 py-1 rounded-full'
            ];
        }

        if ($this->isNextClass($timeSlot, $day)) {
            return [
                'text' => 'Next',
                'classes' => 'bg-blue-500 text-white text-xs px-2 py-1 rounded-full'
            ];
        }

        if ($this->hasConflictAt($timeSlot, $day)) {
            return [
                'text' => 'Conflict',
                'classes' => 'bg-red-500 text-white text-xs px-2 py-1 rounded-full'
            ];
        }

        return null;
    }

    /**
     * Check if current day should be highlighted
     */
    public function isToday(string $day): bool
    {
        return $day === strtolower(now()->format('l'));
    }

    /**
     * Get formatted day name with date
     */
    public function getFormattedDay(string $day): array
    {
        $dayIndex = array_search($day, $this->days);
        $date = now()->startOfWeek()->addDays($dayIndex);
        
        return [
            'name' => ucfirst($day),
            'date' => $date->format('M d'),
            'is_today' => $this->isToday($day)
        ];
    }

    /**
     * Extract unique time slots from schedule data
     */
    private function extractTimeSlots(): array
    {
        $timeSlots = [];
        
        foreach ($this->scheduleData['schedule'] ?? [] as $day => $classes) {
            foreach ($classes as $class) {
                $timeSlot = $this->formatTimeSlot(
                    $class['start_time'] ?? null,
                    $class['end_time'] ?? null
                );
                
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
     * Format time slot for display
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
     * Get responsive breakpoint classes
     */
    public function getResponsiveClasses(): string
    {
        return 'overflow-x-auto lg:overflow-x-visible';
    }

    /**
     * Get table container classes
     */
    public function getTableContainerClasses(): string
    {
        return 'min-w-full lg:w-full border-collapse border border-gray-300 rounded-lg overflow-hidden shadow-sm';
    }

    /**
     * Get summary statistics for the schedule
     */
    public function getSummaryStats(): array
    {
        $totalClasses = 0;
        $totalHours = 0;
        $daysWithClasses = 0;

        foreach ($this->scheduleData['schedule'] ?? [] as $day => $classes) {
            if (!empty($classes)) {
                $daysWithClasses++;
                $totalClasses += count($classes);
                
                foreach ($classes as $class) {
                    if (isset($class['start_time']) && isset($class['end_time'])) {
                        $start = Carbon::parse($class['start_time']);
                        $end = Carbon::parse($class['end_time']);
                        $totalHours += $start->diffInHours($end);
                    }
                }
            }
        }

        return [
            'total_classes' => $totalClasses,
            'total_hours' => $totalHours,
            'days_with_classes' => $daysWithClasses,
            'conflicts_count' => count($this->conflicts)
        ];
    }
}