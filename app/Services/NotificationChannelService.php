<?php

namespace App\Services;

use App\Models\MessageRecipient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Twilio\Rest\Client as TwilioClient;
use Exception;

class NotificationChannelService
{
    protected $twilioClient;
    protected $whatsappProvider;

    public function __construct()
    {
        $this->initializeTwilio();
        $this->whatsappProvider = config('services.whatsapp.provider', 'twilio');
    }

    /**
     * Initialize Twilio client
     */
    private function initializeTwilio(): void
    {
        if (config('services.twilio.sid') && config('services.twilio.token')) {
            $this->twilioClient = new TwilioClient(
                config('services.twilio.sid'),
                config('services.twilio.token')
            );
        }
    }

    /**
     * Send SMS message
     */
    public function sendSMS(MessageRecipient $recipient): bool
    {
        try {
            $provider = config('services.sms.provider', 'twilio');
            
            switch ($provider) {
                case 'twilio':
                    return $this->sendTwilioSMS($recipient);
                case 'textlocal':
                    return $this->sendTextLocalSMS($recipient);
                case 'msg91':
                    return $this->sendMsg91SMS($recipient);
                default:
                    throw new Exception("Unsupported SMS provider: {$provider}");
            }
        } catch (Exception $e) {
            Log::error('SMS sending failed', [
                'recipient_id' => $recipient->id,
                'phone' => $recipient->contact_address,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send WhatsApp message
     */
    public function sendWhatsApp(MessageRecipient $recipient): bool
    {
        try {
            switch ($this->whatsappProvider) {
                case 'twilio':
                    return $this->sendTwilioWhatsApp($recipient);
                case 'whatsapp_business':
                    return $this->sendWhatsAppBusiness($recipient);
                case 'gupshup':
                    return $this->sendGupshupWhatsApp($recipient);
                default:
                    throw new Exception("Unsupported WhatsApp provider: {$this->whatsappProvider}");
            }
        } catch (Exception $e) {
            Log::error('WhatsApp sending failed', [
                'recipient_id' => $recipient->id,
                'phone' => $recipient->contact_address,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send SMS via Twilio
     */
    private function sendTwilioSMS(MessageRecipient $recipient): bool
    {
        if (!$this->twilioClient) {
            throw new Exception('Twilio client not configured');
        }

        $message = $recipient->message;
        $content = $this->formatMessageContent($message->subject, $message->content);

        $twilioMessage = $this->twilioClient->messages->create(
            $this->formatPhoneNumber($recipient->contact_address),
            [
                'from' => config('services.twilio.from'),
                'body' => $content,
            ]
        );

        Log::info('Twilio SMS sent', [
            'recipient_id' => $recipient->id,
            'twilio_sid' => $twilioMessage->sid,
            'status' => $twilioMessage->status,
        ]);

        return $twilioMessage->status !== 'failed';
    }

    /**
     * Send WhatsApp via Twilio
     */
    private function sendTwilioWhatsApp(MessageRecipient $recipient): bool
    {
        if (!$this->twilioClient) {
            throw new Exception('Twilio client not configured');
        }

        $message = $recipient->message;
        $content = $this->formatMessageContent($message->subject, $message->content);

        $twilioMessage = $this->twilioClient->messages->create(
            'whatsapp:' . $this->formatPhoneNumber($recipient->contact_address),
            [
                'from' => 'whatsapp:' . config('services.twilio.whatsapp_from'),
                'body' => $content,
            ]
        );

        Log::info('Twilio WhatsApp sent', [
            'recipient_id' => $recipient->id,
            'twilio_sid' => $twilioMessage->sid,
            'status' => $twilioMessage->status,
        ]);

        return $twilioMessage->status !== 'failed';
    }

    /**
     * Send SMS via TextLocal (Indian SMS provider)
     */
    private function sendTextLocalSMS(MessageRecipient $recipient): bool
    {
        $apiKey = config('services.textlocal.api_key');
        $sender = config('services.textlocal.sender');

        if (!$apiKey || !$sender) {
            throw new Exception('TextLocal configuration missing');
        }

        $message = $recipient->message;
        $content = $this->formatMessageContent($message->subject, $message->content);

        $response = Http::post('https://api.textlocal.in/send/', [
            'apikey' => $apiKey,
            'numbers' => $this->formatPhoneNumber($recipient->contact_address, 'in'),
            'message' => $content,
            'sender' => $sender,
        ]);

        $result = $response->json();

        Log::info('TextLocal SMS response', [
            'recipient_id' => $recipient->id,
            'response' => $result,
        ]);

        return $response->successful() && ($result['status'] ?? '') === 'success';
    }

    /**
     * Send SMS via MSG91 (Indian SMS provider)
     */
    private function sendMsg91SMS(MessageRecipient $recipient): bool
    {
        $authKey = config('services.msg91.auth_key');
        $senderId = config('services.msg91.sender_id');
        $route = config('services.msg91.route', '4');

        if (!$authKey || !$senderId) {
            throw new Exception('MSG91 configuration missing');
        }

        $message = $recipient->message;
        $content = $this->formatMessageContent($message->subject, $message->content);

        $response = Http::post('https://api.msg91.com/api/sendhttp.php', [
            'authkey' => $authKey,
            'mobiles' => $this->formatPhoneNumber($recipient->contact_address, 'in'),
            'message' => $content,
            'sender' => $senderId,
            'route' => $route,
        ]);

        Log::info('MSG91 SMS response', [
            'recipient_id' => $recipient->id,
            'response' => $response->body(),
        ]);

        return $response->successful();
    }

    /**
     * Send WhatsApp via WhatsApp Business API
     */
    private function sendWhatsAppBusiness(MessageRecipient $recipient): bool
    {
        $accessToken = config('services.whatsapp_business.access_token');
        $phoneNumberId = config('services.whatsapp_business.phone_number_id');

        if (!$accessToken || !$phoneNumberId) {
            throw new Exception('WhatsApp Business API configuration missing');
        }

        $message = $recipient->message;
        $content = $this->formatMessageContent($message->subject, $message->content);

        $response = Http::withToken($accessToken)
            ->post("https://graph.facebook.com/v18.0/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $this->formatPhoneNumber($recipient->contact_address),
                'type' => 'text',
                'text' => [
                    'body' => $content,
                ],
            ]);

        $result = $response->json();

        Log::info('WhatsApp Business API response', [
            'recipient_id' => $recipient->id,
            'response' => $result,
        ]);

        return $response->successful() && isset($result['messages']);
    }

    /**
     * Send WhatsApp via Gupshup
     */
    private function sendGupshupWhatsApp(MessageRecipient $recipient): bool
    {
        $apiKey = config('services.gupshup.api_key');
        $appName = config('services.gupshup.app_name');

        if (!$apiKey || !$appName) {
            throw new Exception('Gupshup configuration missing');
        }

        $message = $recipient->message;
        $content = $this->formatMessageContent($message->subject, $message->content);

        $response = Http::withHeaders([
            'apikey' => $apiKey,
            'Content-Type' => 'application/x-www-form-urlencoded',
        ])->post('https://api.gupshup.io/sm/api/v1/msg', [
            'channel' => 'whatsapp',
            'source' => $appName,
            'destination' => $this->formatPhoneNumber($recipient->contact_address),
            'message' => json_encode([
                'type' => 'text',
                'text' => $content,
            ]),
        ]);

        $result = $response->json();

        Log::info('Gupshup WhatsApp response', [
            'recipient_id' => $recipient->id,
            'response' => $result,
        ]);

        return $response->successful() && ($result['status'] ?? '') === 'submitted';
    }

    /**
     * Format message content for SMS/WhatsApp
     */
    private function formatMessageContent(string $subject, string $content): string
    {
        $formatted = $subject . "\n\n" . $content;
        
        // Add institute branding
        $instituteName = config('app.name', 'Education Institute');
        $formatted .= "\n\n- {$instituteName}";
        
        // Limit message length for SMS (160 characters for single SMS)
        if (strlen($formatted) > 1500) {
            $formatted = substr($formatted, 0, 1497) . '...';
        }
        
        return $formatted;
    }

    /**
     * Format phone number for different providers
     */
    private function formatPhoneNumber(string $phone, string $country = 'in'): string
    {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Add country code if not present
        switch ($country) {
            case 'in':
                if (strlen($phone) === 10) {
                    $phone = '+91' . $phone;
                } elseif (strlen($phone) === 12 && substr($phone, 0, 2) === '91') {
                    $phone = '+' . $phone;
                } elseif (strlen($phone) === 13 && substr($phone, 0, 3) === '+91') {
                    // Already formatted
                } else {
                    // Assume it's already formatted or invalid
                }
                break;
            default:
                // For international numbers, assume they're already formatted
                if (!str_starts_with($phone, '+')) {
                    $phone = '+' . $phone;
                }
        }
        
        return $phone;
    }

    /**
     * Get delivery status from provider
     */
    public function getDeliveryStatus(MessageRecipient $recipient): string
    {
        // This would typically query the provider's API for delivery status
        // For now, return the current status
        return $recipient->delivery_status;
    }

    /**
     * Validate phone number format
     */
    public function validatePhoneNumber(string $phone): bool
    {
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Basic validation - should be at least 10 digits
        return strlen(preg_replace('/[^0-9]/', '', $phone)) >= 10;
    }

    /**
     * Get supported SMS providers
     */
    public function getSupportedSMSProviders(): array
    {
        return [
            'twilio' => 'Twilio',
            'textlocal' => 'TextLocal (India)',
            'msg91' => 'MSG91 (India)',
        ];
    }

    /**
     * Get supported WhatsApp providers
     */
    public function getSupportedWhatsAppProviders(): array
    {
        return [
            'twilio' => 'Twilio',
            'whatsapp_business' => 'WhatsApp Business API',
            'gupshup' => 'Gupshup',
        ];
    }

    /**
     * Test connection to SMS provider
     */
    public function testSMSConnection(): array
    {
        try {
            $provider = config('services.sms.provider', 'twilio');
            
            switch ($provider) {
                case 'twilio':
                    if (!$this->twilioClient) {
                        return ['success' => false, 'message' => 'Twilio client not configured'];
                    }
                    // Test by fetching account info
                    $account = $this->twilioClient->api->accounts->fetch();
                    return ['success' => true, 'message' => 'Connected to Twilio account: ' . $account->friendlyName];
                    
                case 'textlocal':
                    $response = Http::post('https://api.textlocal.in/balance/', [
                        'apikey' => config('services.textlocal.api_key'),
                    ]);
                    return $response->successful() 
                        ? ['success' => true, 'message' => 'TextLocal connection successful']
                        : ['success' => false, 'message' => 'TextLocal connection failed'];
                        
                case 'msg91':
                    $response = Http::get('https://api.msg91.com/api/balance.php', [
                        'authkey' => config('services.msg91.auth_key'),
                    ]);
                    return $response->successful() 
                        ? ['success' => true, 'message' => 'MSG91 connection successful']
                        : ['success' => false, 'message' => 'MSG91 connection failed'];
                        
                default:
                    return ['success' => false, 'message' => 'Unknown SMS provider'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Connection test failed: ' . $e->getMessage()];
        }
    }

    /**
     * Test connection to WhatsApp provider
     */
    public function testWhatsAppConnection(): array
    {
        try {
            switch ($this->whatsappProvider) {
                case 'twilio':
                    if (!$this->twilioClient) {
                        return ['success' => false, 'message' => 'Twilio client not configured'];
                    }
                    return ['success' => true, 'message' => 'Twilio WhatsApp ready'];
                    
                case 'whatsapp_business':
                    $accessToken = config('services.whatsapp_business.access_token');
                    $phoneNumberId = config('services.whatsapp_business.phone_number_id');
                    
                    if (!$accessToken || !$phoneNumberId) {
                        return ['success' => false, 'message' => 'WhatsApp Business API not configured'];
                    }
                    
                    $response = Http::withToken($accessToken)
                        ->get("https://graph.facebook.com/v18.0/{$phoneNumberId}");
                    
                    return $response->successful() 
                        ? ['success' => true, 'message' => 'WhatsApp Business API connected']
                        : ['success' => false, 'message' => 'WhatsApp Business API connection failed'];
                        
                case 'gupshup':
                    return ['success' => true, 'message' => 'Gupshup WhatsApp ready'];
                    
                default:
                    return ['success' => false, 'message' => 'Unknown WhatsApp provider'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Connection test failed: ' . $e->getMessage()];
        }
    }
}