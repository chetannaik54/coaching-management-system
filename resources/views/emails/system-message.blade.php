<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $instituteName }} - Message</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f8f9fa;
        }
        .container {
            background-color: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #2563eb;
            margin-bottom: 10px;
        }
        .message-type {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .type-announcement { background-color: #dbeafe; color: #1e40af; }
        .type-fee_reminder { background-color: #fef3c7; color: #92400e; }
        .type-schedule_change { background-color: #fed7aa; color: #c2410c; }
        .type-general { background-color: #f3f4f6; color: #374151; }
        .content {
            margin: 30px 0;
            font-size: 16px;
            line-height: 1.8;
        }
        .footer {
            border-top: 1px solid #e9ecef;
            padding-top: 20px;
            margin-top: 30px;
            text-align: center;
            color: #6b7280;
            font-size: 14px;
        }
        .sender-info {
            margin-top: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 6px;
            border-left: 4px solid #2563eb;
        }
        .sender-info strong {
            color: #1f2937;
        }
        .date {
            color: #6b7280;
            font-size: 13px;
        }
        @media (max-width: 600px) {
            body {
                padding: 10px;
            }
            .container {
                padding: 20px;
            }
            .content {
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">{{ $instituteName }}</div>
            <span class="message-type type-{{ $messageType }}">{{ ucfirst(str_replace('_', ' ', $messageType)) }}</span>
        </div>

        <div class="content">
            {!! nl2br(e($messageContent)) !!}
        </div>

        <div class="sender-info">
            <strong>Sent by:</strong> {{ $senderName }}<br>
            <span class="date">{{ $messageDate }}</span>
        </div>

        <div class="footer">
            <p>This is an automated message from {{ $instituteName }}.</p>
            <p>Please do not reply to this email. For any queries, contact your institute directly.</p>
        </div>
    </div>
</body>
</html>