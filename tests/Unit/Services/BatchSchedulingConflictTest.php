<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\User;
use App\Models\Branch;
use App\Models\Batch;
use App\Repositories\TimetableRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;

/**
 * Unit tests for batch scheduling conflicts
 * 
 * Tests teacher availability validation and room booking conflicts
 * Requirements: 3.3, 3.4
 */
class BatchSchedulingConflictTest extends TestCase
{
    use RefreshDatabase;

    protected $branch;
    protected $teacher1;
    protected $teacher2;
    protected $timetableRepository;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'admin']);
        \Spatie\Permission\Models\Role::create(['name' => 'teacher']);

        $this->branch = Branch::factory()->create();
        
        $this->teacher1 = User::factory()->create([
            'branch_id' => $this->branch->id,
            'name' => 'Teacher One',
        ]);
        $this->teacher1->assignRole('teacher');

        $this->teacher2 = User::factory()->create([
            'branch_id' => $this->branch->id,
            'name' => 'Teacher Two',
        ]);
        $this->teacher2->assignRole('teacher');

        $this->timetableRepository = new TimetableRepository(new Batch());
    }

    /** @test */
    public function it_detects_no_conflicts_when_teacher_is_available()
    {
        // Create a batch for teacher1 on Monday 9-10 AM
        Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher1->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['monday']),
            'status' => 'active',
        ]);

        // Check for conflicts with teacher1 on Tuesday 9-10 AM (different day)
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['tuesday'],
        ], null, $this->teacher1->id);

        $this->assertInstanceOf(Collection::class, $conflicts);
        $this->assertTrue($conflicts->isEmpty());
    }

    /** @test */
    public function it_detects_teacher_time_conflict_same_day_overlapping_time()
    {
        // Create a batch for teacher1 on Monday 9-10 AM
        $existingBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher1->id,
            'name' => 'Math Class',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['monday']),
            'status' => 'active',
        ]);

        // Check for conflicts with teacher1 on Monday 9:30-10:30 AM (overlapping)
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '09:30',
            'end_time' => '10:30',
            'days_of_week' => ['monday'],
        ], null, $this->teacher1->id);

        $this->assertCount(1, $conflicts);
        $this->assertEquals($existingBatch->id, $conflicts->first()->id);
        $this->assertEquals('Math Class', $conflicts->first()->name);
    }

    /** @test */
    public function it_detects_teacher_time_conflict_exact_same_time()
    {
        // Create a batch for teacher1 on Wednesday 2-3 PM
        $existingBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher1->id,
            'name' => 'Science Class',
            'start_time' => '14:00',
            'end_time' => '15:00',
            'days_of_week' => json_encode(['wednesday']),
            'status' => 'active',
        ]);

        // Check for conflicts with teacher1 on Wednesday 2-3 PM (exact same time)
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '14:00',
            'end_time' => '15:00',
            'days_of_week' => ['wednesday'],
        ], null, $this->teacher1->id);

        $this->assertCount(1, $conflicts);
        $this->assertEquals($existingBatch->id, $conflicts->first()->id);
    }

    /** @test */
    public function it_allows_back_to_back_classes_for_same_teacher()
    {
        // Create a batch for teacher1 on Monday 9-10 AM
        Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher1->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['monday']),
            'status' => 'active',
        ]);

        // Check for conflicts with teacher1 on Monday 10-11 AM (back-to-back, no overlap)
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '10:00',
            'end_time' => '11:00',
            'days_of_week' => ['monday'],
        ], null, $this->teacher1->id);

        $this->assertTrue($conflicts->isEmpty());
    }

    /** @test */
    public function it_detects_teacher_conflict_across_multiple_days()
    {
        // Create a batch for teacher1 on Monday and Wednesday 9-10 AM
        $existingBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher1->id,
            'name' => 'English Class',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['monday', 'wednesday']),
            'status' => 'active',
        ]);

        // Check for conflicts with teacher1 on Monday, Tuesday, Wednesday 9:30-10:30 AM
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '09:30',
            'end_time' => '10:30',
            'days_of_week' => ['monday', 'tuesday', 'wednesday'],
        ], null, $this->teacher1->id);

        $this->assertCount(1, $conflicts);
        $this->assertEquals($existingBatch->id, $conflicts->first()->id);
    }

    /** @test */
    public function it_ignores_inactive_batches_when_checking_conflicts()
    {
        // Create an inactive batch for teacher1
        Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher1->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['monday']),
            'status' => 'inactive',
        ]);

        // Check for conflicts with teacher1 on Monday 9-10 AM
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday'],
        ], null, $this->teacher1->id);

        $this->assertTrue($conflicts->isEmpty());
    }

    /** @test */
    public function it_excludes_specified_batch_when_checking_conflicts()
    {
        // Create a batch for teacher1
        $existingBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher1->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['monday']),
            'status' => 'active',
        ]);

        // Check for conflicts excluding the existing batch (simulating update scenario)
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday'],
        ], $existingBatch->id, $this->teacher1->id);

        $this->assertTrue($conflicts->isEmpty());
    }

    /** @test */
    public function it_detects_no_room_conflicts_when_room_is_available()
    {
        // Create a batch in Room A on Monday 9-10 AM
        Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'room' => 'Room A',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['monday']),
            'status' => 'active',
        ]);

        // Check for conflicts in Room A on Tuesday 9-10 AM (different day)
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['tuesday'],
        ], null, null, 'Room A');

        $this->assertTrue($conflicts->isEmpty());
    }

    /** @test */
    public function it_detects_room_booking_conflict_same_time()
    {
        // Create a batch in Room B on Friday 11 AM-12 PM
        $existingBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'room' => 'Room B',
            'name' => 'Physics Lab',
            'start_time' => '11:00',
            'end_time' => '12:00',
            'days_of_week' => json_encode(['friday']),
            'status' => 'active',
        ]);

        // Check for conflicts in Room B on Friday 11 AM-12 PM (exact same time)
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '11:00',
            'end_time' => '12:00',
            'days_of_week' => ['friday'],
        ], null, null, 'Room B');

        $this->assertCount(1, $conflicts);
        $this->assertEquals($existingBatch->id, $conflicts->first()->id);
        $this->assertEquals('Physics Lab', $conflicts->first()->name);
    }

    /** @test */
    public function it_detects_room_booking_conflict_overlapping_time()
    {
        // Create a batch in Room C on Thursday 3-4 PM
        $existingBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'room' => 'Room C',
            'name' => 'Chemistry Lab',
            'start_time' => '15:00',
            'end_time' => '16:00',
            'days_of_week' => json_encode(['thursday']),
            'status' => 'active',
        ]);

        // Check for conflicts in Room C on Thursday 3:30-4:30 PM (overlapping)
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '15:30',
            'end_time' => '16:30',
            'days_of_week' => ['thursday'],
        ], null, null, 'Room C');

        $this->assertCount(1, $conflicts);
        $this->assertEquals($existingBatch->id, $conflicts->first()->id);
    }

    /** @test */
    public function it_allows_back_to_back_room_bookings()
    {
        // Create a batch in Room D on Saturday 10-11 AM
        Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'room' => 'Room D',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'days_of_week' => json_encode(['saturday']),
            'status' => 'active',
        ]);

        // Check for conflicts in Room D on Saturday 11 AM-12 PM (back-to-back)
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '11:00',
            'end_time' => '12:00',
            'days_of_week' => ['saturday'],
        ], null, null, 'Room D');

        $this->assertTrue($conflicts->isEmpty());
    }

    /** @test */
    public function it_detects_room_conflict_across_multiple_days()
    {
        // Create a batch in Room E on Tuesday and Thursday 1-2 PM
        $existingBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'room' => 'Room E',
            'name' => 'Biology Lab',
            'start_time' => '13:00',
            'end_time' => '14:00',
            'days_of_week' => json_encode(['tuesday', 'thursday']),
            'status' => 'active',
        ]);

        // Check for conflicts in Room E on Monday, Tuesday, Wednesday 1:30-2:30 PM
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '13:30',
            'end_time' => '14:30',
            'days_of_week' => ['monday', 'tuesday', 'wednesday'],
        ], null, null, 'Room E');

        $this->assertCount(1, $conflicts);
        $this->assertEquals($existingBatch->id, $conflicts->first()->id);
    }

    /** @test */
    public function it_handles_different_rooms_without_conflicts()
    {
        // Create a batch in Room F on Monday 9-10 AM
        Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'room' => 'Room F',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => json_encode(['monday']),
            'status' => 'active',
        ]);

        // Check for conflicts in Room G on Monday 9-10 AM (different room)
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday'],
        ], null, null, 'Room G');

        $this->assertTrue($conflicts->isEmpty());
    }

    /** @test */
    public function it_detects_both_teacher_and_room_conflicts_simultaneously()
    {
        // Create a batch with teacher1 in Room H on Monday 2-3 PM
        $teacherConflictBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher1->id,
            'room' => 'Room H',
            'name' => 'Math Advanced',
            'start_time' => '14:00',
            'end_time' => '15:00',
            'days_of_week' => json_encode(['monday']),
            'status' => 'active',
        ]);

        // Create another batch with different teacher in Room H on Monday 2:30-3:30 PM
        $roomConflictBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher2->id,
            'room' => 'Room H',
            'name' => 'Science Advanced',
            'start_time' => '14:30',
            'end_time' => '15:30',
            'days_of_week' => json_encode(['monday']),
            'status' => 'active',
        ]);

        // Check for teacher conflicts
        $teacherConflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '14:15',
            'end_time' => '15:15',
            'days_of_week' => ['monday'],
        ], null, $this->teacher1->id);

        // Check for room conflicts
        $roomConflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '14:15',
            'end_time' => '15:15',
            'days_of_week' => ['monday'],
        ], null, null, 'Room H');

        $this->assertCount(1, $teacherConflicts);
        $this->assertEquals($teacherConflictBatch->id, $teacherConflicts->first()->id);

        $this->assertCount(2, $roomConflicts);
        $this->assertTrue($roomConflicts->contains('id', $teacherConflictBatch->id));
        $this->assertTrue($roomConflicts->contains('id', $roomConflictBatch->id));
    }

    /** @test */
    public function it_validates_time_overlap_edge_cases()
    {
        // Create a batch on Sunday 8-9 AM
        $existingBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher1->id,
            'start_time' => '08:00',
            'end_time' => '09:00',
            'days_of_week' => json_encode(['sunday']),
            'status' => 'active',
        ]);

        // Test various time scenarios
        $testCases = [
            // No conflict: ends exactly when existing starts
            ['07:00', '08:00', false],
            // No conflict: starts exactly when existing ends
            ['09:00', '10:00', false],
            // Conflict: starts before and overlaps
            ['07:30', '08:30', true],
            // Conflict: starts during and extends after
            ['08:30', '09:30', true],
            // Conflict: completely contains existing
            ['07:30', '09:30', true],
            // Conflict: completely contained within existing
            ['08:15', '08:45', true],
        ];

        foreach ($testCases as [$startTime, $endTime, $shouldHaveConflict]) {
            $conflicts = $this->timetableRepository->findScheduleConflicts([
                'start_time' => $startTime,
                'end_time' => $endTime,
                'days_of_week' => ['sunday'],
            ], null, $this->teacher1->id);

            if ($shouldHaveConflict) {
                $this->assertCount(1, $conflicts, "Expected conflict for {$startTime}-{$endTime}");
            } else {
                $this->assertTrue($conflicts->isEmpty(), "Expected no conflict for {$startTime}-{$endTime}");
            }
        }
    }

    /** @test */
    public function it_handles_case_insensitive_day_matching()
    {
        // Create a batch on Monday (lowercase in JSON)
        $existingBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher1->id,
            'start_time' => '10:00',
            'end_time' => '11:00',
            'days_of_week' => json_encode(['monday']),
            'status' => 'active',
        ]);

        // Check for conflicts using different case variations
        $conflicts1 = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '10:00',
            'end_time' => '11:00',
            'days_of_week' => ['Monday'],
        ], null, $this->teacher1->id);

        $conflicts2 = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '10:00',
            'end_time' => '11:00',
            'days_of_week' => ['MONDAY'],
        ], null, $this->teacher1->id);

        $this->assertCount(1, $conflicts1);
        $this->assertCount(1, $conflicts2);
    }

    /** @test */
    public function it_handles_empty_days_of_week_gracefully()
    {
        // Create a batch with empty days (edge case)
        $existingBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher1->id,
            'start_time' => '10:00',
            'end_time' => '11:00',
            'days_of_week' => json_encode([]),
            'status' => 'active',
        ]);

        // Check for conflicts - should not find any since no days overlap
        $conflicts = $this->timetableRepository->findScheduleConflicts([
            'start_time' => '10:00',
            'end_time' => '11:00',
            'days_of_week' => ['monday'],
        ], null, $this->teacher1->id);

        $this->assertTrue($conflicts->isEmpty());
    }
}