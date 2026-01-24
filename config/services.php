<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'razorpay' => [
        'key' => env('RAZORPAY_KEY_ID'),
        'secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    // SMS Configuration
    'sms' => [
        'provider' => env('SMS_PROVIDER', 'twilio'),
    ],

    // Twilio Configuration
    'twilio' => [
        'sid' => env('TWILIO_SID'),
        'token' => env('TWILIO_TOKEN'),
        'from' => env('TWILIO_FROM'),
        'whatsapp_from' => env('TWILIO_WHATSAPP_FROM'),
    ],

    // TextLocal Configuration (Indian SMS Provider)
    'textlocal' => [
        'api_key' => env('TEXTLOCAL_API_KEY'),
        'sender' => env('TEXTLOCAL_SENDER'),
    ],

    // MSG91 Configuration (Indian SMS Provider)
    'msg91' => [
        'auth_key' => env('MSG91_AUTH_KEY'),
        'sender_id' => env('MSG91_SENDER_ID'),
        'route' => env('MSG91_ROUTE', '4'),
    ],

    // WhatsApp Configuration
    'whatsapp' => [
        'provider' => env('WHATSAPP_PROVIDER', 'twilio'),
    ],

    // WhatsApp Business API Configuration
    'whatsapp_business' => [
        'access_token' => env('WHATSAPP_BUSINESS_ACCESS_TOKEN'),
        'phone_number_id' => env('WHATSAPP_BUSINESS_PHONE_NUMBER_ID'),
        'webhook_verify_token' => env('WHATSAPP_BUSINESS_WEBHOOK_VERIFY_TOKEN'),
    ],

    // Gupshup Configuration
    'gupshup' => [
        'api_key' => env('GUPSHUP_API_KEY'),
        'app_name' => env('GUPSHUP_APP_NAME'),
    ],

];
