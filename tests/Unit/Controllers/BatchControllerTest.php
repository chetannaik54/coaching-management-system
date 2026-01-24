<?php

namespace Tests\Unit\Controllers;

use Tests\TestCase;
use App\Models\User;
use App\Models\Branch;
use App\Models\Batch;
use App\Repositories\TimetableRepository;
use App\Http\Controllers\BatchController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Mockery;

class BatchControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $branch;
    protected $teacher;
    protected $timetableRepository;
    protected $controller;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles first
        \Spatie\Permission\Models\Role::create(['name' => 'admin']);
        \Spatie\Permission\Models\Role::create(['name' => 'teacher']);

        $this->branch = Branch::factory()->create();
        
        $this->user = User::factory()->create([
            'branch_id' => $this->branch->id,
        ]);
        $this->user->assignRole('admin');

        $this->teacher = User::factory()->create([
            'branch_id' => $this->branch->id,
        ]);
        $this->teacher->assignRole('teacher');

        $this->timetableRepository = Mockery::mock(TimetableRepository::class);
        $this->controller = new BatchController($this->timetableRepository);

        $this->actingAs($this->user);
    }

    /** @test */
    public function it_can_check_for_conflicts_via_ajax()
    {
        // Mock the repository to return no conflicts
        $this->timetableRepository
            ->shouldReceive('findScheduleConflicts')
            ->once()
            ->andReturn(collect());

        $request = Request::create('/batches/check-conflicts', 'POST', [
            'teacher_id' => $this->teacher->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday', 'wednesday'],
        ]);

        $response = $this->controller->checkConflicts($request);
        $data = $response->getData(true);

        $this->assertFalse($data['has_conflicts']);
        $this->assertEmpty($data['conflicts']);
    }

    /** @test */
    public function it_detects_teacher_conflicts()
    {
        $conflictingBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher->id,
            'name' => 'Conflicting Batch',
            'subject' => 'Math',
            'start_time' => '09:30',
            'end_time' => '10:30',
            'days_of_week' => json_encode(['monday']),
        ]);

        // Mock the repository to return the conflicting batch
        $this->timetableRepository
            ->shouldReceive('findScheduleConflicts')
            ->once()
            ->andReturn(collect([$conflictingBatch]));

        $request = Request::create('/batches/check-conflicts', 'POST', [
            'teacher_id' => $this->teacher->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday'],
        ]);

        $response = $this->controller->checkConflicts($request);
        $data = $response->getData(true);

        $this->assertTrue($data['has_conflicts']);
        $this->assertArrayHasKey('teacher', $data['conflicts']);
        $this->assertCount(1, $data['conflicts']['teacher']);
        $this->assertEquals('Conflicting Batch', $data['conflicts']['teacher'][0]['name']);
    }

    /** @test */
    public function it_detects_room_conflicts()
    {
        $conflictingBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'name' => 'Room Conflict Batch',
            'subject' => 'Science',
            'room' => 'Room A',
            'start_time' => '09:30',
            'end_time' => '10:30',
            'days_of_week' => json_encode(['tuesday']),
        ]);

        // Mock the repository to return the conflicting batch
        $this->timetableRepository
            ->shouldReceive('findScheduleConflicts')
            ->once()
            ->andReturn(collect([$conflictingBatch]));

        $request = Request::create('/batches/check-conflicts', 'POST', [
            'room' => 'Room A',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['tuesday'],
        ]);

        $response = $this->controller->checkConflicts($request);
        $data = $response->getData(true);

        $this->assertTrue($data['has_conflicts']);
        $this->assertArrayHasKey('room', $data['conflicts']);
        $this->assertCount(1, $data['conflicts']['room']);
        $this->assertEquals('Room Conflict Batch', $data['conflicts']['room'][0]['name']);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}