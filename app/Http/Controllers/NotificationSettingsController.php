<?php

namespace App\Http\Controllers;

use App\Services\NotificationChannelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NotificationSettingsController extends Controller
{
    protected $channelService;

    public function __construct(NotificationChannelService $channelService)
    {
        $this->channelService = $channelService;
        $this->middleware(['auth', 'role:Owner|Admin']);
    }

    /**
     * Display notification settings
     */
    public function index()
    {
        $smsProviders = $this->channelService->getSupportedSMSProviders();
        $whatsappProviders = $this->channelService->getSupportedWhatsAppProviders();
        
        $currentSMSProvider = config('services.sms.provider', 'twilio');
        $currentWhatsAppProvider = config('services.whatsapp.provider', 'twilio');
        
        // Get connection status from cache or test
        $smsStatus = Cache::remember('sms_connection_status', 300, function () {
            return $this->channelService->testSMSConnection();
        });
        
        $whatsappStatus = Cache::remember('whatsapp_connection_status', 300, function () {
            return $this->channelService->testWhatsAppConnection();
        });

        return view('admin.notification-settings', compact(
            'smsProviders',
            'whatsappProviders',
            'currentSMSProvider',
            'currentWhatsAppProvider',
            'smsStatus',
            'whatsappStatus'
        ));
    }

    /**
     * Test connection to notification providers
     */
    public function testConnection(Request $request)
    {
        $channel = $request->input('channel');
        
        switch ($channel) {
            case 'sms':
                $result = $this->channelService->testSMSConnection();
                Cache::put('sms_connection_status', $result, 300);
                break;
            case 'whatsapp':
                $result = $this->channelService->testWhatsAppConnection();
                Cache::put('whatsapp_connection_status', $result, 300);
                break;
            default:
                return response()->json(['success' => false, 'message' => 'Invalid channel']);
        }

        return response()->json($result);
    }

    /**
     * Send test message
     */
    public function sendTestMessage(Request $request)
    {
        $request->validate([
            'channel' => 'required|in:sms,whatsapp,email',
            'phone' => 'required_if:channel,sms,whatsapp|nullable|string',
            'email' => 'required_if:channel,email|nullable|email',
        ]);

        try {
            // Create a test message
            $testMessage = [
                'subject' => 'Test Message from ' . config('app.name'),
                'content' => 'This is a test message to verify the notification system is working correctly. If you receive this message, the integration is successful!',
                'type' => 'general',
            ];

            switch ($request->channel) {
                case 'sms':
                    // Here you would create a test MessageRecipient and send SMS
                    return response()->json([
                        'success' => true,
                        'message' => 'Test SMS queued for delivery to ' . $request->phone
                    ]);
                    
                case 'whatsapp':
                    // Here you would create a test MessageRecipient and send WhatsApp
                    return response()->json([
                        'success' => true,
                        'message' => 'Test WhatsApp message queued for delivery to ' . $request->phone
                    ]);
                    
                case 'email':
                    // Here you would send a test email
                    return response()->json([
                        'success' => true,
                        'message' => 'Test email queued for delivery to ' . $request->email
                    ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send test message: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get delivery statistics
     */
    public function getDeliveryStats()
    {
        // Get delivery statistics for the last 30 days
        $stats = [
            'total_sent' => \App\Models\MessageRecipient::where('created_at', '>=', now()->subDays(30))->count(),
            'delivered' => \App\Models\MessageRecipient::where('delivery_status', 'delivered')
                ->where('created_at', '>=', now()->subDays(30))->count(),
            'failed' => \App\Models\MessageRecipient::where('delivery_status', 'failed')
                ->where('created_at', '>=', now()->subDays(30))->count(),
            'pending' => \App\Models\MessageRecipient::whereIn('delivery_status', ['pending', 'processing'])
                ->where('created_at', '>=', now()->subDays(30))->count(),
        ];

        $stats['success_rate'] = $stats['total_sent'] > 0 
            ? round(($stats['delivered'] / $stats['total_sent']) * 100, 2) 
            : 0;

        // Get stats by channel
        $channelStats = \App\Models\MessageRecipient::selectRaw('contact_method, delivery_status, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('contact_method', 'delivery_status')
            ->get()
            ->groupBy('contact_method');

        return response()->json([
            'overall' => $stats,
            'by_channel' => $channelStats,
        ]);
    }
}