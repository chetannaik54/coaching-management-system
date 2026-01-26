<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AutomationRule;
use App\Models\AutomationLog;
use App\Models\DailySummary;
use App\Models\StudentRiskScore;
use App\Services\AutomationEngine;
use App\Services\DailySummaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AutomationController extends Controller
{
    protected AutomationEngine $automationEngine;
    protected DailySummaryService $summaryService;

    public function __construct(
        AutomationEngine $automationEngine,
        DailySummaryService $summaryService
    ) {
        $this->automationEngine = $automationEngine;
        $this->summaryService = $summaryService;
    }

    /**
     * Display automation dashboard
     */
    public function index()
    {
        $branchId = Auth::user()->branch_id;

        $stats = [
            'active_rules' => AutomationRule::active()->byBranch($branchId)->count(),
            'total_executions' => AutomationLog::whereHas('rule', function ($query) use ($branchId) {
                $query->byBranch($branchId);
            })->where('created_at', '>=', now()->subDays(30))->count(),
            'success_rate' => $this->calculateSuccessRate($branchId),
            'high_risk_students' => StudentRiskScore::whereHas('student', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })->highRisk()->count(),
        ];

        $recentSummaries = DailySummary::where('branch_id', $branchId)
            ->recent(7)
            ->orderBy('summary_date', 'desc')
            ->get();

        $recentExecutions = AutomationLog::whereHas('rule', function ($query) use ($branchId) {
                $query->byBranch($branchId);
            })
            ->with('rule')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('owner.automation.index', compact(
            'stats',
            'recentSummaries',
            'recentExecutions'
        ));
    }

    /**
     * Display automation rules
     */
    public function rules()
    {
        $branchId = Auth::user()->branch_id;

        $rules = AutomationRule::byBranch($branchId)
            ->with('logs')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('owner.automation.rules', compact('rules'));
    }

    /**
     * Display daily summaries
     */
    public function summaries()
    {
        $branchId = Auth::user()->branch_id;

        $summaries = DailySummary::where('branch_id', $branchId)
            ->orderBy('summary_date', 'desc')
            ->paginate(30);

        return view('owner.automation.summaries', compact('summaries'));
    }

    /**
     * Generate manual daily summary
     */
    public function generateSummary(Request $request)
    {
        $branchId = Auth::user()->branch_id;
        $branch = Auth::user()->branch;
        
        $date = $request->date ? \Carbon\Carbon::parse($request->date) : now();

        try {
            $summary = $this->summaryService->generateBranchSummary($branch, $date);
            
            return response()->json([
                'success' => true,
                'message' => 'Daily summary generated successfully',
                'summary' => $summary,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate summary: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Toggle automation rule status
     */
    public function toggleRule(AutomationRule $rule)
    {
        $this->authorize('update', $rule);

        $rule->update(['is_active' => !$rule->is_active]);

        return response()->json([
            'success' => true,
            'message' => 'Automation rule ' . ($rule->is_active ? 'activated' : 'deactivated'),
            'is_active' => $rule->is_active,
        ]);
    }

    /**
     * Get automation statistics
     */
    public function statistics()
    {
        $branchId = Auth::user()->branch_id;
        
        $stats = $this->automationEngine->getStatistics(30);
        
        // Add branch-specific stats
        $branchStats = [
            'daily_summaries_count' => DailySummary::where('branch_id', $branchId)
                ->where('created_at', '>=', now()->subDays(30))
                ->count(),
            'high_risk_students' => StudentRiskScore::whereHas('student', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })->highRisk()->count(),
            'avg_health_score' => DailySummary::where('branch_id', $branchId)
                ->where('created_at', '>=', now()->subDays(7))
                ->avg('health_score'),
        ];

        return response()->json(array_merge($stats, $branchStats));
    }

    /**
     * Calculate success rate for branch automations
     */
    protected function calculateSuccessRate(int $branchId): float
    {
        $total = AutomationLog::whereHas('rule', function ($query) use ($branchId) {
            $query->byBranch($branchId);
        })->where('created_at', '>=', now()->subDays(30))->count();

        if ($total === 0) {
            return 100.0;
        }

        $successful = AutomationLog::whereHas('rule', function ($query) use ($branchId) {
            $query->byBranch($branchId);
        })->where('created_at', '>=', now()->subDays(30))
        ->where('status', 'completed')
        ->count();

        return round(($successful / $total) * 100, 1);
    }
}