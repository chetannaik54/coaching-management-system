<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentRiskScore;
use App\Models\Attendance;
use App\Models\Fee;
use App\Models\TestAttempt;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class RiskCalculationService
{
    /**
     * Calculate risk score for a specific student
     */
    public function calculateStudentRisk(Student $student): StudentRiskScore
    {
        $attendanceRisk = $this->calculateAttendanceRisk($student);
        $performanceRisk = $this->calculatePerformanceRisk($student);
        $paymentRisk = $this->calculatePaymentRisk($student);
        
        // Calculate overall risk with weights
        $overallRisk = $this->calculateOverallRisk([
            'attendance' => $attendanceRisk,
            'performance' => $performanceRisk,
            'payment' => $paymentRisk,
        ]);

        $riskFactors = $this->identifyRiskFactors($student, [
            'attendance_risk' => $attendanceRisk,
            'performance_risk' => $performanceRisk,
            'payment_risk' => $paymentRisk,
        ]);

        // Get or create risk score record
        $riskScore = StudentRiskScore::firstOrNew(['student_id' => $student->id]);
        
        $riskScore->updateScore([
            'attendance_risk' => $attendanceRisk,
            'performance_risk' => $performanceRisk,
            'payment_risk' => $paymentRisk,
            'overall_risk' => $overallRisk,
            'risk_factors' => $riskFactors,
        ]);

        Log::info('Student risk score calculated', [
            'student_id' => $student->id,
            'overall_risk' => $overallRisk,
            'risk_level' => $riskScore->getRiskLevel(),
        ]);

        return $riskScore;
    }

    /**
     * Calculate attendance-based risk
     */
    protected function calculateAttendanceRisk(Student $student): float
    {
        $thirtyDaysAgo = now()->subDays(30);
        
        // Get attendance records for last 30 days
        $attendanceRecords = Attendance::where('student_id', $student->id)
            ->where('date', '>=', $thirtyDaysAgo)
            ->get();

        if ($attendanceRecords->isEmpty()) {
            return 0.5; // Neutral risk if no data
        }

        $totalClasses = $attendanceRecords->count();
        $presentClasses = $attendanceRecords->where('status', 'present')->count();
        $attendancePercentage = ($presentClasses / $totalClasses) * 100;

        // Calculate risk based on attendance percentage
        if ($attendancePercentage >= 90) {
            return 0.1; // Very low risk
        } elseif ($attendancePercentage >= 80) {
            return 0.3; // Low risk
        } elseif ($attendancePercentage >= 70) {
            return 0.5; // Medium risk
        } elseif ($attendancePercentage >= 60) {
            return 0.7; // High risk
        } else {
            return 0.9; // Very high risk
        }
    }

    /**
     * Calculate performance-based risk
     */
    protected function calculatePerformanceRisk(Student $student): float
    {
        $thirtyDaysAgo = now()->subDays(30);
        
        // Get recent test attempts
        $testAttempts = TestAttempt::where('student_id', $student->id)
            ->where('submitted_at', '>=', $thirtyDaysAgo)
            ->orderBy('submitted_at', 'desc')
            ->limit(5)
            ->get();

        // Get recent assignment submissions
        $assignmentSubmissions = AssignmentSubmission::where('student_id', $student->id)
            ->where('submitted_at', '>=', $thirtyDaysAgo)
            ->orderBy('submitted_at', 'desc')
            ->limit(5)
            ->get();

        if ($testAttempts->isEmpty() && $assignmentSubmissions->isEmpty()) {
            return 0.6; // High risk if no recent academic activity
        }

        $performanceScores = [];

        // Analyze test performance
        foreach ($testAttempts as $attempt) {
            if ($attempt->total_marks > 0) {
                $percentage = ($attempt->obtained_marks / $attempt->total_marks) * 100;
                $performanceScores[] = $percentage;
            }
        }

        // Analyze assignment performance
        foreach ($assignmentSubmissions as $submission) {
            if ($submission->total_marks > 0 && $submission->obtained_marks !== null) {
                $percentage = ($submission->obtained_marks / $submission->total_marks) * 100;
                $performanceScores[] = $percentage;
            }
        }

        if (empty($performanceScores)) {
            return 0.5; // Neutral risk if no graded work
        }

        $averagePerformance = array_sum($performanceScores) / count($performanceScores);

        // Check for declining trend
        $declineRisk = $this->calculatePerformanceDecline($performanceScores);

        // Calculate risk based on average performance and trend
        $performanceRisk = 0;
        
        if ($averagePerformance >= 80) {
            $performanceRisk = 0.1;
        } elseif ($averagePerformance >= 70) {
            $performanceRisk = 0.3;
        } elseif ($averagePerformance >= 60) {
            $performanceRisk = 0.5;
        } elseif ($averagePerformance >= 50) {
            $performanceRisk = 0.7;
        } else {
            $performanceRisk = 0.9;
        }

        // Increase risk if declining trend
        return min(1.0, $performanceRisk + $declineRisk);
    }

    /**
     * Calculate performance decline risk
     */
    protected function calculatePerformanceDecline(array $scores): float
    {
        if (count($scores) < 3) {
            return 0; // Need at least 3 scores to detect trend
        }

        // Check if last 2 scores are lower than previous ones
        $recentScores = array_slice($scores, 0, 2);
        $olderScores = array_slice($scores, 2);

        $recentAverage = array_sum($recentScores) / count($recentScores);
        $olderAverage = array_sum($olderScores) / count($olderScores);

        $decline = $olderAverage - $recentAverage;

        if ($decline > 20) {
            return 0.3; // Significant decline
        } elseif ($decline > 10) {
            return 0.2; // Moderate decline
        } elseif ($decline > 5) {
            return 0.1; // Slight decline
        }

        return 0; // No decline or improvement
    }

    /**
     * Calculate payment-based risk
     */
    protected function calculatePaymentRisk(Student $student): float
    {
        // Get fee records for the student
        $totalFees = Fee::where('student_id', $student->id)->count();
        
        if ($totalFees === 0) {
            return 0.1; // Low risk if no fees assigned yet
        }

        $overdueFees = Fee::where('student_id', $student->id)
            ->where('due_date', '<', now())
            ->where('status', 'pending')
            ->count();

        $paidFees = Fee::where('student_id', $student->id)
            ->where('status', 'paid')
            ->count();

        // Calculate overdue ratio
        $overdueRatio = $overdueFees / $totalFees;
        
        // Calculate payment history ratio
        $paymentRatio = $paidFees / $totalFees;

        // Calculate days overdue for the most overdue fee
        $mostOverdueFee = Fee::where('student_id', $student->id)
            ->where('due_date', '<', now())
            ->where('status', 'pending')
            ->orderBy('due_date', 'asc')
            ->first();

        $daysOverdue = $mostOverdueFee ? 
            now()->diffInDays($mostOverdueFee->due_date) : 0;

        // Calculate risk based on multiple factors
        $risk = 0;

        // Overdue ratio impact
        if ($overdueRatio >= 0.5) {
            $risk += 0.4;
        } elseif ($overdueRatio >= 0.3) {
            $risk += 0.3;
        } elseif ($overdueRatio >= 0.1) {
            $risk += 0.2;
        }

        // Payment history impact
        if ($paymentRatio < 0.5) {
            $risk += 0.3;
        } elseif ($paymentRatio < 0.7) {
            $risk += 0.2;
        }

        // Days overdue impact
        if ($daysOverdue > 30) {
            $risk += 0.3;
        } elseif ($daysOverdue > 15) {
            $risk += 0.2;
        } elseif ($daysOverdue > 7) {
            $risk += 0.1;
        }

        return min(1.0, $risk);
    }

    /**
     * Calculate overall risk with weighted factors
     */
    protected function calculateOverallRisk(array $risks): float
    {
        $weights = [
            'attendance' => 0.4,    // 40% weight
            'performance' => 0.35,  // 35% weight
            'payment' => 0.25,      // 25% weight
        ];

        $overallRisk = 0;
        
        foreach ($risks as $type => $risk) {
            $overallRisk += $risk * $weights[$type];
        }

        return min(1.0, max(0.0, $overallRisk));
    }

    /**
     * Identify specific risk factors
     */
    protected function identifyRiskFactors(Student $student, array $risks): array
    {
        $factors = [];

        // Attendance factors
        if ($risks['attendance_risk'] >= 0.7) {
            $factors[] = 'Poor attendance pattern';
        } elseif ($risks['attendance_risk'] >= 0.5) {
            $factors[] = 'Irregular attendance';
        }

        // Performance factors
        if ($risks['performance_risk'] >= 0.7) {
            $factors[] = 'Declining academic performance';
        } elseif ($risks['performance_risk'] >= 0.5) {
            $factors[] = 'Below average performance';
        }

        // Payment factors
        if ($risks['payment_risk'] >= 0.7) {
            $factors[] = 'Multiple overdue payments';
        } elseif ($risks['payment_risk'] >= 0.5) {
            $factors[] = 'Payment delays';
        }

        // Additional contextual factors
        $recentAbsences = Attendance::where('student_id', $student->id)
            ->where('date', '>=', now()->subDays(7))
            ->where('status', 'absent')
            ->count();

        if ($recentAbsences >= 3) {
            $factors[] = 'Recent consecutive absences';
        }

        $overdueAmount = Fee::where('student_id', $student->id)
            ->where('due_date', '<', now())
            ->where('status', 'pending')
            ->sum('amount');

        if ($overdueAmount > 10000) {
            $factors[] = 'High overdue amount (₹' . number_format($overdueAmount) . ')';
        }

        return $factors;
    }

    /**
     * Calculate risk scores for all students in a batch
     */
    public function calculateBatchRisk(int $batchId): array
    {
        $students = Student::where('batch_id', $batchId)->get();
        $riskScores = [];

        foreach ($students as $student) {
            $riskScores[] = $this->calculateStudentRisk($student);
        }

        return $riskScores;
    }

    /**
     * Get high-risk students for a branch
     */
    public function getHighRiskStudents(int $branchId, float $threshold = 0.7): array
    {
        return StudentRiskScore::whereHas('student', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })
            ->where('overall_risk', '>=', $threshold)
            ->with('student')
            ->orderBy('overall_risk', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Update risk scores for all students (batch job)
     */
    public function updateAllRiskScores(): void
    {
        $students = Student::all();
        $processed = 0;
        $errors = 0;

        foreach ($students as $student) {
            try {
                $this->calculateStudentRisk($student);
                $processed++;
            } catch (\Exception $e) {
                $errors++;
                Log::error('Failed to calculate risk for student', [
                    'student_id' => $student->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Risk score batch update completed', [
            'processed' => $processed,
            'errors' => $errors,
            'total' => $students->count(),
        ]);
    }
}