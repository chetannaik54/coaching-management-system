<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use App\Models\Lead;
use App\Models\Branch;
use App\Models\User;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LeadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'admin']);
        \Spatie\Permission\Models\Role::create(['name' => 'teacher']);
        \Spatie\Permission\Models\Role::create(['name' => 'student']);
        \Spatie\Permission\Models\Role::create(['name' => 'owner']);
    }

    /** @test */
    public function it_belongs_to_a_branch()
    {
        $branch = Branch::factory()->create();
        $lead = Lead::factory()->create(['branch_id' => $branch->id]);

        $this->assertInstanceOf(Branch::class, $lead->branch);
        $this->assertEquals($branch->id, $lead->branch->id);
    }

    /** @test */
    public function it_can_be_assigned_to_a_user()
    {
        $user = User::factory()->create();
        $lead = Lead::factory()->create(['assigned_to' => $user->id]);

        $this->assertInstanceOf(User::class, $lead->assignedTo);
        $this->assertEquals($user->id, $lead->assignedTo->id);
    }

    /** @test */
    public function it_can_have_a_converted_student()
    {
        $student = Student::factory()->create();
        $lead = Lead::factory()->create([
            'converted_to_student_id' => $student->id,
            'status' => 'converted'
        ]);

        $this->assertInstanceOf(Student::class, $lead->convertedStudent);
        $this->assertEquals($student->id, $lead->convertedStudent->id);
    }

    /** @test */
    public function it_can_check_if_converted()
    {
        $convertedLead = Lead::factory()->converted()->create();
        $newLead = Lead::factory()->newLead()->create();

        $this->assertTrue($convertedLead->isConverted());
        $this->assertFalse($newLead->isConverted());
    }

    /** @test */
    public function it_can_check_if_lost()
    {
        $lostLead = Lead::factory()->lost()->create();
        $newLead = Lead::factory()->newLead()->create();

        $this->assertTrue($lostLead->isLost());
        $this->assertFalse($newLead->isLost());
    }

    /** @test */
    public function it_can_check_if_needs_follow_up()
    {
        $needsFollowUp = Lead::factory()->needsFollowUp()->create();
        $noFollowUp = Lead::factory()->create(['next_follow_up_at' => null]);

        $this->assertTrue($needsFollowUp->needsFollowUp());
        $this->assertFalse($noFollowUp->needsFollowUp());
    }

    /** @test */
    public function it_can_calculate_days_since_last_contact()
    {
        $lead = Lead::factory()->create([
            'last_contacted_at' => now()->subDays(5)
        ]);

        $this->assertEquals(5, $lead->getDaysSinceLastContact());
    }

    /** @test */
    public function it_uses_created_at_when_never_contacted()
    {
        $lead = Lead::factory()->create([
            'last_contacted_at' => null,
            'created_at' => now()->subDays(3)
        ]);

        $this->assertEquals(3, $lead->getDaysSinceLastContact());
    }

    /** @test */
    public function it_can_convert_to_student()
    {
        $branch = Branch::factory()->create();
        $lead = Lead::factory()->create([
            'branch_id' => $branch->id,
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '1234567890',
            'status' => 'interested'
        ]);

        $student = $lead->convertToStudent([
            'guardian_name' => 'Jane Doe',
            'guardian_phone' => '0987654321'
        ]);

        $this->assertInstanceOf(Student::class, $student);
        $this->assertEquals($lead->name, $student->name);
        $this->assertEquals($lead->email, $student->email);
        $this->assertEquals($lead->phone, $student->phone);
        $this->assertEquals($lead->branch_id, $student->branch_id);
        $this->assertEquals('Jane Doe', $student->guardian_name);
        $this->assertEquals('active', $student->status);

        // Check lead is updated
        $lead->refresh();
        $this->assertEquals('converted', $lead->status);
        $this->assertEquals($student->id, $lead->converted_to_student_id);
        $this->assertNotNull($lead->converted_at);
    }

    /** @test */
    public function it_returns_existing_student_if_already_converted()
    {
        $student = Student::factory()->create();
        $lead = Lead::factory()->converted()->create([
            'converted_to_student_id' => $student->id
        ]);

        $result = $lead->convertToStudent();

        $this->assertEquals($student->id, $result->id);
    }

    /** @test */
    public function it_has_proper_scopes()
    {
        Lead::factory()->newLead()->create();
        Lead::factory()->contacted()->create();
        Lead::factory()->interested()->create();
        Lead::factory()->converted()->create();
        Lead::factory()->lost()->create();

        $this->assertEquals(1, Lead::new()->count());
        $this->assertEquals(1, Lead::contacted()->count());
        $this->assertEquals(1, Lead::interested()->count());
        $this->assertEquals(1, Lead::converted()->count());
        $this->assertEquals(1, Lead::lost()->count());
    }

    /** @test */
    public function it_can_filter_by_branch()
    {
        $branch1 = Branch::factory()->create();
        $branch2 = Branch::factory()->create();
        
        Lead::factory()->count(3)->create(['branch_id' => $branch1->id]);
        Lead::factory()->count(2)->create(['branch_id' => $branch2->id]);

        $this->assertEquals(3, Lead::byBranch($branch1->id)->count());
        $this->assertEquals(2, Lead::byBranch($branch2->id)->count());
    }

    /** @test */
    public function it_can_filter_by_source()
    {
        Lead::factory()->count(2)->fromSource('website')->create();
        Lead::factory()->count(3)->fromSource('referral')->create();

        $this->assertEquals(2, Lead::bySource('website')->count());
        $this->assertEquals(3, Lead::bySource('referral')->count());
    }

    /** @test */
    public function it_can_filter_by_assigned_user()
    {
        $user = User::factory()->create();
        Lead::factory()->count(2)->assignedTo($user)->create();
        Lead::factory()->count(3)->create(['assigned_to' => null]);

        $this->assertEquals(2, Lead::assignedTo($user->id)->count());
    }

    /** @test */
    public function it_can_find_pending_follow_ups()
    {
        // Create leads that need follow-up (past due date)
        Lead::factory()->count(2)->create([
            'status' => 'contacted',
            'next_follow_up_at' => now()->subDays(1)
        ]);

        // Create leads that don't need follow-up yet
        Lead::factory()->count(3)->create([
            'status' => 'contacted',
            'next_follow_up_at' => now()->addDays(1)
        ]);

        // Create converted/lost leads (shouldn't appear)
        Lead::factory()->converted()->create([
            'next_follow_up_at' => now()->subDays(1)
        ]);

        $this->assertEquals(2, Lead::pendingFollowUp()->count());
    }
}