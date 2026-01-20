<?php

namespace App\Events;

use App\Models\Assignment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AssignmentCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $assignment;

    /**
     * Create a new event instance.
     */
    public function __construct(Assignment $assignment)
    {
        $this->assignment = $assignment;
    }
}