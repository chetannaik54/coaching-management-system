<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Batch;
use App\Models\Attendance;
use App\Models\FeeRecord;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
    }

    /**
     * Display the dashboard based on user role
     */
    public function index()
    {
        $user = Auth::user();
        
        if ($user->hasRole('owner')) {
            // Redirect owners to the owner portal dashboard
            return redirect()->route('owner.dashboard');
        } elseif ($user->hasRole('admin')) {
            return $this->adminDashboard();
        } elseif ($user->hasRole('teacher')) {
            // Redirect teachers to their enhanced dashboard
            return redirect()->route('teacher.dashboard');
        } elseif ($user->hasRole('student')) {
            // Redirect students to their enhanced dashboard
            return redirect()->route('student.dashboard');
        }

        // Default dashboard for other roles
        return view('dashboard.default');
    }

    /**
     * Admin Dashboard - Branch-level management
     */
    private function adminDashboard()
    {
        $today = Carbon::today();
        $user = Auth::user();
        
        // Branch-specific statistics
        $stats = [
            'total_students' => Student::count(),
            'active_students' => Student::where('status', 'active')->count(),
            'total_batches' => Batch::where('status', 'active')->count(),
            'pending_leads' => Lead::whereIn('status', ['new', 'contacted'])->count(),
        ];

        // Today's classes for this branch
        $todaysClasses = Batch::with(['teacher', 'students'])
            ->where('status', 'active')
            ->where(function($query) use ($today) {
                $dayName = strtolower($today->format('l'));
                $query->whereJsonContains('days_of_week', $dayName)
                      ->orWhere('days_of_week', 'like', "%{$dayName}%");
            })
            ->orderBy('start_time')
            ->get();

        // Attendance summary for today
        $attendanceToday = Attendance::whereDate('date', $today)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // Fee collection for current month
        $currentMonth = Carbon::now()->startOfMonth();
        $feeCollection = FeeRecord::where('payment_date', '>=', $currentMonth)
            ->sum('amount');

        // Students with low attendance (less than 75%)
        $lowAttendanceStudents = Student::with(['attendances' => function($query) {
                $query->where('date', '>=', Carbon::now()->subDays(30));
            }])
            ->where('status', 'active')
            ->get()
            ->filter(function($student) {
                $totalSessions = $student->attendances->count();
                if ($totalSessions == 0) return false;
                $presentSessions = $student->attendances->where('status', 'present')->count();
                return ($presentSessions / $totalSessions) < 0.75;
            })
            ->take(10);

        return view('dashboard.admin', compact(
            'stats',
            'todaysClasses',
            'attendanceToday',
            'feeCollection',
            'lowAttendanceStudents'
        ));
    }

    /**
     * Teacher Dashboard - Teaching-focused view
     */
    private function teacherDashboard()
    {
        $today = Carbon::today();
        $user = Auth::user();
        
        // Teacher's batches
        $myBatches = Batch::where('teacher_id', $user->id)
            ->where('status', 'active')
            ->with(['students'])
            ->get();

        // Today's classes for this teacher
        $todaysClasses = $myBatches->filter(function($batch) use ($today) {
            $dayName = strtolower($today->format('l'));
            $daysOfWeek = is_string($batch->days_of_week) 
                ? explode(',', $batch->days_of_week) 
                : json_decode($batch->days_of_week, true);
            return in_array($dayName, $daysOfWeek);
        })->sortBy('start_time');

        // Students in teacher's batches
        $totalStudents = $myBatches->sum(function($batch) {
            return $batch->students->count();
        });

        // Attendance summary for teacher's classes today
        $attendanceToday = [];
        if ($todaysClasses->count() > 0) {
            $batchIds = $todaysClasses->pluck('id');
            $attendanceToday = Attendance::whereIn('batch_id', $batchIds)
                ->whereDate('date', $today)
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray();
        }

        // Recent attendance records for teacher's batches
        $recentAttendance = Attendance::with(['student', 'batch'])
            ->whereIn('batch_id', $myBatches->pluck('id'))
            ->latest()
            ->take(10)
            ->get();

        return view('dashboard.teacher', compact(
            'myBatches',
            'todaysClasses',
            'totalStudents',
            'attendanceToday',
            'recentAttendance'
        ));
    }

    /**
     * Student Dashboard - Personal academic view
     */
    private function studentDashboard()
    {
        $user = Auth::user();
        
        // Find student record (assuming user email matches student email)
        $student = Student::where('email', $user->email)->first();
        
        if (!$student) {
            return view('dashboard.student-not-found');
        }

        // Student's batches
        $myBatches = $student->batches()->where('batches.status', 'active')->get();

        // Attendance summary (last 30 days)
        $attendanceSummary = [];
        foreach ($myBatches as $batch) {
            $totalSessions = Attendance::where('student_id', $student->id)
                ->where('batch_id', $batch->id)
                ->where('date', '>=', Carbon::now()->subDays(30))
                ->count();
                
            $presentSessions = Attendance::where('student_id', $student->id)
                ->where('batch_id', $batch->id)
                ->where('date', '>=', Carbon::now()->subDays(30))
                ->where('status', 'present')
                ->count();
                
            $attendanceSummary[$batch->id] = [
                'batch' => $batch,
                'total' => $totalSessions,
                'present' => $presentSessions,
                'percentage' => $totalSessions > 0 ? round(($presentSessions / $totalSessions) * 100, 2) : 0
            ];
        }

        // Upcoming classes (next 7 days)
        $upcomingClasses = collect();
        $nextWeek = Carbon::now()->addDays(7);
        
        for ($date = Carbon::today(); $date->lte($nextWeek); $date->addDay()) {
            foreach ($myBatches as $batch) {
                $dayName = strtolower($date->format('l'));
                $daysOfWeek = is_string($batch->days_of_week) 
                    ? explode(',', $batch->days_of_week) 
                    : json_decode($batch->days_of_week, true);
                if (in_array($dayName, $daysOfWeek)) {
                    $upcomingClasses->push([
                        'date' => $date->copy(),
                        'batch' => $batch,
                        'time' => $batch->start_time . ' - ' . $batch->end_time
                    ]);
                }
            }
        }

        // Fee status
        $feeRecords = FeeRecord::where('student_id', $student->id)
            ->with('fee')
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard.student', compact(
            'student',
            'myBatches',
            'attendanceSummary',
            'upcomingClasses',
            'feeRecords'
        ));
    }
}