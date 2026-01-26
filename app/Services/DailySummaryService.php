<?php

namespace App\Services;

use App\Models\DailySummary;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\Fee;
use App\Models\FeeRecord;
use App\Models\CounsellorTask;
use App\Models\StudentRiskScore;
use App\Models\Branch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DailySummaryService
{
    protected WhatsAppService $whatsAppService;
    protected RiskCalculationService $riskCalculationService;

    public function __construct(
        WhatsAppService $whatsAppService,
        RiskCalculationService $riskCalculationService
    ) {
        $this->whatsAppService = $whatsAppService;
        $this->riskCalculationService = $riskCalculationService;
    }

    /**
     * Generate daily summary for all branches
     */
    public function generateDailySummaries(?Carbon $date = null): void
    {
        $date = $date ?? now();
        
        $branches = Branch::all();

        foreach ($branches as $branch) {
            try {
                $this->generateBranchSummary($branch, $date);
            } catch (\Exception $e) {
                Log::error('Failed to generate daily summary for branch', [
                    'branch_id' => $branch->id,
                    'date' => $date->toDateString(),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Generate daily summary for a specific branch
     */
    public function generateBranchSummary(Branch $branch, ?Carbon $date = null): DailySummary
    {
        $date = $date ?? now();
        
        // Check if summary already exists for this date
        $existingSummary = DailySummary::where('branch_id', $branch->id)
            ->forDate($date->toDateString())
            ->first();

        if ($existingSummary) {
            Log::info('Daily summary already exists, updating', [
                'branch_id' => $branch->id,
                'date' => $date->toDateString(),
            ]);
        }

        $summaryData = $this->calculateSummaryData($branch, $date);
        
        $summary = DailySummary::updateOrCreate(
            [
                'branch_id' => $branch->id,
                'summary_date' => $date->toDateString(),
            ],
            $summaryData
        );

        // Send WhatsApp summary to owner
        $this->sendOwnerSummary($branch, $summary);

        Log::info('Daily summary generated successfully', [
            'branch_id' => $branch->id,
            'date' => $date->toDateString(),
            'health_score' => $summary->health_score,
        ]);

        return $summary;
    }

    /**
     * Calculate all summary metrics for a branch
     */
    protected function calculateSummaryData(Branch $branch, Carbon $date): array
    {
        // Get all students for this branch
        $students = Student::where('branch_id', $branch->id)->get();
        $studentIds = $students->pluck('id')->toArray();

        // Calculate attendance percentage
        $attendancePercentage = $this->calculateAttendancePercentage($studentIds, $date);

        // Calculate fee metrics
        $feeMetrics = $this->calculateFeeMetrics($studentIds, $date);

        // Calculate students at risk
        $studentsAtRisk = $this->calculateStudentsAtRisk($studentIds);

        // Calculate pending tasks
        $pendingTasks = $this->calculatePendingTasks($studentIds);

        // Calculate health score
        $healthScore = $this->calculateHealthScore([
            'attendance' => $attendancePercentage,
            'fee_collection' => $feeMetrics['collection_rate'],
            'overdue_ratio' => $feeMetrics['overdue_ratio'],
            'risk_ratio' => $studentsAtRisk / max($students->count(), 1),
        ]);

        // Generate alerts and action items
        $keyAlerts = $this->generateKeyAlerts($attendancePercentage, $feeMetrics, $studentsAtRisk);
        $actionItems = $this->generateActionItems($attendancePercentage, $feeMetrics, $studentsAtRisk, $pendingTasks);

        return [
            'attendance_percentage' => round($attendancePercentage, 2),
            'fees_collected_amount' => $feeMetrics['collected_amount'],
            'fees_collected_count' => $feeMetrics['collected_count'],
            'fees_overdue_count' => $feeMetrics['overdue_count'],
            'fees_overdue_amount' => $feeMetrics['overdue_amount'],
            'students_at_risk_count' => $studentsAtRisk,
            'pending_tasks_count' => $pendingTasks,
            'health_score' => round($healthScore, 2),
            'key_alerts' => $keyAlerts,
            'action_items' => $actionItems,
            'summary_data' => [
                'total_students' => $students->count(),
                'fee_collection_rate' => $feeMetrics['collection_rate'],
                'overdue_ratio' => $feeMetrics['overdue_ratio'],
                'generated_at' => now()->toISOString(),
            ],
        ];
    }

    /**
     * Calculate attendance percentage for the day
     */
    protected function calculateAttendancePercentage(array $studentIds, Carbon $date): float
    {
        if (empty($studentIds)) {
            return 0;
        }

        $totalStudents = count($studentIds);
        
        $presentCount = Attendance::whereIn('student_id', $studentIds)
            ->whereDate('date', $date)
            ->where('status', 'present')
            ->count();

        return ($presentCount / $totalStudents) * 100;
    }

    /**
     * Calculate fee-related metrics
     */
    protected function calculateFeeMetrics(array $studentIds, Carbon $date): array
    {
        if (empty($studentIds)) {
            return [
                'collected_amount' => 0,
                'collected_count' => 0,
                'overdue_count' => 0,
                'overdue_amount' => 0,
                'collection_rate' => 0,
                'overdue_ratio' => 0,
            ];
        }

        // Fees collected today
        $collectedToday = FeeRecord::whereIn('student_id', $studentIds)
            ->whereDate('paid_at', $date)
            ->where('status', 'paid');

        $collectedAmount = $collectedToday->sum('amount');
        $collectedCount = $collectedToday->count();

        // Overdue fees
        $overdueFees = Fee::whereIn('student_id', $studentIds)
            ->where('due_date', '<', $date)
            ->where('status', 'pending');

        $overdueCount = $overdueFees->count();
        $overdueAmount = $overdueFees->sum('amount');

        // Total fees for calculation
        $totalFees = Fee::whereIn('student_id', $studentIds)->count();
        $paidFees = Fee::whereIn('student_id', $studentIds)->where('status', 'paid')->count();

        $collectionRate = $totalFees > 0 ? ($paidFees / $totalFees) * 100 : 0;
        $overdueRatio = $totalFees > 0 ? ($overdueCount / $totalFees) * 100 : 0;

        return [
            'collected_amount' => $collectedAmount,
            'collected_count' => $collectedCount,
            'overdue_count' => $overdueCount,
            'overdue_amount' => $overdueAmount,
            'collection_rate' => round($collectionRate, 2),
            'overdue_ratio' => round($overdueRatio, 2),
        ];
    }

    /**
     * Calculate number of students at risk
     */
    protected function calculateStudentsAtRisk(array $studentIds): int
    {
        if (empty($studentIds)) {
            return 0;
        }

        return StudentRiskScore::whereIn('student_id', $studentIds)
            ->where('overall_risk', '>=', 0.6) // High risk threshold
            ->count();
    }

    /**
     * Calculate pending tasks count
     */
    protected function calculatePendingTasks(array $studentIds): int
    {
        if (empty($studentIds)) {
            return 0;
        }

        return CounsellorTask::whereIn('student_id', $studentIds)
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();
    }

    /**
     * Calculate overall health score
     */
    protected function calculateHealthScore(array $metrics): float
    {
        // Weighted health score calculation
        $weights = [
            'attendance' => 0.3,      // 30% weight
            'fee_collection' => 0.4,  // 40% weight
            'overdue_ratio' => 0.2,   // 20% weight (inverse)
            'risk_ratio' => 0.1,      // 10% weight (inverse)
        ];

        $score = 0;
        
        // Attendance score (0-100 -> 0-1)
        $score += ($metrics['attendance'] / 100) * $weights['attendance'];
        
        // Fee collection score (0-100 -> 0-1)
        $score += ($metrics['fee_collection'] / 100) * $weights['fee_collection'];
        
        // Overdue ratio score (inverse - lower is better)
        $overdueScore = max(0, 1 - ($metrics['overdue_ratio'] / 100));
        $score += $overdueScore * $weights['overdue_ratio'];
        
        // Risk ratio score (inverse - lower is better)
        $riskScore = max(0, 1 - $metrics['risk_ratio']);
        $score += $riskScore * $weights['risk_ratio'];

        return min(1, max(0, $score)); // Ensure score is between 0 and 1
    }

    /**
     * Generate key alerts based on metrics
     */
    protected function generateKeyAlerts(float $attendance, array $feeMetrics, int $studentsAtRisk): array
    {
        $alerts = [];

        if ($attendance < 70) {
            $alerts[] = "🚨 Low attendance: " . round($attendance) . "% (Critical)";
        } elseif ($attendance < 80) {
            $alerts[] = "⚠️ Attendance below target: " . round($attendance) . "%";
        }

        if ($feeMetrics['overdue_count'] > 15) {
            $alerts[] = "💰 High overdue fees: {$feeMetrics['overdue_count']} students (₹" . number_format($feeMetrics['overdue_amount']) . ")";
        } elseif ($feeMetrics['overdue_count'] > 10) {
            $alerts[] = "💳 Overdue fees need attention: {$feeMetrics['overdue_count']} students";
        }

        if ($studentsAtRisk > 10) {
            $alerts[] = "🎯 High-risk students: {$studentsAtRisk} need immediate intervention";
        } elseif ($studentsAtRisk > 5) {
            $alerts[] = "📊 Students at risk: {$studentsAtRisk} require monitoring";
        }

        if ($feeMetrics['collection_rate'] < 60) {
            $alerts[] = "📉 Fee collection rate critical: " . round($feeMetrics['collection_rate']) . "%";
        }

        return $alerts;
    }

    /**
     * Generate action items based on metrics
     */
    protected function generateActionItems(float $attendance, array $feeMetrics, int $studentsAtRisk, int $pendingTasks): array
    {
        $items = [];

        if ($attendance < 75) {
            $items[] = "Review attendance patterns and contact absent students";
        }

        if ($feeMetrics['overdue_count'] > 10) {
            $items[] = "Follow up on {$feeMetrics['overdue_count']} overdue payments";
        }

        if ($studentsAtRisk > 5) {
            $items[] = "Schedule counselling sessions for {$studentsAtRisk} at-risk students";
        }

        if ($pendingTasks > 20) {
            $items[] = "Review and prioritize {$pendingTasks} pending tasks";
        }

        if ($feeMetrics['collection_rate'] < 70) {
            $items[] = "Implement fee collection improvement strategy";
        }

        if (empty($items)) {
            $items[] = "Continue monitoring - institute performance is stable";
        }

        return $items;
    }

    /**
     * Send WhatsApp summary to branch owner
     */
    protected function sendOwnerSummary(Branch $branch, DailySummary $summary): void
    {
        // Get owner phone number (assuming it's stored in branch or user model)
        $ownerPhone = $branch->owner_phone ?? $branch->contact_phone;

        if (!$ownerPhone) {
            Log::warning('No owner phone number found for branch', [
                'branch_id' => $branch->id,
            ]);
            return;
        }

        $summaryText = $summary->getWhatsAppSummary();
        
        try {
            $this->whatsAppService->sendText($ownerPhone, $summaryText);
            
            Log::info('Daily summary sent to owner via WhatsApp', [
                'branch_id' => $branch->id,
                'owner_phone' => $ownerPhone,
                'health_score' => $summary->health_score,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send daily summary via WhatsApp', [
                'branch_id' => $branch->id,
                'owner_phone' => $ownerPhone,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get summary comparison with previous periods
     */
    public function getSummaryComparison(Branch $branch, Carbon $date): array
    {
        $currentSummary = DailySummary::where('branch_id', $branch->id)
            ->forDate($date->toDateString())
            ->first();

        if (!$currentSummary) {
            return [];
        }

        $previousDay = DailySummary::where('branch_id', $branch->id)
            ->forDate($date->subDay()->toDateString())
            ->first();

        $previousWeek = DailySummary::where('branch_id', $branch->id)
            ->forDate($date->subWeek()->toDateString())
            ->first();

        return [
            'current' => $currentSummary,
            'vs_yesterday' => $previousDay ? $currentSummary->getComparison() : null,
            'vs_last_week' => $previousWeek ? [
                'attendance_change' => $currentSummary->attendance_percentage - $previousWeek->attendance_percentage,
                'health_score_change' => $currentSummary->health_score - $previousWeek->health_score,
                'overdue_change' => $currentSummary->fees_overdue_count - $previousWeek->fees_overdue_count,
            ] : null,
        ];
    }

    /**
     * Schedule daily summary generation
     */
    public function scheduleDailySummary(): void
    {
        // This would be called by a scheduled job at 8 PM daily
        $this->generateDailySummaries();
    }
}