<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Announcement;

class AnnouncementPosted extends Notification
{
    use Queueable;

    protected $announcement;

    /**
     * Create a new notification instance.
     */
    public function __construct(Announcement $announcement)
    {
        $this->announcement = $announcement;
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
                    ->line('A new announcement has been posted.')
                    ->line('Title: ' . $this->announcement->title)
                    ->action('View Dashboard', route('dashboard'))
                    ->line('Check your dashboard for more details.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'announcement_posted',
            'title' => 'New Announcement',
            'message' => $this->announcement->title,
            'announcement_id' => $this->announcement->id,
            'announcement_title' => $this->announcement->title,
            'announcement_type' => $this->announcement->type,
            'action_url' => route('dashboard'),
            'icon' => 'announcement',
            'color' => $this->announcement->type === 'urgent' ? 'red' : 'blue'
        ];
    }
}
