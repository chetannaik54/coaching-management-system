<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DashboardDataUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $data;
    public $type;
    public $branchId;
    public $userId;

    /**
     * Create a new event instance.
     */
    public function __construct($data, $type, $branchId = null, $userId = null)
    {
        $this->data = $data;
        $this->type = $type;
        $this->branchId = $branchId;
        $this->userId = $userId;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        $channels = [];

        // Broadcast to owner dashboard
        $channels[] = new PrivateChannel('dashboard.owner');

        // Broadcast to specific branch if provided
        if ($this->branchId) {
            $channels[] = new PrivateChannel('branch.' . $this->branchId);
        }

        // Broadcast to specific user if provided
        if ($this->userId) {
            $channels[] = new PrivateChannel('App.Models.User.' . $this->userId);
        }

        return $channels;
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'type' => $this->type,
            'data' => $this->data,
            'timestamp' => now()->toISOString(),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'dashboard.updated';
    }
}