<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Assignment;

class AssignmentCreated extends Notification
{
    use Queueable;

    protected $assignment;

    /**
     * Create a new notification instance.
     */
    public function __construct(Assignment $assignment)
    {
        $this->assignment = $assignment;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->line('A new assignment has been posted.')
                    ->line('Assignment: ' . $this->assignment->title)
                    ->action('View Assignment', route('student.assignments'))
                    ->line('Due date: ' . $this->assignment->due_date->format('M d, Y - H:i'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'assignment_created',
            'title' => 'New Assignment Posted',
            'message' => 'New assignment "' . $this->assignment->title . '" has been posted.',
            'assignment_id' => $this->assignment->id,
            'assignment_title' => $this->assignment->title,
            'batch_name' => $this->assignment->batch->name,
            'due_date' => $this->assignment->due_date->toISOString(),
            'action_url' => route('student.assignments'),
            'icon' => 'assignment',
            'color' => 'yellow'
        ];
    }
}
