<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SystemMessage extends Notification implements ShouldQueue
{
    use Queueable;

    protected $messageData;

    /**
     * Create a new notification instance.
     */
    public function __construct(array $messageData)
    {
        $this->messageData = $messageData;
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
                    ->subject($this->messageData['subject'])
                    ->line($this->messageData['content'])
                    ->line('Sent by: ' . $this->messageData['sender']);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'subject' => $this->messageData['subject'],
            'content' => $this->messageData['content'],
            'type' => $this->messageData['type'],
            'sender' => $this->messageData['sender'],
            'message_id' => $this->messageData['message_id'],
            'icon' => $this->getIconForType($this->messageData['type']),
            'color' => $this->getColorForType($this->messageData['type']),
        ];
    }

    /**
     * Get icon for message type
     */
    private function getIconForType(string $type): string
    {
        return match ($type) {
            'announcement' => 'megaphone',
            'fee_reminder' => 'currency-rupee',
            'schedule_change' => 'calendar',
            'general' => 'chat-bubble-left-right',
            default => 'bell',
        };
    }

    /**
     * Get color for message type
     */
    private function getColorForType(string $type): string
    {
        return match ($type) {
            'announcement' => 'blue',
            'fee_reminder' => 'yellow',
            'schedule_change' => 'orange',
            'general' => 'gray',
            default => 'blue',
        };
    }
}
