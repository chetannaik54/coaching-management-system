<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\LeadAnalyticsService;
use App\Models\Lead;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class LeadAnalyticsServiceTest extends TestCase
{
    use RefreshDatabase;

    protected LeadAnalyticsService $analyticsService;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'admin']);
        \Spatie\Permission\Models\Role::create(['name' => 'teacher']);
        \Spatie\Permission\Models\Role::create(['name' => 'student']);
        \Spatie\Permission\Models\Role::create(['name' => 'owner']);

        $this->branch = Branch::factory()->create();
        $this->analyticsService = new LeadAnalyticsService();
    }

    /** @test */
    public function it_can_get_lead_overview()
    {
        $startDate = Carbon::now()->subDays(30);
        $endDate = Carbon::now();

        // Create test leads within the date range
        Lead::factory()->count(5)->newLead()->create([
            'branch_id' => $this->branch->id,
            'created_at' => Carbon::now()->subDays(15), // Within range
        ]);
        Lead::factory()->count(3)->converted()->create([
            'branch_id' => $this->branch->id,
            'created_at' => Carbon::now()->subDays(10), // Within range
        ]);
        Lead::factory()->count(2)->lost()->create([
            'branch_id' => $this->branch->id,
            'created_at' => Carbon::now()->subDays(5), // Within range
        ]);

        $overview = $this->analyticsService->getLeadOverview($this->branch->id, $startDate, $endDate);

        $this->assertEquals(10, $overview['total_leads']);
        $this->assertEquals(3, $overview['converted_leads']);
        $this->assertEquals(2, $overview['lost_leads']);
        $this->assertEquals(5, $overview['active_leads']);
        $this->assertEquals(30.0, $overview['conversion_rate']); // 3/10 * 100
    }

    /** @test */
    public function it_can_get_conversion_funnel()
    {
        // Create leads in different stages
        Lead::factory()->count(2)->newLead()->create(['branch_id' => $this->branch->id]);
        Lead::factory()->count(3)->contacted()->create(['branch_id' => $this->branch->id]);
        Lead::factory()->count(2)->interested()->create(['branch_id' => $this->branch->id]);
        Lead::factory()->count(1)->converted()->create(['branch_id' => $this->branch->id]);
        Lead::factory()->count(1)->lost()->create(['branch_id' => $this->branch->id]);

        $startDate = Carbon::now()->subDays(30);
        $endDate = Carbon::now();

        $funnel = $this->analyticsService->getConversionFunnel($this->branch->id, $startDate, $endDate);

        $this->assertEquals(2, $funnel['new']['count']);
        $this->assertEquals(3, $funnel['contacted']['count']);
        $this->assertEquals(2, $funnel['interested']['count']);
        $this->assertEquals(1, $funnel['converted']['count']);
        $this->assertEquals(1, $funnel['lost']['count']);

        // Check percentages
        $this->assertEquals(22.22, $funnel['new']['percentage']); // 2/9 * 100
        $this->assertEquals(33.33, $funnel['contacted']['percentage']); // 3/9 * 100
    }

    /** @test */
    public function it_can_get_source_analysis()
    {
        // Create leads from different sources
        Lead::factory()->count(3)->fromSource('website')->converted()->create(['branch_id' => $this->branch->id]);
        Lead::factory()->count(2)->fromSource('website')->lost()->create(['branch_id' => $this->branch->id]);
        Lead::factory()->count(2)->fromSource('referral')->converted()->create(['branch_id' => $this->branch->id]);
        Lead::factory()->count(1)->fromSource('referral')->newLead()->create(['branch_id' => $this->branch->id]);

        $startDate = Carbon::now()->subDays(30);
        $endDate = Carbon::now();

        $sourceAnalysis = $this->analyticsService->getSourceAnalysis($this->branch->id, $startDate, $endDate);

        // Website should have 5 total (3 converted + 2 lost), 60% conversion rate
        $this->assertEquals(5, $sourceAnalysis['website']['total']);
        $this->assertEquals(3, $sourceAnalysis['website']['converted']);
        $this->assertEquals(2, $sourceAnalysis['website']['lost']);
        $this->assertEquals(60.0, $sourceAnalysis['website']['conversion_rate']);

        // Referral should have 3 total (2 converted + 1 active), 66.67% conversion rate
        $this->assertEquals(3, $sourceAnalysis['referral']['total']);
        $this->assertEquals(2, $sourceAnalysis['referral']['converted']);
        $this->assertEquals(1, $sourceAnalysis['referral']['active']);
        $this->assertEquals(66.67, $sourceAnalysis['referral']['conversion_rate']);
    }

    /** @test */
    public function it_can_get_follow_up_analysis()
    {
        // Create leads with different follow-up statuses
        Lead::factory()->count(2)->create([
            'branch_id' => $this->branch->id,
            'status' => 'contacted',
            'next_follow_up_at' => Carbon::now()->subDays(1), // Overdue
        ]);

        Lead::factory()->count(1)->create([
            'branch_id' => $this->branch->id,
            'status' => 'interested',
            'next_follow_up_at' => Carbon::now(), // Due today
        ]);

        Lead::factory()->count(3)->create([
            'branch_id' => $this->branch->id,
            'status' => 'new',
            'next_follow_up_at' => Carbon::now()->addDays(3), // Due this week
        ]);

        Lead::factory()->count(1)->create([
            'branch_id' => $this->branch->id,
            'status' => 'contacted',
            'next_follow_up_at' => null, // No follow-up scheduled
        ]);

        $followUpAnalysis = $this->analyticsService->getFollowUpAnalysis($this->branch->id);

        $this->assertEquals(2, $followUpAnalysis['overdue_follow_ups']);
        $this->assertEquals(1, $followUpAnalysis['due_today']);
        $this->assertEquals(3, $followUpAnalysis['due_this_week']);
        $this->assertEquals(1, $followUpAnalysis['no_follow_up_scheduled']);
    }

    /** @test */
    public function it_can_get_performance_metrics()
    {
        // Create converted leads with known conversion times
        $lead1 = Lead::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'converted',
            'created_at' => Carbon::now()->subDays(10),
            'converted_at' => Carbon::now()->subDays(5), // 5 days to convert
            'last_contacted_at' => Carbon::now()->subDays(9)->subHours(12), // 12 hours to first contact
        ]);

        $lead2 = Lead::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'converted',
            'created_at' => Carbon::now()->subDays(8),
            'converted_at' => Carbon::now()->subDays(1), // 7 days to convert
            'last_contacted_at' => Carbon::now()->subDays(7)->subHours(24), // 24 hours to first contact
        ]);

        $startDate = Carbon::now()->subDays(30);
        $endDate = Carbon::now();

        $metrics = $this->analyticsService->getPerformanceMetrics($this->branch->id, $startDate, $endDate);

        $this->assertEquals(6.0, $metrics['avg_conversion_time_days']); // (5 + 7) / 2
        $this->assertEquals(18.0, $metrics['avg_first_contact_time_hours']); // (12 + 24) / 2
        $this->assertEquals(2, $metrics['total_leads_processed']);
    }

    /** @test */
    public function it_can_get_assignment_analysis()
    {
        $user1 = User::factory()->create(['branch_id' => $this->branch->id]);
        $user2 = User::factory()->create(['branch_id' => $this->branch->id]);

        // Create leads assigned to different users
        Lead::factory()->count(3)->converted()->create([
            'branch_id' => $this->branch->id,
            'assigned_to' => $user1->id,
        ]);
        Lead::factory()->count(2)->lost()->create([
            'branch_id' => $this->branch->id,
            'assigned_to' => $user1->id,
        ]);

        Lead::factory()->count(1)->converted()->create([
            'branch_id' => $this->branch->id,
            'assigned_to' => $user2->id,
        ]);
        Lead::factory()->count(1)->newLead()->create([
            'branch_id' => $this->branch->id,
            'assigned_to' => $user2->id,
        ]);

        $assignmentAnalysis = $this->analyticsService->getAssignmentAnalysis($this->branch->id);

        // User1: 5 total, 3 converted = 60% conversion rate
        $this->assertEquals(5, $assignmentAnalysis[$user1->name]['total_leads']);
        $this->assertEquals(3, $assignmentAnalysis[$user1->name]['converted_leads']);
        $this->assertEquals(60.0, $assignmentAnalysis[$user1->name]['conversion_rate']);

        // User2: 2 total, 1 converted = 50% conversion rate
        $this->assertEquals(2, $assignmentAnalysis[$user2->name]['total_leads']);
        $this->assertEquals(1, $assignmentAnalysis[$user2->name]['converted_leads']);
        $this->assertEquals(50.0, $assignmentAnalysis[$user2->name]['conversion_rate']);
    }

    /** @test */
    public function it_can_get_pipeline_forecast()
    {
        // Create active leads in different stages
        Lead::factory()->count(5)->newLead()->create(['branch_id' => $this->branch->id]);
        Lead::factory()->count(3)->contacted()->create(['branch_id' => $this->branch->id]);
        Lead::factory()->count(2)->interested()->create(['branch_id' => $this->branch->id]);

        $forecast = $this->analyticsService->getPipelineForecast($this->branch->id);

        $this->assertEquals(5, $forecast['by_status']['new']['current_count']);
        $this->assertEquals(3, $forecast['by_status']['contacted']['current_count']);
        $this->assertEquals(2, $forecast['by_status']['interested']['current_count']);

        $this->assertArrayHasKey('total_expected_conversions', $forecast);
        $this->assertArrayHasKey('pipeline_value', $forecast);
    }

    /** @test */
    public function it_returns_zero_values_for_empty_data()
    {
        $startDate = Carbon::now()->subDays(30);
        $endDate = Carbon::now();

        $overview = $this->analyticsService->getLeadOverview($this->branch->id, $startDate, $endDate);

        $this->assertEquals(0, $overview['total_leads']);
        $this->assertEquals(0, $overview['converted_leads']);
        $this->assertEquals(0, $overview['conversion_rate']);
    }

    /** @test */
    public function it_can_export_analytics_data()
    {
        Lead::factory()->count(3)->create(['branch_id' => $this->branch->id]);

        $exportData = $this->analyticsService->exportAnalytics($this->branch->id);

        $this->assertArrayHasKey('export_date', $exportData);
        $this->assertArrayHasKey('branch_id', $exportData);
        $this->assertArrayHasKey('analytics_data', $exportData);
        $this->assertEquals($this->branch->id, $exportData['branch_id']);
    }
}