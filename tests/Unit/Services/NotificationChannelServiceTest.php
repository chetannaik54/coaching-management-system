<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\NotificationChannelService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Config;

class NotificationChannelServiceTest extends TestCase
{
    protected $channelService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->channelService = new NotificationChannelService();
    }

    public function test_phone_number_validation()
    {
        // Valid phone numbers
        $this->assertTrue($this->channelService->validatePhoneNumber('+919876543210'));
        $this->assertTrue($this->channelService->validatePhoneNumber('9876543210'));
        $this->assertTrue($this->channelService->validatePhoneNumber('+1234567890'));
        
        // Invalid phone numbers
        $this->assertFalse($this->channelService->validatePhoneNumber('123'));
        $this->assertFalse($this->channelService->validatePhoneNumber('abc'));
        $this->assertFalse($this->channelService->validatePhoneNumber(''));
    }

    public function test_format_phone_number_for_india()
    {
        $reflection = new \ReflectionClass($this->channelService);
        $method = $reflection->getMethod('formatPhoneNumber');
        $method->setAccessible(true);
        
        // Test Indian number formatting
        $this->assertEquals('+919876543210', $method->invoke($this->channelService, '9876543210', 'in'));
        $this->assertEquals('+919876543210', $method->invoke($this->channelService, '919876543210', 'in'));
        $this->assertEquals('+919876543210', $method->invoke($this->channelService, '+919876543210', 'in'));
    }

    public function test_get_supported_providers()
    {
        $smsProviders = $this->channelService->getSupportedSMSProviders();
        $whatsappProviders = $this->channelService->getSupportedWhatsAppProviders();
        
        $this->assertIsArray($smsProviders);
        $this->assertIsArray($whatsappProviders);
        
        $this->assertArrayHasKey('twilio', $smsProviders);
        $this->assertArrayHasKey('textlocal', $smsProviders);
        $this->assertArrayHasKey('msg91', $smsProviders);
        
        $this->assertArrayHasKey('twilio', $whatsappProviders);
        $this->assertArrayHasKey('whatsapp_business', $whatsappProviders);
        $this->assertArrayHasKey('gupshup', $whatsappProviders);
    }

    public function test_sms_connection_test_without_config()
    {
        // Test without configuration
        Config::set('services.sms.provider', 'twilio');
        Config::set('services.twilio.sid', null);
        Config::set('services.twilio.token', null);
        
        $result = $this->channelService->testSMSConnection();
        
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('not configured', $result['message']);
    }

    public function test_whatsapp_connection_test_without_config()
    {
        // Test without configuration
        Config::set('services.whatsapp.provider', 'twilio');
        Config::set('services.twilio.sid', null);
        Config::set('services.twilio.token', null);
        
        $result = $this->channelService->testWhatsAppConnection();
        
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('not configured', $result['message']);
    }

    public function test_message_content_formatting()
    {
        $reflection = new \ReflectionClass($this->channelService);
        $method = $reflection->getMethod('formatMessageContent');
        $method->setAccessible(true);
        
        $subject = 'Test Subject';
        $content = 'Test message content';
        
        $formatted = $method->invoke($this->channelService, $subject, $content);
        
        $this->assertStringContainsString($subject, $formatted);
        $this->assertStringContainsString($content, $formatted);
        $this->assertStringContainsString(config('app.name'), $formatted);
    }

    public function test_long_message_truncation()
    {
        $reflection = new \ReflectionClass($this->channelService);
        $method = $reflection->getMethod('formatMessageContent');
        $method->setAccessible(true);
        
        $subject = 'Test Subject';
        $content = str_repeat('This is a very long message content. ', 100); // Very long content
        
        $formatted = $method->invoke($this->channelService, $subject, $content);
        
        $this->assertLessThanOrEqual(1500, strlen($formatted));
        $this->assertStringEndsWith('...', $formatted);
    }
}