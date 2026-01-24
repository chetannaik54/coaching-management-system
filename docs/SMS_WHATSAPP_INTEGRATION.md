# SMS/WhatsApp Integration Guide

This document explains how to configure and use the SMS and WhatsApp integration in the Education Management System.

## Overview

The system supports multiple SMS and WhatsApp providers:

### SMS Providers
- **Twilio** - International SMS service
- **TextLocal** - Indian SMS provider
- **MSG91** - Indian SMS provider

### WhatsApp Providers
- **Twilio** - WhatsApp Business API via Twilio
- **WhatsApp Business API** - Direct Facebook WhatsApp Business API
- **Gupshup** - WhatsApp Business API via Gupshup

## Configuration

### Environment Variables

Add the following variables to your `.env` file based on your chosen providers:

#### Twilio Configuration
```env
SMS_PROVIDER=twilio
WHATSAPP_PROVIDER=twilio
TWILIO_SID=your_account_sid
TWILIO_TOKEN=your_auth_token
TWILIO_FROM=+1234567890
TWILIO_WHATSAPP_FROM=+1234567890
```

#### TextLocal Configuration (India)
```env
SMS_PROVIDER=textlocal
TEXTLOCAL_API_KEY=your_api_key
TEXTLOCAL_SENDER=TXTLCL
```

#### MSG91 Configuration (India)
```env
SMS_PROVIDER=msg91
MSG91_AUTH_KEY=your_auth_key
MSG91_SENDER_ID=your_sender_id
MSG91_ROUTE=4
```

#### WhatsApp Business API Configuration
```env
WHATSAPP_PROVIDER=whatsapp_business
WHATSAPP_BUSINESS_ACCESS_TOKEN=your_access_token
WHATSAPP_BUSINESS_PHONE_NUMBER_ID=your_phone_number_id
WHATSAPP_BUSINESS_WEBHOOK_VERIFY_TOKEN=your_webhook_verify_token
```

#### Gupshup Configuration
```env
WHATSAPP_PROVIDER=gupshup
GUPSHUP_API_KEY=your_api_key
GUPSHUP_APP_NAME=your_app_name
```

## Testing the Integration

### Command Line Testing
Use the built-in command to test your configuration:

```bash
# Test SMS connection
php artisan notification:test sms

# Test WhatsApp connection
php artisan notification:test whatsapp

# Test email connection
php artisan notification:test email

# Test all channels
php artisan notification:test all
```

### Admin Panel Testing
1. Navigate to `/admin/notification-settings`
2. View connection status for each provider
3. Use the "Test Connection" buttons to verify configuration
4. Send test messages using the "Send Test" buttons

## Usage

### Sending Messages via Admin Panel
1. Go to `/admin/messages`
2. Create a new message
3. Select delivery method (SMS, WhatsApp, Email, or System)
4. Choose target recipients (All, Batch, Students, or Roles)
5. Send the message

### Programmatic Usage
```php
use App\Services\MessageService;
use App\Models\Message;

$messageService = new MessageService();

// Create a message
$message = Message::create([
    'branch_id' => auth()->user()->branch_id,
    'sender_id' => auth()->id(),
    'subject' => 'Test Message',
    'content' => 'This is a test message',
    'type' => 'general',
    'target_type' => 'all',
    'target_ids' => [],
    'delivery_method' => 'sms', // or 'whatsapp', 'email', 'system'
    'status' => 'draft',
]);

// Generate recipients
$recipients = $messageService->generateRecipients($message);
$message->recipients()->createMany($recipients);

// Send the message
$messageService->sendMessage($message);
```

## Message Queue Processing

Messages are processed in the background using Laravel queues. Make sure to run the queue worker:

```bash
php artisan queue:work
```

For production, use a process manager like Supervisor to keep the queue worker running.

## Message Templates

The system includes pre-built templates for common message types:

### Fee Reminder
```php
$message = $messageService->createQuickMessage('fee_reminder', [
    'student_name' => 'John Doe',
    'amount' => '₹5000',
    'due_date' => '2024-02-15',
    'target_type' => 'student',
    'target_ids' => [1, 2, 3],
    'delivery_method' => 'sms',
]);
```

### Attendance Alert
```php
$message = $messageService->createQuickMessage('attendance_alert', [
    'student_name' => 'John Doe',
    'percentage' => '75',
    'target_type' => 'student',
    'target_ids' => [1],
    'delivery_method' => 'whatsapp',
]);
```

### Schedule Change
```php
$message = $messageService->createQuickMessage('schedule_change', [
    'batch_name' => 'Mathematics Grade 10',
    'new_timing' => '10:00 AM - 12:00 PM',
    'target_type' => 'batch',
    'target_ids' => [1],
    'delivery_method' => 'sms',
]);
```

## Monitoring and Analytics

### Delivery Statistics
View delivery statistics in the admin panel at `/admin/notification-settings`:
- Total messages sent
- Delivery success rate
- Failed deliveries
- Pending messages

### Message History
All sent messages and their delivery status are stored in the database:
- `messages` table - Message details
- `message_recipients` table - Individual delivery records

## Troubleshooting

### Common Issues

1. **SMS/WhatsApp not sending**
   - Check provider configuration in `.env`
   - Verify API credentials
   - Test connection using `php artisan notification:test`

2. **Queue not processing**
   - Ensure queue worker is running: `php artisan queue:work`
   - Check failed jobs: `php artisan queue:failed`

3. **Phone number format issues**
   - Ensure phone numbers include country code
   - Indian numbers: +919876543210
   - International: +1234567890

4. **Rate limiting**
   - Check provider rate limits
   - Implement delays between messages if needed

### Logs
Check Laravel logs for detailed error messages:
```bash
tail -f storage/logs/laravel.log
```

## Security Considerations

1. **API Keys**: Store all API keys in `.env` file, never in code
2. **Phone Numbers**: Validate phone numbers before sending
3. **Message Content**: Sanitize user input in message content
4. **Rate Limiting**: Implement rate limiting to prevent spam
5. **Webhook Security**: Verify webhook signatures for WhatsApp Business API

## Provider-Specific Notes

### Twilio
- Requires verified phone numbers for trial accounts
- WhatsApp requires approved templates for production
- Supports delivery status webhooks

### TextLocal (India)
- Requires sender ID approval
- DLT registration required for commercial messages
- Supports Unicode messages

### MSG91
- Requires sender ID approval
- DLT registration required
- Multiple route options available

### WhatsApp Business API
- Requires business verification
- Template approval process
- 24-hour messaging window restrictions

## Support

For technical support:
1. Check the logs for error messages
2. Test configuration using built-in commands
3. Verify provider account status and credits
4. Contact provider support for API-specific issues