<?php

namespace App\Services;

use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class MessageService
{
    /**
     * Generate recipients for a message based on target type and IDs
     */
    public function generateRecipients(Message $message): array
    {
        $recipients = [];
        $users = $this->getTargetUsers($message->target_type, $message->target_ids);

        foreach ($users as $user) {
            $contactMethod = $this->getContactMethod($user, $message->delivery_method);
            $contactAddress = $this->getContactAddress($user, $contactMethod);

            if ($contactAddress) {
                $recipients[] = [
                    'message_id' => $message->id,
                    'user_id' => $user->id,
                    'recipient_type' => $user->roles->first()->name ?? 'user',
                    'contact_method' => $contactMethod,
                    'contact_address' => $contactAddress,
                    'delivery_status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        return $recipients;
    }

    /**
     * Get target users based on target type and IDs
     */
    public function getTargetUsers(string $targetType, array $targetIds = []): \Illuminate\Database\Eloquent\Collection
    {
        $branchId = Auth::user()->branch_id;
        
        switch ($targetType) {
            case 'all':
                return User::where('branch_id', $branchId)->get();

            case 'batch':
                if (empty($targetIds)) {
                    return collect();
                }
                
                // Get students from selected batches
                $studentIds = Student::whereHas('enrollments', function ($query) use ($targetIds) {
                    $query->whereIn('batch_id', $targetIds)
                          ->where('status', 'active');
                })->pluck('id');

                // Get teachers from selected batches
                $teacherIds = Batch::whereIn('id', $targetIds)
                    ->whereNotNull('teacher_id')
                    ->pluck('teacher_id');

                // Combine student users and teacher users
                $users = User::where('branch_id', $branchId)
                    ->where(function ($query) use ($studentIds, $teacherIds) {
                        $query->whereHas('student', function ($q) use ($studentIds) {
                            $q->whereIn('id', $studentIds);
                        })->orWhereIn('id', $teacherIds);
                    })->get();

                return $users;

            case 'student':
                if (empty($targetIds)) {
                    return collect();
                }
                
                return User::where('branch_id', $branchId)
                    ->whereHas('student', function ($query) use ($targetIds) {
                        $query->whereIn('id', $targetIds)
                              ->where('status', 'active');
                    })->get();

            case 'role':
                if (empty($targetIds)) {
                    return collect();
                }
                
                return User::where('branch_id', $branchId)
                    ->whereHas('roles', function ($query) use ($targetIds) {
                        $query->whereIn('name', $targetIds);
                    })->get();

            default:
                return collect();
        }
    }

    /**
     * Get appropriate contact method for user
     */
    private function getContactMethod(User $user, string $preferredMethod): string
    {
        switch ($preferredMethod) {
            case 'email':
                return $user->email ? 'email' : 'system';
            case 'sms':
                return $user->phone ? 'sms' : 'system';
            case 'whatsapp':
                return $user->phone ? 'whatsapp' : 'system';
            default:
                return 'system';
        }
    }

    /**
     * Get contact address for user based on method
     */
    private function getContactAddress(User $user, string $method): ?string
    {
        switch ($method) {
            case 'email':
                return $user->email;
            case 'sms':
            case 'whatsapp':
                return $user->phone;
            case 'system':
                return 'system';
            default:
                return null;
        }
    }

    /**
     * Send a message to all its recipients
     */
    public function sendMessage(Message $message): void
    {
        try {
            $message->markAsSent();

            // Process recipients in batches to avoid memory issues
            $message->recipients()->pending()->chunk(100, function ($recipients) use ($message) {
                foreach ($recipients as $recipient) {
                    $this->sendToRecipient($recipient);
                }
            });

            // Update delivery counts
            $message->updateDeliveryCounts();

            Log::info('Message sent successfully', [
                'message_id' => $message->id,
                'total_recipients' => $message->total_recipients,
                'delivered_count' => $message->delivered_count,
                'failed_count' => $message->failed_count,
            ]);

        } catch (\Exception $e) {
            $message->markAsFailed(['error' => $e->getMessage()]);
            Log::error('Failed to send message', [
                'message_id' => $message->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Send message to individual recipient
     */
    private function sendToRecipient(MessageRecipient $recipient): void
    {
        try {
            switch ($recipient->contact_method) {
                case 'email':
                    $this->sendEmail($recipient);
                    break;
                case 'sms':
                    $this->sendSMS($recipient);
                    break;
                case 'whatsapp':
                    $this->sendWhatsApp($recipient);
                    break;
                case 'system':
                default:
                    $this->sendSystemNotification($recipient);
                    break;
            }

            $recipient->markAsDelivered();

        } catch (\Exception $e) {
            $recipient->markAsFailed($e->getMessage());
            Log::error('Failed to send to recipient', [
                'recipient_id' => $recipient->id,
                'contact_method' => $recipient->contact_method,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send email notification
     */
    private function sendEmail(MessageRecipient $recipient): void
    {
        // Queue the email delivery job
        \App\Jobs\ProcessMessageDelivery::dispatch($recipient);
        
        $recipient->markAsSent();
        
        Log::info('Email notification queued', [
            'recipient_id' => $recipient->id,
            'email' => $recipient->contact_address,
        ]);
    }

    /**
     * Send SMS notification
     */
    private function sendSMS(MessageRecipient $recipient): void
    {
        // Queue the SMS delivery job
        \App\Jobs\ProcessMessageDelivery::dispatch($recipient);
        
        $recipient->markAsSent();
        
        Log::info('SMS notification queued', [
            'recipient_id' => $recipient->id,
            'phone' => $recipient->contact_address,
        ]);
    }

    /**
     * Send WhatsApp notification
     */
    private function sendWhatsApp(MessageRecipient $recipient): void
    {
        // Queue the WhatsApp delivery job
        \App\Jobs\ProcessMessageDelivery::dispatch($recipient);
        
        $recipient->markAsSent();
        
        Log::info('WhatsApp notification queued', [
            'recipient_id' => $recipient->id,
            'phone' => $recipient->contact_address,
        ]);
    }

    /**
     * Send system notification
     */
    private function sendSystemNotification(MessageRecipient $recipient): void
    {
        try {
            $user = $recipient->user;
            $message = $recipient->message;

            // Create Laravel notification
            $user->notify(new \App\Notifications\SystemMessage([
                'subject' => $message->subject,
                'content' => $message->content,
                'type' => $message->type,
                'sender' => $message->sender->name,
                'message_id' => $message->id,
            ]));

            $recipient->markAsDelivered();

            Log::info('System notification sent', [
                'recipient_id' => $recipient->id,
                'user_id' => $user->id,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send system notification', [
                'recipient_id' => $recipient->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Retry failed deliveries for a message
     */
    public function retryFailedDeliveries(Message $message): int
    {
        $failedRecipients = $message->recipients()
            ->failed()
            ->where('retry_count', '<', 3)
            ->get();

        foreach ($failedRecipients as $recipient) {
            // Reset status to pending for retry
            $recipient->update(['delivery_status' => 'pending']);
            $this->sendToRecipient($recipient);
        }

        // Update delivery counts
        $message->updateDeliveryCounts();

        return $failedRecipients->count();
    }

    /**
     * Get message statistics for dashboard
     */
    public function getMessageStatistics(): array
    {
        $branchId = Auth::user()->branch_id;

        return [
            'total_messages' => Message::where('branch_id', $branchId)->count(),
            'sent_today' => Message::where('branch_id', $branchId)
                ->where('status', 'sent')
                ->whereDate('sent_at', today())
                ->count(),
            'pending_scheduled' => Message::where('branch_id', $branchId)
                ->where('status', 'scheduled')
                ->where('scheduled_at', '>', now())
                ->count(),
            'draft_messages' => Message::where('branch_id', $branchId)
                ->where('status', 'draft')
                ->count(),
            'delivery_rate' => $this->calculateDeliveryRate($branchId),
        ];
    }

    /**
     * Get message history statistics for a user
     */
    public function getUserMessageStatistics(int $userId): array
    {
        return [
            'total_received' => MessageRecipient::where('user_id', $userId)->count(),
            'unread_count' => MessageRecipient::where('user_id', $userId)
                ->whereNull('read_at')
                ->count(),
            'read_count' => MessageRecipient::where('user_id', $userId)
                ->whereNotNull('read_at')
                ->count(),
            'failed_deliveries' => MessageRecipient::where('user_id', $userId)
                ->where('delivery_status', 'failed')
                ->count(),
        ];
    }

    /**
     * Get detailed delivery tracking for a message
     */
    public function getDeliveryTracking(Message $message): array
    {
        $recipients = $message->recipients()->with('user')->get();
        
        $tracking = [
            'total_recipients' => $recipients->count(),
            'delivery_breakdown' => [
                'pending' => $recipients->where('delivery_status', 'pending')->count(),
                'sent' => $recipients->where('delivery_status', 'sent')->count(),
                'delivered' => $recipients->where('delivery_status', 'delivered')->count(),
                'failed' => $recipients->where('delivery_status', 'failed')->count(),
                'read' => $recipients->where('delivery_status', 'read')->count(),
            ],
            'delivery_timeline' => $this->buildDeliveryTimeline($message, $recipients),
            'failed_recipients' => $recipients->where('delivery_status', 'failed'),
            'success_rate' => $message->delivery_success_rate,
        ];

        return $tracking;
    }

    /**
     * Build delivery timeline for a message
     */
    private function buildDeliveryTimeline(Message $message, $recipients): array
    {
        $timeline = [];

        // Message created
        $timeline[] = [
            'event' => 'Message Created',
            'timestamp' => $message->created_at,
            'description' => "Message created by {$message->sender->name}",
            'type' => 'created',
        ];

        // Message sent
        if ($message->sent_at) {
            $timeline[] = [
                'event' => 'Message Sent',
                'timestamp' => $message->sent_at,
                'description' => "Message sent to {$message->total_recipients} recipients",
                'type' => 'sent',
            ];
        }

        // First delivery
        $firstDelivery = $recipients->whereNotNull('delivered_at')->sortBy('delivered_at')->first();
        if ($firstDelivery) {
            $timeline[] = [
                'event' => 'First Delivery',
                'timestamp' => $firstDelivery->delivered_at,
                'description' => "First message delivered to {$firstDelivery->user->name}",
                'type' => 'delivered',
            ];
        }

        // First read
        $firstRead = $recipients->whereNotNull('read_at')->sortBy('read_at')->first();
        if ($firstRead) {
            $timeline[] = [
                'event' => 'First Read',
                'timestamp' => $firstRead->read_at,
                'description' => "First message read by {$firstRead->user->name}",
                'type' => 'read',
            ];
        }

        // Sort by timestamp
        usort($timeline, function($a, $b) {
            return $a['timestamp']->timestamp - $b['timestamp']->timestamp;
        });

        return $timeline;
    }

    /**
     * Get message history for a specific user
     */
    public function getUserMessageHistory(int $userId, array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = Message::with(['sender', 'recipients' => function($q) use ($userId) {
            $q->where('user_id', $userId);
        }])
        ->whereHas('recipients', function($q) use ($userId) {
            $q->where('user_id', $userId);
        })
        ->orderBy('created_at', 'desc');

        // Apply filters
        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['read_status'])) {
            if ($filters['read_status'] === 'read') {
                $query->whereHas('recipients', function($q) use ($userId) {
                    $q->where('user_id', $userId)->whereNotNull('read_at');
                });
            } elseif ($filters['read_status'] === 'unread') {
                $query->whereHas('recipients', function($q) use ($userId) {
                    $q->where('user_id', $userId)->whereNull('read_at');
                });
            }
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        return $query->paginate(15);
    }

    /**
     * Mark message as read for a user
     */
    public function markMessageAsRead(Message $message, int $userId): bool
    {
        $recipient = $message->recipients()
            ->where('user_id', $userId)
            ->first();

        if ($recipient && !$recipient->read_at) {
            $recipient->markAsRead();
            return true;
        }

        return false;
    }

    /**
     * Get unread message count for a user
     */
    public function getUnreadMessageCount(int $userId): int
    {
        return MessageRecipient::where('user_id', $userId)
            ->whereNull('read_at')
            ->whereHas('message', function($q) {
                $q->where('status', 'sent');
            })
            ->count();
    }

    /**
     * Get recent messages for a user
     */
    public function getRecentMessages(int $userId, int $limit = 5): \Illuminate\Database\Eloquent\Collection
    {
        return Message::with(['sender', 'recipients' => function($q) use ($userId) {
            $q->where('user_id', $userId);
        }])
        ->whereHas('recipients', function($q) use ($userId) {
            $q->where('user_id', $userId);
        })
        ->where('status', 'sent')
        ->orderBy('sent_at', 'desc')
        ->limit($limit)
        ->get();
    }

    /**
     * Archive old messages (soft delete or move to archive table)
     */
    public function archiveOldMessages(int $daysOld = 365): int
    {
        $cutoffDate = now()->subDays($daysOld);
        
        $archivedCount = Message::where('created_at', '<', $cutoffDate)
            ->where('status', 'sent')
            ->update(['archived_at' => now()]);

        Log::info('Archived old messages', [
            'archived_count' => $archivedCount,
            'cutoff_date' => $cutoffDate,
        ]);

        return $archivedCount;
    }

    /**
     * Generate message delivery report
     */
    public function generateDeliveryReport(array $filters = []): array
    {
        $branchId = Auth::user()->branch_id;
        
        $query = Message::where('branch_id', $branchId);

        // Apply date filters
        if (!empty($filters['start_date'])) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        $messages = $query->with('recipients')->get();

        $report = [
            'total_messages' => $messages->count(),
            'total_recipients' => $messages->sum('total_recipients'),
            'total_delivered' => $messages->sum('delivered_count'),
            'total_failed' => $messages->sum('failed_count'),
            'overall_success_rate' => 0,
            'messages_by_type' => [],
            'delivery_by_method' => [],
            'daily_stats' => [],
        ];

        if ($report['total_recipients'] > 0) {
            $report['overall_success_rate'] = round(
                ($report['total_delivered'] / $report['total_recipients']) * 100, 
                2
            );
        }

        // Group by type
        $report['messages_by_type'] = $messages->groupBy('type')->map(function($group) {
            return [
                'count' => $group->count(),
                'recipients' => $group->sum('total_recipients'),
                'delivered' => $group->sum('delivered_count'),
                'success_rate' => $group->sum('total_recipients') > 0 
                    ? round(($group->sum('delivered_count') / $group->sum('total_recipients')) * 100, 2)
                    : 0,
            ];
        });

        // Group by delivery method
        $report['delivery_by_method'] = $messages->groupBy('delivery_method')->map(function($group) {
            return [
                'count' => $group->count(),
                'recipients' => $group->sum('total_recipients'),
                'delivered' => $group->sum('delivered_count'),
                'success_rate' => $group->sum('total_recipients') > 0 
                    ? round(($group->sum('delivered_count') / $group->sum('total_recipients')) * 100, 2)
                    : 0,
            ];
        });

        return $report;
    }

    /**
     * Calculate overall delivery success rate
     */
    private function calculateDeliveryRate(int $branchId): float
    {
        $totalRecipients = MessageRecipient::whereHas('message', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })->count();

        if ($totalRecipients === 0) {
            return 0;
        }

        $deliveredRecipients = MessageRecipient::whereHas('message', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })->whereIn('delivery_status', ['delivered', 'read'])->count();

        return round(($deliveredRecipients / $totalRecipients) * 100, 2);
    }

    /**
     * Create quick message templates
     */
    public function createQuickMessage(string $type, array $data): Message
    {
        $templates = [
            'fee_reminder' => [
                'subject' => 'Fee Payment Reminder',
                'content' => 'Dear {student_name}, this is a reminder that your fee payment of ₹{amount} is due on {due_date}. Please make the payment at your earliest convenience.',
            ],
            'attendance_alert' => [
                'subject' => 'Attendance Alert',
                'content' => 'Dear {student_name}, your attendance is currently {percentage}% which is below the required threshold. Please ensure regular attendance.',
            ],
            'schedule_change' => [
                'subject' => 'Schedule Change Notification',
                'content' => 'Dear students, please note that the schedule for {batch_name} has been changed. New timing: {new_timing}. Please plan accordingly.',
            ],
        ];

        $template = $templates[$type] ?? $templates['fee_reminder'];

        return Message::create([
            'branch_id' => Auth::user()->branch_id,
            'sender_id' => Auth::id(),
            'subject' => $template['subject'],
            'content' => $this->replacePlaceholders($template['content'], $data),
            'type' => $type,
            'target_type' => $data['target_type'] ?? 'all',
            'target_ids' => $data['target_ids'] ?? [],
            'delivery_method' => $data['delivery_method'] ?? 'system',
            'status' => 'draft',
        ]);
    }

    /**
     * Replace placeholders in message content
     */
    private function replacePlaceholders(string $content, array $data): string
    {
        foreach ($data as $key => $value) {
            $content = str_replace('{' . $key . '}', $value, $content);
        }

        return $content;
    }
}