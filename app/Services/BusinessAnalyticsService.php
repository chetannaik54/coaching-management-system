<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BusinessAnalyticsService
{
    /**
     * Calculate dropout rate for a specific batch
     */
    public function calculateDropoutRateByBatch(int $batchId, ?Carbon $startDate = null, ?Carbon $endDate = null): float
    {
        $cacheKey = "dropout_rate_batch_{$batchId}_" . md5(serialize([$startDate, $endDate]));
        
        return Cache::remember($cacheKey, 600, function () use ($batchId, $startDate, $endDate) {
            $query = Enrollment::where('batch_id', $batchId);
            
            if ($startDate && $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            }
            
            $totalEnrollments = $query->count();
            
            if ($totalEnrollments === 0) {
                return 0.0;
            }
            
            $dropouts = $query->where('status', 'dropped')->count();
            
            return round(($dropouts / $totalEnrollments) * 100, 2);
        });
    }

    /**
     * Calculate dropout rate for a specific branch
     */
    public function calculateDropoutRateByBranch(int $branchId, ?Carbon $startDate = null, ?Carbon $endDate = null): float
    {
        $cacheKey = "dropout_rate_branch_{$branchId}_" . md5(serialize([$startDate, $endDate]));
        
        return Cache::remember($cacheKey, 600, function () use ($branchId, $startDate, $endDate) {
            $query = Enrollment::whereHas('batch', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
            
            if ($startDate && $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            }
            
            $totalEnrollments = $query->count();
            
            if ($totalEnrollments === 0) {
                return 0.0;
            }
            
            $dropouts = $query->where('status', 'dropped')->count();
            
            return round(($dropouts / $totalEnrollments) * 100, 2);
        });
    }

    /**
     * Get seat availability for a specific batch
     */
    public function getSeatAvailabilityByBatch(int $batchId): array
    {
        $batch = Batch::find($batchId);
        
        if (!$batch) {
            return [
                'enrolled' => 0,
                'total_capacity' => 0,
                'available' => 0,
                'percentage_filled' => 0,
                'display' => '0/0',
                'status' => 'unknown'
            ];
        }

        $enrolled = $batch->getCurrentEnrollmentCount();
        $totalCapacity = $batch->max_students;
        $available = max(0, $totalCapacity - $enrolled);
        $percentageFilled = $totalCapacity > 0 ? round(($enrolled / $totalCapacity) * 100, 2) : 0;
        
        // Determine status
        $status = 'available';
        if ($percentageFilled >= 100) {
            $status = 'full';
        } elseif ($percentageFilled >= 90) {
            $status = 'nearly_full';
        } elseif ($percentageFilled >= 75) {
            $status = 'filling_up';
        }

        return [
            'enrolled' => $enrolled,
            'total_capacity' => $totalCapacity,
            'available' => $available,
            'percentage_filled' => $percentageFilled,
            'display' => "{$enrolled}/{$totalCapacity}",
            'status' => $status
        ];
    }

    /**
     * Get seat availability for all batches in a branch
     */
    public function getSeatAvailabilityByBranch(int $branchId): Collection
    {
        $batches = Batch::where('branch_id', $branchId)->active()->get();
        
        return $batches->map(function ($batch) {
            $availability = $this->getSeatAvailabilityByBatch($batch->id);
            
            return [
                'batch_id' => $batch->id,
                'batch_name' => $batch->name,
                'batch_subject' => $batch->subject,
                'availability' => $availability
            ];
        });
    }

    /**
     * Get comprehensive business metrics for a branch or batch
     */
    public function getBusinessMetrics(int $branchId, ?int $batchId = null): array
    {
        $cacheKey = "business_metrics_{$branchId}_" . ($batchId ?? 'all');
        
        return Cache::remember($cacheKey, 300, function () use ($branchId, $batchId) {
            $metrics = [
                'branch_id' => $branchId,
                'batch_id' => $batchId,
                'period' => [
                    'start_date' => now()->subMonth()->toDateString(),
                    'end_date' => now()->toDateString()
                ]
            ];

            if ($batchId) {
                // Batch-specific metrics
                $metrics['batch_metrics'] = $this->getBatchMetrics($batchId);
            } else {
                // Branch-wide metrics
                $metrics['branch_metrics'] = $this->getBranchMetrics($branchId);
            }

            return $metrics;
        });
    }

    /**
     * Get detailed metrics for a specific batch
     */
    private function getBatchMetrics(int $batchId): array
    {
        $batch = Batch::find($batchId);
        
        if (!$batch) {
            return [];
        }

        $seatAvailability = $this->getSeatAvailabilityByBatch($batchId);
        $dropoutRate = $this->calculateDropoutRateByBatch($batchId);
        
        return [
            'batch_name' => $batch->name,
            'seat_availability' => $seatAvailability,
            'dropout_rate' => $dropoutRate,
            'enrollment_trend' => $this->getEnrollmentTrend($batchId),
            'attendance_average' => $this->getAverageAttendance($batchId),
            'performance_metrics' => $this->getBatchPerformanceMetrics($batchId)
        ];
    }

    /**
     * Get detailed metrics for a branch
     */
    private function getBranchMetrics(int $branchId): array
    {
        $branch = Branch::find($branchId);
        
        if (!$branch) {
            return [];
        }

        $dropoutRate = $this->calculateDropoutRateByBranch($branchId);
        $seatAvailability = $this->getSeatAvailabilityByBranch($branchId);
        
        return [
            'branch_name' => $branch->name,
            'total_batches' => $branch->batches()->active()->count(),
            'total_students' => $this->getTotalActiveStudents($branchId),
            'dropout_rate' => $dropoutRate,
            'seat_availability_summary' => $this->getSeatAvailabilitySummary($seatAvailability),
            'batch_performance' => $this->getBranchBatchPerformance($branchId),
            'revenue_metrics' => $this->getRevenueMetrics($branchId),
            'capacity_utilization' => $this->getCapacityUtilization($branchId)
        ];
    }

    /**
     * Get enrollment trend for a batch over time
     */
    private function getEnrollmentTrend(int $batchId): array
    {
        $enrollments = Enrollment::where('batch_id', $batchId)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'period_days' => 30,
            'daily_enrollments' => $enrollments->pluck('count', 'date')->toArray(),
            'total_period_enrollments' => $enrollments->sum('count'),
            'average_daily' => round($enrollments->avg('count'), 2)
        ];
    }

    /**
     * Get average attendance for a batch
     */
    private function getAverageAttendance(int $batchId): float
    {
        $batch = Batch::find($batchId);
        
        if (!$batch) {
            return 0.0;
        }

        return $batch->getAverageAttendancePercentage();
    }

    /**
     * Get performance metrics for a batch
     */
    private function getBatchPerformanceMetrics(int $batchId): array
    {
        return [
            'active_assignments' => DB::table('assignments')
                ->where('batch_id', $batchId)
                ->where('status', 'active')
                ->count(),
            'completed_assignments' => DB::table('assignments')
                ->where('batch_id', $batchId)
                ->where('status', 'completed')
                ->count(),
            'pending_doubts' => DB::table('doubts')
                ->where('batch_id', $batchId)
                ->where('status', 'pending')
                ->count(),
            'resolved_doubts' => DB::table('doubts')
                ->where('batch_id', $batchId)
                ->where('status', 'answered')
                ->count()
        ];
    }

    /**
     * Get total active students in a branch
     */
    private function getTotalActiveStudents(int $branchId): int
    {
        return Enrollment::whereHas('batch', function ($q) use ($branchId) {
            $q->where('branch_id', $branchId);
        })->where('status', 'active')->count();
    }

    /**
     * Get seat availability summary for a branch
     */
    private function getSeatAvailabilitySummary(Collection $batchAvailability): array
    {
        $totalEnrolled = $batchAvailability->sum('availability.enrolled');
        $totalCapacity = $batchAvailability->sum('availability.total_capacity');
        $totalAvailable = $batchAvailability->sum('availability.available');
        
        $overallPercentage = $totalCapacity > 0 ? 
            round(($totalEnrolled / $totalCapacity) * 100, 2) : 0;

        return [
            'total_enrolled' => $totalEnrolled,
            'total_capacity' => $totalCapacity,
            'total_available' => $totalAvailable,
            'overall_percentage' => $overallPercentage,
            'display' => "{$totalEnrolled}/{$totalCapacity}",
            'batches_by_status' => $this->groupBatchesByStatus($batchAvailability)
        ];
    }

    /**
     * Group batches by their capacity status
     */
    private function groupBatchesByStatus(Collection $batchAvailability): array
    {
        $grouped = $batchAvailability->groupBy('availability.status');
        
        return [
            'available' => $grouped->get('available', collect())->count(),
            'filling_up' => $grouped->get('filling_up', collect())->count(),
            'nearly_full' => $grouped->get('nearly_full', collect())->count(),
            'full' => $grouped->get('full', collect())->count()
        ];
    }

    /**
     * Get batch performance summary for a branch
     */
    private function getBranchBatchPerformance(int $branchId): array
    {
        $batches = Batch::where('branch_id', $branchId)->active()->get();
        
        $performanceData = $batches->map(function ($batch) {
            return [
                'batch_id' => $batch->id,
                'batch_name' => $batch->name,
                'dropout_rate' => $this->calculateDropoutRateByBatch($batch->id),
                'attendance_avg' => $this->getAverageAttendance($batch->id),
                'capacity_utilization' => $batch->getSeatAvailabilityPercentage()
            ];
        });

        return [
            'batch_count' => $batches->count(),
            'average_dropout_rate' => round($performanceData->avg('dropout_rate'), 2),
            'average_attendance' => round($performanceData->avg('attendance_avg'), 2),
            'average_capacity_utilization' => round($performanceData->avg('capacity_utilization'), 2),
            'best_performing_batch' => $performanceData->sortBy('dropout_rate')->first(),
            'worst_performing_batch' => $performanceData->sortByDesc('dropout_rate')->first()
        ];
    }

    /**
     * Get revenue metrics for a branch
     */
    private function getRevenueMetrics(int $branchId): array
    {
        $currentMonth = now()->startOfMonth();
        $lastMonth = now()->subMonth()->startOfMonth();
        
        // Calculate revenue from active enrollments
        $currentRevenue = DB::table('enrollments')
            ->join('batches', 'enrollments.batch_id', '=', 'batches.id')
            ->where('batches.branch_id', $branchId)
            ->where('enrollments.status', 'active')
            ->where('enrollments.created_at', '>=', $currentMonth)
            ->sum('batches.fee_amount');

        $lastMonthRevenue = DB::table('enrollments')
            ->join('batches', 'enrollments.batch_id', '=', 'batches.id')
            ->where('batches.branch_id', $branchId)
            ->where('enrollments.status', 'active')
            ->whereBetween('enrollments.created_at', [$lastMonth, $currentMonth])
            ->sum('batches.fee_amount');

        $growthRate = $lastMonthRevenue > 0 ? 
            round((($currentRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100, 2) : 0;

        return [
            'current_month_revenue' => $currentRevenue,
            'last_month_revenue' => $lastMonthRevenue,
            'growth_rate' => $growthRate,
            'projected_annual' => $currentRevenue * 12
        ];
    }

    /**
     * Get capacity utilization metrics for a branch
     */
    private function getCapacityUtilization(int $branchId): array
    {
        $seatAvailability = $this->getSeatAvailabilityByBranch($branchId);
        $summary = $this->getSeatAvailabilitySummary($seatAvailability);
        
        return [
            'overall_utilization' => $summary['overall_percentage'],
            'underutilized_batches' => $seatAvailability->filter(function ($batch) {
                return $batch['availability']['percentage_filled'] < 50;
            })->count(),
            'optimal_batches' => $seatAvailability->filter(function ($batch) {
                $percentage = $batch['availability']['percentage_filled'];
                return $percentage >= 50 && $percentage < 90;
            })->count(),
            'overcrowded_batches' => $seatAvailability->filter(function ($batch) {
                return $batch['availability']['percentage_filled'] >= 100;
            })->count()
        ];
    }

    /**
     * Get dropout trends over time
     */
    public function getDropoutTrends(int $branchId, int $days = 30): array
    {
        $startDate = now()->subDays($days);
        $endDate = now();
        
        $dropouts = DB::table('enrollments')
            ->join('batches', 'enrollments.batch_id', '=', 'batches.id')
            ->where('batches.branch_id', $branchId)
            ->where('enrollments.status', 'dropped')
            ->whereBetween('enrollments.updated_at', [$startDate, $endDate])
            ->selectRaw('DATE(enrollments.updated_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'period_days' => $days,
            'daily_dropouts' => $dropouts->pluck('count', 'date')->toArray(),
            'total_dropouts' => $dropouts->sum('count'),
            'average_daily' => round($dropouts->avg('count'), 2)
        ];
    }

    /**
     * Get analytics data for a specific time period
     */
    public function getAnalyticsForPeriod(int $branchId, Carbon $startDate, Carbon $endDate, ?int $batchId = null): array
    {
        $cacheKey = "analytics_period_{$branchId}_" . ($batchId ?? 'all') . "_{$startDate->format('Y-m-d')}_{$endDate->format('Y-m-d')}";
        
        return Cache::remember($cacheKey, 1800, function () use ($branchId, $startDate, $endDate, $batchId) {
            $analytics = [
                'period' => [
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'days' => $startDate->diffInDays($endDate)
                ],
                'branch_id' => $branchId,
                'batch_id' => $batchId
            ];

            if ($batchId) {
                $analytics['dropout_rate'] = $this->calculateDropoutRateByBatch($batchId, $startDate, $endDate);
                $analytics['enrollment_trend'] = $this->getEnrollmentTrendForPeriod($batchId, $startDate, $endDate);
            } else {
                $analytics['dropout_rate'] = $this->calculateDropoutRateByBranch($branchId, $startDate, $endDate);
                $analytics['enrollment_trend'] = $this->getBranchEnrollmentTrendForPeriod($branchId, $startDate, $endDate);
            }

            $analytics['comparative_analysis'] = $this->getComparativeAnalysis($branchId, $startDate, $endDate, $batchId);
            
            return $analytics;
        });
    }

    /**
     * Get enrollment trend for a specific period
     */
    private function getEnrollmentTrendForPeriod(int $batchId, Carbon $startDate, Carbon $endDate): array
    {
        $enrollments = Enrollment::where('batch_id', $batchId)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'daily_enrollments' => $enrollments->pluck('count', 'date')->toArray(),
            'total_period_enrollments' => $enrollments->sum('count'),
            'average_daily' => round($enrollments->avg('count'), 2),
            'peak_day' => $enrollments->sortByDesc('count')->first()
        ];
    }

    /**
     * Get branch enrollment trend for a specific period
     */
    private function getBranchEnrollmentTrendForPeriod(int $branchId, Carbon $startDate, Carbon $endDate): array
    {
        $enrollments = DB::table('enrollments')
            ->join('batches', 'enrollments.batch_id', '=', 'batches.id')
            ->where('batches.branch_id', $branchId)
            ->selectRaw('DATE(enrollments.created_at) as date, COUNT(*) as count')
            ->whereBetween('enrollments.created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'daily_enrollments' => $enrollments->pluck('count', 'date')->toArray(),
            'total_period_enrollments' => $enrollments->sum('count'),
            'average_daily' => round($enrollments->avg('count'), 2),
            'peak_day' => $enrollments->sortByDesc('count')->first()
        ];
    }

    /**
     * Get comparative analysis between periods
     */
    private function getComparativeAnalysis(int $branchId, Carbon $startDate, Carbon $endDate, ?int $batchId = null): array
    {
        $periodDays = $startDate->diffInDays($endDate);
        $previousStartDate = $startDate->copy()->subDays($periodDays);
        $previousEndDate = $startDate->copy()->subDay();

        $currentPeriodDropouts = $batchId 
            ? $this->calculateDropoutRateByBatch($batchId, $startDate, $endDate)
            : $this->calculateDropoutRateByBranch($branchId, $startDate, $endDate);

        $previousPeriodDropouts = $batchId 
            ? $this->calculateDropoutRateByBatch($batchId, $previousStartDate, $previousEndDate)
            : $this->calculateDropoutRateByBranch($branchId, $previousStartDate, $previousEndDate);

        $dropoutChange = $previousPeriodDropouts > 0 
            ? round((($currentPeriodDropouts - $previousPeriodDropouts) / $previousPeriodDropouts) * 100, 2)
            : 0;

        return [
            'current_period' => [
                'dropout_rate' => $currentPeriodDropouts,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString()
            ],
            'previous_period' => [
                'dropout_rate' => $previousPeriodDropouts,
                'start_date' => $previousStartDate->toDateString(),
                'end_date' => $previousEndDate->toDateString()
            ],
            'change' => [
                'dropout_rate_change' => $dropoutChange,
                'trend' => $dropoutChange > 0 ? 'increasing' : ($dropoutChange < 0 ? 'decreasing' : 'stable')
            ]
        ];
    }

    /**
     * Get monthly analytics summary
     */
    public function getMonthlyAnalytics(int $branchId, int $year, int $month, ?int $batchId = null): array
    {
        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();
        
        return $this->getAnalyticsForPeriod($branchId, $startDate, $endDate, $batchId);
    }

    /**
     * Get quarterly analytics summary
     */
    public function getQuarterlyAnalytics(int $branchId, int $year, int $quarter, ?int $batchId = null): array
    {
        $startDate = Carbon::create($year, ($quarter - 1) * 3 + 1, 1)->startOfMonth();
        $endDate = $startDate->copy()->addMonths(2)->endOfMonth();
        
        return $this->getAnalyticsForPeriod($branchId, $startDate, $endDate, $batchId);
    }

    /**
     * Get yearly analytics summary
     */
    public function getYearlyAnalytics(int $branchId, int $year, ?int $batchId = null): array
    {
        $startDate = Carbon::create($year, 1, 1)->startOfYear();
        $endDate = $startDate->copy()->endOfYear();
        
        return $this->getAnalyticsForPeriod($branchId, $startDate, $endDate, $batchId);
    }

    /**
     * Clear analytics cache for a branch or batch
     */
    public function clearAnalyticsCache(int $branchId, ?int $batchId = null): void
    {
        $patterns = [
            "dropout_rate_branch_{$branchId}_*",
            "business_metrics_{$branchId}_*"
        ];
        
        if ($batchId) {
            $patterns[] = "dropout_rate_batch_{$batchId}_*";
        }
        
        foreach ($patterns as $pattern) {
            Cache::forget($pattern);
        }
    }

    /**
     * Get real-time dashboard summary
     */
    public function getDashboardSummary(int $branchId): array
    {
        return [
            'overview' => $this->getBusinessMetrics($branchId),
            'alerts' => $this->getCapacityAlerts($branchId),
            'trends' => $this->getDropoutTrends($branchId, 7), // Last 7 days
            'quick_stats' => $this->getQuickStats($branchId)
        ];
    }

    /**
     * Get capacity alerts for batches approaching limits
     */
    private function getCapacityAlerts(int $branchId, array $thresholds = []): array
    {
        // Default thresholds
        $defaultThresholds = [
            'critical' => 95,
            'warning' => 85,
            'info' => 75
        ];
        
        $thresholds = array_merge($defaultThresholds, $thresholds);
        $seatAvailability = $this->getSeatAvailabilityByBranch($branchId);
        
        $alerts = [];
        
        foreach ($seatAvailability as $batch) {
            $percentage = $batch['availability']['percentage_filled'];
            $alert = $this->generateCapacityAlert($batch, $percentage, $thresholds);
            
            if ($alert) {
                $alerts[] = $alert;
            }
        }
        
        // Sort alerts by severity (critical first)
        usort($alerts, function ($a, $b) {
            $severityOrder = ['critical' => 3, 'warning' => 2, 'info' => 1];
            return $severityOrder[$b['type']] - $severityOrder[$a['type']];
        });
        
        return $alerts;
    }

    /**
     * Generate capacity alert for a batch
     */
    private function generateCapacityAlert(array $batch, float $percentage, array $thresholds): ?array
    {
        if ($percentage >= $thresholds['critical']) {
            return [
                'type' => 'critical',
                'batch_id' => $batch['batch_id'],
                'batch_name' => $batch['batch_name'],
                'percentage' => $percentage,
                'message' => "Batch is at {$percentage}% capacity - CRITICAL",
                'action_required' => 'Immediate action required: Consider opening new batch or increasing capacity',
                'priority' => 'high',
                'color_class' => 'bg-red-100 text-red-800 border-red-200'
            ];
        } elseif ($percentage >= $thresholds['warning']) {
            return [
                'type' => 'warning',
                'batch_id' => $batch['batch_id'],
                'batch_name' => $batch['batch_name'],
                'percentage' => $percentage,
                'message' => "Batch is at {$percentage}% capacity - WARNING",
                'action_required' => 'Monitor enrollment closely and prepare contingency plans',
                'priority' => 'medium',
                'color_class' => 'bg-yellow-100 text-yellow-800 border-yellow-200'
            ];
        } elseif ($percentage >= $thresholds['info']) {
            return [
                'type' => 'info',
                'batch_id' => $batch['batch_id'],
                'batch_name' => $batch['batch_name'],
                'percentage' => $percentage,
                'message' => "Batch is at {$percentage}% capacity - INFO",
                'action_required' => 'Good enrollment progress, continue monitoring',
                'priority' => 'low',
                'color_class' => 'bg-blue-100 text-blue-800 border-blue-200'
            ];
        }
        
        return null;
    }

    /**
     * Get capacity highlighting configuration for frontend
     */
    public function getCapacityHighlightingConfig(): array
    {
        return [
            'thresholds' => [
                'critical' => 95,
                'warning' => 85,
                'info' => 75,
                'low' => 50
            ],
            'colors' => [
                'critical' => ['bg' => 'bg-red-500', 'text' => 'text-white', 'border' => 'border-red-600'],
                'warning' => ['bg' => 'bg-yellow-500', 'text' => 'text-white', 'border' => 'border-yellow-600'],
                'info' => ['bg' => 'bg-blue-500', 'text' => 'text-white', 'border' => 'border-blue-600'],
                'low' => ['bg' => 'bg-gray-300', 'text' => 'text-gray-700', 'border' => 'border-gray-400'],
                'available' => ['bg' => 'bg-green-500', 'text' => 'text-white', 'border' => 'border-green-600']
            ],
            'icons' => [
                'critical' => '⚠️',
                'warning' => '⚡',
                'info' => 'ℹ️',
                'low' => '📊',
                'available' => '✅'
            ]
        ];
    }

    /**
     * Apply capacity highlighting to batch data
     */
    public function applyCapacityHighlighting(array $batchData, array $customThresholds = []): array
    {
        $config = $this->getCapacityHighlightingConfig();
        $thresholds = array_merge($config['thresholds'], $customThresholds);
        
        $percentage = $batchData['availability']['percentage_filled'] ?? 0;
        
        if ($percentage >= $thresholds['critical']) {
            $status = 'critical';
        } elseif ($percentage >= $thresholds['warning']) {
            $status = 'warning';
        } elseif ($percentage >= $thresholds['info']) {
            $status = 'info';
        } elseif ($percentage >= $thresholds['low']) {
            $status = 'low';
        } else {
            $status = 'available';
        }
        
        $batchData['highlighting'] = [
            'status' => $status,
            'colors' => $config['colors'][$status],
            'icon' => $config['icons'][$status],
            'threshold_met' => $percentage,
            'next_threshold' => $this->getNextThreshold($percentage, $thresholds)
        ];
        
        return $batchData;
    }

    /**
     * Get the next threshold that will be reached
     */
    private function getNextThreshold(float $currentPercentage, array $thresholds): ?array
    {
        $sortedThresholds = collect($thresholds)->sort();
        
        foreach ($sortedThresholds as $name => $value) {
            if ($currentPercentage < $value) {
                return [
                    'name' => $name,
                    'value' => $value,
                    'remaining' => $value - $currentPercentage
                ];
            }
        }
        
        return null;
    }

    /**
     * Get quick statistics for dashboard
     */
    private function getQuickStats(int $branchId): array
    {
        $branch = Branch::find($branchId);
        
        if (!$branch) {
            return [];
        }

        return [
            'total_students' => $this->getTotalActiveStudents($branchId),
            'total_batches' => $branch->batches()->active()->count(),
            'dropout_rate' => $this->calculateDropoutRateByBranch($branchId),
            'capacity_utilization' => $this->getCapacityUtilization($branchId)['overall_utilization']
        ];
    }
}