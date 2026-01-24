<?php

namespace App\Http\Controllers;

use App\Services\LeadAnalyticsService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class LeadAnalyticsController extends Controller
{
    protected LeadAnalyticsService $analyticsService;

    public function __construct(LeadAnalyticsService $analyticsService)
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->analyticsService = $analyticsService;
    }

    /**
     * Display lead analytics dashboard
     */
    public function index(Request $request)
    {
        $this->authorize('leads.view');

        $filters = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $branchId = auth()->user()->branch_id;
        $analytics = $this->analyticsService->getLeadAnalytics($branchId, $filters);

        return view('leads.analytics.index', compact('analytics', 'filters'));
    }

    /**
     * Get analytics data as JSON (for AJAX requests)
     */
    public function data(Request $request)
    {
        $this->authorize('leads.view');

        $filters = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'metric' => 'nullable|in:overview,funnel,sources,trends,follow_up,performance',
        ]);

        $branchId = auth()->user()->branch_id;
        $analytics = $this->analyticsService->getLeadAnalytics($branchId, $filters);

        if (isset($filters['metric'])) {
            return response()->json($analytics[$filters['metric']] ?? []);
        }

        return response()->json($analytics);
    }

    /**
     * Display conversion tracking report
     */
    public function conversionTracking(Request $request)
    {
        $this->authorize('leads.view');

        $filters = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $branchId = auth()->user()->branch_id;
        
        $startDate = isset($filters['start_date']) ? Carbon::parse($filters['start_date']) : Carbon::now()->subDays(30);
        $endDate = isset($filters['end_date']) ? Carbon::parse($filters['end_date']) : Carbon::now();

        $data = [
            'overview' => $this->analyticsService->getLeadOverview($branchId, $startDate, $endDate),
            'funnel' => $this->analyticsService->getConversionFunnel($branchId, $startDate, $endDate),
            'trends' => $this->analyticsService->getConversionTrends($branchId, $startDate, $endDate),
            'assignment_analysis' => $this->analyticsService->getAssignmentAnalysis($branchId),
        ];

        return view('leads.analytics.conversion-tracking', compact('data', 'filters'));
    }

    /**
     * Display source analysis report
     */
    public function sourceAnalysis(Request $request)
    {
        $this->authorize('leads.view');

        $filters = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $branchId = auth()->user()->branch_id;
        
        $startDate = isset($filters['start_date']) ? Carbon::parse($filters['start_date']) : Carbon::now()->subDays(30);
        $endDate = isset($filters['end_date']) ? Carbon::parse($filters['end_date']) : Carbon::now();

        $data = [
            'source_analysis' => $this->analyticsService->getSourceAnalysis($branchId, $startDate, $endDate),
            'performance_metrics' => $this->analyticsService->getPerformanceMetrics($branchId, $startDate, $endDate),
        ];

        return view('leads.analytics.source-analysis', compact('data', 'filters'));
    }

    /**
     * Display pipeline forecast
     */
    public function pipelineForecast()
    {
        $this->authorize('leads.view');

        $branchId = auth()->user()->branch_id;
        
        $data = [
            'forecast' => $this->analyticsService->getPipelineForecast($branchId),
            'follow_up_analysis' => $this->analyticsService->getFollowUpAnalysis($branchId),
        ];

        return view('leads.analytics.pipeline-forecast', compact('data'));
    }

    /**
     * Export analytics data
     */
    public function export(Request $request)
    {
        $this->authorize('leads.view');

        $filters = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'format' => 'nullable|in:json,csv',
        ]);

        $branchId = auth()->user()->branch_id;
        $format = $filters['format'] ?? 'json';
        
        $data = $this->analyticsService->exportAnalytics($branchId, $filters);

        if ($format === 'csv') {
            return $this->exportToCsv($data);
        }

        return response()->json($data);
    }

    /**
     * Export data to CSV format
     */
    private function exportToCsv(array $data)
    {
        $filename = 'lead_analytics_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            
            // Write overview data
            fputcsv($file, ['Lead Analytics Overview']);
            fputcsv($file, ['Metric', 'Value']);
            
            foreach ($data['analytics_data']['overview'] as $key => $value) {
                fputcsv($file, [ucwords(str_replace('_', ' ', $key)), $value]);
            }
            
            fputcsv($file, []); // Empty row
            
            // Write source analysis
            fputcsv($file, ['Source Analysis']);
            fputcsv($file, ['Source', 'Total Leads', 'Converted', 'Lost', 'Active', 'Conversion Rate %']);
            
            foreach ($data['analytics_data']['source_analysis'] as $source => $metrics) {
                fputcsv($file, [
                    ucwords(str_replace(['_', '-'], ' ', $source)),
                    $metrics['total'],
                    $metrics['converted'],
                    $metrics['lost'],
                    $metrics['active'],
                    $metrics['conversion_rate']
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}