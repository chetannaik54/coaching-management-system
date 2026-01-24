<?php

namespace App\Events;

use App\Models\Student;
use App\Models\Batch;
use App\Models\Enrollment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StudentEnrolled implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $student;
    public $batch;
    public $enrollment;

    /**
     * Create a new event instance.
     */
    public function __construct(Student $student, Batch $batch, Enrollment $enrollment)
    {
        $this->student = $student;
        $this->batch = $batch;
        $this->enrollment = $enrollment;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('batch.' . $this->batch->id),
            new PrivateChannel('branch.' . $this->student->branch_id),
            new PrivateChannel('teacher.' . $this->batch->teacher_id),
            new PrivateChannel('dashboard.owner'),
        ];
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'student' => [
                'id' => $this->student->id,
                'name' => $this->student->name,
                'email' => $this->student->email,
                'phone' => $this->student->phone,
            ],
            'batch' => [
                'id' => $this->batch->id,
                'name' => $this->batch->name,
                'teacher_name' => $this->batch->teacher->name,
            ],
            'enrollment' => [
                'id' => $this->enrollment->id,
                'enrolled_at' => $this->enrollment->enrolled_at->toISOString(),
                'status' => $this->enrollment->status,
            ],
            'stats' => [
                'total_students' => $this->batch->activeStudents()->count(),
                'branch_students' => Student::byBranch($this->student->branch_id)->active()->count(),
            ],
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'student.enrolled';
    }
}