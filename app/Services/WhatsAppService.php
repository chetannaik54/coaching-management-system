<?php

namespace App\Services;

use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;

class WhatsAppService
{
    protected string $apiUrl;
    protected ?string $accessToken;
    protected ?string $phoneNumberId;

    public function __construct()
    {
        $this->apiUrl = Config::get('services.whatsapp.api_url', 'https://graph.facebook.com/v18.0');
        $this->accessToken = Config::get('services.whatsapp.access_token');
        $this->phoneNumberId = Config::get('services.whatsapp.phone_number_id');
    }

    /**
     * Send a template message
     */
    public function sendTemplate(string $phone, string $templateName, array $templateData = []): bool
    {
        $message = WhatsAppMessage::create([
            'recipient_phone' => $this->formatPhone($phone),
            'message_type' => 'template',
            'template_name' => $templateName,
            'template_data' => $templateData,
            'status' => 'queued',
        ]);

        return $this->sendMessage($message);
    }

    /**
     * Send a text message
     */
    public function sendText(string $phone, string $text): bool
    {
        $message = WhatsAppMessage::create([
            'recipient_phone' => $this->formatPhone($phone),
            'message_type' => 'text',
            'message_content' => $text,
            'status' => 'queued',
        ]);

        return $this->sendMessage($message);
    }

    /**
     * Send a message via WhatsApp API
     */
    protected function sendMessage(WhatsAppMessage $message): bool
    {
        try {
            $payload = $this->buildPayload($message);
            
            $response = Http::withToken($this->accessToken)
                ->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", $payload);

            if ($response->successful()) {
                $responseData = $response->json();
                $whatsappMessageId = $responseData['messages'][0]['id'] ?? null;
                
                $message->markSent($whatsappMessageId);
                
                Log::info('WhatsApp message sent successfully', [
                    'message_id' => $message->id,
                    'whatsapp_id' => $whatsappMessageId,
                    'phone' => $message->recipient_phone,
                ]);

                return true;
            } else {
                $error = $response->json()['error']['message'] ?? 'Unknown error';
                $message->markFailed($error);
                
                Log::error('WhatsApp message failed', [
                    'message_id' => $message->id,
                    'phone' => $message->recipient_phone,
                    'error' => $error,
                    'response' => $response->json(),
                ]);

                return false;
            }
        } catch (\Exception $e) {
            $message->markFailed($e->getMessage());
            
            Log::error('WhatsApp message exception', [
                'message_id' => $message->id,
                'phone' => $message->recipient_phone,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Build API payload for message
     */
    protected function buildPayload(WhatsAppMessage $message): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $message->recipient_phone,
        ];

        if ($message->message_type === 'template') {
            $payload['type'] = 'template';
            $payload['template'] = [
                'name' => $message->template_name,
                'language' => ['code' => 'en'],
            ];

            if (!empty($message->template_data)) {
                $payload['template']['components'] = $this->buildTemplateComponents($message->template_data);
            }
        } else {
            $payload['type'] = 'text';
            $payload['text'] = ['body' => $message->message_content];
        }

        return $payload;
    }

    /**
     * Build template components from data
     */
    protected function buildTemplateComponents(array $templateData): array
    {
        $components = [];

        // Header parameters
        if (isset($templateData['header'])) {
            $components[] = [
                'type' => 'header',
                'parameters' => array_map(fn($value) => ['type' => 'text', 'text' => $value], $templateData['header'])
            ];
        }

        // Body parameters
        if (isset($templateData['body'])) {
            $components[] = [
                'type' => 'body',
                'parameters' => array_map(fn($value) => ['type' => 'text', 'text' => $value], $templateData['body'])
            ];
        }

        // Button parameters
        if (isset($templateData['buttons'])) {
            foreach ($templateData['buttons'] as $index => $buttonData) {
                $components[] = [
                    'type' => 'button',
                    'sub_type' => 'url',
                    'index' => $index,
                    'parameters' => [['type' => 'text', 'text' => $buttonData]]
                ];
            }
        }

        return $components;
    }

    /**
     * Format phone number for WhatsApp API
     */
    protected function formatPhone(string $phone): string
    {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Add country code if not present (assuming India +91)
        if (strlen($phone) === 10) {
            $phone = '91' . $phone;
        }
        
        return $phone;
    }

    /**
     * Handle webhook for message status updates
     */
    public function handleWebhook(array $webhookData): void
    {
        try {
            $entry = $webhookData['entry'][0] ?? null;
            $changes = $entry['changes'][0] ?? null;
            $value = $changes['value'] ?? null;

            if (isset($value['statuses'])) {
                foreach ($value['statuses'] as $status) {
                    $this->updateMessageStatus($status);
                }
            }
        } catch (\Exception $e) {
            Log::error('WhatsApp webhook processing failed', [
                'error' => $e->getMessage(),
                'webhook_data' => $webhookData,
            ]);
        }
    }

    /**
     * Update message status from webhook
     */
    protected function updateMessageStatus(array $status): void
    {
        $whatsappMessageId = $status['id'];
        $statusType = $status['status'];

        $message = WhatsAppMessage::where('whatsapp_message_id', $whatsappMessageId)->first();

        if (!$message) {
            Log::warning('WhatsApp message not found for status update', [
                'whatsapp_id' => $whatsappMessageId,
                'status' => $statusType,
            ]);
            return;
        }

        switch ($statusType) {
            case 'delivered':
                $message->markDelivered();
                break;
            case 'failed':
                $errorMessage = $status['errors'][0]['title'] ?? 'Message delivery failed';
                $message->markFailed($errorMessage);
                break;
        }

        Log::info('WhatsApp message status updated', [
            'message_id' => $message->id,
            'whatsapp_id' => $whatsappMessageId,
            'status' => $statusType,
        ]);
    }

    /**
     * Get message delivery status
     */
    public function getMessageStatus(string $messageId): string
    {
        $message = WhatsAppMessage::find($messageId);
        return $message ? $message->status : 'not_found';
    }

    /**
     * Retry failed messages
     */
    public function retryFailedMessages(): int
    {
        $failedMessages = WhatsAppMessage::failed()
            ->where('retry_count', '<', 3)
            ->get();

        $retried = 0;

        foreach ($failedMessages as $message) {
            if ($this->sendMessage($message)) {
                $retried++;
            }
        }

        return $retried;
    }

    /**
     * Get delivery statistics
     */
    public function getDeliveryStats(int $days = 7): array
    {
        $startDate = now()->subDays($days);

        return [
            'total_sent' => WhatsAppMessage::where('created_at', '>=', $startDate)->count(),
            'delivered' => WhatsAppMessage::delivered()->where('created_at', '>=', $startDate)->count(),
            'failed' => WhatsAppMessage::failed()->where('created_at', '>=', $startDate)->count(),
            'pending' => WhatsAppMessage::pending()->count(),
        ];
    }

    /**
     * Validate webhook signature (for security)
     */
    public function validateWebhookSignature(string $payload, string $signature): bool
    {
        $appSecret = Config::get('services.whatsapp.app_secret');
        $expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, $appSecret);
        
        return hash_equals($expectedSignature, $signature);
    }
}