<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Batch;
use App\Models\Attendance;
use App\Models\Assignment;
use App\Models\Test;
use App\Models\StudyMaterial;
use App\Models\Announcement;
use App\Models\Doubt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TeacherPortalController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope', 'role:teacher']);
    }

    private function getTeacher()
    {
        return Auth::user();
    }

    // 1. Dashboard Overview
    public function dashboard()
    {
        $teacher = $this->getTeacher();
        $today = Carbon::today();
        
        // Get teacher's batches
        $myBatches = Batch::where('teacher_id', $teacher->id)
            ->where('status', 'active')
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

        // Pending attendance (today's classes without attendance marked)
        $pendingAttendance = $todaysClasses->filter(function($batch) {
            $classTime = now()->setTimeFromTimeString($batch->start_time);
            return $classTime->isPast();
        })->count();

        // Upcoming tests (next 7 days)
        $upcomingTests = Test::whereIn('batch_id', $batchIds)
            ->where('status', 'published')
            ->whereBetween('start_time', [now(), now()->addDays(7)])
            ->orderBy('start_time')
            ->take(5)
            ->get();

        // Pending doubts (unanswered)
        $pendingDoubts = Doubt::whereIn('batch_id', $batchIds)
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // Recent announcements
        $announcements = Announcement::where('created_by', $teacher->id)
            ->where('status', 'active')
            ->latest()
            ->take(3)
            ->get();

        // Next class
        $nextClass = $this->getNextClass($myBatches);

        // Statistics
        $stats = [
            'total_batches' => $myBatches->count(),
            'total_students' => $myBatches->sum(function($batch) { return $batch->students->count(); }),
            'pending_attendance' => $pendingAttendance,
            'pending_doubts' => $pendingDoubts->count(),
        ];

        return view('teacher.dashboard', compact(
            'teacher',
            'todaysClasses',
            'upcomingTests',
            'pendingDoubts',
            'announcements',
            'nextClass',
            'stats',
            'myBatches'
        ));
    }

    // 2. Teaching - Batches & Attendance
    public function batches()
    {
        $teacher = $this->getTeacher();
        
        $myBatches = Batch::where('teacher_id', $teacher->id)
            ->with(['students', 'branch'])
            ->where('status', 'active')
            ->get();

        return view('teacher.batches', compact('teacher', 'myBatches'));
    }

    // 3. Teaching - Schedule / Timetable
    public function schedule()
    {
        $teacher = $this->getTeacher();
        
        $myBatches = Batch::where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->get();
        
        // Create weekly schedule
        $schedule = [];
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        
        foreach ($days as $day) {
            $schedule[$day] = [];
            foreach ($myBatches as $batch) {
                $daysOfWeek = is_string($batch->days_of_week) 
                    ? explode(',', $batch->days_of_week) 
                    : $batch->days_of_week;
                
                if (in_array($day, $daysOfWeek)) {
                    $schedule[$day][] = $batch;
                }
            }
            usort($schedule[$day], function($a, $b) {
                return $a->start_time <=> $b->start_time;
            });
        }

        return view('teacher.schedule', compact('teacher', 'schedule'));
    }

    // 4. Teaching - Assignments
    public function assignments()
    {
        $teacher = $this->getTeacher();
        $batchIds = Batch::where('teacher_id', $teacher->id)->pluck('id');

        $assignments = Assignment::whereIn('batch_id', $batchIds)
            ->with(['batch', 'submissions'])
            ->orderBy('due_date', 'desc')
            ->paginate(10);

        return view('teacher.assignments', compact('teacher', 'assignments'));
    }

    // 5. Teaching - Tests
    public function tests()
    {
        $teacher = $this->getTeacher();
        $batchIds = Batch::where('teacher_id', $teacher->id)->pluck('id');

        $upcomingTests = Test::whereIn('batch_id', $batchIds)
            ->where('status', 'published')
            ->where('start_time', '>', now())
            ->with(['batch', 'attempts'])
            ->orderBy('start_time')
            ->get();

        $pastTests = Test::whereIn('batch_id', $batchIds)
            ->where('status', 'published')
            ->where('end_time', '<', now())
            ->with(['batch', 'attempts'])
            ->orderBy('start_time', 'desc')
            ->get();

        return view('teacher.tests', compact('teacher', 'upcomingTests', 'pastTests'));
    }

    // 6. Teaching - Study Materials
    public function studyMaterials()
    {
        $teacher = $this->getTeacher();
        $batchIds = Batch::where('teacher_id', $teacher->id)->pluck('id');

        $materials = StudyMaterial::whereIn('batch_id', $batchIds)
            ->with(['batch'])
            ->where('status', 'active')
            ->orderBy('created_at', 'desc')
            ->paginate(12);

        return view('teacher.study-materials', compact('teacher', 'materials'));
    }

    // 7. Academic Management - Lesson Planner
    public function lessonPlanner()
    {
        $teacher = $this->getTeacher();
        $myBatches = Batch::where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->get();

        return view('teacher.lesson-planner', compact('teacher', 'myBatches'));
    }

    // 8. Academic Management - Syllabus Tracking
    public function syllabusTracking()
    {
        $teacher = $this->getTeacher();
        $myBatches = Batch::where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->get();

        return view('teacher.syllabus-tracking', compact('teacher', 'myBatches'));
    }

    // 9. Academic Management - Class Notes
    public function classNotes()
    {
        $teacher = $this->getTeacher();
        $myBatches = Batch::where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->get();

        return view('teacher.class-notes', compact('teacher', 'myBatches'));
    }

    // 10. Performance - Student Progress Report
    public function studentProgress()
    {
        $teacher = $this->getTeacher();
        $batchIds = Batch::where('teacher_id', $teacher->id)->pluck('id');

        $batches = Batch::whereIn('id', $batchIds)
            ->with(['students'])
            ->get();

        return view('teacher.student-progress', compact('teacher', 'batches'));
    }

    // 11. Performance - Test Analysis
    public function testAnalysis()
    {
        $teacher = $this->getTeacher();
        $batchIds = Batch::where('teacher_id', $teacher->id)->pluck('id');

        $tests = Test::whereIn('batch_id', $batchIds)
            ->where('status', 'published')
            ->where('end_time', '<', now())
            ->with(['batch', 'attempts'])
            ->orderBy('start_time', 'desc')
            ->get();

        return view('teacher.test-analysis', compact('teacher', 'tests'));
    }

    // 12. Performance - Attendance Insights
    public function attendanceInsights()
    {
        $teacher = $this->getTeacher();
        $batchIds = Batch::where('teacher_id', $teacher->id)->pluck('id');

        $batches = Batch::whereIn('id', $batchIds)
            ->with(['students'])
            ->get();

        return view('teacher.attendance-insights', compact('teacher', 'batches'));
    }

    // 13. Communication - Announcements
    public function announcements()
    {
        $teacher = $this->getTeacher();
        
        $announcements = Announcement::where('created_by', $teacher->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('teacher.announcements', compact('teacher', 'announcements'));
    }

    // 14. Communication - Messages
    public function messages()
    {
        $teacher = $this->getTeacher();
        
        return view('teacher.messages', compact('teacher'));
    }

    // 15. Doubt Management
    public function doubts()
    {
        $teacher = $this->getTeacher();
        $batchIds = Batch::where('teacher_id', $teacher->id)->pluck('id');

        $pendingDoubts = Doubt::whereIn('batch_id', $batchIds)
            ->where('status', 'pending')
            ->with(['student', 'batch'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $answeredDoubts = Doubt::whereIn('batch_id', $batchIds)
            ->where('status', 'answered')
            ->with(['student', 'batch'])
            ->orderBy('answered_at', 'desc')
            ->paginate(10);

        return view('teacher.doubts', compact('teacher', 'pendingDoubts', 'answeredDoubts'));
    }

    // 16. Certificates & Remarks
    public function certificates()
    {
        $teacher = $this->getTeacher();
        $batchIds = Batch::where('teacher_id', $teacher->id)->pluck('id');

        $batches = Batch::whereIn('id', $batchIds)
            ->with(['students'])
            ->get();

        return view('teacher.certificates', compact('teacher', 'batches'));
    }

    // 17. Leave Request / Availability
    public function leaveRequest()
    {
        $teacher = $this->getTeacher();
        
        return view('teacher.leave-request', compact('teacher'));
    }

    private function getNextClass($batches)
    {
        $now = now();
        $nextClass = null;
        $minTimeDiff = null;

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