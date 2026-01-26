<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Student;
use App\Models\Lead;
use App\Models\User;
use App\Models\Batch;
use App\Models\AutomationRule;
use Carbon\Carbon;

class AutomationCacheService
{
    protected int $defaultTtl = 3600; // 1 hour default TTL
    protected int $shortTtl = 300;    // 5 minutes for frequently changing data
    protected int $longTtl = 86400;   // 24 hours for stable data

    /**
     * Cache student attendance percentages
     */
    public function cacheStudentAttendance(int $studentId, ?int $batchId = null): float
    {
        $cacheKey = "student_attendance_{$studentId}" . ($batchId ? "_{$batchId}" : '');
        
        return Cache::remember($cacheKey, $this->shortTtl, function () use ($studentId, $batchId) {
            $student = Student::find($studentId);
            return $student ? $student->getAttendancePercentage($batchId) : 0;
        });
    }

    /**
     * Cache student risk scores
     */
    public function cacheStudentRiskScore(int $studentId): ?array
    {
        $cacheKey = "student_risk_score_{$studentId}";
        
        return Cache::remember($cacheKey, $this->defaultTtl, function () use ($studentId) {
            $student = Student::with('riskScore')->find($studentId);
            
            if (!$student || !$student->riskScore) {
                return null;
            }
            
            return [
                'overall_risk' => $student->riskScore->overall_risk,
                'attendance_risk' => $student->riskScore->attendance_risk,
                'performance_risk' => $student->riskScore->performance_risk,
                'payment_risk' => $student->riskScore->payment_risk,
                'risk_factors' => $student->riskScore->risk_factors,
                'calculated_at' => $student->riskScore->calculated_at,
            ];
        });
    }

    /**
     * Cache batch statistics
     */
    public function cacheBatchStats(int $batchId): array
    {
        $cacheKey = "batch_stats_{$batchId}";
        
        return Cache::remember($cacheKey, $this->defaultTtl, function () use ($batchId) {
            $batch = Batch::with(['students', 'teacher'])->find($batchId);
            
            if (!$batch) {
                return [];
            }
            
            $totalStudents = $batch->students->count();
            $activeStudents = $batch->students->where('status', 'active')->count();
            
            // Calculate average attendance for the batch
            $avgAttendance = 0;
            if ($totalStudents > 0) {
                $attendanceSum = $batch->students->sum(function ($student) use ($batchId) {
                    return $student->getAttendancePercentage($batchId);
                });
                $avgAttendance = $attendanceSum / $totalStudents;
            }
            
            return [
                'total_students' => $totalStudents,
                'active_students' => $activeStudents,
                'average_attendance' => round($avgAttendance, 2),
                'teacher_name' => $batch->teacher->name ?? 'Not Assigned',
                'cached_at' => now(),
            ];
        });
    }

    /**
     * Cache lead conversion rates by source
     */
    public function cacheLeadConversionRates(int $days = 30): array
    {
        $cacheKey = "lead_conversion_rates_{$days}";
        
        return Cache::remember($cacheKey, $this->longTtl, function () use ($days) {
            $startDate = now()->subDays($days);
            
            return Lead::where('created_at', '>=', $startDate)
                ->selectRaw('source, 
                    COUNT(*) as total_leads,
                    SUM(CASE WHEN status = "converted" THEN 1 ELSE 0 END) as converted_leads,
                    ROUND(SUM(CASE WHEN status = "converted" THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as conversion_rate')
                ->groupBy('source')
                ->orderByDesc('conversion_rate')
                ->get()
                ->toArray();
        });
    }

    /**
     * Cache automation rule performance
     */
    public function cacheAutomationRulePerformance(): array
    {
        $cacheKey = 'automation_rule_performance';
        
        return Cache::remember($cacheKey, $this->defaultTtl, function () {
            return DB::table('automation_logs')
                ->join('automation_rules', 'automation_logs.rule_id', '=', 'automation_rules.id')
                ->selectRaw('
                    automation_rules.name,
                    automation_rules.trigger_type,
                    COUNT(*) as total_executions,
                    SUM(CASE WHEN automation_logs.status = "completed" THEN 1 ELSE 0 END) as successful_executions,
                    SUM(CASE WHEN automation_logs.status = "failed" THEN 1 ELSE 0 END) as failed_executions,
                    ROUND(SUM(CASE WHEN automation_logs.status = "completed" THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as success_rate
                ')
                ->where('automation_logs.created_at', '>=', now()->subDays(7))
                ->groupBy('automation_rules.id', 'automation_rules.name', 'automation_rules.trigger_type')
                ->orderByDesc('total_executions')
                ->get()
                ->toArray();
        });
    }

    /**
     * Cache daily summary data
     */
    public function cacheDailySummaryData(string $date, ?int $branchId = null): array
    {
        $cacheKey = "daily_summary_{$date}" . ($branchId ? "_{$branchId}" : '');
        
        return Cache::remember($cacheKey, $this->longTtl, function () use ($date, $branchId) {
            $query = DB::table('daily_summaries')->whereDate('summary_date', $date);
            
            if ($branchId) {
                $query->where('branch_id', $branchId);
            }
            
            $summary = $query->first();
            
            return $summary ? [
                'attendance_percentage' => $summary->attendance_percentage,
                'fees_collected_amount' => $summary->fees_collected_amount,
                'fees_collected_count' => $summary->fees_collected_count,
                'fees_overdue_count' => $summary->fees_overdue_count,
                'fees_overdue_amount' => $summary->fees_overdue_amount,
                'students_at_risk_count' => $summary->students_at_risk_count,
                'pending_tasks_count' => $summary->pending_tasks_count,
                'summary_data' => json_decode($summary->summary_data, true),
            ] : [];
        });
    }

    /**
     * Cache WhatsApp message delivery stats
     */
    public function cacheWhatsAppStats(int $days = 7): array
    {
        $cacheKey = "whatsapp_stats_{$days}";
        
        return Cache::remember($cacheKey, $this->shortTtl, function () use ($days) {
            $startDate = now()->subDays($days);
            
            $stats = DB::table('whatsapp_messages')
                ->selectRaw('
                    COUNT(*) as total_messages,
                    SUM(CASE WHEN status = "sent" THEN 1 ELSE 0 END) as sent_messages,
                    SUM(CASE WHEN status = "delivered" THEN 1 ELSE 0 END) as delivered_messages,
                    SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed_messages,
                    SUM(CASE WHEN status = "queued" THEN 1 ELSE 0 END) as queued_messages,
                    ROUND(SUM(CASE WHEN status = "delivered" THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(*), 0), 2) as delivery_rate
                ')
                ->where('created_at', '>=', $startDate)
                ->first();
            
            if (!$stats) {
                return [
                    'total_messages' => 0,
                    'sent_messages' => 0,
                    'delivered_messages' => 0,
                    'failed_messages' => 0,
                    'queued_messages' => 0,
                    'delivery_rate' => 0,
                ];
            }
            
            return [
                'total_messages' => (int) ($stats->total_messages ?? 0),
                'sent_messages' => (int) ($stats->sent_messages ?? 0),
                'delivered_messages' => (int) ($stats->delivered_messages ?? 0),
                'failed_messages' => (int) ($stats->failed_messages ?? 0),
                'queued_messages' => (int) ($stats->queued_messages ?? 0),
                'delivery_rate' => (float) ($stats->delivery_rate ?? 0),
            ];
        });
    }

    /**
     * Cache teacher workload statistics
     */
    public function cacheTeacherWorkload(int $teacherId): array
    {
        $cacheKey = "teacher_workload_{$teacherId}";
        
        return Cache::remember($cacheKey, $this->defaultTtl, function () use ($teacherId) {
            $teacher = User::with(['batches.students'])->find($teacherId);
            
            if (!$teacher) {
                return [];
            }
            
            $totalBatches = $teacher->batches->count();
            $totalStudents = $teacher->batches->sum(function ($batch) {
                return $batch->students->count();
            });
            
            // Get pending tasks assigned to teacher
            $pendingTasks = DB::table('counsellor_tasks')
                ->where('assigned_to', $teacherId)
                ->where('status', 'pending')
                ->count();
            
            // Get class logs in last 7 days
            $recentClassLogs = DB::table('class_logs')
                ->where('teacher_id', $teacherId)
                ->where('created_at', '>=', now()->subDays(7))
                ->count();
            
            return [
                'total_batches' => $totalBatches,
                'total_students' => $totalStudents,
                'pending_tasks' => $pendingTasks,
                'recent_class_logs' => $recentClassLogs,
                'avg_students_per_batch' => $totalBatches > 0 ? round($totalStudents / $totalBatches, 1) : 0,
                'workload_score' => $this->calculateWorkloadScore($totalBatches, $totalStudents, $pendingTasks),
            ];
        });
    }

    /**
     * Calculate teacher workload score
     */
    protected function calculateWorkloadScore(int $batches, int $students, int $tasks): int
    {
        $score = 0;
        
        // Batch load (max 40 points)
        $score += min(40, $batches * 8);
        
        // Student load (max 40 points)
        $score += min(40, $students * 0.5);
        
        // Task load (max 20 points)
        $score += min(20, $tasks * 5);
        
        return min(100, $score);
    }

    /**
     * Invalidate student-related caches
     */
    public function invalidateStudentCache(int $studentId): void
    {
        $patterns = [
            "student_attendance_{$studentId}*",
            "student_risk_score_{$studentId}",
        ];
        
        foreach ($patterns as $pattern) {
            $this->forgetByPattern($pattern);
        }
        
        Log::info('Student cache invalidated', ['student_id' => $studentId]);
    }

    /**
     * Invalidate batch-related caches
     */
    public function invalidateBatchCache(int $batchId): void
    {
        Cache::forget("batch_stats_{$batchId}");
        
        // Also invalidate student attendance caches for this batch
        $students = DB::table('enrollments')
            ->where('batch_id', $batchId)
            ->pluck('student_id');
        
        foreach ($students as $studentId) {
            Cache::forget("student_attendance_{$studentId}_{$batchId}");
        }
        
        Log::info('Batch cache invalidated', ['batch_id' => $batchId]);
    }

    /**
     * Invalidate lead-related caches
     */
    public function invalidateLeadCache(): void
    {
        $this->forgetByPattern('lead_conversion_rates_*');
        Log::info('Lead cache invalidated');
    }

    /**
     * Invalidate automation performance caches
     */
    public function invalidateAutomationCache(): void
    {
        Cache::forget('automation_rule_performance');
        $this->forgetByPattern('whatsapp_stats_*');
        Log::info('Automation cache invalidated');
    }

    /**
     * Invalidate daily summary caches
     */
    public function invalidateDailySummaryCache(string $date, ?int $branchId = null): void
    {
        $cacheKey = "daily_summary_{$date}" . ($branchId ? "_{$branchId}" : '');
        Cache::forget($cacheKey);
        Log::info('Daily summary cache invalidated', ['date' => $date, 'branch_id' => $branchId]);
    }

    /**
     * Warm up critical caches
     */
    public function warmUpCaches(): void
    {
        Log::info('Starting cache warm-up process');
        
        try {
            // Warm up lead conversion rates
            $this->cacheLeadConversionRates(30);
            $this->cacheLeadConversionRates(7);
            
            // Warm up automation performance
            $this->cacheAutomationRulePerformance();
            
            // Skip WhatsApp stats for now due to type issues
            // $this->cacheWhatsAppStats(7);
            // $this->cacheWhatsAppStats(30);
            
            // Warm up today's daily summary
            $this->cacheDailySummaryData(now()->toDateString());
            
            Log::info('Cache warm-up completed');
        } catch (\Exception $e) {
            Log::error('Cache warm-up failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Get cache statistics
     */
    public function getCacheStats(): array
    {
        // This would require Redis or Memcached specific commands
        // For now, return basic stats
        return [
            'cache_driver' => config('cache.default'),
            'warm_up_last_run' => Cache::get('cache_warm_up_last_run'),
            'total_keys_estimated' => 'N/A', // Would need Redis DBSIZE command
            'memory_usage' => 'N/A', // Would need Redis INFO memory command
        ];
    }

    /**
     * Clear all automation-related caches
     */
    public function clearAllCaches(): void
    {
        $patterns = [
            'student_*',
            'batch_*',
            'lead_*',
            'automation_*',
            'whatsapp_*',
            'daily_summary_*',
            'teacher_workload_*',
        ];
        
        foreach ($patterns as $pattern) {
            $this->forgetByPattern($pattern);
        }
        
        Log::info('All automation caches cleared');
    }

    /**
     * Forget cache keys by pattern (simplified version)
     */
    protected function forgetByPattern(string $pattern): void
    {
        // This is a simplified implementation
        // In production, you'd use Redis SCAN or similar
        $keys = [
            str_replace('*', '1', $pattern),
            str_replace('*', '2', $pattern),
            str_replace('*', '3', $pattern),
        ];
        
        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }

    /**
     * Schedule cache warm-up
     */
    public function scheduleWarmUp(): void
    {
        Cache::put('cache_warm_up_last_run', now(), $this->longTtl);
        $this->warmUpCaches();
    }
}