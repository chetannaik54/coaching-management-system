<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use App\Models\User;
use App\Models\Branch;
use App\Models\Batch;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Unit tests for Batch model conflict detection methods
 * 
 * Tests the hasTimeConflictWith and hasScheduleConflictWith methods
 * Requirements: 3.3, 3.4
 */
class BatchConflictTest extends TestCase
{
    use RefreshDatabase;

    protected $branch;
    protected $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'teacher']);

        $this->branch = Branch::factory()->create();
        
        $this->teacher = User::factory()->create([
            'branch_id' => $this->branch->id,
        ]);
        $this->teacher->assignRole('teacher');
    }

    /** @test */
    public function it_detects_no_time_conflict_when_days_do_not_overlap()
    {
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['monday', 'wednesday']),
        ]);

        // Different days, same time - no conflict
        $hasConflict = $batch1->hasTimeConflictWith('09:00', '10:00', ['tuesday', 'thursday']);
        
        $this->assertFalse($hasConflict);
    }

    /** @test */
    public function it_detects_no_time_conflict_when_times_do_not_overlap()
    {
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['monday']),
        ]);

        // Same day, non-overlapping times - no conflict
        $hasConflict1 = $batch1->hasTimeConflictWith('08:00', '09:00', ['monday']); // Before
        $hasConflict2 = $batch1->hasTimeConflictWith('10:00', '11:00', ['monday']); // After
        
        $this->assertFalse($hasConflict1);
        $this->assertFalse($hasConflict2);
    }

    /** @test */
    public function it_detects_time_conflict_when_times_overlap_on_same_day()
    {
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['monday']),
        ]);

        // Test various overlapping scenarios
        $testCases = [
            ['08:30', '09:30'], // Starts before, ends during
            ['09:30', '10:30'], // Starts during, ends after
            ['08:30', '10:30'], // Completely contains
            ['09:15', '09:45'], // Completely contained within
            ['09:00', '10:00'], // Exact same time
        ];

        foreach ($testCases as [$startTime, $endTime]) {
            $hasConflict = $batch1->hasTimeConflictWith($startTime, $endTime, ['monday']);
            $this->assertTrue($hasConflict, "Expected conflict for {$startTime}-{$endTime}");
        }
    }

    /** @test */
    public function it_detects_time_conflict_when_days_partially_overlap()
    {
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '14:00',
            'end_time' => '15:00',
            'days_of_week' => json_encode(['monday', 'wednesday', 'friday']),
        ]);

        // Overlapping on some days with overlapping time
        $hasConflict = $batch1->hasTimeConflictWith('14:30', '15:30', ['wednesday', 'thursday']);
        
        $this->assertTrue($hasConflict);
    }

    /** @test */
    public function it_handles_case_insensitive_day_comparison()
    {
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '11:00',
            'end_time' => '12:00',
            'days_of_week' => json_encode(['monday', 'wednesday']),
        ]);

        // Test with different case variations
        $hasConflict1 = $batch1->hasTimeConflictWith('11:30', '12:30', ['Monday']);
        $hasConflict2 = $batch1->hasTimeConflictWith('11:30', '12:30', ['WEDNESDAY']);
        $hasConflict3 = $batch1->hasTimeConflictWith('11:30', '12:30', ['WeDnEsDaY']);
        
        $this->assertTrue($hasConflict1);
        $this->assertTrue($hasConflict2);
        $this->assertTrue($hasConflict3);
    }

    /** @test */
    public function it_detects_schedule_conflict_between_two_batches()
    {
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['tuesday']),
        ]);

        $batch2 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '09:30',
            'end_time' => '10:30',
            'days_of_week' => json_encode(['tuesday']),
        ]);

        $hasConflict = $batch1->hasScheduleConflictWith($batch2);
        
        $this->assertTrue($hasConflict);
    }

    /** @test */
    public function it_detects_no_schedule_conflict_between_non_overlapping_batches()
    {
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['monday']),
        ]);

        $batch2 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '11:00',
            'end_time' => '12:00',
            'days_of_week' => json_encode(['tuesday']),
        ]);

        $hasConflict = $batch1->hasScheduleConflictWith($batch2);
        
        $this->assertFalse($hasConflict);
    }

    /** @test */
    public function it_handles_edge_case_with_exact_adjacent_times()
    {
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['friday']),
        ]);

        // Exactly adjacent times should not conflict
        $hasConflict1 = $batch1->hasTimeConflictWith('08:00', '09:00', ['friday']); // Ends when batch1 starts
        $hasConflict2 = $batch1->hasTimeConflictWith('10:00', '11:00', ['friday']); // Starts when batch1 ends
        
        $this->assertFalse($hasConflict1);
        $this->assertFalse($hasConflict2);
    }

    /** @test */
    public function it_handles_empty_days_of_week_array()
    {
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode([]),
        ]);

        // Empty days should never conflict
        $hasConflict = $batch1->hasTimeConflictWith('09:00', '10:00', ['monday']);
        
        $this->assertFalse($hasConflict);
    }

    /** @test */
    public function it_handles_malformed_days_of_week_data()
    {
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => 'monday,tuesday', // String instead of JSON array
        ]);

        // Should handle gracefully using getDaysOfWeekArray method
        $hasConflict = $batch1->hasTimeConflictWith('09:30', '10:30', ['monday']);
        
        $this->assertTrue($hasConflict);
    }

    /** @test */
    public function it_correctly_parses_days_of_week_from_different_formats()
    {
        // Test JSON array format
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['monday', 'wednesday']),
        ]);

        // Test comma-separated string format
        $batch2 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '11:00',
            'end_time' => '12:00',
            'days_of_week' => 'tuesday, thursday',
        ]);

        $days1 = $batch1->getDaysOfWeekArray();
        $days2 = $batch2->getDaysOfWeekArray();

        $this->assertEquals(['monday', 'wednesday'], $days1);
        $this->assertEquals(['tuesday', 'thursday'], $days2);
    }

    /** @test */
    public function it_validates_time_format_handling()
    {
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '09:00:00', // With seconds
            'end_time' => '10:00:00',
            'days_of_week' => json_encode(['monday']),
        ]);

        // Should handle different time formats correctly
        $hasConflict1 = $batch1->hasTimeConflictWith('09:30', '10:30', ['monday']); // H:i format
        $hasConflict2 = $batch1->hasTimeConflictWith('09:30:00', '10:30:00', ['monday']); // H:i:s format
        
        $this->assertTrue($hasConflict1);
        $this->assertTrue($hasConflict2);
    }

    /** @test */
    public function it_handles_cross_midnight_time_scenarios()
    {
        // Edge case: late evening class
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '23:00',
            'end_time' => '23:59',
            'days_of_week' => json_encode(['saturday']),
        ]);

        // Early morning class next day - should not conflict
        $hasConflict = $batch1->hasTimeConflictWith('00:00', '01:00', ['sunday']);
        
        $this->assertFalse($hasConflict);
    }

    /** @test */
    public function it_detects_conflicts_with_multiple_overlapping_days()
    {
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '14:00',
            'end_time' => '15:00',
            'days_of_week' => json_encode(['monday', 'tuesday', 'wednesday', 'thursday', 'friday']),
        ]);

        // Should detect conflict when any day overlaps
        $hasConflict1 = $batch1->hasTimeConflictWith('14:30', '15:30', ['monday']); // Single overlapping day
        $hasConflict2 = $batch1->hasTimeConflictWith('14:30', '15:30', ['saturday', 'sunday']); // No overlapping days
        $hasConflict3 = $batch1->hasTimeConflictWith('14:30', '15:30', ['wednesday', 'saturday']); // Partial overlap
        
        $this->assertTrue($hasConflict1);
        $this->assertFalse($hasConflict2);
        $this->assertTrue($hasConflict3);
    }

    /** @test */
    public function it_validates_minute_level_precision_in_conflict_detection()
    {
        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'start_time' => '09:15',
            'end_time' => '10:45',
            'days_of_week' => json_encode(['wednesday']),
        ]);

        // Test precise minute-level conflicts
        $testCases = [
            ['09:14', '09:16', true],   // 1-minute overlap
            ['10:44', '10:46', true],   // 1-minute overlap at end
            ['09:14', '09:15', false],  // Exactly adjacent (no overlap)
            ['10:45', '10:46', false],  // Exactly adjacent (no overlap)
            ['09:16', '10:44', true],   // Completely contained
        ];

        foreach ($testCases as [$startTime, $endTime, $shouldConflict]) {
            $hasConflict = $batch1->hasTimeConflictWith($startTime, $endTime, ['wednesday']);
            
            if ($shouldConflict) {
                $this->assertTrue($hasConflict, "Expected conflict for {$startTime}-{$endTime}");
            } else {
                $this->assertFalse($hasConflict, "Expected no conflict for {$startTime}-{$endTime}");
            }
        }
    }
}