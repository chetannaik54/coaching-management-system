<?php

namespace Tests\Unit\Controllers;

use Tests\TestCase;
use App\Models\Lead;
use App\Models\Branch;
use App\Models\User;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class LeadControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->branch = Branch::factory()->create();
        $this->admin = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->admin->assignRole('admin');
    }

    /** @test */
    public function it_can_display_leads_index()
    {
        Lead::factory()->count(5)->create(['branch_id' => $this->branch->id]);

        $response = $this->actingAs($this->admin)->get(route('leads.index'));

        $response->assertStatus(200);
        $response->assertViewIs('leads.index');
        $response->assertViewHas('leads');
        $response->assertViewHas('stats');
    }

    /** @test */
    public function it_can_show_create_lead_form()
    {
        $response = $this->actingAs($this->admin)->get(route('leads.create'));

        $response->assertStatus(200);
        $response->assertViewIs('leads.create');
        $response->assertViewHas('staff');
    }

    /** @test */
    public function it_can_store_a_new_lead()
    {
        $data = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'source' => 'website',
            'interested_program' => 'Mathematics',
            'status' => 'new',
            'follow_up_notes' => 'Initial inquiry about math course',
            'next_follow_up_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('leads', [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'branch_id' => $this->branch->id,
        ]);
    }

    /** @test */
    public function it_validates_required_fields_when_storing_lead()
    {
        $response = $this->actingAs($this->admin)->post(route('leads.store'), []);

        $response->assertSessionHasErrors(['name', 'phone', 'email', 'source', 'status']);
    }

    /** @test */
    public function it_can_show_a_lead()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);

        $response = $this->actingAs($this->admin)->get(route('leads.show', $lead));

        $response->assertStatus(200);
        $response->assertViewIs('leads.show');
        $response->assertViewHas('lead');
    }

    /** @test */
    public function it_can_show_edit_lead_form()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);

        $response = $this->actingAs($this->admin)->get(route('leads.edit', $lead));

        $response->assertStatus(200);
        $response->assertViewIs('leads.edit');
        $response->assertViewHas('lead');
        $response->assertViewHas('staff');
    }

    /** @test */
    public function it_can_update_a_lead()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);
        
        $data = [
            'name' => 'Updated Name',
            'phone' => '0987654321',
            'email' => 'updated@example.com',
            'source' => 'referral',
            'interested_program' => 'Physics',
            'status' => 'contacted',
            'follow_up_notes' => 'Updated notes',
        ];

        $response = $this->actingAs($this->admin)->put(route('leads.update', $lead), $data);

        $response->assertRedirect(route('leads.show', $lead));
        $this->assertDatabaseHas('leads', [
            'id' => $lead->id,
            'name' => 'Updated Name',
            'phone' => '0987654321',
            'email' => 'updated@example.com',
        ]);
    }

    /** @test */
    public function it_can_delete_a_lead()
    {
        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);

        $response = $this->actingAs($this->admin)->delete(route('leads.destroy', $lead));

        $response->assertRedirect(route('leads.index'));
        $this->assertSoftDeleted('leads', ['id' => $lead->id]);
    }

    /** @test */
    public function it_can_convert_lead_to_student()
    {
        $lead = Lead::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'interested'
        ]);

        $data = [
            'student_name' => 'John Doe',
            'student_email' => 'john@example.com',
            'student_phone' => '1234567890',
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
    public function it_cannot_convert_already_converted_lead()
    {
        $student = Student::factory()->create(['branch_id' => $this->branch->id]);
        $lead = Lead::factory()->converted()->create([
            'branch_id' => $this->branch->id,
            'converted_to_student_id' => $student->id
        ]);

        $data = [
            'student_name' => 'John Doe',
            'student_email' => 'john@example.com',
            'student_phone' => '1234567890',
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.convert-to-student', $lead), $data);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    /** @test */
    public function it_can_mark_lead_as_lost()
    {
        $lead = Lead::factory()->contacted()->create(['branch_id' => $this->branch->id]);

        $data = ['reason' => 'Not interested in the program'];

        $response = $this->actingAs($this->admin)->post(route('leads.mark-as-lost', $lead), $data);

        $response->assertRedirect();
        
        $lead->refresh();
        $this->assertEquals('lost', $lead->status);
        $this->assertStringContains('Lost: Not interested in the program', $lead->follow_up_notes);
    }

    /** @test */
    public function it_can_show_pending_follow_up_leads()
    {
        Lead::factory()->count(3)->needsFollowUp()->create(['branch_id' => $this->branch->id]);
        Lead::factory()->count(2)->create([
            'branch_id' => $this->branch->id,
            'next_follow_up_at' => now()->addDays(1)
        ]);

        $response = $this->actingAs($this->admin)->get(route('leads.pending-followup'));

        $response->assertStatus(200);
        $response->assertViewIs('leads.pending-followup');
        $response->assertViewHas('leads');
    }

    /** @test */
    public function it_enforces_branch_scope_for_leads()
    {
        $otherBranch = Branch::factory()->create();
        $otherLead = Lead::factory()->create(['branch_id' => $otherBranch->id]);

        $response = $this->actingAs($this->admin)->get(route('leads.show', $otherLead));

        $response->assertStatus(404);
    }

    /** @test */
    public function it_requires_proper_permissions()
    {
        $user = User::factory()->create(['branch_id' => $this->branch->id]);
        $user->assignRole('teacher'); // Teachers don't have lead permissions

        $lead = Lead::factory()->create(['branch_id' => $this->branch->id]);

        // Test view permission
        $response = $this->actingAs($user)->get(route('leads.index'));
        $response->assertStatus(403);

        // Test create permission
        $response = $this->actingAs($user)->get(route('leads.create'));
        $response->assertStatus(403);

        // Test edit permission
        $response = $this->actingAs($user)->get(route('leads.edit', $lead));
        $response->assertStatus(403);

        // Test delete permission
        $response = $this->actingAs($user)->delete(route('leads.destroy', $lead));
        $response->assertStatus(403);
    }

    /** @test */
    public function it_validates_email_format()
    {
        $data = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'invalid-email',
            'source' => 'website',
            'status' => 'new',
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.store'), $data);

        $response->assertSessionHasErrors(['email']);
    }

    /** @test */
    public function it_validates_source_enum_values()
    {
        $data = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'source' => 'invalid-source',
            'status' => 'new',
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.store'), $data);

        $response->assertSessionHasErrors(['source']);
    }

    /** @test */
    public function it_validates_status_enum_values()
    {
        $data = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'source' => 'website',
            'status' => 'invalid-status',
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.store'), $data);

        $response->assertSessionHasErrors(['status']);
    }

    /** @test */
    public function it_validates_future_follow_up_date()
    {
        $data = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'source' => 'website',
            'status' => 'new',
            'next_follow_up_at' => now()->subDays(1)->format('Y-m-d H:i:s'),
        ];

        $response = $this->actingAs($this->admin)->post(route('leads.store'), $data);

        $response->assertSessionHasErrors(['next_follow_up_at']);
    }
}