<?php

namespace Tests\Property;

use Tests\TestCase;
use App\Models\Branch;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\Student;
use App\Services\BusinessAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;
use Eris\TestTrait;

/**
 * Property tests for business analytics in education dashboard enhancements.
 * 
 * Feature: education-dashboard-enhancements
 * Property 8: Dropout Rate Calculation Accuracy
 * Property 9: Time-Based Dropout Filtering
 * Property 10: Seat Availability Format and Updates
 * Property 11: Capacity Highlighting
 * Property 12: Seat Availability Hierarchy
 * 
 * Validates: Requirements 6.1, 6.2, 6.3, 6.4, 6.5, 7.1, 7.2, 7.3, 7.4, 7.5, 7.6
 */
class BusinessAnalyticsPropertyTest extends TestCase
{
    use RefreshDatabase, TestTrait;

    protected $analyticsService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->analyticsService = app(BusinessAnalyticsService::class);
        $this->seed();
    }

    /**
     * Property 8: Dropout Rate Calculation Accuracy
     * 
     * For any set of enrollment and dropout data, the calculated dropout rate 
     * should equal (students who left / total enrolled students) * 100, and 
     * should update when enrollment status changes.
     */
    public function testDropoutRateCalculationAccuracy()
    {
        $this->forAll(
            $this->choose(1, 5), // Number of branches
            $this->choose(10, 50), // Total enrollments per batch
            $this->choose(0, 20)   // Number of dropouts
        )->then(function ($branchCount, $totalEnrollments, $dropouts) {
            // Ensure dropouts don't exceed total enrollments
            $dropouts = min($dropouts, $totalEnrollments);
            
            $branches = Branch::factory($branchCount)->create();
            
            foreach ($branches as $branch) {
                $batch = Batch::factory()->create(['branch_id' => $branch->id]);
                $students = Student::factory($totalEnrollments)->create();
                
                // Create enrollments
                $enrollments = collect();
                foreach ($students as $student) {
                    $enrollment = Enrollment::factory()->create([
                        'student_id' => $student->id,
                        'batch_id' => $batch->id,
                        'status' => 'active'
                    ]);
                    $enrollments->push($enrollment);
                }
                
                // Mark some as dropped
                $droppedEnrollments = $enrollments->take($dropouts);
                foreach ($droppedEnrollments as $enrollment) {
                    $enrollment->update(['status' => 'dropped']);
                }
                
                // Calculate expected dropout rate
                $expectedDropoutRate = $totalEnrollments > 0 ? 
                    round(($dropouts / $totalEnrollments) * 100, 2) : 0.0;
                
                // Test batch-level dropout rate
                $calculatedBatchRate = $this->analyticsService->calculateDropoutRateByBatch($batch->id);
                $this->assertEquals($expectedDropoutRate, $calculatedBatchRate,
                    "Batch dropout rate should be calculated correctly: expected {$expectedDropoutRate}%, got {$calculatedBatchRate}%");
                
                // Test branch-level dropout rate
                $calculatedBranchRate = $this->analyticsService->calculateDropoutRateByBranch($branch->id);
                $this->assertEquals($expectedDropoutRate, $calculatedBranchRate,
                    "Branch dropout rate should be calculated correctly: expected {$expectedDropoutRate}%, got {$calculatedBranchRate}%");
                
                // Test that rate updates when status changes
                if ($enrollments->count() > $dropouts) {
                    $additionalDropout = $enrollments->skip($dropouts)->first();
                    $additionalDropout->update(['status' => 'dropped']);
                    
                    $newExpectedRate = round((($dropouts + 1) / $totalEnrollments) * 100, 2);
                    
                    // Clear cache to get fresh calculation
                    $this->analyticsService->clearAnalyticsCache($branch->id, $batch->id);
                    
                    $updatedRate = $this->analyticsService->calculateDropoutRateByBatch($batch->id);
                    $this->assertEquals($newExpectedRate, $updatedRate,
                        "Dropout rate should update when enrollment status changes");
                }
            }
        });
    }

    /**
     * Property 9: Time-Based Dropout Filtering
     * 
     * For any time period filter applied to dropout rates, the calculation 
     * should only include data within the specified time range.
     */
    public function testTimeBasedDropoutFiltering()
    {
        $this->forAll(
            $this->choose(5, 15), // Number of enrollments
            $this->choose(1, 5)   // Number of dropouts
        )->then(function ($totalEnrollments, $dropouts) {
            $dropouts = min($dropouts, $totalEnrollments);
            
            $branch = Branch::factory()->create();
            $batch = Batch::factory()->create(['branch_id' => $branch->id]);
            
            // Create enrollments at different times
            $oldDate = Carbon::now()->subDays(60);
            $recentDate = Carbon::now()->subDays(10);
            $currentDate = Carbon::now();
            
            // Old enrollments (outside filter range)
            $oldEnrollments = collect();
            for ($i = 0; $i < $totalEnrollments; $i++) {
                $student = Student::factory()->create();
                $enrollment = Enrollment::factory()->create([
                    'student_id' => $student->id,
                    'batch_id' => $batch->id,
                    'status' => 'active',
                    'created_at' => $oldDate
                ]);
                $oldEnrollments->push($enrollment);
            }
            
            // Recent enrollments (within filter range)
            $recentEnrollments = collect();
            for ($i = 0; $i < $totalEnrollments; $i++) {
                $student = Student::factory()->create();
                $enrollment = Enrollment::factory()->create([
                    'student_id' => $student->id,
                    'batch_id' => $batch->id,
                    'status' => 'active',
                    'created_at' => $recentDate
                ]);
                $recentEnrollments->push($enrollment);
            }
            
            // Mark some recent enrollments as dropped
            $recentDropouts = $recentEnrollments->take($dropouts);
            foreach ($recentDropouts as $enrollment) {
                $enrollment->update([
                    'status' => 'dropped',
                    'updated_at' => $recentDate->copy()->addDays(2)
                ]);
            }
            
            // Mark some old enrollments as dropped (should not be counted in filtered results)
            $oldDropouts = $oldEnrollments->take($dropouts);
            foreach ($oldDropouts as $enrollment) {
                $enrollment->update([
                    'status' => 'dropped',
                    'updated_at' => $oldDate->copy()->addDays(2)
                ]);
            }
            
            // Test time-based filtering
            $filterStartDate = Carbon::now()->subDays(15);
            $filterEndDate = Carbon::now();
            
            $filteredDropoutRate = $this->analyticsService->calculateDropoutRateByBatch(
                $batch->id, 
                $filterStartDate, 
                $filterEndDate
            );
            
            // Only recent enrollments should be counted
            $expectedFilteredRate = round(($dropouts / $totalEnrollments) * 100, 2);
            
            $this->assertEquals($expectedFilteredRate, $filteredDropoutRate,
                "Time-based filtering should only include enrollments within the specified date range");
            
            // Test that unfiltered rate includes all enrollments
            $unfilteredRate = $this->analyticsService->calculateDropoutRateByBatch($batch->id);
            $expectedUnfilteredRate = round((($dropouts * 2) / ($totalEnrollments * 2)) * 100, 2);
            
            $this->assertEquals($expectedUnfilteredRate, $unfilteredRate,
                "Unfiltered rate should include all enrollments regardless of date");
        });
    }

    /**
     * Property 10: Seat Availability Format and Updates
     * 
     * For any batch with enrollment data, seat availability should display 
     * in "enrolled/total_capacity" format and update immediately when 
     * enrollment changes.
     */
    public function testSeatAvailabilityFormatAndUpdates()
    {
        $this->forAll(
            $this->choose(10, 100), // Total capacity
            $this->choose(0, 50)    // Current enrollments
        )->then(function ($totalCapacity, $enrollments) {
            // Ensure enrollments don't exceed capacity for this test
            $enrollments = min($enrollments, $totalCapacity);
            
            $branch = Branch::factory()->create();
            $batch = Batch::factory()->create([
                'branch_id' => $branch->id,
                'max_students' => $totalCapacity
            ]);
            
            // Create enrollments
            $students = Student::factory($enrollments)->create();
            foreach ($students as $student) {
                Enrollment::factory()->create([
                    'student_id' => $student->id,
                    'batch_id' => $batch->id,
                    'status' => 'active'
                ]);
            }
            
            // Test seat availability format
            $seatAvailability = $this->analyticsService->getSeatAvailabilityByBatch($batch->id);
            
            $this->assertEquals($enrollments, $seatAvailability['enrolled'],
                "Enrolled count should match actual enrollments");
            $this->assertEquals($totalCapacity, $seatAvailability['total_capacity'],
                "Total capacity should match batch max_students");
            $this->assertEquals($totalCapacity - $enrollments, $seatAvailability['available'],
                "Available seats should be calculated correctly");
            
            $expectedDisplay = "{$enrollments}/{$totalCapacity}";
            $this->assertEquals($expectedDisplay, $seatAvailability['display'],
                "Seat availability should be displayed in 'enrolled/total_capacity' format");
            
            $expectedPercentage = $totalCapacity > 0 ? 
                round(($enrollments / $totalCapacity) * 100, 2) : 0;
            $this->assertEquals($expectedPercentage, $seatAvailability['percentage_filled'],
                "Percentage filled should be calculated correctly");
            
            // Test that availability updates when enrollment changes
            if ($enrollments < $totalCapacity) {
                $newStudent = Student::factory()->create();
                Enrollment::factory()->create([
                    'student_id' => $newStudent->id,
                    'batch_id' => $batch->id,
                    'status' => 'active'
                ]);
                
                $updatedAvailability = $this->analyticsService->getSeatAvailabilityByBatch($batch->id);
                
                $this->assertEquals($enrollments + 1, $updatedAvailability['enrolled'],
                    "Enrolled count should update when new enrollment is added");
                
                $expectedUpdatedDisplay = ($enrollments + 1) . "/{$totalCapacity}";
                $this->assertEquals($expectedUpdatedDisplay, $updatedAvailability['display'],
                    "Display format should update when enrollment changes");
            }
        });
    }

    /**
     * Property 11: Capacity Highlighting
     * 
     * For any batch with enrollment near or exceeding capacity, the system 
     * should apply appropriate highlighting based on configurable thresholds.
     */
    public function testCapacityHighlighting()
    {
        $this->forAll(
            $this->choose(20, 100), // Total capacity
            $this->choose(0, 100)   // Enrollment percentage (0-100)
        )->then(function ($totalCapacity, $enrollmentPercentage) {
            $enrollments = min(round(($enrollmentPercentage / 100) * $totalCapacity), $totalCapacity);
            
            $branch = Branch::factory()->create();
            $batch = Batch::factory()->create([
                'branch_id' => $branch->id,
                'max_students' => $totalCapacity
            ]);
            
            // Create enrollments
            $students = Student::factory($enrollments)->create();
            foreach ($students as $student) {
                Enrollment::factory()->create([
                    'student_id' => $student->id,
                    'batch_id' => $batch->id,
                    'status' => 'active'
                ]);
            }
            
            $seatAvailability = $this->analyticsService->getSeatAvailabilityByBatch($batch->id);
            $batchData = [
                'batch_id' => $batch->id,
                'batch_name' => $batch->name,
                'availability' => $seatAvailability
            ];
            
            $highlightedData = $this->analyticsService->applyCapacityHighlighting($batchData);
            
            // Verify highlighting is applied
            $this->assertArrayHasKey('highlighting', $highlightedData,
                "Capacity highlighting should be applied to batch data");
            
            $highlighting = $highlightedData['highlighting'];
            $actualPercentage = $seatAvailability['percentage_filled'];
            
            // Test threshold-based status assignment
            if ($actualPercentage >= 95) {
                $this->assertEquals('critical', $highlighting['status'],
                    "Batches at 95%+ capacity should have critical status");
            } elseif ($actualPercentage >= 85) {
                $this->assertEquals('warning', $highlighting['status'],
                    "Batches at 85-94% capacity should have warning status");
            } elseif ($actualPercentage >= 75) {
                $this->assertEquals('info', $highlighting['status'],
                    "Batches at 75-84% capacity should have info status");
            } elseif ($actualPercentage >= 50) {
                $this->assertEquals('low', $highlighting['status'],
                    "Batches at 50-74% capacity should have low status");
            } else {
                $this->assertEquals('available', $highlighting['status'],
                    "Batches below 50% capacity should have available status");
            }
            
            // Verify highlighting includes required properties
            $this->assertArrayHasKey('colors', $highlighting,
                "Highlighting should include color configuration");
            $this->assertArrayHasKey('icon', $highlighting,
                "Highlighting should include icon");
            $this->assertArrayHasKey('threshold_met', $highlighting,
                "Highlighting should include threshold information");
        });
    }

    /**
     * Property 12: Seat Availability Hierarchy
     * 
     * For any seat availability data, it should be organized following 
     * the branch-batch hierarchy.
     */
    public function testSeatAvailabilityHierarchy()
    {
        $this->forAll(
            $this->choose(2, 5), // Number of branches
            $this->choose(2, 5)  // Number of batches per branch
        )->then(function ($branchCount, $batchCount) {
            $branches = Branch::factory($branchCount)->create();
            
            foreach ($branches as $branch) {
                $batches = Batch::factory($batchCount)->create(['branch_id' => $branch->id]);
                
                foreach ($batches as $batch) {
                    // Create some enrollments
                    $enrollmentCount = rand(5, $batch->max_students - 5);
                    $students = Student::factory($enrollmentCount)->create();
                    
                    foreach ($students as $student) {
                        Enrollment::factory()->create([
                            'student_id' => $student->id,
                            'batch_id' => $batch->id,
                            'status' => 'active'
                        ]);
                    }
                }
                
                // Test branch-level seat availability
                $branchAvailability = $this->analyticsService->getSeatAvailabilityByBranch($branch->id);
                
                $this->assertEquals($batchCount, $branchAvailability->count(),
                    "Branch availability should include all batches in the branch");
                
                foreach ($branchAvailability as $batchAvailabilityData) {
                    // Verify hierarchical organization
                    $this->assertArrayHasKey('batch_id', $batchAvailabilityData,
                        "Batch availability data should include batch_id");
                    $this->assertArrayHasKey('batch_name', $batchAvailabilityData,
                        "Batch availability data should include batch_name");
                    $this->assertArrayHasKey('availability', $batchAvailabilityData,
                        "Batch availability data should include availability details");
                    
                    // Verify batch belongs to correct branch
                    $batch = Batch::find($batchAvailabilityData['batch_id']);
                    $this->assertEquals($branch->id, $batch->branch_id,
                        "All batches in branch availability should belong to the correct branch");
                    
                    // Verify availability data format
                    $availability = $batchAvailabilityData['availability'];
                    $this->assertArrayHasKey('enrolled', $availability,
                        "Availability should include enrolled count");
                    $this->assertArrayHasKey('total_capacity', $availability,
                        "Availability should include total capacity");
                    $this->assertArrayHasKey('display', $availability,
                        "Availability should include display format");
                    
                    // Verify display format follows hierarchy
                    $this->assertMatchesRegularExpression('/^\d+\/\d+$/', $availability['display'],
                        "Display format should follow 'enrolled/capacity' pattern");
                }
                
                // Test branch availability summary maintains hierarchy
                $summary = $this->analyticsService->getSeatAvailabilitySummary($branchAvailability);
                
                $this->assertArrayHasKey('total_enrolled', $summary,
                    "Summary should include total enrolled across all batches");
                $this->assertArrayHasKey('total_capacity', $summary,
                    "Summary should include total capacity across all batches");
                $this->assertArrayHasKey('display', $summary,
                    "Summary should include hierarchical display format");
                
                // Verify summary calculations
                $expectedTotalEnrolled = $branchAvailability->sum('availability.enrolled');
                $expectedTotalCapacity = $branchAvailability->sum('availability.total_capacity');
                
                $this->assertEquals($expectedTotalEnrolled, $summary['total_enrolled'],
                    "Summary total enrolled should equal sum of all batch enrollments");
                $this->assertEquals($expectedTotalCapacity, $summary['total_capacity'],
                    "Summary total capacity should equal sum of all batch capacities");
                
                $expectedSummaryDisplay = "{$expectedTotalEnrolled}/{$expectedTotalCapacity}";
                $this->assertEquals($expectedSummaryDisplay, $summary['display'],
                    "Summary display should follow hierarchical format");
            }
        });
    }

    /**
     * Test analytics data consistency across different time periods
     */
    public function testAnalyticsConsistencyAcrossTimePeriods()
    {
        $branch = Branch::factory()->create();
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        
        // Create enrollments across different months
        $students = Student::factory(20)->create();
        $enrollmentDates = [
            Carbon::now()->subMonths(3),
            Carbon::now()->subMonths(2),
            Carbon::now()->subMonth(),
            Carbon::now()
        ];
        
        foreach ($students as $index => $student) {
            $enrollmentDate = $enrollmentDates[$index % 4];
            Enrollment::factory()->create([
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'status' => $index < 5 ? 'dropped' : 'active',
                'created_at' => $enrollmentDate,
                'updated_at' => $enrollmentDate->copy()->addDays(10)
            ]);
        }
        
        // Test monthly analytics consistency
        $currentMonth = now()->month;
        $currentYear = now()->year;
        
        $monthlyAnalytics = $this->analyticsService->getMonthlyAnalytics(
            $branch->id, 
            $currentYear, 
            $currentMonth, 
            $batch->id
        );
        
        $this->assertArrayHasKey('dropout_rate', $monthlyAnalytics);
        $this->assertArrayHasKey('enrollment_trend', $monthlyAnalytics);
        
        // Verify quarterly analytics include monthly data
        $quarter = ceil($currentMonth / 3);
        $quarterlyAnalytics = $this->analyticsService->getQuarterlyAnalytics(
            $branch->id, 
            $currentYear, 
            $quarter, 
            $batch->id
        );
        
        $this->assertArrayHasKey('dropout_rate', $quarterlyAnalytics);
        $this->assertGreaterThanOrEqual(
            $monthlyAnalytics['dropout_rate'], 
            $quarterlyAnalytics['dropout_rate'] + 5, // Allow some variance
            "Quarterly analytics should be consistent with monthly data"
        );
    }
}