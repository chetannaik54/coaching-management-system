<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Attendance;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:teacher']);
    }

    /**
     * Show today's classes for attendance marking
     */
    public function todaysClasses()
    {
        $user = Auth::user();
        $today = Carbon::today();
        $dayName = strtolower($today->format('l'));

        // Get today's classes for this teacher
        $todaysClasses = Batch::where('teacher_id', $user->id)
            ->where('status', 'active')
            ->with(['students', 'attendances' => function($query) use ($today) {
                $query->whereDate('date', $today);
            }])
            ->get()
            ->filter(function($batch) use ($dayName) {
                $daysOfWeek = is_array($batch->days_of_week) 
                    ? $batch->days_of_week 
                    : json_decode($batch->days_of_week, true);
                return in_array($dayName, $daysOfWeek);
            })
            ->sortBy('start_time')
            ->values();

        return view('teacher.attendance.todays-classes', compact('todaysClasses', 'today'));
    }

    /**
     * Show attendance marking form for a specific batch
     */
    public function markAttendance($batchId)
    {
        $user = Auth::user();
        $batch = Batch::where('id', $batchId)
            ->where('teacher_id', $user->id)
            ->with(['students', 'attendances'])
            ->firstOrFail();

        $today = Carbon::today();

        // Get existing attendance records for today
        $existingAttendance = Attendance::where('batch_id', $batchId)
            ->whereDate('date', $today)
            ->pluck('status', 'student_id')
            ->toArray();

        // Get all active students in this batch
        $students = $batch->activeStudents()
            ->select('students.*')
            ->get()
            ->map(function($student) use ($existingAttendance) {
                $student->attendance_status = $existingAttendance[$student->id] ?? null;
                return $student;
            });

        // Check if attendance is already marked
        $attendanceMarked = Attendance::where('batch_id', $batchId)
            ->whereDate('date', $today)
            ->exists();

        return view('teacher.attendance.mark-attendance', compact(
            'batch',
            'students',
            'today',
            'attendanceMarked'
        ));
    }

    /**
     * Store attendance records
     */
    public function storeAttendance(Request $request, $batchId)
    {
        $user = Auth::user();
        $batch = Batch::where('id', $batchId)
            ->where('teacher_id', $user->id)
            ->firstOrFail();

        $validated = $request->validate([
            'attendance' => 'required|array',
            'attendance.*.student_id' => 'required|exists:students,id',
            'attendance.*.status' => 'required|in:present,absent,late,excused',
            'notes' => 'nullable|string|max:500',
        ]);

        $today = Carbon::today();

        // Delete existing attendance for today if any
        Attendance::where('batch_id', $batchId)
            ->whereDate('date', $today)
            ->delete();

        // Create new attendance records
        foreach ($validated['attendance'] as $record) {
            Attendance::create([
                'student_id' => $record['student_id'],
                'batch_id' => $batchId,
                'date' => $today,
                'status' => $record['status'],
                'marked_at' => now(),
                'marked_by' => $user->id,
                'notes' => $validated['notes'] ?? null,
            ]);
        }

        return redirect()->route('teacher.attendance.todays-classes')
            ->with('success', 'Attendance marked successfully for ' . $batch->name);
    }

    /**
     * View attendance history for a batch
     */
    public function history($batchId)
    {
        $user = Auth::user();
        $batch = Batch::where('id', $batchId)
            ->where('teacher_id', $user->id)
            ->firstOrFail();

        $attendances = Attendance::where('batch_id', $batchId)
            ->with(['student'])
            ->orderBy('date', 'desc')
            ->paginate(50);

        // Calculate attendance statistics
        $stats = [
            'total_sessions' => $attendances->count(),
            'present_count' => $attendances->where('status', 'present')->count(),
            'absent_count' => $attendances->where('status', 'absent')->count(),
            'late_count' => $attendances->where('status', 'late')->count(),
            'excused_count' => $attendances->where('status', 'excused')->count(),
        ];

        return view('teacher.attendance.history', compact('batch', 'attendances', 'stats'));
    }

    /**
     * Edit attendance for a specific date
     */
    public function editAttendance($batchId, $date)
    {
        $user = Auth::user();
        $batch = Batch::where('id', $batchId)
            ->where('teacher_id', $user->id)
            ->with(['students'])
            ->firstOrFail();

        $attendanceDate = Carbon::parse($date)->toDateString();

        // Get existing attendance records
        $existingAttendance = Attendance::where('batch_id', $batchId)
            ->whereDate('date', $attendanceDate)
            ->pluck('status', 'student_id')
            ->toArray();

        // Get all active students
        $students = $batch->activeStudents()
            ->select('students.*')
            ->get()
            ->map(function($student) use ($existingAttendance) {
                $student->attendance_status = $existingAttendance[$student->id] ?? null;
                return $student;
            });

        return view('teacher.attendance.edit-attendance', compact(
            'batch',
            'students',
            'attendanceDate'
        ));
    }

    /**
     * Update attendance for a specific date
     */
    public function updateAttendance(Request $request, $batchId, $date)
    {
        $user = Auth::user();
        $batch = Batch::where('id', $batchId)
            ->where('teacher_id', $user->id)
            ->firstOrFail();

        $validated = $request->validate([
            'attendance' => 'required|array',
            'attendance.*.student_id' => 'required|exists:students,id',
            'attendance.*.status' => 'required|in:present,absent,late,excused',
            'notes' => 'nullable|string|max:500',
        ]);

        $attendanceDate = Carbon::parse($date)->toDateString();

        // Delete existing attendance for this date
        Attendance::where('batch_id', $batchId)
            ->whereDate('date', $attendanceDate)
            ->delete();

        // Create new attendance records
        foreach ($validated['attendance'] as $record) {
            Attendance::create([
                'student_id' => $record['student_id'],
                'batch_id' => $batchId,
                'date' => $attendanceDate,
                'status' => $record['status'],
                'marked_at' => now(),
                'marked_by' => $user->id,
                'notes' => $validated['notes'] ?? null,
            ]);
        }

        return redirect()->route('teacher.attendance.history', $batchId)
            ->with('success', 'Attendance updated successfully');
    }

    /**
     * Get attendance statistics for a student
     */
    public function studentStats($batchId, $studentId)
    {
        $user = Auth::user();
        $batch = Batch::where('id', $batchId)
            ->where('teacher_id', $user->id)
            ->firstOrFail();

        $student = Student::findOrFail($studentId);

        $attendances = Attendance::where('batch_id', $batchId)
            ->where('student_id', $studentId)
            ->orderBy('date', 'desc')
            ->get();

        $stats = [
            'total_sessions' => $attendances->count(),
            'present' => $attendances->where('status', 'present')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'late' => $attendances->where('status', 'late')->count(),
            'excused' => $attendances->where('status', 'excused')->count(),
            'percentage' => $attendances->count() > 0 
                ? round(($attendances->where('status', 'present')->count() / $attendances->count()) * 100, 2)
                : 0,
        ];

        return view('teacher.attendance.student-stats', compact('batch', 'student', 'attendances', 'stats'));
    }
}
