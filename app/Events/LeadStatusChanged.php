<?php

namespace App\Events;

use App\Models\Lead;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LeadStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $lead;
    public $oldStatus;
    public $newStatus;

    /**
     * Create a new event instance.
     */
    public function __construct(Lead $lead, $oldStatus, $newStatus)
    {
        $this->lead = $lead;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('branch.' . $this->lead->branch_id),
            new PrivateChannel('dashboard.owner'),
        ];
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'lead' => [
                'id' => $this->lead->id,
                'name' => $this->lead->name,
                'phone' => $this->lead->phone,
                'source' => $this->lead->source,
                'interested_program' => $this->lead->interested_program,
                'old_status' => $this->oldStatus,
                'new_status' => $this->newStatus,
                'updated_at' => $this->lead->updated_at->toISOString(),
            ],
            'branch_stats' => [
                'total_leads' => Lead::where('branch_id', $this->lead->branch_id)->count(),
                'pending_leads' => Lead::where('branch_id', $this->lead->branch_id)
                    ->where('status', 'pending')->count(),
                'converted_leads' => Lead::where('branch_id', $this->lead->branch_id)
                    ->where('status', 'converted')->count(),
                'conversion_rate' => $this->calculateConversionRate(),
            ],
        ];
    }

    /**
     * Calculate conversion rate for the branch
     */
    private function calculateConversionRate(): float
    {
        $totalLeads = Lead::where('branch_id', $this->lead->branch_id)->count();
        $convertedLeads = Lead::where('branch_id', $this->lead->branch_id)
            ->where('status', 'converted')->count();

        return $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 2) : 0;
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'lead.status.changed';
    }
}