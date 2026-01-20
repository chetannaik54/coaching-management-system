<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Doubt;
use App\Models\SupportTicket;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;

class UnifiedSupportController extends Controller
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
     * Show unified support dashboard
     */
    public function index()
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        // Get student's batches
        $myBatches = $student->batches()
            ->select('batches.*')
            ->where('batches.status', 'active')
            ->get();

        // Get doubts
        $doubts = Doubt::where('student_id', $student->id)
            ->with(['batch', 'answeredBy'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Get support tickets
        $tickets = SupportTicket::where('student_id', $student->id)
            ->with(['assignedTo'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Calculate stats
        $pendingDoubts = Doubt::where('student_id', $student->id)
            ->where('status', 'pending')
            ->count();

        $answeredDoubts = Doubt::where('student_id', $student->id)
            ->where('status', 'answered')
            ->count();

        $openTickets = SupportTicket::where('student_id', $student->id)
            ->whereIn('status', ['open', 'in_progress'])
            ->count();

        $resolvedTickets = SupportTicket::where('student_id', $student->id)
            ->where('status', 'resolved')
            ->count();

        return view('student.support.unified-support', compact(
            'student',
            'myBatches',
            'doubts',
            'tickets',
            'pendingDoubts',
            'answeredDoubts',
            'openTickets',
            'resolvedTickets'
        ));
    }
}
