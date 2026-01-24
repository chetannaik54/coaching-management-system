<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\LeadService;
use App\Models\Lead;
use App\Models\Branch;
use App\Models\User;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class LeadServiceTest extends TestCase
{
    use RefreshDatabase;

    protected LeadService $leadService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->leadService = new LeadService();
    }

    /** @test */
    public function it_can_get_leads_with_pagination()
    {
        $branch = Branch::factory()->create();
        Lead::factory()->count(25)->create(['branch_id' => $branch->id]);

        $result = $this->leadService->getLeads([], 10);

        $this->assertEquals(10, $result->count());
        $this->assertEquals(25, $result->total());
    }

    /** @test */
    public function it_can_filter_leads_by_status()
    {
        $branch = Branch::factory()->create();
        Lead::factory()->count(3)->newLead()->create(['branch_id' => $branch->id]);
        Lead::factory()->count(2)->contacted()->create(['branch_id' => $branch->id]);

        $result = $this->leadService->getLeads(['status' => 'new']);

        $this->assertEquals(3, $result->total());
    }

    /** @test */
    public function it_can_filter_leads_by_source()
    {
        $branch = Branch::factory()->create();
        Lead::factory()->count(3)->fromSource('website')->create(['branch_id' => $branch->id]);
        Lead::factory()->count(2)->fromSource('referral')->create(['branch_id' => $branch->id]);

        $result = $this->leadService->getLeads(['source' => 'website']);

        $this->assertEquals(3, $result->total());
    }

    /** @test */
    public function it_can_search_leads_by_name_phone_email()
    {
        $branch = Branch::factory()->create();
        Lead::factory()->create([
            'branch_id' => $branch->id,
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com'
        ]);
        Lead::factory()->create([
            'branch_id' => $branch->id,
            'name' => 'Jane Smith',
            'phone' => '0987654321',
            'email' => 'jane@example.com'
        ]);

        $result = $this->leadService->getLeads(['search' => 'John']);
        $this->assertEquals(1, $result->total());

        $result = $this->leadService->getLeads(['search' => '1234567890']);
        $this->assertEquals(1, $result->total());

        $result = $this->leadService->getLeads(['search' => 'john@example.com']);
        $this->assertEquals(1, $result->total());
    }

    /** @test */
    public function it_can_get_lead_statistics()
    {
        $branch = Branch::factory()->create();
        Lead::factory()->count(2)->newLead()->create(['branch_id' => $branch->id]);
        Lead::factory()->count(3)->contacted()->create(['branch_id' => $branch->id]);
        Lead::factory()->count(1)->interested()->create(['branch_id' => $branch->id]);
        Lead::factory()->count(2)->converted()->create(['branch_id' => $branch->id]);
        Lead::factory()->count(1)->lost()->create(['branch_id' => $branch->id]);

        $stats = $this->leadService->getLeadStats($branch->id);

        $this->assertEquals(9, $stats['total_leads']);
        $this->assertEquals(2, $stats['new_leads']);
        $this->assertEquals(3, $stats['contacted']);
        $this->assertEquals(1, $stats['interested']);
        $this->assertEquals(2, $stats['converted']);
        $this->assertEquals(1, $stats['lost']);
        $this->assertEquals(22.22, $stats['conversion_rate']); // 2/9 * 100
    }

    /** @test */
    public function it_can_calculate_conversion_rate()
    {
        $branch = Branch::factory()->create();
        Lead::factory()->count(8)->create(['branch_id' => $branch->id]);
        Lead::factory()->count(2)->converted()->create(['branch_id' => $branch->id]);

        $rate = $this->leadService->calculateConversionRate($branch->id);

        $this->assertEquals(20.0, $rate); // 2/10 * 100
    }

    /** @test */
    public function it_returns_zero_conversion_rate_when_no_leads()
    {
        $branch = Branch::factory()->create();

        $rate = $this->leadService->calculateConversionRate($branch->id);

        $this->assertEquals(0, $rate);
    }

    /** @test */
    public function it_can_get_pending_follow_up_leads()
    {
        $branch = Branch::factory()->create();
        Lead::factory()->count(3)->needsFollowUp()->create(['branch_id' => $branch->id]);
        Lead::factory()->count(2)->create([
            'branch_id' => $branch->id,
            'next_follow_up_at' => now()->addDays(1)
        ]);

        $leads = $this->leadService->getPendingFollowUpLeads($branch->id);

        $this->assertEquals(3, $leads->count());
    }

    /** @test */
    public function it_can_create_a_lead()
    {
        $branch = Branch::factory()->create();
        $data = [
            'branch_id' => $branch->id,
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'source' => 'website',
            'status' => 'new'
        ];

        $lead = $this->leadService->createLead($data);

        $this->assertInstanceOf(Lead::class, $lead);
        $this->assertEquals('John Doe', $lead->name);
        $this->assertNotNull($lead->last_contacted_at);
    }

    /** @test */
    public function it_can_update_a_lead()
    {
        $lead = Lead::factory()->create(['name' => 'Old Name']);
        $data = ['name' => 'New Name', 'status' => 'contacted'];

        $updatedLead = $this->leadService->updateLead($lead, $data);

        $this->assertEquals('New Name', $updatedLead->name);
        $this->assertEquals('contacted', $updatedLead->status);
        $this->assertNotNull($updatedLead->last_contacted_at);
    }

    /** @test */
    public function it_can_convert_lead_to_student()
    {
        $branch = Branch::factory()->create();
        $lead = Lead::factory()->create([
            'branch_id' => $branch->id,
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '1234567890'
        ]);

        $student = $this->leadService->convertLeadToStudent($lead, [
            'guardian_name' => 'Jane Doe'
        ]);

        $this->assertInstanceOf(Student::class, $student);
        $this->assertEquals($lead->name, $student->name);
        $this->assertEquals('Jane Doe', $student->guardian_name);

        $lead->refresh();
        $this->assertEquals('converted', $lead->status);
        $this->assertEquals($student->id, $lead->converted_to_student_id);
        $this->assertNotNull($lead->converted_at);
    }

    /** @test */
    public function it_returns_existing_student_when_already_converted()
    {
        $student = Student::factory()->create();
        $lead = Lead::factory()->converted()->create([
            'converted_to_student_id' => $student->id
        ]);

        $result = $this->leadService->convertLeadToStudent($lead);

        $this->assertEquals($student->id, $result->id);
    }

    /** @test */
    public function it_can_mark_lead_as_lost()
    {
        $lead = Lead::factory()->contacted()->create();

        $updatedLead = $this->leadService->markLeadAsLost($lead, 'Not interested');

        $this->assertEquals('lost', $updatedLead->status);
        $this->assertStringContains('Lost: Not interested', $updatedLead->follow_up_notes);
        $this->assertNull($updatedLead->next_follow_up_at);
    }

    /** @test */
    public function it_can_assign_lead_to_user()
    {
        $user = User::factory()->create();
        $lead = Lead::factory()->create(['assigned_to' => null]);

        $updatedLead = $this->leadService->assignLead($lead, $user);

        $this->assertEquals($user->id, $updatedLead->assigned_to);
    }

    /** @test */
    public function it_can_get_lead_source_statistics()
    {
        $branch = Branch::factory()->create();
        Lead::factory()->count(3)->fromSource('website')->create(['branch_id' => $branch->id]);
        Lead::factory()->count(2)->fromSource('referral')->create(['branch_id' => $branch->id]);
        Lead::factory()->count(1)->fromSource('walk-in')->create(['branch_id' => $branch->id]);

        $stats = $this->leadService->getLeadSourceStats($branch->id);

        $this->assertEquals(3, $stats['website']);
        $this->assertEquals(2, $stats['referral']);
        $this->assertEquals(1, $stats['walk-in']);
    }

    /** @test */
    public function it_can_get_leads_by_date_range()
    {
        $branch = Branch::factory()->create();
        $startDate = Carbon::now()->subDays(10);
        $endDate = Carbon::now()->subDays(5);

        // Leads within range
        Lead::factory()->count(3)->create([
            'branch_id' => $branch->id,
            'created_at' => $startDate->copy()->addDays(2)
        ]);

        // Leads outside range
        Lead::factory()->count(2)->create([
            'branch_id' => $branch->id,
            'created_at' => $startDate->copy()->subDays(1)
        ]);

        $leads = $this->leadService->getLeadsByDateRange($branch->id, $startDate, $endDate);

        $this->assertEquals(3, $leads->count());
    }

    /** @test */
    public function it_can_get_conversion_analytics()
    {
        $branch = Branch::factory()->create();
        
        // Create leads from 20 days ago
        Lead::factory()->count(5)->create([
            'branch_id' => $branch->id,
            'created_at' => now()->subDays(20)
        ]);

        // Create converted leads with conversion times
        Lead::factory()->count(2)->create([
            'branch_id' => $branch->id,
            'status' => 'converted',
            'created_at' => now()->subDays(20),
            'converted_at' => now()->subDays(15) // 5 days to convert
        ]);

        $analytics = $this->leadService->getConversionAnalytics($branch->id, 30);

        $this->assertEquals(7, $analytics['total_leads']);
        $this->assertEquals(2, $analytics['converted_leads']);
        $this->assertEquals(28.57, $analytics['conversion_rate']); // 2/7 * 100
        $this->assertEquals(5.0, $analytics['avg_conversion_time_days']);
    }

    /** @test */
    public function it_can_get_overdue_follow_ups()
    {
        $branch = Branch::factory()->create();
        
        // Overdue follow-ups
        Lead::factory()->count(2)->create([
            'branch_id' => $branch->id,
            'status' => 'contacted',
            'next_follow_up_at' => now()->subDays(1)
        ]);

        // Not overdue
        Lead::factory()->count(3)->create([
            'branch_id' => $branch->id,
            'status' => 'contacted',
            'next_follow_up_at' => now()->addDays(1)
        ]);

        $overdue = $this->leadService->getOverdueFollowUps($branch->id);

        $this->assertEquals(2, $overdue->count());
    }

    /** @test */
    public function it_can_bulk_assign_leads()
    {
        $user = User::factory()->create();
        $leads = Lead::factory()->count(3)->create();
        $leadIds = $leads->pluck('id')->toArray();

        $updated = $this->leadService->bulkAssignLeads($leadIds, $user);

        $this->assertEquals(3, $updated);
        
        foreach ($leads as $lead) {
            $lead->refresh();
            $this->assertEquals($user->id, $lead->assigned_to);
        }
    }

    /** @test */
    public function it_can_get_lead_activity_summary()
    {
        $branch = Branch::factory()->create();
        
        // New leads in last 7 days
        Lead::factory()->count(2)->create([
            'branch_id' => $branch->id,
            'created_at' => now()->subDays(3)
        ]);

        // Contacted leads in last 7 days
        Lead::factory()->count(3)->create([
            'branch_id' => $branch->id,
            'last_contacted_at' => now()->subDays(2)
        ]);

        // Converted leads in last 7 days
        Lead::factory()->count(1)->create([
            'branch_id' => $branch->id,
            'status' => 'converted',
            'converted_at' => now()->subDays(1)
        ]);

        $summary = $this->leadService->getLeadActivitySummary($branch->id, 7);

        $this->assertEquals(2, $summary['new_leads']);
        $this->assertEquals(3, $summary['contacted_leads']);
        $this->assertEquals(1, $summary['converted_leads']);
    }
}