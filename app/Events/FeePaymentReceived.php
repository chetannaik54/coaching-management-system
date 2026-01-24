<?php

namespace App\Events;

use App\Models\FeeRecord;
use App\Models\Student;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FeePaymentReceived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $feeRecord;
    public $student;

    /**
     * Create a new event instance.
     */
    public function __construct(FeeRecord $feeRecord)
    {
        $this->feeRecord = $feeRecord;
        $this->student = $feeRecord->student;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('branch.' . $this->student->branch_id),
            new PrivateChannel('dashboard.owner'),
        ];

        // Notify student if they have a user account
        if ($this->student->user) {
            $channels[] = new PrivateChannel('App.Models.User.' . $this->student->user->id);
        }

        return $channels;
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'payment' => [
                'id' => $this->feeRecord->id,
                'amount_paid' => $this->feeRecord->amount_paid,
                'payment_date' => $this->feeRecord->payment_date,
                'payment_method' => $this->feeRecord->payment_method,
                'receipt_number' => $this->feeRecord->receipt_number,
            ],
            'student' => [
                'id' => $this->student->id,
                'name' => $this->student->name,
                'phone' => $this->student->phone,
            ],
            'fee_status' => [
                'total_paid' => $this->student->feeRecords()->sum('amount_paid'),
                'total_due' => $this->student->fees()->where('status', 'pending')->sum('amount'),
                'overdue_amount' => $this->student->fees()->where('status', 'overdue')->sum('amount'),
            ],
            'branch_stats' => [
                'monthly_collection' => FeeRecord::whereHas('student', function ($query) {
                    $query->where('branch_id', $this->student->branch_id);
                })
                ->where('payment_date', '>=', now()->startOfMonth())
                ->sum('amount_paid'),
            ],
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'fee.payment.received';
    }
}