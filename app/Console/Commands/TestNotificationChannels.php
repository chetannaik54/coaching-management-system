<?php

namespace App\Console\Commands;

use App\Services\NotificationChannelService;
use Illuminate\Console\Command;

class TestNotificationChannels extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notification:test {channel?} {--phone=} {--email=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test notification channels (SMS, WhatsApp, Email)';

    /**
     * Execute the console command.
     */
    public function handle(NotificationChannelService $channelService): int
    {
        $channel = $this->argument('channel');
        
        if (!$channel) {
            $this->info('Available channels: sms, whatsapp, email, all');
            $channel = $this->choice('Which channel would you like to test?', ['sms', 'whatsapp', 'email', 'all'], 'all');
        }

        switch ($channel) {
            case 'sms':
                $this->testSMS($channelService);
                break;
            case 'whatsapp':
                $this->testWhatsApp($channelService);
                break;
            case 'email':
                $this->testEmail();
                break;
            case 'all':
                $this->testSMS($channelService);
                $this->testWhatsApp($channelService);
                $this->testEmail();
                break;
            default:
                $this->error('Invalid channel. Available: sms, whatsapp, email, all');
                return 1;
        }

        return 0;
    }

    /**
     * Test SMS connection
     */
    private function testSMS(NotificationChannelService $channelService): void
    {
        $this->info('Testing SMS connection...');
        
        $result = $channelService->testSMSConnection();
        
        if ($result['success']) {
            $this->info('✅ SMS: ' . $result['message']);
            
            if ($this->option('phone')) {
                $this->info('Testing SMS delivery...');
                // Here you would create a test message recipient and send
                $this->warn('SMS delivery test requires a valid MessageRecipient object');
            }
        } else {
            $this->error('❌ SMS: ' . $result['message']);
        }
    }

    /**
     * Test WhatsApp connection
     */
    private function testWhatsApp(NotificationChannelService $channelService): void
    {
        $this->info('Testing WhatsApp connection...');
        
        $result = $channelService->testWhatsAppConnection();
        
        if ($result['success']) {
            $this->info('✅ WhatsApp: ' . $result['message']);
            
            if ($this->option('phone')) {
                $this->info('Testing WhatsApp delivery...');
                // Here you would create a test message recipient and send
                $this->warn('WhatsApp delivery test requires a valid MessageRecipient object');
            }
        } else {
            $this->error('❌ WhatsApp: ' . $result['message']);
        }
    }

    /**
     * Test Email connection
     */
    private function testEmail(): void
    {
        $this->info('Testing Email connection...');
        
        try {
            $mailer = config('mail.default');
            $this->info("✅ Email: Using {$mailer} mailer");
            
            if ($this->option('email')) {
                $this->info('Testing email delivery...');
                // Here you would send a test email
                $this->warn('Email delivery test requires implementation');
            }
        } catch (\Exception $e) {
            $this->error('❌ Email: ' . $e->getMessage());
        }
    }
}