<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Assignment;
use App\Models\Test;
use App\Models\Announcement;
use App\Models\Attendance;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class StudentDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:student']);
    }

    private function getStudent()
    {
        return Student::where('email', Auth::user()->email)->first();
    }

    /**
     * Show student dashboard
     */
    public function index()
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        $today = Carbon::today();
        $myBatches = $student->batches()
            ->select('batches.*')
            ->where('batches.status', 'active')
            ->get();
        $batchIds = $myBatches->pluck('id');

        // Today's classes
        $todaysClasses = collect();
        foreach ($myBatches as $batch) {
            $dayName = strtolower($today->format('l'));
            $daysOfWeek = is_string($batch->days_of_week) 
                ? explode(',', $batch->days_of_week) 
                : $batch->days_of_week;
            
            if (in_array($dayName, $daysOfWeek)) {
                $todaysClasses->push($batch);
            }
        }

        // Upcoming tests (next 7 days)
        $upcomingTests = Test::whereIn('batch_id', $batchIds)
            ->where('status', 'published')
            ->whereBetween('start_time', [now(), now()->addDays(7)])
            ->orderBy('start_time')
            ->take(5)
            ->get();

        // Pending assignments
        $pendingAssignments = Assignment::whereIn('batch_id', $batchIds)
            ->where('status', 'active')
            ->where('due_date', '>', now())
            ->whereDoesntHave('submissions', function($query) use ($student) {
                $query->where('student_id', $student->id);
            })
            ->orderBy('due_date')
            ->take(5)
            ->get();

        // Attendance stats (last 30 days)
        $attendanceStats = $this->getAttendanceStats($student->id, $batchIds);

        // Recent announcements
        $announcements = Announcement::where('branch_id', $student->branch_id)
            ->where('status', 'active')
            ->where(function($query) use ($batchIds) {
                $query->whereNull('target_batches')
                      ->orWhere(function($q) use ($batchIds) {
                          foreach ($batchIds as $batchId) {
                              $q->orWhereJsonContains('target_batches', $batchId);
                          }
                      });
            })
            ->latest()
            ->take(3)
            ->get()
            ->unique('title');

        // Find next upcoming class
        $nextClass = $this->getNextClass($myBatches);

        return view('student.dashboard', compact(
            'student',
            'todaysClasses',
            'upcomingTests',
            'pendingAssignments',
            'attendanceStats',
            'announcements',
            'nextClass',
            'myBatches'
        ));
    }

    private function getAttendanceStats($studentId, $batchIds)
    {
        $totalSessions = Attendance::where('student_id', $studentId)
            ->whereIn('batch_id', $batchIds)
            ->where('date', '>=', now()->subDays(30))
            ->count();

        $presentSessions = Attendance::where('student_id', $studentId)
            ->whereIn('batch_id', $batchIds)
            ->where('date', '>=', now()->subDays(30))
            ->where('status', 'present')
            ->count();

        return [
            'total' => $totalSessions,
            'present' => $presentSessions,
            'percentage' => $totalSessions > 0 ? round(($presentSessions / $totalSessions) * 100, 2) : 0,
            'hasData' => $totalSessions > 0
        ];
    }

    private function getNextClass($batches)
    {
        $now = now();
        $nextClass = null;
        $minTimeDiff = null;

        // Check today's remaining classes first
        foreach ($batches as $batch) {
            $dayName = strtolower($now->format('l'));
            $daysOfWeek = is_string($batch->days_of_week) 
                ? explode(',', $batch->days_of_week) 
                : $batch->days_of_week;
            
            if (in_array($dayName, $daysOfWeek)) {
                $classTime = $now->copy()->setTimeFromTimeString($batch->start_time);
                if ($classTime->isFuture()) {
                    $timeDiff = $now->diffInMinutes($classTime);
                    if ($minTimeDiff === null || $timeDiff < $minTimeDiff) {
                        $minTimeDiff = $timeDiff;
                        $nextClass = [
                            'batch' => $batch,
                            'date' => $now->copy(),
                            'time_until' => $classTime->diffForHumans(),
                            'is_today' => true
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
                    $daysOfWeek = is_string($batch->days_of_week) 
                        ? explode(',', $batch->days_of_week) 
                        : $batch->days_of_week;
                    
                    if (in_array($dayName, $daysOfWeek)) {
                        $nextClass = [
                            'batch' => $batch,
                            'date' => $checkDate,
                            'time_until' => $checkDate->diffForHumans(),
                            'is_today' => false
                        ];
                        break 2;
                    }
                }
            }
        }

        return $nextClass;
    }
}
