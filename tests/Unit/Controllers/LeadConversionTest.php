<?php

namespace Tests\Unit\Controllers;

use Tests\TestCase;
use App\Models\Lead;
use App\Models\Branch;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Fee;
use App\Models\Enrollment;
use App\Models\FeeRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class LeadConversionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles and permissions
        $adminRole = Role::create(['name' => 'admin']);
        Role::create(['name' => 'teacher']);
        Role::create(['name' => 'student']);
        Role::create(['name' => 'owner']);

        // Create permissions
        \Spatie\Permission\Models\Permission::create(['name' => 'leads.view']);
        \Spatie\Permission\Models\Permission::create(['name' => 'leads.create']);
        \Spatie\Permission\Models\Permission::create(['name' => 'leads.edit']);
        \Spatie\Permission\Models\Permission::create(['name' => 'leads.delete']);

        // Assign permissions to admin role
        $adminRole->givePermissionTo(['leads.view', 'leads.create', 'leads.edit', 'leads.delete']);

        $this->branch = Branch::factory()->create();
        $this->admin = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->admin->assignRole('admin');
    }

    /** @test */
    public function it_can_show_conversion_form()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);
        $batch = Batch::factory()->create(['branch_id' => $this->branch->id]);
        $fee = Fee::factory()->create(['branch_id' => $this->branch->id]);

        $response = $this->actingAs($this->admin)->get(route('leads.convert-form', $lead));

        $response->assertStatus(200);
        $response->assertViewIs('leads.convert');
        $response->assertViewHas('lead');
        $response->assertViewHas('batches');
        $response->assertViewHas('fees');
    }

    /** @test */
    public function it_cannot_show_conversion_form_for_already_converted_lead()
    {
        $student = Student::factory()->create(['branch_id' => $this->branch->id]);
        $lead = Lead::factory()->converted()->create([
            'branch_id' => $this->branch->id,
            'converted_to_student_id' => $student->id
        ]);

        $response = $this->actingAs($this->admin)->get(route('leads.convert-form', $lead));

        $response->assertRedirect(route('leads.show', $lead));
        $response->assertSessionHas('error');
    }

    /** @test */
    public function it_can_convert_lead_with_basic_information()
    {
        $lead = Lead::factory()->create([
            'branch_id' => $this->branch->id,
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '1234567890'
        ]);

        $data = [
            'student_name' => 'John Doe',
            'student_email' => 'john@example.com',
            'student_phone' => '1234567890',
            'enrollment_date' => now()->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.convert-to-student', $lead), $data);

        $response->assertRedirect();
        
        $lead->refresh();
        $this->assertEquals('converted', $lead->status);
        $this->assertNotNull($lead->converted_to_student_id);
        $this->assertNotNull($lead->converted_at);

        $this->assertDatabaseHas('students', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '1234567890',
            'branch_id' => $this->branch->id,
        ]);
    }

    /** @test */
    public function it_can_convert_lead_with_complete_information()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);

        $data = [
            'student_name' => 'Jane Smith',
            'student_email' => 'jane@example.com',
            'student_phone' => '0987654321',
            'date_of_birth' => '2000-01-01',
            'guardian_name' => 'John Smith',
            'guardian_phone' => '1111111111',
            'address' => '123 Main St, City',
            'enrollment_date' => now()->format('Y-m-d'),
            'conversion_notes' => 'Interested in advanced mathematics',
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.convert-to-student', $lead), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('students', [
            'name' => 'Jane Smith',
            'email' => 'jane@example.com',
            'phone' => '0987654321',
            'date_of_birth' => '2000-01-01',
            'guardian_name' => 'John Smith',
            'guardian_phone' => '1111111111',
            'address' => '123 Main St, City',
            'branch_id' => $this->branch->id,
        ]);

        $lead->refresh();
        $this->assertStringContains('Conversion Notes: Interested in advanced mathematics', $lead->follow_up_notes);
    }

    /** @test */
    public function it_can_convert_lead_with_batch_enrollment()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);
        $batch1 = Batch::factory()->create(['branch_id' => $this->branch->id]);
        $batch2 = Batch::factory()->create(['branch_id' => $this->branch->id]);

        $data = [
            'student_name' => 'Test Student',
            'student_email' => 'test@example.com',
            'student_phone' => '1234567890',
            'batch_ids' => [$batch1->id, $batch2->id],
            'enrollment_date' => now()->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.convert-to-student', $lead), $data);

        $response->assertRedirect();

        $student = Student::where('email', 'test@example.com')->first();
        $this->assertNotNull($student);

        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'batch_id' => $batch1->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'batch_id' => $batch2->id,
            'status' => 'active',
        ]);
    }

    /** @test */
    public function it_can_convert_lead_with_fee_assignment()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);
        $fee = Fee::factory()->create([
            'branch_id' => $this->branch->id,
            'amount' => 5000,
            'installments' => 2
        ]);

        $data = [
            'student_name' => 'Test Student',
            'student_email' => 'test@example.com',
            'student_phone' => '1234567890',
            'fee_id' => $fee->id,
            'fee_due_date' => now()->addDays(7)->format('Y-m-d'),
            'enrollment_date' => now()->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.convert-to-student', $lead), $data);

        $response->assertRedirect();

        $student = Student::where('email', 'test@example.com')->first();
        $this->assertNotNull($student);

        $this->assertDatabaseHas('fee_records', [
            'student_id' => $student->id,
            'fee_id' => $fee->id,
            'amount' => 5000,
            'status' => 'pending',
            'installment_number' => 1,
            'total_installments' => 2,
        ]);
    }

    /** @test */
    public function it_validates_required_fields_during_conversion()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);

        $response = $this->actingAs($this->admin)->post(route('leads.convert-to-student', $lead), []);

        $response->assertSessionHasErrors(['student_name', 'student_email', 'student_phone', 'enrollment_date']);
    }

    /** @test */
    public function it_validates_email_format_during_conversion()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);

        $data = [
            'student_name' => 'Test Student',
            'student_email' => 'invalid-email',
            'student_phone' => '1234567890',
            'enrollment_date' => now()->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.convert-to-student', $lead), $data);

        $response->assertSessionHasErrors(['student_email']);
    }

    /** @test */
    public function it_validates_batch_existence_during_conversion()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);

        $data = [
            'student_name' => 'Test Student',
            'student_email' => 'test@example.com',
            'student_phone' => '1234567890',
            'batch_ids' => [999], // Non-existent batch
            'enrollment_date' => now()->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.convert-to-student', $lead), $data);

        $response->assertSessionHasErrors(['batch_ids.0']);
    }

    /** @test */
    public function it_validates_fee_existence_during_conversion()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);

        $data = [
            'student_name' => 'Test Student',
            'student_email' => 'test@example.com',
            'student_phone' => '1234567890',
            'fee_id' => 999, // Non-existent fee
            'enrollment_date' => now()->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.convert-to-student', $lead), $data);

        $response->assertSessionHasErrors(['fee_id']);
    }

    /** @test */
    public function it_validates_date_of_birth_is_in_past()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);

        $data = [
            'student_name' => 'Test Student',
            'student_email' => 'test@example.com',
            'student_phone' => '1234567890',
            'date_of_birth' => now()->addDays(1)->format('Y-m-d'), // Future date
            'enrollment_date' => now()->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.convert-to-student', $lead), $data);

        $response->assertSessionHasErrors(['date_of_birth']);
    }

    /** @test */
    public function it_validates_fee_due_date_is_in_future()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);
        $fee = Fee::factory()->create(['branch_id' => $this->branch->id]);

        $data = [
            'student_name' => 'Test Student',
            'student_email' => 'test@example.com',
            'student_phone' => '1234567890',
            'fee_id' => $fee->id,
            'fee_due_date' => now()->subDays(1)->format('Y-m-d'), // Past date
            'enrollment_date' => now()->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.convert-to-student', $lead), $data);

        $response->assertSessionHasErrors(['fee_due_date']);
    }

    /** @test */
    public function it_rolls_back_transaction_on_conversion_failure()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);

        // Mock a database error by using an invalid batch ID that passes validation but fails on insert
        $data = [
            'student_name' => 'Test Student',
            'student_email' => 'test@example.com',
            'student_phone' => '1234567890',
            'enrollment_date' => now()->format('Y-m-d'),
        ];

        // Temporarily disable foreign key checks to simulate a failure scenario
        \DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        
        // Create a batch and then delete it to simulate a race condition
        $batch = Batch::factory()->create(['branch_id' => $this->branch->id]);
        $data['batch_ids'] = [$batch->id];
        $batch->forceDelete();

        $response = $this->actingAs($this->admin)->post(route('leads.convert-to-student', $lead), $data);

        \DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Lead should not be converted
        $lead->refresh();
        $this->assertNotEquals('converted', $lead->status);
        $this->assertNull($lead->converted_to_student_id);

        // Student should not be created
        $this->assertDatabaseMissing('students', [
            'email' => 'test@example.com'
        ]);
    }

    /** @test */
    public function it_preserves_lead_history_during_conversion()
    {
        $lead = Lead::factory()->create([
            'branch_id' => $this->branch->id,
            'follow_up_notes' => 'Initial contact made',
            'source' => 'website',
            'interested_program' => 'Mathematics'
        ]);

        $data = [
            'student_name' => 'Test Student',
            'student_email' => 'test@example.com',
            'student_phone' => '1234567890',
            'enrollment_date' => now()->format('Y-m-d'),
            'conversion_notes' => 'Student showed great interest',
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.convert-to-student', $lead), $data);

        $response->assertRedirect();

        $lead->refresh();
        $this->assertEquals('converted', $lead->status);
        $this->assertStringContains('Initial contact made', $lead->follow_up_notes);
        $this->assertStringContains('Conversion Notes: Student showed great interest', $lead->follow_up_notes);
        $this->assertEquals('website', $lead->source);
        $this->assertEquals('Mathematics', $lead->interested_program);
    }
}