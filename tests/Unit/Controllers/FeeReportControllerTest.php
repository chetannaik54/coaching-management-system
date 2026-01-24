<?php

namespace Tests\Unit\Controllers;

use Tests\TestCase;
use App\Models\Fee;
use App\Models\Student;
use App\Models\Branch;
use App\Models\FeeRecord;
use App\Models\User;
use App\Services\FeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class FeeReportControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $branch;
    protected $student;
    protected $fee;
    protected $admin;
    protected $owner;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles and permissions
        $adminRole = Role::create(['name' => 'admin']);
        $ownerRole = Role::create(['name' => 'owner']);
        
        // Create permissions
        $permissions = [
            'reports.view',
            'reports.export',
            'fees.manage',
            'payments.record',
            'payments.view'
        ];
        
        foreach ($permissions as $permission) {
            \Spatie\Permission\Models\Permission::create(['name' => $permission]);
        }
        
        // Assign permissions to roles
        $adminRole->givePermissionTo(['reports.view', 'reports.export', 'fees.manage', 'payments.record', 'payments.view']);
        $ownerRole->givePermissionTo(['reports.view', 'reports.export', 'fees.manage', 'payments.record', 'payments.view']);
        
        // Create test data
        $this->branch = Branch::factory()->create();
        $this->student = Student::factory()->create(['branch_id' => $this->branch->id]);
        
        $this->admin = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->admin->assignRole('admin');
        
        $this->owner = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->owner->assignRole('owner');
        
        $this->fee = Fee::factory()->create([
            'branch_id' => $this->branch->id,
            'amount' => 1000.00,
            'type' => 'monthly',
            'status' => 'active'
        ]);
    }

    public function test_index_displays_fee_reports_dashboard()
    {
        // Create some fee records
        $feeRecord = FeeRecord::create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->addDays(30),
            'status' => 'pending',
            'recorded_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)
                         ->get(route('fees.reports.index'));

        $response->assertStatus(200);
        $response->assertViewIs('fees.reports.index');
        $response->assertViewHas(['summary', 'recentCollections', 'overdueRecords']);
    }

    public function test_collection_report_displays_with_filters()
    {
        // Create fee records
        $feeRecord = FeeRecord::create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->addDays(30),
            'status' => 'pending',
            'recorded_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)
                         ->get(route('fees.reports.collection', [
                             'status' => 'pending',
                             'date_from' => now()->subDays(30)->format('Y-m-d'),
                             'date_to' => now()->addDays(30)->format('Y-m-d')
                         ]));

        $response->assertStatus(200);
        $response->assertViewIs('fees.reports.collection');
        $response->assertViewHas(['report', 'filters', 'branches', 'batches']);
    }

    public function test_outstanding_dues_report_displays_correctly()
    {
        // Create overdue fee record
        $feeRecord = FeeRecord::create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->subDays(5),
            'status' => 'overdue',
            'recorded_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)
                         ->get(route('fees.reports.outstanding'));

        $response->assertStatus(200);
        $response->assertViewIs('fees.reports.outstanding');
        $response->assertViewHas(['outstandingRecords', 'summary', 'branches', 'batches']);
    }

    public function test_outstanding_dues_can_filter_overdue_only()
    {
        // Create both pending and overdue records
        $pendingRecord = FeeRecord::create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->addDays(5),
            'status' => 'pending',
            'recorded_by' => $this->admin->id,
        ]);

        $student2 = Student::factory()->create(['branch_id' => $this->branch->id]);
        $overdueRecord = FeeRecord::create([
            'student_id' => $student2->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->subDays(5),
            'status' => 'overdue',
            'recorded_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)
                         ->get(route('fees.reports.outstanding', ['overdue_only' => '1']));

        $response->assertStatus(200);
        
        // Check that only overdue records are shown
        $outstandingRecords = $response->viewData('outstandingRecords');
        $this->assertEquals(1, $outstandingRecords->count());
        $this->assertEquals('overdue', $outstandingRecords->first()->status);
    }

    public function test_analytics_displays_fee_analytics()
    {
        // Create fee records with payments
        $feeRecord = FeeRecord::create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->addDays(30),
            'status' => 'paid',
            'paid_amount' => 1000.00,
            'paid_date' => now(),
            'payment_method' => 'cash',
            'recorded_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)
                         ->get(route('fees.reports.analytics'));

        $response->assertStatus(200);
        $response->assertViewIs('fees.reports.analytics');
        $response->assertViewHas('analytics');
    }

    public function test_generate_reminders_creates_reminder_data()
    {
        // Create overdue fee record
        $feeRecord = FeeRecord::create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->subDays(5),
            'status' => 'overdue',
            'recorded_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)
                         ->get(route('fees.reports.reminders', [
                             'type' => 'overdue',
                             'days_ahead' => 7
                         ]));

        $response->assertStatus(200);
        $response->assertViewIs('fees.reports.reminders');
        $response->assertViewHas('reminderData');
        
        $reminderData = $response->viewData('reminderData');
        $this->assertEquals(1, $reminderData['count']);
        $this->assertEquals('overdue', $reminderData['type']);
    }

    public function test_update_statuses_updates_fee_statuses()
    {
        // Create overdue fee record
        $feeRecord = FeeRecord::create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->subDays(5),
            'status' => 'pending', // Should become overdue
            'recorded_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)
                         ->post(route('fees.reports.update-statuses'));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Check that the fee record was updated
        $feeRecord->refresh();
        $this->assertEquals('overdue', $feeRecord->status);
    }

    public function test_collection_report_export_returns_csv()
    {
        // Create fee record
        $feeRecord = FeeRecord::create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000.00,
            'due_date' => now()->addDays(30),
            'status' => 'pending',
            'recorded_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)
                         ->get(route('fees.reports.collection', ['export' => 'excel']));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('Content-Disposition');
        
        // Check that CSV contains expected data
        $content = $response->getContent();
        $this->assertStringContainsString('Student Name', $content);
        $this->assertStringContainsString($this->student->name, $content);
    }

    public function test_non_owner_cannot_access_other_branch_data()
    {
        // Create another branch
        $branch2 = Branch::factory()->create();
        
        $response = $this->actingAs($this->admin)
                         ->get(route('fees.reports.collection', ['branch_id' => $branch2->id]));

        $response->assertStatus(403);
    }

    public function test_owner_can_access_all_branch_data()
    {
        // Create another branch
        $branch2 = Branch::factory()->create();
        
        $response = $this->actingAs($this->owner)
                         ->get(route('fees.reports.collection', ['branch_id' => $branch2->id]));

        $response->assertStatus(200);
    }

    public function test_unauthorized_user_cannot_access_reports()
    {
        $unauthorizedUser = User::factory()->create(['branch_id' => $this->branch->id]);
        
        $response = $this->actingAs($unauthorizedUser)
                         ->get(route('fees.reports.index'));

        $response->assertStatus(403);
    }

    public function test_update_statuses_handles_errors_gracefully()
    {
        // Mock the FeeService to throw an exception
        $this->mock(FeeService::class, function ($mock) {
            $mock->shouldReceive('calculateAndUpdateAllFeeStatuses')
                 ->once()
                 ->andThrow(new \Exception('Test error'));
        });

        $response = $this->actingAs($this->admin)
                         ->post(route('fees.reports.update-statuses'));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $response->assertSessionHasErrors();
    }
}