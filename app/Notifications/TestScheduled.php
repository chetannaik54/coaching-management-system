<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Test;

class TestScheduled extends Notification
{
    use Queueable;

    protected $test;

    /**
     * Create a new notification instance.
     */
    public function __construct(Test $test)
    {
        $this->test = $test;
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
                    ->line('A new test has been scheduled.')
                    ->line('Test: ' . $this->test->title)
                    ->action('View Test', route('student.tests.index'))
                    ->line('Scheduled for: ' . $this->test->start_time->format('M d, Y - H:i'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'test_scheduled',
            'title' => 'Test Scheduled',
            'message' => 'Test "' . $this->test->title . '" has been scheduled.',
            'test_id' => $this->test->id,
            'test_title' => $this->test->title,
            'batch_name' => $this->test->batch->name,
            'start_time' => $this->test->start_time->toISOString(),
            'action_url' => route('student.tests.index'),
            'icon' => 'test',
            'color' => 'purple'
        ];
    }
}
