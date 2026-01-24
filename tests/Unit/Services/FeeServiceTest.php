<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\Fee;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\FeeRecord;
use App\Models\User;
use App\Services\FeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

class FeeServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $feeService;
    protected $branch;
    protected $batch;
    protected $student;
    protected $fee;
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->feeService = new FeeService();
        
        // Create test data
        $this->branch = Branch::factory()->create();
        $this->batch = Batch::factory()->create(['branch_id' => $this->branch->id]);
        $this->student = Student::factory()->create(['branch_id' => $this->branch->id]);
        $this->admin = User::factory()->create(['branch_id' => $this->branch->id]);
        
        $this->fee = Fee::factory()->create([
            'branch_id' => $this->branch->id,
            'batch_id' => $this->batch->id,
            'amount' => 1000.00,
            'type' => 'monthly',
            'status' => 'active'
        ]);

        // Enroll student in batch
        $this->student->batches()->attach($this->batch->id, ['enrolled_at' => now()]);
        
        // Authenticate as admin
        Auth::login($this->admin);
    }

    public function test_can_assign_fee_to_student()
    {
        $feeRecord = $this->feeService->assignFeeToStudent($this->fee, $this->student);

        $this->assertInstanceOf(FeeRecord::class, $feeRecord);
        $this->assertEquals($this->fee->id, $feeRecord->fee_id);
        $this->assertEquals($this->student->id, $feeRecord->student_id);
        $this->assertEquals($this->fee->amount, $feeRecord->amount);
        $this->assertEquals('pending', $feeRecord->status);
        $this->assertEquals($this->admin->id, $feeRecord->recorded_by);
    }

    public function test_cannot_assign_same_fee_twice()
    {
        // First assignment should work
        $this->feeService->assignFeeToStudent($this->fee, $this->student);

        // Second assignment should fail
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Fee already assigned to this student');
        
        $this->feeService->assignFeeToStudent($this->fee, $this->student);
    }

    public function test_can_assign_fee_to_batch()
    {
        // Create additional students in the batch
        $student2 = Student::factory()->create(['branch_id' => $this->branch->id]);
        $student3 = Student::factory()->create(['branch_id' => $this->branch->id]);
        
        $student2->batches()->attach($this->batch->id, ['enrolled_at' => now()]);
        $student3->batches()->attach($this->batch->id, ['enrolled_at' => now()]);

        // Check how many students are in the batch
        $studentsInBatch = $this->batch->students()->where('students.status', 'active')->count();
        
        $result = $this->feeService->assignFeeToBatch($this->fee, $this->batch);

        $this->assertIsArray($result);
        $this->assertEquals($studentsInBatch, $result['successful_count']);
        $this->assertEquals(0, $result['error_count']);
        $this->assertCount($studentsInBatch, $result['successful']);
        
        // Verify fee records were created
        $this->assertEquals($studentsInBatch, FeeRecord::where('fee_id', $this->fee->id)->count());
    }

    public function test_can_record_payment()
    {
        $feeRecord = $this->feeService->assignFeeToStudent($this->fee, $this->student);
        
        $paymentData = [
            'amount' => 500.00,
            'payment_method' => 'cash',
            'transaction_id' => 'TXN123',
            'notes' => 'Partial payment'
        ];

        $updatedFeeRecord = $this->feeService->recordPayment($feeRecord, $paymentData);

        $this->assertEquals(500.00, $updatedFeeRecord->paid_amount);
        $this->assertEquals('partial', $updatedFeeRecord->status);
        $this->assertEquals('cash', $updatedFeeRecord->payment_method);
        $this->assertEquals('TXN123', $updatedFeeRecord->transaction_id);
        $this->assertNotNull($updatedFeeRecord->paid_date);
    }

    public function test_can_record_full_payment()
    {
        $feeRecord = $this->feeService->assignFeeToStudent($this->fee, $this->student);
        
        $paymentData = [
            'amount' => 1000.00,
            'payment_method' => 'bank_transfer',
            'transaction_id' => 'TXN456'
        ];

        $updatedFeeRecord = $this->feeService->recordPayment($feeRecord, $paymentData);

        $this->assertEquals(1000.00, $updatedFeeRecord->paid_amount);
        $this->assertEquals('paid', $updatedFeeRecord->status);
        $this->assertEquals('bank_transfer', $updatedFeeRecord->payment_method);
    }

    public function test_cannot_overpay()
    {
        $feeRecord = $this->feeService->assignFeeToStudent($this->fee, $this->student);
        
        $paymentData = [
            'amount' => 1500.00, // More than the fee amount
            'payment_method' => 'cash'
        ];

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Payment amount exceeds remaining fee amount');
        
        $this->feeService->recordPayment($feeRecord, $paymentData);
    }

    public function test_can_get_student_fee_summary()
    {
        // Create multiple fee records for the student
        $fee2 = Fee::factory()->create([
            'branch_id' => $this->branch->id,
            'amount' => 500.00,
            'status' => 'active'
        ]);

        $feeRecord1 = $this->feeService->assignFeeToStudent($this->fee, $this->student);
        $feeRecord2 = $this->feeService->assignFeeToStudent($fee2, $this->student);

        // Make partial payment on first fee
        $this->feeService->recordPayment($feeRecord1, [
            'amount' => 600.00,
            'payment_method' => 'cash'
        ]);

        $summary = $this->feeService->getStudentFeeSummary($this->student);

        $this->assertEquals(1500.00, $summary['total_fees']); // 1000 + 500
        $this->assertEquals(600.00, $summary['total_paid']);
        $this->assertEquals(900.00, $summary['total_pending']); // 400 + 500
        $this->assertEquals(1, $summary['partial_count']);
        $this->assertEquals(1, $summary['pending_count']);
        $this->assertEquals(0, $summary['paid_count']);
    }

    public function test_can_auto_assign_fees_to_student()
    {
        // Create fees applicable to the student's batch
        $batchFee = Fee::factory()->create([
            'branch_id' => $this->branch->id,
            'batch_id' => $this->batch->id,
            'applicable_to' => 'batch',
            'amount' => 800.00,
            'status' => 'active'
        ]);

        $studentFee = Fee::factory()->create([
            'branch_id' => $this->branch->id,
            'applicable_to' => 'student',
            'amount' => 200.00,
            'status' => 'active'
        ]);

        $result = $this->feeService->autoAssignFeesToStudent($this->student);

        $this->assertEquals(3, $result['successful_count']); // Original fee + batch fee + student fee
        $this->assertEquals(0, $result['error_count']);
        
        // Verify fee records were created
        $this->assertEquals(3, FeeRecord::where('student_id', $this->student->id)->count());
    }

    public function test_calculates_due_date_correctly()
    {
        $monthlyFee = Fee::factory()->create([
            'branch_id' => $this->branch->id,
            'type' => 'monthly',
            'status' => 'active'
        ]);

        $quarterlyFee = Fee::factory()->create([
            'branch_id' => $this->branch->id,
            'type' => 'quarterly',
            'status' => 'active'
        ]);

        $yearlyFee = Fee::factory()->create([
            'branch_id' => $this->branch->id,
            'type' => 'yearly',
            'status' => 'active'
        ]);

        $monthlyRecord = $this->feeService->assignFeeToStudent($monthlyFee, $this->student);
        $quarterlyRecord = $this->feeService->assignFeeToStudent($quarterlyFee, $this->student);
        $yearlyRecord = $this->feeService->assignFeeToStudent($yearlyFee, $this->student);

        // Check that due dates are calculated correctly
        $this->assertTrue($monthlyRecord->due_date->greaterThan(now()->addDays(25)));
        $this->assertTrue($monthlyRecord->due_date->lessThan(now()->addDays(35)));
        
        $this->assertTrue($quarterlyRecord->due_date->greaterThan(now()->addDays(85)));
        $this->assertTrue($quarterlyRecord->due_date->lessThan(now()->addDays(95)));
        
        $this->assertTrue($yearlyRecord->due_date->greaterThan(now()->addDays(360)));
        $this->assertTrue($yearlyRecord->due_date->lessThan(now()->addDays(370)));
    }

    public function test_can_calculate_and_update_all_fee_statuses()
    {
        // Create fee records with different scenarios
        $feeRecord1 = $this->feeService->assignFeeToStudent($this->fee, $this->student);
        
        $student2 = Student::factory()->create(['branch_id' => $this->branch->id]);
        $feeRecord2 = $this->feeService->assignFeeToStudent($this->fee, $student2);
        
        // Make one overdue by setting past due date
        $feeRecord1->update(['due_date' => now()->subDays(5)]);
        
        // Make partial payment on another
        $this->feeService->recordPayment($feeRecord2, [
            'amount' => 500.00,
            'payment_method' => 'cash'
        ]);

        $results = $this->feeService->calculateAndUpdateAllFeeStatuses();

        $this->assertIsArray($results);
        $this->assertArrayHasKey('updated_to_overdue', $results);
        $this->assertArrayHasKey('updated_to_paid', $results);
        $this->assertArrayHasKey('updated_to_partial', $results);
        $this->assertArrayHasKey('total_processed', $results);
        $this->assertArrayHasKey('errors', $results);

        // Verify the overdue record was updated
        $feeRecord1->refresh();
        $this->assertEquals('overdue', $feeRecord1->status);
    }

    public function test_can_calculate_fee_status_correctly()
    {
        $feeRecord = $this->feeService->assignFeeToStudent($this->fee, $this->student);

        // Test pending status (no payment, not overdue)
        $status = $this->feeService->calculateFeeStatus($feeRecord);
        $this->assertEquals('pending', $status);

        // Test overdue status (no payment, past due date)
        $feeRecord->update(['due_date' => now()->subDays(1)]);
        $status = $this->feeService->calculateFeeStatus($feeRecord);
        $this->assertEquals('overdue', $status);

        // Test partial status (some payment)
        $feeRecord->update(['paid_amount' => 500.00]);
        $status = $this->feeService->calculateFeeStatus($feeRecord);
        $this->assertEquals('partial', $status);

        // Test paid status (full payment)
        $feeRecord->update(['paid_amount' => 1000.00]);
        $status = $this->feeService->calculateFeeStatus($feeRecord);
        $this->assertEquals('paid', $status);
    }

    public function test_can_get_owner_dashboard_fee_summary()
    {
        // Create multiple fee records with different statuses
        $feeRecord1 = $this->feeService->assignFeeToStudent($this->fee, $this->student);
        
        $student2 = Student::factory()->create(['branch_id' => $this->branch->id]);
        $feeRecord2 = $this->feeService->assignFeeToStudent($this->fee, $student2);
        
        // Make payment on one record
        $this->feeService->recordPayment($feeRecord1, [
            'amount' => 1000.00,
            'payment_method' => 'cash'
        ]);

        $summary = $this->feeService->getOwnerDashboardFeeSummary($this->branch->id);

        $this->assertIsArray($summary);
        $this->assertArrayHasKey('total_fees_amount', $summary);
        $this->assertArrayHasKey('total_collected', $summary);
        $this->assertArrayHasKey('total_pending', $summary);
        $this->assertArrayHasKey('collection_percentage', $summary);
        $this->assertArrayHasKey('pending_count', $summary);
        $this->assertArrayHasKey('paid_count', $summary);

        $this->assertEquals(2000.00, $summary['total_fees_amount']); // 2 records × 1000
        $this->assertEquals(1000.00, $summary['total_collected']);
        $this->assertEquals(1000.00, $summary['total_pending']);
        $this->assertEquals(50.0, $summary['collection_percentage']);
        $this->assertEquals(1, $summary['paid_count']);
        $this->assertEquals(1, $summary['pending_count']);
    }

    public function test_can_get_fee_collection_report()
    {
        // Create fee records
        $feeRecord1 = $this->feeService->assignFeeToStudent($this->fee, $this->student);
        
        $student2 = Student::factory()->create(['branch_id' => $this->branch->id]);
        $feeRecord2 = $this->feeService->assignFeeToStudent($this->fee, $student2);

        // Make payment on one
        $this->feeService->recordPayment($feeRecord1, [
            'amount' => 600.00,
            'payment_method' => 'bank_transfer'
        ]);

        $filters = ['branch_id' => $this->branch->id];
        $report = $this->feeService->getFeeCollectionReport($filters);

        $this->assertIsArray($report);
        $this->assertArrayHasKey('records', $report);
        $this->assertArrayHasKey('summary', $report);
        $this->assertArrayHasKey('by_status', $report);
        $this->assertArrayHasKey('by_month', $report);

        $this->assertEquals(2, $report['summary']['total_records']);
        $this->assertEquals(2000.00, $report['summary']['total_amount']);
        $this->assertEquals(600.00, $report['summary']['total_collected']);
        $this->assertEquals(1400.00, $report['summary']['total_pending']);
    }

    public function test_can_get_fee_analytics()
    {
        // Create fee records with payments
        $feeRecord1 = $this->feeService->assignFeeToStudent($this->fee, $this->student);
        
        $student2 = Student::factory()->create(['branch_id' => $this->branch->id]);
        $feeRecord2 = $this->feeService->assignFeeToStudent($this->fee, $student2);

        // Make payments
        $this->feeService->recordPayment($feeRecord1, [
            'amount' => 1000.00,
            'payment_method' => 'cash'
        ]);

        // Make overdue record
        $feeRecord2->update(['due_date' => now()->subDays(10), 'status' => 'overdue']);

        $analytics = $this->feeService->getFeeAnalytics($this->branch->id);

        $this->assertIsArray($analytics);
        $this->assertArrayHasKey('monthly_collections', $analytics);
        $this->assertArrayHasKey('payment_methods', $analytics);
        $this->assertArrayHasKey('average_payment_delay', $analytics);
        $this->assertArrayHasKey('top_defaulters', $analytics);

        // Check payment methods
        $this->assertArrayHasKey('cash', $analytics['payment_methods']);
        $this->assertEquals(1, $analytics['payment_methods']['cash']['count']);
        $this->assertEquals(1000.00, $analytics['payment_methods']['cash']['amount']);

        // Check top defaulters
        $this->assertCount(1, $analytics['top_defaulters']);
        $this->assertEquals($student2->id, $analytics['top_defaulters'][0]['student_id']);
    }

    public function test_can_generate_fee_reminders()
    {
        // Create fee records
        $feeRecord1 = $this->feeService->assignFeeToStudent($this->fee, $this->student);
        
        $student2 = Student::factory()->create(['branch_id' => $this->branch->id]);
        $feeRecord2 = $this->feeService->assignFeeToStudent($this->fee, $student2);

        // Make one due soon
        $feeRecord1->update(['due_date' => now()->addDays(3)]);
        
        // Make one overdue
        $feeRecord2->update(['due_date' => now()->subDays(5), 'status' => 'overdue']);

        // Test due soon reminders
        $dueSoonReminders = $this->feeService->generateFeeReminders(['type' => 'due_soon']);
        $this->assertIsArray($dueSoonReminders);
        $this->assertArrayHasKey('reminders', $dueSoonReminders);
        $this->assertArrayHasKey('count', $dueSoonReminders);
        $this->assertEquals(1, $dueSoonReminders['count']);

        // Test overdue reminders
        $overdueReminders = $this->feeService->generateFeeReminders(['type' => 'overdue']);
        $this->assertEquals(1, $overdueReminders['count']);

        // Test all reminders
        $allReminders = $this->feeService->generateFeeReminders(['type' => 'all']);
        $this->assertEquals(2, $allReminders['count']);

        // Check reminder structure
        $reminder = $dueSoonReminders['reminders']->first();
        $this->assertArrayHasKey('fee_record_id', $reminder);
        $this->assertArrayHasKey('student_name', $reminder);
        $this->assertArrayHasKey('amount_due', $reminder);
        $this->assertArrayHasKey('reminder_message', $reminder);
    }
}