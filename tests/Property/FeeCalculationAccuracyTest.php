<?php

namespace Tests\Property;

use Tests\TestCase;
use App\Services\FeeService;
use App\Models\Fee;
use App\Models\FeeRecord;
use App\Models\Student;
use App\Models\Batch;
use App\Models\User;
use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

/**
 * **Feature: education-management-system, Property 11: Fee Calculation Accuracy**
 * **Validates: Requirements 6.4, 6.6**
 * 
 * Property-based test to verify that fee status calculations (Paid, Due, Overdue) are accurate
 * across all possible combinations of payment amounts, due dates, and payment scenarios.
 */
class FeeCalculationAccuracyTest extends TestCase
{
    use RefreshDatabase;

    protected FeeService $feeService;
    protected Student $student;
    protected Batch $batch;
    protected User $admin;
    protected Branch $branch;
    protected Fee $fee;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'teacher']);
        \Spatie\Permission\Models\Role::create(['name' => 'admin']);
        \Spatie\Permission\Models\Role::create(['name' => 'owner']);
        
        $this->feeService = new FeeService();
        
        // Create test data
        $this->branch = Branch::factory()->create();
        $this->admin = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->admin->assignRole('admin');
        
        $this->batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
        ]);
        
        $this->student = Student::factory()->active()->create(['branch_id' => $this->branch->id]);
        $this->student->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
        
        $this->fee = Fee::factory()->active()->create([
            'branch_id' => $this->branch->id,
            'amount' => 1000.00,
        ]);
        
        // Authenticate as admin
        Auth::login($this->admin);
    }

    /**
     * Property: For any fee record with payment amounts and due dates, the calculated status
     * (Paid, Due, Overdue) should accurately reflect the payment state and timing.
     * 
     * This property tests that fee status calculations are mathematically correct across
     * various combinations of payment amounts, due dates, and payment scenarios.
     */
    public function test_fee_status_calculation_accuracy_property()
    {
        // Run property test with multiple iterations
        for ($iteration = 0; $iteration < 100; $iteration++) {
            $this->runSingleFeeStatusCalculationTest($iteration);
        }
    }

    private function runSingleFeeStatusCalculationTest(int $seed): void
    {
        // Use seed for reproducible randomness
        mt_srand($seed);
        
        // Clear previous fee records
        FeeRecord::where('student_id', $this->student->id)->delete();
        
        // Generate random fee record data
        $feeAmount = mt_rand(100, 5000) / 100; // Random amount between 1.00 and 50.00
        $paidAmount = mt_rand(0, $feeAmount * 100) / 100; // Random paid amount between 0 and fee amount
        
        // Generate random due date (past, present, or future)
        $daysOffset = mt_rand(-60, 60); // -60 to +60 days from today
        $dueDate = Carbon::today()->addDays($daysOffset);
        
        // Create fee record
        $feeRecord = FeeRecord::factory()->create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => $feeAmount,
            'paid_amount' => $paidAmount,
            'due_date' => $dueDate,
            'recorded_by' => $this->admin->id,
        ]);
        
        // Calculate expected status based on business rules
        $expectedStatus = $this->calculateExpectedStatus($feeAmount, $paidAmount, $dueDate);
        
        // Test the service method
        $calculatedStatus = $this->feeService->calculateFeeStatus($feeRecord);
        
        $this->assertEquals(
            $expectedStatus,
            $calculatedStatus,
            "Fee status calculation failed for iteration {$seed}. " .
            "Amount: {$feeAmount}, Paid: {$paidAmount}, Due: {$dueDate->format('Y-m-d')}, " .
            "Expected: {$expectedStatus}, Got: {$calculatedStatus}"
        );
        
        // Test that the model's updateStatus method produces the same result
        $feeRecord->updateStatus();
        $this->assertEquals(
            $expectedStatus,
            $feeRecord->status,
            "FeeRecord updateStatus method failed for iteration {$seed}. " .
            "Amount: {$feeAmount}, Paid: {$paidAmount}, Due: {$dueDate->format('Y-m-d')}, " .
            "Expected: {$expectedStatus}, Got: {$feeRecord->status}"
        );
        
        // Test helper methods consistency
        $this->assertEquals($expectedStatus === 'paid', $feeRecord->isPaid(),
            "isPaid() method inconsistent for iteration {$seed}");
        $this->assertEquals($expectedStatus === 'pending', $feeRecord->isPending(),
            "isPending() method inconsistent for iteration {$seed}");
        $this->assertEquals($expectedStatus === 'partial', $feeRecord->isPartial(),
            "isPartial() method inconsistent for iteration {$seed}");
        
        // Test overdue detection - the isOverdue method checks both status and due date using now()
        $isOverdueExpected = ($expectedStatus === 'overdue') || 
                           ($dueDate < now() && in_array($expectedStatus, ['pending', 'partial']));
        $this->assertEquals($isOverdueExpected, $feeRecord->isOverdue(),
            "isOverdue() method inconsistent for iteration {$seed}. " .
            "Expected status: {$expectedStatus}, Due date: {$dueDate->format('Y-m-d')}, Now: " . now()->format('Y-m-d H:i:s'));
        
        // Test remaining amount calculation
        $expectedRemainingAmount = $feeAmount - $paidAmount;
        $this->assertEqualsWithDelta($expectedRemainingAmount, $feeRecord->getRemainingAmount(), 0.01,
            "getRemainingAmount() calculation failed for iteration {$seed}");
        
        // Test payment percentage calculation
        $expectedPercentage = $feeAmount > 0 ? round(($paidAmount / $feeAmount) * 100, 2) : 0;
        $this->assertEquals($expectedPercentage, $feeRecord->getPaymentPercentage(),
            "getPaymentPercentage() calculation failed for iteration {$seed}");
    }

    /**
     * Calculate expected status based on business rules
     */
    private function calculateExpectedStatus(float $amount, float $paidAmount, Carbon $dueDate): string
    {
        // If fully paid
        if ($paidAmount >= $amount) {
            return 'paid';
        }
        
        // If partially paid
        if ($paidAmount > 0) {
            return 'partial';
        }
        
        // If overdue (no payment and past due date)
        if ($dueDate < now()) {
            return 'overdue';
        }
        
        // Default to pending
        return 'pending';
    }

    /**
     * Property: Payment recording should accurately update fee record status and amounts
     * across all valid payment scenarios.
     */
    public function test_payment_recording_accuracy_property()
    {
        for ($iteration = 0; $iteration < 100; $iteration++) {
            $this->runSinglePaymentRecordingTest($iteration);
        }
    }

    private function runSinglePaymentRecordingTest(int $seed): void
    {
        mt_srand($seed);
        
        // Clear previous fee records
        FeeRecord::where('student_id', $this->student->id)->delete();
        
        // Generate random fee record
        $feeAmount = mt_rand(100, 5000) / 100; // Random amount between 1.00 and 50.00
        $initialPaidAmount = mt_rand(0, $feeAmount * 50) / 100; // Up to 50% initially paid
        
        $feeRecord = FeeRecord::factory()->create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => $feeAmount,
            'paid_amount' => $initialPaidAmount,
            'due_date' => Carbon::today()->addDays(mt_rand(-30, 30)),
            'recorded_by' => $this->admin->id,
        ]);
        
        // Generate random payment amount (within valid range)
        $remainingAmount = $feeAmount - $initialPaidAmount;
        $paymentAmount = mt_rand(1, $remainingAmount * 100) / 100; // Random payment up to remaining amount
        
        $paymentData = [
            'amount' => $paymentAmount,
            'payment_method' => 'cash',
            'transaction_id' => 'TXN' . $seed, // Use seed for consistent transaction ID
            'notes' => 'Test payment',
        ];
        
        // Calculate expected values after payment
        $expectedPaidAmount = $initialPaidAmount + $paymentAmount;
        $expectedStatus = $this->calculateExpectedStatus($feeAmount, $expectedPaidAmount, $feeRecord->due_date);
        
        // Record payment
        $updatedFeeRecord = $this->feeService->recordPayment($feeRecord, $paymentData);
        
        // Verify payment was recorded correctly
        $this->assertEqualsWithDelta($expectedPaidAmount, $updatedFeeRecord->paid_amount, 0.01,
            "Paid amount calculation failed for iteration {$seed}. " .
            "Initial: {$initialPaidAmount}, Payment: {$paymentAmount}, Expected: {$expectedPaidAmount}, Got: {$updatedFeeRecord->paid_amount}");
        
        $this->assertEquals($expectedStatus, $updatedFeeRecord->status,
            "Status calculation after payment failed for iteration {$seed}. " .
            "Amount: {$feeAmount}, Paid: {$expectedPaidAmount}, Expected: {$expectedStatus}, Got: {$updatedFeeRecord->status}");
        
        $this->assertEquals('cash', $updatedFeeRecord->payment_method,
            "Payment method not recorded correctly for iteration {$seed}");
        
        $this->assertEquals('TXN' . $seed, $updatedFeeRecord->transaction_id,
            "Transaction ID not recorded correctly for iteration {$seed}");
        
        // Verify paid date is set appropriately
        if ($expectedPaidAmount > 0) {
            $this->assertNotNull($updatedFeeRecord->paid_date,
                "Paid date should be set when payment is made for iteration {$seed}");
        }
        
        // Verify remaining amount calculation
        $expectedRemainingAmount = $feeAmount - $expectedPaidAmount;
        $this->assertEqualsWithDelta($expectedRemainingAmount, $updatedFeeRecord->getRemainingAmount(), 0.01,
            "Remaining amount calculation failed after payment for iteration {$seed}");
    }

    /**
     * Property: Student fee summaries should accurately aggregate all fee records
     * and maintain mathematical consistency.
     */
    public function test_student_fee_summary_accuracy_property()
    {
        for ($iteration = 0; $iteration < 50; $iteration++) {
            $this->runSingleStudentFeeSummaryTest($iteration);
        }
    }

    private function runSingleStudentFeeSummaryTest(int $seed): void
    {
        mt_srand($seed);
        
        // Clear previous fee records
        FeeRecord::where('student_id', $this->student->id)->delete();
        
        // Generate random number of fee records
        $numFeeRecords = mt_rand(1, 10);
        $feeRecords = [];
        
        $expectedTotalFees = 0;
        $expectedTotalPaid = 0;
        $expectedTotalPending = 0;
        $expectedOverdueAmount = 0;
        $expectedCounts = [
            'pending' => 0,
            'paid' => 0,
            'overdue' => 0,
            'partial' => 0,
        ];
        
        for ($i = 0; $i < $numFeeRecords; $i++) {
            $feeAmount = mt_rand(100, 2000) / 100;
            $paidAmount = mt_rand(0, $feeAmount * 100) / 100;
            $daysOffset = mt_rand(-60, 60);
            $dueDate = Carbon::today()->addDays($daysOffset);
            
            $status = $this->calculateExpectedStatus($feeAmount, $paidAmount, $dueDate);
            
            $feeRecord = FeeRecord::factory()->create([
                'student_id' => $this->student->id,
                'fee_id' => Fee::factory()->active()->create(['branch_id' => $this->branch->id])->id,
                'amount' => $feeAmount,
                'paid_amount' => $paidAmount,
                'due_date' => $dueDate,
                'status' => $status,
                'recorded_by' => $this->admin->id,
            ]);
            
            $feeRecords[] = $feeRecord;
            
            // Calculate expected summary values
            $expectedTotalFees += $feeAmount;
            $expectedTotalPaid += $paidAmount;
            
            if ($status !== 'paid') {
                $expectedTotalPending += ($feeAmount - $paidAmount);
            }
            
            if ($status === 'overdue') {
                $expectedOverdueAmount += ($feeAmount - $paidAmount);
            }
            
            $expectedCounts[$status]++;
        }
        
        // Get summary from service
        $summary = $this->feeService->getStudentFeeSummary($this->student);
        
        // Verify all summary calculations
        $this->assertEqualsWithDelta($expectedTotalFees, $summary['total_fees'], 0.01,
            "Total fees calculation failed for iteration {$seed}. Expected: {$expectedTotalFees}, Got: {$summary['total_fees']}");
        
        $this->assertEqualsWithDelta($expectedTotalPaid, $summary['total_paid'], 0.01,
            "Total paid calculation failed for iteration {$seed}. Expected: {$expectedTotalPaid}, Got: {$summary['total_paid']}");
        
        $this->assertEqualsWithDelta($expectedTotalPending, $summary['total_pending'], 0.01,
            "Total pending calculation failed for iteration {$seed}. Expected: {$expectedTotalPending}, Got: {$summary['total_pending']}");
        
        $this->assertEqualsWithDelta($expectedOverdueAmount, $summary['overdue_amount'], 0.01,
            "Overdue amount calculation failed for iteration {$seed}. Expected: {$expectedOverdueAmount}, Got: {$summary['overdue_amount']}");
        
        // Verify status counts
        foreach ($expectedCounts as $status => $expectedCount) {
            $actualCount = $summary[$status . '_count'];
            $this->assertEquals($expectedCount, $actualCount,
                "Count for status '{$status}' failed for iteration {$seed}. Expected: {$expectedCount}, Got: {$actualCount}");
        }
        
        // Verify mathematical consistency
        $totalStatusCounts = $summary['pending_count'] + $summary['paid_count'] + 
                           $summary['overdue_count'] + $summary['partial_count'];
        $this->assertEquals($numFeeRecords, $totalStatusCounts,
            "Sum of status counts does not equal total fee records for iteration {$seed}");
        
        // Verify that total_paid + total_pending = total_fees (with floating point tolerance)
        $calculatedTotal = $summary['total_paid'] + $summary['total_pending'];
        $this->assertEqualsWithDelta($summary['total_fees'], $calculatedTotal, 0.01,
            "Total paid + total pending does not equal total fees for iteration {$seed}. " .
            "Total fees: {$summary['total_fees']}, Paid: {$summary['total_paid']}, Pending: {$summary['total_pending']}");
    }

    /**
     * Property: Owner dashboard fee summaries should accurately aggregate data across
     * all students and maintain mathematical consistency.
     */
    public function test_owner_dashboard_fee_summary_accuracy_property()
    {
        for ($iteration = 0; $iteration < 30; $iteration++) {
            $this->runSingleOwnerDashboardSummaryTest($iteration);
        }
    }

    private function runSingleOwnerDashboardSummaryTest(int $seed): void
    {
        mt_srand($seed);
        
        // Clear previous fee records
        FeeRecord::query()->delete();
        
        // Create multiple students
        $numStudents = mt_rand(2, 8);
        $students = Student::factory()->count($numStudents)->active()->create(['branch_id' => $this->branch->id]);
        
        $expectedTotalFeesAmount = 0;
        $expectedTotalCollected = 0;
        $expectedTotalPending = 0;
        $expectedTotalOverdue = 0;
        $expectedCounts = [
            'pending' => 0,
            'paid' => 0,
            'overdue' => 0,
            'partial' => 0,
        ];
        $expectedTodayCollections = 0;
        $expectedTodayPaymentsCount = 0;
        $studentsWithDues = [];
        
        foreach ($students as $student) {
            // Create random number of fee records for each student
            $numFeeRecords = mt_rand(1, 5);
            
            for ($i = 0; $i < $numFeeRecords; $i++) {
                $feeAmount = mt_rand(100, 2000) / 100;
                $paidAmount = mt_rand(0, $feeAmount * 100) / 100;
                $daysOffset = mt_rand(-60, 60);
                $dueDate = Carbon::today()->addDays($daysOffset);
                
                $status = $this->calculateExpectedStatus($feeAmount, $paidAmount, $dueDate);
                
                // Randomly set some payments as today's payments
                $paidDate = null;
                $isTodayPayment = false;
                if ($paidAmount > 0) {
                    $isTodayPayment = mt_rand(1, 100) <= 30; // 30% chance of being today's payment
                    $paidDate = $isTodayPayment ? Carbon::today() : Carbon::today()->subDays(mt_rand(1, 30));
                }
                
                $feeRecord = FeeRecord::factory()->create([
                    'student_id' => $student->id,
                    'fee_id' => Fee::factory()->active()->create(['branch_id' => $this->branch->id])->id,
                    'amount' => $feeAmount,
                    'paid_amount' => $paidAmount,
                    'due_date' => $dueDate,
                    'paid_date' => $paidDate,
                    'status' => $status,
                    'recorded_by' => $this->admin->id,
                ]);
                
                // Calculate expected values
                $expectedTotalFeesAmount += $feeAmount;
                $expectedTotalCollected += $paidAmount;
                
                if ($status !== 'paid') {
                    $expectedTotalPending += ($feeAmount - $paidAmount);
                    $studentsWithDues[] = $student->id;
                }
                
                if ($status === 'overdue') {
                    $expectedTotalOverdue += ($feeAmount - $paidAmount);
                }
                
                $expectedCounts[$status]++;
                
                if ($isTodayPayment) {
                    $expectedTodayCollections += $paidAmount;
                    $expectedTodayPaymentsCount++;
                }
            }
        }
        
        $expectedStudentsWithDues = count(array_unique($studentsWithDues));
        $expectedCollectionPercentage = $expectedTotalFeesAmount > 0 
            ? round(($expectedTotalCollected / $expectedTotalFeesAmount) * 100, 2) 
            : 0;
        
        // Get summary from service
        $summary = $this->feeService->getOwnerDashboardFeeSummary($this->branch->id);
        
        // Verify main totals
        $this->assertEqualsWithDelta($expectedTotalFeesAmount, $summary['total_fees_amount'], 0.01,
            "Total fees amount calculation failed for iteration {$seed}");
        
        $this->assertEqualsWithDelta($expectedTotalCollected, $summary['total_collected'], 0.01,
            "Total collected calculation failed for iteration {$seed}");
        
        $this->assertEqualsWithDelta($expectedTotalPending, $summary['total_pending'], 0.01,
            "Total pending calculation failed for iteration {$seed}");
        
        $this->assertEqualsWithDelta($expectedTotalOverdue, $summary['total_overdue'], 0.01,
            "Total overdue calculation failed for iteration {$seed}");
        
        $this->assertEquals($expectedCollectionPercentage, $summary['collection_percentage'],
            "Collection percentage calculation failed for iteration {$seed}");
        
        // Verify status counts
        foreach ($expectedCounts as $status => $expectedCount) {
            $actualCount = $summary[$status . '_count'];
            $this->assertEquals($expectedCount, $actualCount,
                "Count for status '{$status}' failed for iteration {$seed}");
        }
        
        // Verify today's collections
        $this->assertEqualsWithDelta($expectedTodayCollections, $summary['today_collections'], 0.01,
            "Today's collections calculation failed for iteration {$seed}");
        
        $this->assertEquals($expectedTodayPaymentsCount, $summary['today_payments_count'],
            "Today's payments count calculation failed for iteration {$seed}");
        
        // Verify students with dues
        $this->assertEquals($expectedStudentsWithDues, $summary['students_with_dues'],
            "Students with dues count calculation failed for iteration {$seed}");
        
        // Verify mathematical consistency
        $totalStatusCounts = $summary['pending_count'] + $summary['paid_count'] + 
                           $summary['overdue_count'] + $summary['partial_count'];
        $this->assertGreaterThan(0, $totalStatusCounts,
            "Total status counts should be greater than 0 for iteration {$seed}");
        
        // Clean up students
        foreach ($students as $student) {
            $student->delete();
        }
    }

    /**
     * Property: Bulk fee status updates should maintain accuracy and consistency
     * across all fee records.
     */
    public function test_bulk_fee_status_update_accuracy_property()
    {
        for ($iteration = 0; $iteration < 20; $iteration++) {
            $this->runSingleBulkFeeStatusUpdateTest($iteration);
        }
    }

    private function runSingleBulkFeeStatusUpdateTest(int $seed): void
    {
        mt_srand($seed);
        
        // Clear previous fee records
        FeeRecord::query()->delete();
        
        // Create multiple fee records with various statuses
        $numFeeRecords = mt_rand(5, 20);
        $feeRecords = [];
        $expectedUpdates = [
            'updated_to_overdue' => 0,
            'updated_to_paid' => 0,
            'updated_to_partial' => 0,
        ];
        
        for ($i = 0; $i < $numFeeRecords; $i++) {
            $feeAmount = mt_rand(100, 2000) / 100;
            $paidAmount = mt_rand(0, $feeAmount * 100) / 100;
            $daysOffset = mt_rand(-60, 60);
            $dueDate = Carbon::today()->addDays($daysOffset);
            
            // Set initial status (might be incorrect to test the update)
            $initialStatus = ['pending', 'partial', 'overdue'][mt_rand(0, 2)];
            $correctStatus = $this->calculateExpectedStatus($feeAmount, $paidAmount, $dueDate);
            
            $feeRecord = FeeRecord::factory()->create([
                'student_id' => Student::factory()->active()->create(['branch_id' => $this->branch->id])->id,
                'fee_id' => Fee::factory()->active()->create(['branch_id' => $this->branch->id])->id,
                'amount' => $feeAmount,
                'paid_amount' => $paidAmount,
                'due_date' => $dueDate,
                'status' => $initialStatus,
                'recorded_by' => $this->admin->id,
            ]);
            
            $feeRecords[] = $feeRecord;
            
            // Track expected updates
            if ($initialStatus !== $correctStatus) {
                switch ($correctStatus) {
                    case 'overdue':
                        $expectedUpdates['updated_to_overdue']++;
                        break;
                    case 'paid':
                        $expectedUpdates['updated_to_paid']++;
                        break;
                    case 'partial':
                        $expectedUpdates['updated_to_partial']++;
                        break;
                }
            }
        }
        
        // Run bulk update
        $results = $this->feeService->calculateAndUpdateAllFeeStatuses();
        
        // Verify results structure
        $this->assertIsArray($results);
        $this->assertArrayHasKey('updated_to_overdue', $results);
        $this->assertArrayHasKey('updated_to_paid', $results);
        $this->assertArrayHasKey('updated_to_partial', $results);
        $this->assertArrayHasKey('total_processed', $results);
        $this->assertArrayHasKey('errors', $results);
        
        // Verify that all records were processed
        $this->assertEquals($numFeeRecords, $results['total_processed'],
            "Total processed count mismatch for iteration {$seed}");
        
        // Verify no errors occurred
        $this->assertEmpty($results['errors'],
            "Unexpected errors occurred during bulk update for iteration {$seed}");
        
        // Verify that all fee records now have correct status
        foreach ($feeRecords as $feeRecord) {
            $feeRecord->refresh();
            $expectedStatus = $this->calculateExpectedStatus(
                $feeRecord->amount, 
                $feeRecord->paid_amount, 
                $feeRecord->due_date
            );
            
            $this->assertEquals($expectedStatus, $feeRecord->status,
                "Fee record status not updated correctly for iteration {$seed}. " .
                "Record ID: {$feeRecord->id}, Expected: {$expectedStatus}, Got: {$feeRecord->status}");
        }
        
        // Clean up
        foreach ($feeRecords as $feeRecord) {
            $feeRecord->student->delete();
            $feeRecord->fee->delete();
            $feeRecord->delete();
        }
    }
}