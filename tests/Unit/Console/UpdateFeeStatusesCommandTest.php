<?php

namespace Tests\Unit\Console;

use Tests\TestCase;
use App\Models\Fee;
use App\Models\Student;
use App\Models\Branch;
use App\Models\FeeRecord;
use App\Models\User;
use App\Services\FeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

class UpdateFeeStatusesCommandTest extends TestCase
{
    use RefreshDatabase;

    protected $branch;
    protected $student;
    protected $fee;
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test data
        $this->branch = Branch::factory()->create();
        $this->student = Student::factory()->create(['branch_id' => $this->branch->id]);
        $this->admin = User::factory()->create(['branch_id' => $this->branch->id]);
        
        $this->fee = Fee::factory()->create([
            'branch_id' => $this->branch->id,
            'amount' => 1000.00,
            'type' => 'monthly',
            'status' => 'active'
        ]);

        // Authenticate as admin
        $this->actingAs($this->admin);
    }

    public function test_command_updates_overdue_fees()
    {
        // Create fee record that should be overdue
        $feeRecord = FeeRecord::create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->subDays(5),
            'status' => 'pending',
            'recorded_by' => $this->admin->id,
        ]);

        // Run the command
        $exitCode = Artisan::call('fees:update-statuses');

        $this->assertEquals(0, $exitCode);

        // Check that the fee record was updated to overdue
        $feeRecord->refresh();
        $this->assertEquals('overdue', $feeRecord->status);
    }

    public function test_command_dry_run_shows_what_would_be_updated()
    {
        // Create fee record that should be overdue
        $feeRecord = FeeRecord::create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->subDays(5),
            'status' => 'pending',
            'recorded_by' => $this->admin->id,
        ]);

        // Run the command in dry-run mode
        $exitCode = Artisan::call('fees:update-statuses', ['--dry-run' => true]);

        $this->assertEquals(0, $exitCode);

        // Check that the fee record was NOT updated
        $feeRecord->refresh();
        $this->assertEquals('pending', $feeRecord->status);

        // Check that output contains information about what would be updated
        $output = Artisan::output();
        $this->assertStringContainsString('DRY RUN MODE', $output);
        $this->assertStringContainsString('Records to mark overdue', $output);
    }

    public function test_command_can_filter_by_branch()
    {
        // Create another branch and student
        $branch2 = Branch::factory()->create();
        $student2 = Student::factory()->create(['branch_id' => $branch2->id]);

        // Create fee records in both branches
        $feeRecord1 = FeeRecord::create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->subDays(5),
            'status' => 'pending',
            'recorded_by' => $this->admin->id,
        ]);

        $fee2 = Fee::factory()->create([
            'branch_id' => $branch2->id,
            'amount' => 1000.00,
            'status' => 'active'
        ]);

        $feeRecord2 = FeeRecord::create([
            'student_id' => $student2->id,
            'fee_id' => $fee2->id,
            'amount' => 1000.00,
            'due_date' => now()->subDays(5),
            'status' => 'pending',
            'recorded_by' => $this->admin->id,
        ]);

        // Run command for specific branch only
        $exitCode = Artisan::call('fees:update-statuses', [
            '--branch' => $this->branch->id,
            '--dry-run' => true
        ]);

        $this->assertEquals(0, $exitCode);

        $output = Artisan::output();
        $this->assertStringContainsString($this->student->name, $output);
        $this->assertStringNotContainsString($student2->name, $output);
    }

    public function test_command_handles_errors_gracefully()
    {
        // Create a fee record with invalid data that might cause errors
        $feeRecord = FeeRecord::create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->subDays(5),
            'status' => 'pending',
            'recorded_by' => $this->admin->id,
        ]);

        // Mock the FeeService to throw an exception
        $this->mock(FeeService::class, function ($mock) {
            $mock->shouldReceive('calculateAndUpdateAllFeeStatuses')
                 ->once()
                 ->andThrow(new \Exception('Test error'));
        });

        // Run the command
        $exitCode = Artisan::call('fees:update-statuses');

        $this->assertEquals(1, $exitCode);

        $output = Artisan::output();
        $this->assertStringContainsString('Fee status update failed', $output);
        $this->assertStringContainsString('Test error', $output);
    }

    public function test_command_displays_results_correctly()
    {
        // Create various fee records
        $feeRecord1 = FeeRecord::create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->subDays(5),
            'status' => 'pending',
            'recorded_by' => $this->admin->id,
        ]);

        $student2 = Student::factory()->create(['branch_id' => $this->branch->id]);
        $feeRecord2 = FeeRecord::create([
            'student_id' => $student2->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->addDays(5),
            'status' => 'pending',
            'paid_amount' => 1000.00, // This should become 'paid'
            'recorded_by' => $this->admin->id,
        ]);

        // Run the command
        $exitCode = Artisan::call('fees:update-statuses');

        $this->assertEquals(0, $exitCode);

        $output = Artisan::output();
        $this->assertStringContainsString('Fee Status Update Results', $output);
        $this->assertStringContainsString('Total records processed', $output);
        $this->assertStringContainsString('Updated to overdue', $output);
        $this->assertStringContainsString('Updated to paid', $output);
    }
}