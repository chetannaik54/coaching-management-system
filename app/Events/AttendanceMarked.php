<?php

namespace App\Events;

use App\Models\Attendance;
use App\Models\Batch;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AttendanceMarked implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $attendance;
    public $batch;

    /**
     * Create a new event instance.
     */
    public function __construct(Attendance $attendance)
    {
        $this->attendance = $attendance;
        $this->batch = $attendance->batch;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('batch.' . $this->batch->id),
            new PrivateChannel('branch.' . $this->batch->branch_id),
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
            'attendance' => [
                'id' => $this->attendance->id,
                'student_id' => $this->attendance->student_id,
                'student_name' => $this->attendance->student->name,
                'batch_id' => $this->attendance->batch_id,
                'batch_name' => $this->batch->name,
                'status' => $this->attendance->status,
                'date' => $this->attendance->date,
                'marked_at' => $this->attendance->updated_at->toISOString(),
            ],
            'batch_stats' => [
                'total_students' => $this->batch->activeStudents()->count(),
                'present_today' => $this->batch->attendances()
                    ->whereDate('date', now())
                    ->where('status', 'present')
                    ->count(),
            ],
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'attendance.marked';
    }
}