<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\Branch;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LeadAnalyticsService
{
    /**
     * Get comprehensive lead analytics for a branch
     */
    public function getLeadAnalytics(int $branchId, array $filters = []): array
    {
        $startDate = isset($filters['start_date']) ? Carbon::parse($filters['start_date']) : Carbon::now()->subDays(30);
        $endDate = isset($filters['end_date']) ? Carbon::parse($filters['end_date']) : Carbon::now();

        return [
            'overview' => $this->getLeadOverview($branchId, $startDate, $endDate),
            'conversion_funnel' => $this->getConversionFunnel($branchId, $startDate, $endDate),
            'source_analysis' => $this->getSourceAnalysis($branchId, $startDate, $endDate),
            'conversion_trends' => $this->getConversionTrends($branchId, $startDate, $endDate),
            'follow_up_analysis' => $this->getFollowUpAnalysis($branchId),
            'performance_metrics' => $this->getPerformanceMetrics($branchId, $startDate, $endDate),
        ];
    }

    /**
     * Get lead overview statistics
     */
    public function getLeadOverview(int $branchId, Carbon $startDate, Carbon $endDate): array
    {
        $baseQuery = Lead::where('branch_id', $branchId)
            ->whereBetween('created_at', [$startDate, $endDate]);

        $totalLeads = $baseQuery->count();
        $convertedLeads = $baseQuery->where('status', 'converted')->count();
        $lostLeads = $baseQuery->where('status', 'lost')->count();
        $activeLeads = $baseQuery->whereIn('status', ['new', 'contacted', 'interested'])->count();

        return [
            'total_leads' => $totalLeads,
            'converted_leads' => $convertedLeads,
            'lost_leads' => $lostLeads,
            'active_leads' => $activeLeads,
            'conversion_rate' => $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 2) : 0,
            'loss_rate' => $totalLeads > 0 ? round(($lostLeads / $totalLeads) * 100, 2) : 0,
            'active_rate' => $totalLeads > 0 ? round(($activeLeads / $totalLeads) * 100, 2) : 0,
        ];
    }

    /**
     * Get conversion funnel data
     */
    public function getConversionFunnel(int $branchId, Carbon $startDate, Carbon $endDate): array
    {
        $leads = Lead::where('branch_id', $branchId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $funnel = [
            'new' => $leads->where('status', 'new')->count(),
            'contacted' => $leads->where('status', 'contacted')->count(),
            'interested' => $leads->where('status', 'interested')->count(),
            'converted' => $leads->where('status', 'converted')->count(),
            'lost' => $leads->where('status', 'lost')->count(),
        ];

        $total = $leads->count();
        $funnelWithPercentages = [];

        foreach ($funnel as $stage => $count) {
            $funnelWithPercentages[$stage] = [
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 2) : 0,
            ];
        }

        return $funnelWithPercentages;
    }

    /**
     * Get source analysis
     */
    public function getSourceAnalysis(int $branchId, Carbon $startDate, Carbon $endDate): array
    {
        $sourceData = Lead::where('branch_id', $branchId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select('source', 'status', DB::raw('COUNT(*) as count'))
            ->groupBy('source', 'status')
            ->get();

        $sources = [];
        foreach ($sourceData as $data) {
            if (!isset($sources[$data->source])) {
                $sources[$data->source] = [
                    'total' => 0,
                    'converted' => 0,
                    'lost' => 0,
                    'active' => 0,
                    'conversion_rate' => 0,
                ];
            }

            $sources[$data->source]['total'] += $data->count;

            if ($data->status === 'converted') {
                $sources[$data->source]['converted'] += $data->count;
            } elseif ($data->status === 'lost') {
                $sources[$data->source]['lost'] += $data->count;
            } elseif (in_array($data->status, ['new', 'contacted', 'interested'])) {
                $sources[$data->source]['active'] += $data->count;
            }
        }

        // Calculate conversion rates
        foreach ($sources as $source => &$data) {
            $data['conversion_rate'] = $data['total'] > 0 
                ? round(($data['converted'] / $data['total']) * 100, 2) 
                : 0;
        }

        // Sort by total leads descending
        uasort($sources, function ($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        return $sources;
    }

    /**
     * Get conversion trends over time
     */
    public function getConversionTrends(int $branchId, Carbon $startDate, Carbon $endDate): array
    {
        $interval = $startDate->diffInDays($endDate) > 30 ? 'week' : 'day';
        $format = $interval === 'week' ? '%Y-%u' : '%Y-%m-%d';
        $phpFormat = $interval === 'week' ? 'Y-W' : 'Y-m-d';

        $trends = Lead::where('branch_id', $branchId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw("DATE_FORMAT(created_at, '{$format}') as period"),
                'status',
                DB::raw('COUNT(*) as count')
            )
            ->groupBy('period', 'status')
            ->orderBy('period')
            ->get();

        $trendData = [];
        foreach ($trends as $trend) {
            $period = $interval === 'week' 
                ? Carbon::createFromFormat('Y-W', $trend->period)->format('M d, Y')
                : Carbon::createFromFormat('Y-m-d', $trend->period)->format('M d, Y');

            if (!isset($trendData[$period])) {
                $trendData[$period] = [
                    'total' => 0,
                    'converted' => 0,
                    'lost' => 0,
                    'active' => 0,
                ];
            }

            $trendData[$period]['total'] += $trend->count;

            if ($trend->status === 'converted') {
                $trendData[$period]['converted'] += $trend->count;
            } elseif ($trend->status === 'lost') {
                $trendData[$period]['lost'] += $trend->count;
            } elseif (in_array($trend->status, ['new', 'contacted', 'interested'])) {
                $trendData[$period]['active'] += $trend->count;
            }
        }

        return $trendData;
    }

    /**
     * Get follow-up analysis
     */
    public function getFollowUpAnalysis(int $branchId): array
    {
        $now = Carbon::now();

        return [
            'overdue_follow_ups' => Lead::where('branch_id', $branchId)
                ->whereNotNull('next_follow_up_at')
                ->where('next_follow_up_at', '<', $now)
                ->whereIn('status', ['new', 'contacted', 'interested'])
                ->count(),
            'due_today' => Lead::where('branch_id', $branchId)
                ->whereDate('next_follow_up_at', $now->toDateString())
                ->whereIn('status', ['new', 'contacted', 'interested'])
                ->count(),
            'due_this_week' => Lead::where('branch_id', $branchId)
                ->whereBetween('next_follow_up_at', [$now, $now->copy()->addWeek()])
                ->whereIn('status', ['new', 'contacted', 'interested'])
                ->count(),
            'no_follow_up_scheduled' => Lead::where('branch_id', $branchId)
                ->whereNull('next_follow_up_at')
                ->whereIn('status', ['new', 'contacted', 'interested'])
                ->count(),
        ];
    }

    /**
     * Get performance metrics
     */
    public function getPerformanceMetrics(int $branchId, Carbon $startDate, Carbon $endDate): array
    {
        $leads = Lead::where('branch_id', $branchId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $convertedLeads = $leads->where('status', 'converted');
        
        // Average time to conversion
        $avgConversionTime = $convertedLeads->avg(function ($lead) {
            return $lead->created_at->diffInDays($lead->converted_at);
        });

        // Average time to first contact
        $avgFirstContactTime = $leads->filter(function ($lead) {
            return $lead->last_contacted_at;
        })->avg(function ($lead) {
            return $lead->created_at->diffInHours($lead->last_contacted_at);
        });

        // Lead quality score (based on conversion rate by source)
        $sourceConversionRates = $this->getSourceAnalysis($branchId, $startDate, $endDate);
        $qualityScore = collect($sourceConversionRates)->avg('conversion_rate');

        return [
            'avg_conversion_time_days' => $avgConversionTime ? round($avgConversionTime, 1) : 0,
            'avg_first_contact_time_hours' => $avgFirstContactTime ? round($avgFirstContactTime, 1) : 0,
            'lead_quality_score' => round($qualityScore, 1),
            'total_leads_processed' => $leads->count(),
            'leads_per_day' => $startDate->diffInDays($endDate) > 0 
                ? round($leads->count() / $startDate->diffInDays($endDate), 1) 
                : $leads->count(),
        ];
    }

    /**
     * Get lead assignment analysis
     */
    public function getAssignmentAnalysis(int $branchId): array
    {
        $assignmentData = Lead::where('branch_id', $branchId)
            ->with('assignedTo')
            ->get()
            ->groupBy('assigned_to');

        $analysis = [];
        foreach ($assignmentData as $userId => $leads) {
            $userName = $userId ? $leads->first()->assignedTo->name : 'Unassigned';
            $converted = $leads->where('status', 'converted')->count();
            $total = $leads->count();

            $analysis[$userName] = [
                'total_leads' => $total,
                'converted_leads' => $converted,
                'conversion_rate' => $total > 0 ? round(($converted / $total) * 100, 2) : 0,
                'active_leads' => $leads->whereIn('status', ['new', 'contacted', 'interested'])->count(),
                'lost_leads' => $leads->where('status', 'lost')->count(),
            ];
        }

        // Sort by conversion rate descending
        uasort($analysis, function ($a, $b) {
            return $b['conversion_rate'] <=> $a['conversion_rate'];
        });

        return $analysis;
    }

    /**
     * Get lead pipeline forecast
     */
    public function getPipelineForecast(int $branchId): array
    {
        $activeLeads = Lead::where('branch_id', $branchId)
            ->whereIn('status', ['new', 'contacted', 'interested'])
            ->get();

        // Simple forecast based on historical conversion rates
        $historicalConversionRate = $this->getLeadOverview($branchId, Carbon::now()->subDays(90), Carbon::now())['conversion_rate'] / 100;

        $forecast = [];
        foreach (['new', 'contacted', 'interested'] as $status) {
            $leadsInStatus = $activeLeads->where('status', $status)->count();
            $statusConversionRate = $this->getStatusConversionRate($branchId, $status);
            
            $forecast[$status] = [
                'current_count' => $leadsInStatus,
                'expected_conversions' => round($leadsInStatus * $statusConversionRate),
                'conversion_probability' => round($statusConversionRate * 100, 1),
            ];
        }

        return [
            'by_status' => $forecast,
            'total_expected_conversions' => array_sum(array_column($forecast, 'expected_conversions')),
            'pipeline_value' => $this->calculatePipelineValue($branchId, $activeLeads),
        ];
    }

    /**
     * Get conversion rate for a specific status
     */
    private function getStatusConversionRate(int $branchId, string $status): float
    {
        $leadsInStatus = Lead::where('branch_id', $branchId)
            ->where('status', $status)
            ->where('created_at', '>=', Carbon::now()->subDays(90))
            ->count();

        $convertedFromStatus = Lead::where('branch_id', $branchId)
            ->where('status', 'converted')
            ->where('created_at', '>=', Carbon::now()->subDays(90))
            ->count();

        return $leadsInStatus > 0 ? $convertedFromStatus / $leadsInStatus : 0;
    }

    /**
     * Calculate pipeline value (estimated revenue from active leads)
     */
    private function calculatePipelineValue(int $branchId, Collection $activeLeads): float
    {
        // This is a simplified calculation - in reality, you'd want to factor in
        // average fee amounts, program types, etc.
        $avgFeeAmount = 10000; // Default average fee amount
        $conversionRate = $this->getLeadOverview($branchId, Carbon::now()->subDays(90), Carbon::now())['conversion_rate'] / 100;

        return round($activeLeads->count() * $avgFeeAmount * $conversionRate, 2);
    }

    /**
     * Export lead analytics data
     */
    public function exportAnalytics(int $branchId, array $filters = []): array
    {
        $analytics = $this->getLeadAnalytics($branchId, $filters);
        
        return [
            'export_date' => Carbon::now()->toDateTimeString(),
            'branch_id' => $branchId,
            'filters_applied' => $filters,
            'analytics_data' => $analytics,
        ];
    }
}