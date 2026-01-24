<?php

namespace App\View\Components;

use App\Services\AttendanceMonitorService;
use App\Models\Student;
use Illuminate\View\Component;
use Illuminate\Support\Collection;
use Illuminate\Contracts\View\View;

class AttendanceAlertComponent extends Component
{
    public Collection $alerts;
    public bool $showHeader;
    public string $size;
    public int $maxAlerts;
    public bool $showActions;

    /**
     * Create a new component instance.
     *
     * @param Collection|null $alerts Pre-fetched alerts (optional)
     * @param bool $showHeader Whether to show the component header
     * @param string $size Component size: 'sm', 'md', 'lg'
     * @param int $maxAlerts Maximum number of alerts to display
     * @param bool $showActions Whether to show action buttons
     */
    public function __construct(
        ?Collection $alerts = null,
        bool $showHeader = true,
        string $size = 'md',
        int $maxAlerts = 10,
        bool $showActions = true
    ) {
        $this->alerts = $alerts ?? collect();
        $this->showHeader = $showHeader;
        $this->size = $size;
        $this->maxAlerts = $maxAlerts;
        $this->showActions = $showActions;

        // If no alerts provided and user is authenticated, fetch them
        if ($this->alerts->isEmpty() && auth()->check()) {
            $this->fetchAlerts();
        }
    }

    /**
     * Fetch alerts for the current user
     */
    protected function fetchAlerts(): void
    {
        try {
            $attendanceService = app(AttendanceMonitorService::class);
            $user = auth()->user();
            
            if ($user) {
                $allAlerts = $attendanceService->getAlertsForDashboard($user);
                $this->alerts = $allAlerts->take($this->maxAlerts);
            }
        } catch (\Exception $e) {
            // Log error but don't break the component
            logger()->error('Failed to fetch attendance alerts', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            $this->alerts = collect();
        }
    }

    /**
     * Get the severity color class for an alert
     */
    public function getSeverityColor(array $alert): string
    {
        $severity = $alert['severity'] ?? 'low';
        
        return match ($severity) {
            'critical' => 'bg-red-100 text-red-800 border-red-200',
            'high' => 'bg-orange-100 text-orange-800 border-orange-200',
            'medium' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
            'low' => 'bg-blue-100 text-blue-800 border-blue-200',
            default => 'bg-gray-100 text-gray-800 border-gray-200',
        };
    }

    /**
     * Get the severity icon for an alert
     */
    public function getSeverityIcon(array $alert): string
    {
        $severity = $alert['severity'] ?? 'low';
        
        return match ($severity) {
            'critical' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z',
            'high' => 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            'medium' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z',
            'low' => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            default => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        };
    }

    /**
     * Get the component size classes
     */
    public function getSizeClasses(): array
    {
        return match ($this->size) {
            'sm' => [
                'container' => 'text-sm',
                'header' => 'text-base font-semibold',
                'alert' => 'p-3',
                'icon' => 'w-4 h-4',
                'badge' => 'text-xs px-2 py-1',
            ],
            'lg' => [
                'container' => 'text-base',
                'header' => 'text-xl font-bold',
                'alert' => 'p-6',
                'icon' => 'w-6 h-6',
                'badge' => 'text-sm px-3 py-1',
            ],
            'md' => [
                'container' => 'text-sm',
                'header' => 'text-lg font-semibold',
                'alert' => 'p-4',
                'icon' => 'w-5 h-5',
                'badge' => 'text-xs px-2 py-1',
            ],
            default => [
                'container' => 'text-sm',
                'header' => 'text-lg font-semibold',
                'alert' => 'p-4',
                'icon' => 'w-5 h-5',
                'badge' => 'text-xs px-2 py-1',
            ],
        };
    }

    /**
     * Get the attendance detail URL for a student
     */
    public function getAttendanceDetailUrl(array $alert): string
    {
        $user = auth()->user();
        $studentId = $alert['student_id'];
        $batchId = $alert['batch_id'] ?? null;

        // Generate appropriate URL based on user role
        if ($user && $user->isAdmin()) {
            return route('admin.attendance.student') . '?student_id=' . $studentId . ($batchId ? '&batch_id=' . $batchId : '');
        } elseif ($user && $user->isTeacher()) {
            return route('teacher.attendance.history') . '?student_id=' . $studentId . ($batchId ? '&batch_id=' . $batchId : '');
        } elseif ($user && $user->isStudent()) {
            $student = Student::withoutGlobalScope('branch')->where('email', $user->email)->first();
            if ($student && $student->id == $studentId) {
                return route('student.attendance');
            }
        }

        // Fallback to a generic attendance route
        return '#';
    }

    /**
     * Check if the current user can view attendance details for a student
     */
    public function canViewAttendanceDetails(array $alert): bool
    {
        $user = auth()->user();
        
        if (!$user) {
            return false;
        }

        // Admins and owners can view all attendance details
        if ($user->isAdmin() || $user->isOwner()) {
            return true;
        }

        // Teachers can view attendance for their students
        if ($user->isTeacher()) {
            // Check if the student is in any of the teacher's batches
            $batchId = $alert['batch_id'] ?? null;
            if ($batchId) {
                return $user->teachingBatches()->where('batches.id', $batchId)->exists();
            }
            return true; // Allow for global alerts
        }

        // Students can only view their own attendance
        if ($user->isStudent()) {
            $student = Student::withoutGlobalScope('branch')->where('email', $user->email)->first();
            return $student && $student->id == $alert['student_id'];
        }

        return false;
    }

    /**
     * Get the alert priority for sorting
     */
    public function getAlertPriority(array $alert): int
    {
        $severity = $alert['severity'] ?? 'low';
        
        return match ($severity) {
            'critical' => 4,
            'high' => 3,
            'medium' => 2,
            'low' => 1,
            default => 0,
        };
    }

    /**
     * Sort alerts by priority (highest first)
     */
    public function getSortedAlerts(): Collection
    {
        return $this->alerts->sortByDesc(function ($alert) {
            return $this->getAlertPriority($alert);
        })->values();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View
    {
        return view('components.attendance-alert-component');
    }
}