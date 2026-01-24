<?php

namespace App\Console\Commands;

use App\Services\DuplicatePreventionService;
use App\Models\Branch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckDataIntegrity extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'data:check-integrity 
                            {--branch= : Check specific branch ID}
                            {--fix : Attempt to fix found issues}
                            {--report : Generate detailed report}';

    /**
     * The console command description.
     */
    protected $description = 'Check data integrity and detect duplicate records across all modules';

    protected DuplicatePreventionService $duplicateService;

    public function __construct(DuplicatePreventionService $duplicateService)
    {
        parent::__construct();
        $this->duplicateService = $duplicateService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting data integrity check...');
        
        $branchId = $this->option('branch');
        $shouldFix = $this->option('fix');
        $generateReport = $this->option('report');

        $branches = $branchId ? [Branch::find($branchId)] : Branch::all();
        
        if (!$branches || ($branchId && !$branches[0])) {
            $this->error('Branch not found.');
            return 1;
        }

        $totalIssues = 0;
        $reports = [];

        foreach ($branches as $branch) {
            if (!$branch) continue;
            
            $this->info("Checking branch: {$branch->name} (ID: {$branch->id})");
            
            $branchReport = $this->checkBranchIntegrity($branch, $shouldFix);
            $branchIssues = $this->countIssues($branchReport);
            
            $totalIssues += $branchIssues;
            $reports[$branch->id] = $branchReport;
            
            $this->info("Found {$branchIssues} issues in branch {$branch->name}");
        }

        // Display summary
        $this->displaySummary($totalIssues, $reports);

        // Generate detailed report if requested
        if ($generateReport) {
            $this->generateDetailedReport($reports);
        }

        // Log the integrity check
        Log::info('Data integrity check completed', [
            'total_issues' => $totalIssues,
            'branches_checked' => count($branches),
            'fixed_issues' => $shouldFix,
        ]);

        return $totalIssues > 0 ? 1 : 0;
    }

    /**
     * Check integrity for a specific branch
     */
    protected function checkBranchIntegrity(Branch $branch, bool $shouldFix = false): array
    {
        $report = [
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'checked_at' => now(),
            'issues' => []
        ];

        // Check for duplicate students
        $this->info('  Checking duplicate students...');
        $studentIssues = $this->checkDuplicateStudents($branch->id, $shouldFix);
        if (!empty($studentIssues)) {
            $report['issues']['students'] = $studentIssues;
        }

        // Check for duplicate leads
        $this->info('  Checking duplicate leads...');
        $leadIssues = $this->checkDuplicateLeads($branch->id, $shouldFix);
        if (!empty($leadIssues)) {
            $report['issues']['leads'] = $leadIssues;
        }

        // Check for batch conflicts
        $this->info('  Checking batch conflicts...');
        $batchIssues = $this->checkBatchConflicts($branch->id, $shouldFix);
        if (!empty($batchIssues)) {
            $report['issues']['batches'] = $batchIssues;
        }

        // Check for enrollment duplicates
        $this->info('  Checking enrollment duplicates...');
        $enrollmentIssues = $this->checkEnrollmentDuplicates($branch->id, $shouldFix);
        if (!empty($enrollmentIssues)) {
            $report['issues']['enrollments'] = $enrollmentIssues;
        }

        // Check for attendance duplicates
        $this->info('  Checking attendance duplicates...');
        $attendanceIssues = $this->checkAttendanceDuplicates($branch->id, $shouldFix);
        if (!empty($attendanceIssues)) {
            $report['issues']['attendances'] = $attendanceIssues;
        }

        // Check for orphaned records
        $this->info('  Checking orphaned records...');
        $orphanedIssues = $this->checkOrphanedRecords($branch->id, $shouldFix);
        if (!empty($orphanedIssues)) {
            $report['issues']['orphaned'] = $orphanedIssues;
        }

        return $report;
    }

    /**
     * Check for duplicate students
     */
    protected function checkDuplicateStudents(int $branchId, bool $shouldFix = false): array
    {
        $issues = [];

        // Check email duplicates
        $emailDuplicates = DB::select("
            SELECT email, COUNT(*) as count, GROUP_CONCAT(id) as ids
            FROM students 
            WHERE branch_id = ? AND email IS NOT NULL AND deleted_at IS NULL
            GROUP BY email 
            HAVING count > 1
        ", [$branchId]);

        foreach ($emailDuplicates as $duplicate) {
            $ids = explode(',', $duplicate->ids);
            $issues[] = [
                'type' => 'email_duplicate',
                'field' => 'email',
                'value' => $duplicate->email,
                'count' => $duplicate->count,
                'record_ids' => $ids,
                'fixed' => false
            ];

            if ($shouldFix) {
                $this->fixStudentEmailDuplicate($ids);
                $issues[count($issues) - 1]['fixed'] = true;
            }
        }

        // Check phone duplicates
        $phoneDuplicates = DB::select("
            SELECT phone, COUNT(*) as count, GROUP_CONCAT(id) as ids
            FROM students 
            WHERE branch_id = ? AND deleted_at IS NULL
            GROUP BY phone 
            HAVING count > 1
        ", [$branchId]);

        foreach ($phoneDuplicates as $duplicate) {
            $ids = explode(',', $duplicate->ids);
            $issues[] = [
                'type' => 'phone_duplicate',
                'field' => 'phone',
                'value' => $duplicate->phone,
                'count' => $duplicate->count,
                'record_ids' => $ids,
                'fixed' => false
            ];

            if ($shouldFix) {
                $this->fixStudentPhoneDuplicate($ids);
                $issues[count($issues) - 1]['fixed'] = true;
            }
        }

        return $issues;
    }

    /**
     * Check for duplicate leads
     */
    protected function checkDuplicateLeads(int $branchId, bool $shouldFix = false): array
    {
        $issues = [];

        // Check phone duplicates among active leads
        $phoneDuplicates = DB::select("
            SELECT phone, COUNT(*) as count, GROUP_CONCAT(id) as ids
            FROM leads 
            WHERE branch_id = ? AND status NOT IN ('converted', 'lost') AND deleted_at IS NULL
            GROUP BY phone 
            HAVING count > 1
        ", [$branchId]);

        foreach ($phoneDuplicates as $duplicate) {
            $ids = explode(',', $duplicate->ids);
            $issues[] = [
                'type' => 'phone_duplicate',
                'field' => 'phone',
                'value' => $duplicate->phone,
                'count' => $duplicate->count,
                'record_ids' => $ids,
                'fixed' => false
            ];

            if ($shouldFix) {
                $this->fixLeadPhoneDuplicate($ids);
                $issues[count($issues) - 1]['fixed'] = true;
            }
        }

        return $issues;
    }

    /**
     * Check for batch conflicts
     */
    protected function checkBatchConflicts(int $branchId, bool $shouldFix = false): array
    {
        $issues = [];

        // Check name duplicates
        $nameDuplicates = DB::select("
            SELECT name, COUNT(*) as count, GROUP_CONCAT(id) as ids
            FROM batches 
            WHERE branch_id = ? AND status = 'active' AND deleted_at IS NULL
            GROUP BY name 
            HAVING count > 1
        ", [$branchId]);

        foreach ($nameDuplicates as $duplicate) {
            $ids = explode(',', $duplicate->ids);
            $issues[] = [
                'type' => 'name_duplicate',
                'field' => 'name',
                'value' => $duplicate->name,
                'count' => $duplicate->count,
                'record_ids' => $ids,
                'fixed' => false
            ];

            if ($shouldFix) {
                $this->fixBatchNameDuplicate($ids);
                $issues[count($issues) - 1]['fixed'] = true;
            }
        }

        return $issues;
    }

    /**
     * Check for enrollment duplicates
     */
    protected function checkEnrollmentDuplicates(int $branchId, bool $shouldFix = false): array
    {
        $issues = [];

        $duplicates = DB::select("
            SELECT e.student_id, e.batch_id, COUNT(*) as count, GROUP_CONCAT(e.id) as ids
            FROM enrollments e
            JOIN students s ON e.student_id = s.id
            WHERE s.branch_id = ? AND e.status = 'active'
            GROUP BY e.student_id, e.batch_id
            HAVING count > 1
        ", [$branchId]);

        foreach ($duplicates as $duplicate) {
            $ids = explode(',', $duplicate->ids);
            $issues[] = [
                'type' => 'enrollment_duplicate',
                'field' => 'student_id + batch_id',
                'value' => "Student: {$duplicate->student_id}, Batch: {$duplicate->batch_id}",
                'count' => $duplicate->count,
                'record_ids' => $ids,
                'fixed' => false
            ];

            if ($shouldFix) {
                $this->fixEnrollmentDuplicate($ids);
                $issues[count($issues) - 1]['fixed'] = true;
            }
        }

        return $issues;
    }

    /**
     * Check for attendance duplicates
     */
    protected function checkAttendanceDuplicates(int $branchId, bool $shouldFix = false): array
    {
        $issues = [];

        $duplicates = DB::select("
            SELECT a.student_id, a.batch_id, a.date, COUNT(*) as count, GROUP_CONCAT(a.id) as ids
            FROM attendances a
            JOIN students s ON a.student_id = s.id
            WHERE s.branch_id = ?
            GROUP BY a.student_id, a.batch_id, a.date
            HAVING count > 1
        ", [$branchId]);

        foreach ($duplicates as $duplicate) {
            $ids = explode(',', $duplicate->ids);
            $issues[] = [
                'type' => 'attendance_duplicate',
                'field' => 'student_id + batch_id + date',
                'value' => "Student: {$duplicate->student_id}, Batch: {$duplicate->batch_id}, Date: {$duplicate->date}",
                'count' => $duplicate->count,
                'record_ids' => $ids,
                'fixed' => false
            ];

            if ($shouldFix) {
                $this->fixAttendanceDuplicate($ids);
                $issues[count($issues) - 1]['fixed'] = true;
            }
        }

        return $issues;
    }

    /**
     * Check for orphaned records
     */
    protected function checkOrphanedRecords(int $branchId, bool $shouldFix = false): array
    {
        $issues = [];

        // Check for enrollments with non-existent students
        $orphanedEnrollments = DB::select("
            SELECT e.id, e.student_id, e.batch_id
            FROM enrollments e
            LEFT JOIN students s ON e.student_id = s.id
            JOIN batches b ON e.batch_id = b.id
            WHERE b.branch_id = ? AND s.id IS NULL
        ", [$branchId]);

        if (!empty($orphanedEnrollments)) {
            $issues[] = [
                'type' => 'orphaned_enrollments',
                'count' => count($orphanedEnrollments),
                'records' => $orphanedEnrollments,
                'fixed' => false
            ];

            if ($shouldFix) {
                $this->fixOrphanedEnrollments($orphanedEnrollments);
                $issues[count($issues) - 1]['fixed'] = true;
            }
        }

        return $issues;
    }

    /**
     * Fix student email duplicates
     */
    protected function fixStudentEmailDuplicate(array $ids): void
    {
        // Keep the oldest record, mark others as duplicates
        $oldestId = min($ids);
        $duplicateIds = array_diff($ids, [$oldestId]);

        foreach ($duplicateIds as $id) {
            DB::table('students')
                ->where('id', $id)
                ->update([
                    'email' => null,
                    'notes' => DB::raw("CONCAT(COALESCE(notes, ''), '\nEmail removed due to duplicate detection on " . now() . "')")
                ]);
        }
    }

    /**
     * Fix student phone duplicates
     */
    protected function fixStudentPhoneDuplicate(array $ids): void
    {
        // Keep the oldest record, append suffix to others
        $oldestId = min($ids);
        $duplicateIds = array_diff($ids, [$oldestId]);

        foreach ($duplicateIds as $index => $id) {
            $suffix = '_dup' . ($index + 1);
            DB::table('students')
                ->where('id', $id)
                ->update([
                    'phone' => DB::raw("CONCAT(phone, '{$suffix}')"),
                    'notes' => DB::raw("CONCAT(COALESCE(notes, ''), '\nPhone modified due to duplicate detection on " . now() . "')")
                ]);
        }
    }

    /**
     * Fix lead phone duplicates
     */
    protected function fixLeadPhoneDuplicate(array $ids): void
    {
        // Keep the newest record, mark others as lost
        $newestId = max($ids);
        $duplicateIds = array_diff($ids, [$newestId]);

        foreach ($duplicateIds as $id) {
            DB::table('leads')
                ->where('id', $id)
                ->update([
                    'status' => 'lost',
                    'follow_up_notes' => DB::raw("CONCAT(COALESCE(follow_up_notes, ''), '\nMarked as lost due to duplicate phone number on " . now() . "')")
                ]);
        }
    }

    /**
     * Fix batch name duplicates
     */
    protected function fixBatchNameDuplicate(array $ids): void
    {
        // Keep the oldest record, append suffix to others
        $oldestId = min($ids);
        $duplicateIds = array_diff($ids, [$oldestId]);

        foreach ($duplicateIds as $index => $id) {
            $suffix = ' (Copy ' . ($index + 1) . ')';
            DB::table('batches')
                ->where('id', $id)
                ->update([
                    'name' => DB::raw("CONCAT(name, '{$suffix}')"),
                    'description' => DB::raw("CONCAT(COALESCE(description, ''), '\nName modified due to duplicate detection on " . now() . "')")
                ]);
        }
    }

    /**
     * Fix enrollment duplicates
     */
    protected function fixEnrollmentDuplicate(array $ids): void
    {
        // Keep the oldest record, mark others as inactive
        $oldestId = min($ids);
        $duplicateIds = array_diff($ids, [$oldestId]);

        foreach ($duplicateIds as $id) {
            DB::table('enrollments')
                ->where('id', $id)
                ->update([
                    'status' => 'inactive',
                    'notes' => DB::raw("CONCAT(COALESCE(notes, ''), '\nMarked as inactive due to duplicate enrollment on " . now() . "')")
                ]);
        }
    }

    /**
     * Fix attendance duplicates
     */
    protected function fixAttendanceDuplicate(array $ids): void
    {
        // Keep the latest record, delete others
        $latestId = max($ids);
        $duplicateIds = array_diff($ids, [$latestId]);

        DB::table('attendances')->whereIn('id', $duplicateIds)->delete();
    }

    /**
     * Fix orphaned enrollments
     */
    protected function fixOrphanedEnrollments(array $orphanedRecords): void
    {
        $ids = array_column($orphanedRecords, 'id');
        DB::table('enrollments')->whereIn('id', $ids)->delete();
    }

    /**
     * Count total issues in a report
     */
    protected function countIssues(array $report): int
    {
        $count = 0;
        
        foreach ($report['issues'] as $category => $issues) {
            if ($category === 'orphaned') {
                $count += count($issues);
            } else {
                $count += count($issues);
            }
        }

        return $count;
    }

    /**
     * Display summary of integrity check
     */
    protected function displaySummary(int $totalIssues, array $reports): void
    {
        $this->info("\n" . str_repeat('=', 50));
        $this->info('DATA INTEGRITY CHECK SUMMARY');
        $this->info(str_repeat('=', 50));

        if ($totalIssues === 0) {
            $this->info('✅ No integrity issues found!');
        } else {
            $this->warn("⚠️  Found {$totalIssues} integrity issues");
            
            foreach ($reports as $branchId => $report) {
                $branchIssues = $this->countIssues($report);
                if ($branchIssues > 0) {
                    $this->warn("  Branch {$report['branch_name']}: {$branchIssues} issues");
                }
            }
        }

        $this->info(str_repeat('=', 50));
    }

    /**
     * Generate detailed report
     */
    protected function generateDetailedReport(array $reports): void
    {
        $reportPath = storage_path('app/reports/data_integrity_' . now()->format('Y-m-d_H-i-s') . '.json');
        
        // Ensure reports directory exists
        if (!file_exists(dirname($reportPath))) {
            mkdir(dirname($reportPath), 0755, true);
        }

        file_put_contents($reportPath, json_encode($reports, JSON_PRETTY_PRINT));
        
        $this->info("Detailed report saved to: {$reportPath}");
    }
}