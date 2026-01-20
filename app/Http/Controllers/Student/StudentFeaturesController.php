<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Leaderboard;
use App\Models\SupportTicket;
use App\Models\Referral;
use App\Models\Offer;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;

class StudentFeaturesController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:student']);
    }

    private function getStudent()
    {
        $student = Auth::user()->student;
        
        if (!$student) {
            abort(404, 'Student profile not found. Please contact administrator.');
        }
        
        return $student;
    }

    // Certificates
    public function certificates()
    {
        $student = $this->getStudent();
        $certificates = Certificate::where('student_id', $student->id)
            ->with(['batch'])
            ->orderBy('issued_date', 'desc')
            ->paginate(12);

        return view('student.certificates.index', compact('certificates'));
    }

    // Leaderboard
    public function leaderboard()
    {
        $student = $this->getStudent();
        $leaderboards = Leaderboard::where('student_id', $student->id)
            ->with(['batch'])
            ->get();

        $topPerformers = Leaderboard::with(['student', 'batch'])
            ->orderBy('points', 'desc')
            ->take(10)
            ->get();

        return view('student.leaderboard.index', compact('leaderboards', 'topPerformers'));
    }

    // Support Tickets
    public function helpdesk()
    {
        $student = $this->getStudent();
        $tickets = SupportTicket::where('student_id', $student->id)
            ->with(['assignedTo'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $stats = [
            'open' => SupportTicket::where('student_id', $student->id)->whereIn('status', ['open', 'in_progress'])->count(),
            'resolved' => SupportTicket::where('student_id', $student->id)->where('status', 'resolved')->count(),
        ];

        return view('student.support.helpdesk', compact('tickets', 'stats'));
    }

    public function createTicket()
    {
        return view('student.support.create-ticket');
    }

    public function storeTicket()
    {
        $student = $this->getStudent();
        $ticketNumber = 'TKT-' . strtoupper(uniqid());

        SupportTicket::create([
            'student_id' => $student->id,
            'ticket_number' => $ticketNumber,
            'subject' => request('subject'),
            'description' => request('description'),
            'category' => request('category'),
            'priority' => request('priority'),
            'status' => 'open',
        ]);

        return redirect()->route('student.helpdesk')->with('success', 'Ticket created successfully');
    }

    // Referral & Offers
    public function referral()
    {
        $student = $this->getStudent();
        $referralCode = 'REF-' . strtoupper(substr(md5($student->id), 0, 6));

        $referrals = Referral::where('referrer_id', $student->id)
            ->with(['referredStudent'])
            ->orderBy('created_at', 'desc')
            ->get();

        $offers = Offer::where('status', 'active')
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->get();

        $stats = [
            'total_referrals' => $referrals->count(),
            'converted' => $referrals->where('status', 'converted')->count(),
            'bonus_earned' => $referrals->where('status', 'converted')->sum('referral_bonus'),
        ];

        return view('student.referral.index', compact('referrals', 'offers', 'stats', 'referralCode'));
    }
}

