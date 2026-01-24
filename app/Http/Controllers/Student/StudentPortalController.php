<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Assignment;
use App\Models\Test;
use App\Models\StudyMaterial;
use App\Models\Doubt;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\FeeRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class StudentPortalController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
    }

    private function getStudent()
    {
        return Student::where('email', Auth::user()->email)->first();
    }

    // 1. Dashboard Overview
    public function dashboard()
    {
        $student = $this->getStudent();
        
        if (!$student) {
            return view('student.not-found');
        }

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

        // Attendance percentage (last 30 days)
        $attendanceStats = $this->getAttendanceStats($student->id, $batchIds);

        // Recent announcements (unique only)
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
            ->unique('title'); // Remove duplicates by title

        // Find next upcoming class
        $nextClass = $this->getNextClass($myBatches);

        return view('student.dashboard', compact(
            'student',
            'todaysClasses',
            'upcomingTests',
            'pendingAssignments',
            'attendanceStats',
            'announcements',
            'nextClass'
        ));
    }

    // 2. My Classes / Batches
    public function classes()
    {
        $student = $this->getStudent();
        if (!$student) return view('student.not-found');

        $myBatches = $student->batches()
            ->select('batches.*')
            ->with(['teacher', 'students'])
            ->where('batches.status', 'active')
            ->get();

        // Create weekly schedule for the classes view
        $schedule = [];
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        
        foreach ($days as $day) {
            $schedule[$day] = [];
            foreach ($myBatches as $batch) {
                // Handle different formats of days_of_week
                $daysOfWeek = [];
                if (is_array($batch->days_of_week)) {
                    $daysOfWeek = array_map('strtolower', $batch->days_of_week);
                } elseif (is_string($batch->days_of_week)) {
                    // Try to decode JSON first
                    $decoded = json_decode($batch->days_of_week, true);
                    if ($decoded && is_array($decoded)) {
                        $daysOfWeek = array_map('strtolower', $decoded);
                    } else {
                        // Fallback to comma-separated string
                        $daysOfWeek = array_map('trim', array_map('strtolower', explode(',', $batch->days_of_week)));
                    }
                }
                
                if (in_array($day, $daysOfWeek)) {
                    // Create a class object with the necessary properties
                    $classInfo = (object) [
                        'name' => $batch->name,
                        'subject' => $batch->subject ?? $batch->name,
                        'teacher' => $batch->teacher,
                        'start_time' => $batch->start_time ? date('g:i A', strtotime($batch->start_time)) : 'TBA',
                        'end_time' => $batch->end_time ? date('g:i A', strtotime($batch->end_time)) : 'TBA',
                        'room' => $batch->room ?? null,
                        'batch_id' => $batch->id
                    ];
                    $schedule[$day][] = $classInfo;
                }
            }
            // Sort by start time
            usort($schedule[$day], function($a, $b) {
                $timeA = strtotime($a->start_time);
                $timeB = strtotime($b->start_time);
                return $timeA <=> $timeB;
            });
        }

        return view('student.classes', compact('student', 'myBatches', 'schedule'));
    }

    // 3. Schedule / Timetable
    public function schedule()
    {
        $student = $this->getStudent();
        if (!$student) return view('student.not-found');

        $myBatches = $student->batches()
            ->select('batches.*')
            ->where('batches.status', 'active')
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
            // Sort by start time
            usort($schedule[$day], function($a, $b) {
                return $a->start_time <=> $b->start_time;
            });
        }

        return view('student.schedule', compact('student', 'schedule'));
    }

    // 4. Attendance (Calendar View)
    public function attendance()
    {
        $student = $this->getStudent();
        if (!$student) return view('student.not-found');

        $myBatches = $student->batches()
            ->select('batches.*')
            ->where('batches.status', 'active')
            ->get();
        $batchIds = $myBatches->pluck('id');

        // Get attendance records for last 3 months
        $attendanceRecords = Attendance::where('student_id', $student->id)
            ->whereIn('batch_id', $batchIds)
            ->where('date', '>=', now()->subMonths(3))
            ->with('batch')
            ->orderBy('date', 'desc')
            ->get();

        // Calculate stats per batch
        $batchStats = [];
        foreach ($myBatches as $batch) {
            $batchAttendance = $attendanceRecords->where('batch_id', $batch->id);
            $total = $batchAttendance->count();
            $present = $batchAttendance->where('status', 'present')->count();
            
            $batchStats[] = [
                'batch' => $batch,
                'total' => $total,
                'present' => $present,
                'percentage' => $total > 0 ? round(($present / $total) * 100, 2) : 0
            ];
        }

        return view('student.attendance-calendar', compact('student', 'attendanceRecords', 'batchStats'));
    }

    // 5. Assignments / Homework
    public function assignments()
    {
        $student = $this->getStudent();
        if (!$student) return view('student.not-found');

        $batchIds = $student->batches()
            ->select('batches.*')
            ->where('batches.status', 'active')
            ->pluck('batches.id');

        $assignments = Assignment::whereIn('batch_id', $batchIds)
            ->with(['batch', 'teacher', 'submissions' => function($query) use ($student) {
                $query->where('student_id', $student->id);
            }])
            ->orderBy('due_date', 'desc')
            ->paginate(10);

        return view('student.assignments', compact('student', 'assignments'));
    }

    // 6. Tests & Exams
    public function tests()
    {
        $student = $this->getStudent();
        if (!$student) return view('student.not-found');

        $batchIds = $student->batches()
            ->select('batches.*')
            ->where('batches.status', 'active')
            ->pluck('batches.id');

        $upcomingTests = Test::whereIn('batch_id', $batchIds)
            ->where('status', 'published')
            ->where('start_time', '>', now())
            ->with(['batch', 'teacher'])
            ->orderBy('start_time')
            ->get();

        $pastTests = Test::whereIn('batch_id', $batchIds)
            ->where('status', 'published')
            ->where('end_time', '<', now())
            ->with(['batch', 'teacher', 'attempts' => function($query) use ($student) {
                $query->where('student_id', $student->id);
            }])
            ->orderBy('start_time', 'desc')
            ->get();

        return view('student.tests', compact('student', 'upcomingTests', 'pastTests'));
    }

    // 7. Results / Performance
    public function results()
    {
        $student = $this->getStudent();
        if (!$student) return view('student.not-found');

        $batchIds = $student->batches()
            ->select('batches.*')
            ->where('batches.status', 'active')
            ->pluck('batches.id');

        // Test results
        $testResults = Test::whereIn('batch_id', $batchIds)
            ->where('status', 'published')
            ->where('end_time', '<', now())
            ->with(['batch', 'attempts' => function($query) use ($student) {
                $query->where('student_id', $student->id);
            }])
            ->get()
            ->filter(function($test) {
                return $test->attempts->isNotEmpty();
            });

        // Assignment results
        $assignmentResults = Assignment::whereIn('batch_id', $batchIds)
            ->with(['batch', 'submissions' => function($query) use ($student) {
                $query->where('student_id', $student->id)->where('status', 'graded');
            }])
            ->get()
            ->filter(function($assignment) {
                return $assignment->submissions->isNotEmpty();
            });

        return view('student.results', compact('student', 'testResults', 'assignmentResults'));
    }

    // 8. Study Material / Content
    public function studyMaterials()
    {
        $student = $this->getStudent();
        if (!$student) return view('student.not-found');

        $batchIds = $student->batches()
            ->select('batches.*')
            ->where('batches.status', 'active')
            ->pluck('batches.id');

        $materials = StudyMaterial::whereIn('batch_id', $batchIds)
            ->where('status', 'active')
            ->with(['batch', 'teacher'])
            ->orderBy('created_at', 'desc')
            ->paginate(12);

        // Group by type for filtering
        $materialTypes = StudyMaterial::whereIn('batch_id', $batchIds)
            ->where('status', 'active')
            ->distinct()
            ->pluck('type');

        return view('student.study-materials', compact('student', 'materials', 'materialTypes'));
    }

    // 9. Doubts / Q&A
    public function doubts()
    {
        $student = $this->getStudent();
        if (!$student) return view('student.not-found');

        $doubts = Doubt::where('student_id', $student->id)
            ->with(['batch', 'answeredBy'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $myBatches = $student->batches()
            ->select('batches.*')
            ->where('batches.status', 'active')
            ->get();

        return view('student.doubts', compact('student', 'doubts', 'myBatches'));
    }

    // 10. Fees & Payments
    public function fees()
    {
        $student = $this->getStudent();
        if (!$student) return view('student.not-found');

        $feeRecords = FeeRecord::where('student_id', $student->id)
            ->with('fee')
            ->orderBy('due_date', 'desc')
            ->paginate(10);

        // Calculate totals
        $totalDue = $feeRecords->whereIn('status', ['pending', 'overdue'])->sum('amount');
        $totalPaid = $feeRecords->where('status', 'paid')->sum('paid_amount');
        $overdue = $feeRecords->where('status', 'overdue')->sum('amount');

        return view('student.fees', compact('student', 'feeRecords', 'totalDue', 'totalPaid', 'overdue'));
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
            'percentage' => $totalSessions > 0 ? round(($presentSessions / $totalSessions) * 100, 2) : null,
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
                        break 2; // Break both loops
                    }
                }
            }
        }

        return $nextClass;
    }
}