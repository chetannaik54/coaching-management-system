<?php

namespace App\Http\Controllers;

use App\Contracts\ScheduleServiceInterface;
use App\Models\User;
use App\Models\Batch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ScheduleController extends Controller
{
    private ScheduleServiceInterface $scheduleService;

    public function __construct(ScheduleServiceInterface $scheduleService)
    {
        $this->scheduleService = $scheduleService;
        $this->middleware('auth');
    }

    /**
     * Display the user's schedule based on their role
     */
    public function index()
    {
        $user = Auth::user();
        $scheduleData = null;

        if ($user->isTeacher()) {
            $scheduleData = $this->scheduleService->getTeacherSchedule($user);
        } elseif ($user->isStudent()) {
            $scheduleData = $this->scheduleService->getStudentSchedule($user);
        }

        if (!$scheduleData) {
            return view('schedule.no-access');
        }

        return view('schedule.index', compact('scheduleData', 'user'));
    }

    /**
     * Display schedule in tabular format
     */
    public function table()
    {
        $user = Auth::user();
        $scheduleData = null;

        if ($user->isTeacher()) {
            $scheduleData = $this->scheduleService->getTeacherSchedule($user);
        } elseif ($user->isStudent()) {
            $scheduleData = $this->scheduleService->getStudentSchedule($user);
        }

        if (!$scheduleData) {
            return view('schedule.no-access');
        }

        $tableData = $this->scheduleService->formatForTable($scheduleData);

        return view('schedule.table', compact('tableData', 'scheduleData', 'user'));
    }

    /**
     * Get current or next class for the user
     */
    public function currentClass()
    {
        $user = Auth::user();
        $currentClass = $this->scheduleService->getCurrentOrNextClass($user);

        return response()->json([
            'current_class' => $currentClass
        ]);
    }

    /**
     * Display schedule for a specific batch (admin/teacher only)
     */
    public function batch(Batch $batch)
    {
        $user = Auth::user();
        
        // Check permissions
        if (!$user->isAdmin() && !$user->isOwner() && $batch->teacher_id !== $user->id) {
            abort(403, 'Unauthorized access to batch schedule');
        }

        $scheduleData = $this->scheduleService->getBatchSchedule($batch);

        return view('schedule.batch', compact('scheduleData', 'batch', 'user'));
    }

    /**
     * API endpoint to get schedule data
     */
    public function api()
    {
        $user = Auth::user();
        $scheduleData = null;

        if ($user->isTeacher()) {
            $scheduleData = $this->scheduleService->getTeacherSchedule($user);
        } elseif ($user->isStudent()) {
            $scheduleData = $this->scheduleService->getStudentSchedule($user);
        }

        return response()->json($scheduleData);
    }

    /**
     * Detect and return schedule conflicts
     */
    public function conflicts()
    {
        $user = Auth::user();
        
        if (!$user->isTeacher() && !$user->isAdmin() && !$user->isOwner()) {
            abort(403, 'Unauthorized access to conflict detection');
        }

        $scheduleData = null;
        
        if ($user->isTeacher()) {
            $scheduleData = $this->scheduleService->getTeacherSchedule($user);
        } elseif ($user->isAdmin() || $user->isOwner()) {
            // For admins, we could check all schedules, but for now just return empty
            $scheduleData = ['schedule' => []];
        }

        $conflicts = $this->scheduleService->detectConflicts($scheduleData['schedule'] ?? []);

        return response()->json([
            'conflicts' => $conflicts,
            'has_conflicts' => count($conflicts) > 0
        ]);
    }
}