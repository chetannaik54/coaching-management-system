<?php

namespace App\Http\Controllers;

use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    protected WhatsAppService $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    /**
     * Handle webhook verification (GET request)
     */
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        $verifyToken = config('services.whatsapp.webhook_verify_token');

        if ($mode === 'subscribe' && $token === $verifyToken) {
            Log::info('WhatsApp webhook verified successfully');
            return response($challenge, 200);
        }

        Log::warning('WhatsApp webhook verification failed', [
            'mode' => $mode,
            'token' => $token,
            'expected_token' => $verifyToken,
        ]);

        return response('Forbidden', 403);
    }

    /**
     * Handle webhook events (POST request)
     */
    public function handle(Request $request): Response
    {
        $signature = $request->header('X-Hub-Signature-256');
        $payload = $request->getContent();

        // Validate webhook signature for security
        if (!$this->whatsAppService->validateWebhookSignature($payload, $signature)) {
            Log::warning('WhatsApp webhook signature validation failed');
            return response('Unauthorized', 401);
        }

        $webhookData = $request->all();

        Log::info('WhatsApp webhook received', [
            'webhook_data' => $webhookData,
        ]);

        try {
            $this->whatsAppService->handleWebhook($webhookData);
            return response('OK', 200);
        } catch (\Exception $e) {
            Log::error('WhatsApp webhook processing failed', [
                'error' => $e->getMessage(),
                'webhook_data' => $webhookData,
            ]);
            return response('Internal Server Error', 500);
        }
    }
}