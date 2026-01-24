<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class QueryOptimizationService
{
    /**
     * Optimize student queries with eager loading
     */
    public function optimizeStudentQuery(Builder $query): Builder
    {
        return $query->with([
            'branch:id,name',
            'batches:id,name,teacher_id',
            'batches.teacher:id,name',
            'enrollments' => function ($query) {
                $query->where('status', 'active');
            }
        ]);
    }

    /**
     * Optimize batch queries with eager loading
     */
    public function optimizeBatchQuery(Builder $query): Builder
    {
        return $query->with([
            'branch:id,name',
            'teacher:id,name,email',
            'activeStudents:id,name,email,phone',
            'enrollments' => function ($query) {
                $query->where('status', 'active')
                      ->with('student:id,name,email');
            }
        ]);
    }

    /**
     * Optimize attendance queries with eager loading
     */
    public function optimizeAttendanceQuery(Builder $query): Builder
    {
        return $query->with([
            'student:id,name,email',
            'batch:id,name,teacher_id',
            'batch.teacher:id,name',
            'markedBy:id,name'
        ]);
    }

    /**
     * Optimize dashboard queries for better performance
     */
    public function optimizeDashboardQueries(): array
    {
        // Use raw queries for better performance on dashboard stats
        $stats = [];
        
        // Get counts with single queries instead of multiple model calls
        $stats['counts'] = DB::select("
            SELECT 
                (SELECT COUNT(*) FROM students WHERE status = 'active' AND deleted_at IS NULL) as active_students,
                (SELECT COUNT(*) FROM batches WHERE status = 'active' AND deleted_at IS NULL) as active_batches,
                (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) as total_users,
                (SELECT COUNT(*) FROM leads WHERE status = 'pending') as pending_leads
        ")[0];

        // Get today's attendance summary
        $stats['today_attendance'] = DB::select("
            SELECT 
                COUNT(*) as total_sessions,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count
            FROM attendances 
            WHERE DATE(date) = CURDATE()
        ")[0];

        // Get monthly revenue
        $stats['monthly_revenue'] = DB::select("
            SELECT 
                COALESCE(SUM(amount_paid), 0) as total_revenue
            FROM fee_records 
            WHERE YEAR(payment_date) = YEAR(CURDATE()) 
            AND MONTH(payment_date) = MONTH(CURDATE())
        ")[0];

        return $stats;
    }

    /**
     * Optimize attendance percentage calculations
     */
    public function calculateAttendancePercentageOptimized(int $studentId, ?int $batchId = null, ?string $startDate = null, ?string $endDate = null): float
    {
        $query = "
            SELECT 
                COUNT(*) as total_sessions,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_sessions
            FROM attendances 
            WHERE student_id = ?
        ";
        
        $params = [$studentId];
        
        if ($batchId) {
            $query .= " AND batch_id = ?";
            $params[] = $batchId;
        }
        
        if ($startDate) {
            $query .= " AND date >= ?";
            $params[] = $startDate;
        }
        
        if ($endDate) {
            $query .= " AND date <= ?";
            $params[] = $endDate;
        }
        
        $result = DB::select($query, $params)[0] ?? null;
        
        if (!$result || $result->total_sessions == 0) {
            return 0.0;
        }
        
        return round(($result->present_sessions / $result->total_sessions) * 100, 2);
    }

    /**
     * Optimize batch attendance summary
     */
    public function getBatchAttendanceSummaryOptimized(int $batchId, string $date): array
    {
        $result = DB::select("
            SELECT 
                COUNT(*) as total_students,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count,
                SUM(CASE WHEN a.status = 'excused' THEN 1 ELSE 0 END) as excused_count
            FROM enrollments e
            LEFT JOIN attendances a ON e.student_id = a.student_id 
                AND a.batch_id = e.batch_id 
                AND DATE(a.date) = ?
            WHERE e.batch_id = ? AND e.status = 'active'
        ", [$date, $batchId])[0] ?? null;

        if (!$result) {
            return [
                'total_students' => 0,
                'present_count' => 0,
                'absent_count' => 0,
                'late_count' => 0,
                'excused_count' => 0,
                'attendance_percentage' => 0
            ];
        }

        $attendancePercentage = $result->total_students > 0 
            ? round(($result->present_count / $result->total_students) * 100, 2) 
            : 0;

        return [
            'total_students' => (int) $result->total_students,
            'present_count' => (int) $result->present_count,
            'absent_count' => (int) $result->absent_count,
            'late_count' => (int) $result->late_count,
            'excused_count' => (int) $result->excused_count,
            'attendance_percentage' => $attendancePercentage
        ];
    }

    /**
     * Get low attendance students with optimized query
     */
    public function getLowAttendanceStudentsOptimized(float $threshold = 75.0, ?int $branchId = null): array
    {
        $query = "
            SELECT 
                s.id,
                s.name,
                s.email,
                s.phone,
                COUNT(a.id) as total_sessions,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_sessions,
                CASE 
                    WHEN COUNT(a.id) > 0 THEN 
                        ROUND((SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(a.id)) * 100, 2)
                    ELSE 0 
                END as attendance_percentage
            FROM students s
            LEFT JOIN attendances a ON s.id = a.student_id
            WHERE s.status = 'active' AND s.deleted_at IS NULL
        ";
        
        $params = [];
        
        if ($branchId) {
            $query .= " AND s.branch_id = ?";
            $params[] = $branchId;
        }
        
        $query .= "
            GROUP BY s.id, s.name, s.email, s.phone
            HAVING attendance_percentage < ?
            ORDER BY attendance_percentage ASC
        ";
        
        $params[] = $threshold;
        
        return DB::select($query, $params);
    }

    /**
     * Optimize fee collection queries
     */
    public function getFeeCollectionSummaryOptimized(?int $branchId = null): array
    {
        $query = "
            SELECT 
                COALESCE(SUM(CASE WHEN fr.payment_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN fr.amount_paid ELSE 0 END), 0) as monthly_collected,
                COALESCE(SUM(CASE WHEN f.status = 'pending' THEN f.amount ELSE 0 END), 0) as pending_amount,
                COALESCE(SUM(CASE WHEN f.status = 'overdue' THEN f.amount ELSE 0 END), 0) as overdue_amount
            FROM students s
            LEFT JOIN fee_records fr ON s.id = fr.student_id
            LEFT JOIN fees f ON s.id = f.student_id
            WHERE s.status = 'active' AND s.deleted_at IS NULL
        ";
        
        $params = [];
        
        if ($branchId) {
            $query .= " AND s.branch_id = ?";
            $params[] = $branchId;
        }
        
        $result = DB::select($query, $params)[0] ?? null;
        
        return [
            'monthly_collected' => (float) ($result->monthly_collected ?? 0),
            'pending_amount' => (float) ($result->pending_amount ?? 0),
            'overdue_amount' => (float) ($result->overdue_amount ?? 0)
        ];
    }

    /**
     * Log slow queries for monitoring
     */
    public function logSlowQuery(string $query, float $executionTime, array $bindings = []): void
    {
        if ($executionTime > 1000) { // Log queries taking more than 1 second
            Log::warning('Slow Query Detected', [
                'query' => $query,
                'execution_time_ms' => $executionTime,
                'bindings' => $bindings,
                'timestamp' => now()
            ]);
        }
    }

    /**
     * Analyze query performance
     */
    public function analyzeQueryPerformance(string $query, array $bindings = []): array
    {
        $startTime = microtime(true);
        
        // Execute EXPLAIN for the query
        $explainQuery = "EXPLAIN " . $query;
        $explainResult = DB::select($explainQuery, $bindings);
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000; // Convert to milliseconds
        
        return [
            'execution_time_ms' => $executionTime,
            'explain_result' => $explainResult,
            'recommendations' => $this->generateOptimizationRecommendations($explainResult)
        ];
    }

    /**
     * Generate optimization recommendations based on EXPLAIN results
     */
    private function generateOptimizationRecommendations(array $explainResult): array
    {
        $recommendations = [];
        
        foreach ($explainResult as $row) {
            // Check for table scans
            if (isset($row->type) && $row->type === 'ALL') {
                $recommendations[] = "Consider adding an index to table '{$row->table}' for better performance";
            }
            
            // Check for high row counts
            if (isset($row->rows) && $row->rows > 1000) {
                $recommendations[] = "Query is scanning {$row->rows} rows in table '{$row->table}'. Consider optimizing with better indexes or query conditions";
            }
            
            // Check for filesort
            if (isset($row->Extra) && strpos($row->Extra, 'Using filesort') !== false) {
                $recommendations[] = "Query requires filesort on table '{$row->table}'. Consider adding an index for the ORDER BY clause";
            }
            
            // Check for temporary tables
            if (isset($row->Extra) && strpos($row->Extra, 'Using temporary') !== false) {
                $recommendations[] = "Query creates temporary table for '{$row->table}'. Consider optimizing the query or adding appropriate indexes";
            }
        }
        
        return $recommendations;
    }

    /**
     * Optimize queries with proper indexing hints
     */
    public function addIndexHints(Builder $query, array $indexes): Builder
    {
        foreach ($indexes as $index) {
            $query->from(DB::raw($query->getModel()->getTable() . " USE INDEX ({$index})"));
        }
        
        return $query;
    }

    /**
     * Batch process large datasets to avoid memory issues
     */
    public function processBatchData(Builder $query, callable $callback, int $chunkSize = 1000): void
    {
        $query->chunk($chunkSize, function ($records) use ($callback) {
            $callback($records);
        });
    }
}