<?php
// test_email.php - Test email sending functionality
// ⚠️ DELETE THIS FILE AFTER TESTING

error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'includes/mail_helper.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Email Test - MindGuard AI</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
            padding: 20px;
        }
        .test-box {
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 600px;
            width: 100%;
        }
        h1 {
            color: #111827;
            margin-top: 0;
        }
        .status {
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            font-weight: 600;
        }
        .success {
            background: #d1fae5;
            border: 2px solid #10b981;
            color: #065f46;
        }
        .error {
            background: #fee2e2;
            border: 2px solid #ef4444;
            color: #991b1b;
        }
        .info {
            background: #e0f2fe;
            border: 2px solid #0ea5e9;
            color: #075985;
            font-size: 14px;
        }
        code {
            background: #f3f4f6;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
        }
        .steps {
            margin-top: 20px;
            line-height: 1.8;
        }
        .steps li {
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class='test-box'>
        <h1>📧 Email Test</h1>";

// Test configuration
$test_email = 'iveuse001@gmail.com';  // ← CHANGE THIS to your email
$test_name = 'Test User';
$test_code = '123456';

// Display configuration
echo "<div class='info'>
        <strong>Configuration:</strong><br>
        SMTP Host: <code>" . MAIL_HOST . "</code><br>
        From Email: <code>" . MAIL_FROM_EMAIL . "</code><br>
        Test Recipient: <code>{$test_email}</code>
      </div>";

// Send test email
echo "<p>Sending test email...</p>";

if (sendVerificationEmail($test_email, $test_name, $test_code)) {
    echo "<div class='status success'>
            ✅ <strong>Success!</strong> Email sent successfully.
          </div>";
    
    echo "<div class='steps'>
            <strong>Next steps:</strong>
            <ol>
                <li>Check your inbox at <code>{$test_email}</code></li>
                <li>Also check your <strong>Spam/Junk</strong> folder</li>
                <li>If you received the email, configuration is correct! ✅</li>
                <li>You can now <strong>delete this file</strong> (<code>test_email.php</code>)</li>
                <li>Proceed to create <code>register.php</code></li>
            </ol>
          </div>";
} else {
    echo "<div class='status error'>
            ❌ <strong>Failed!</strong> Email sending failed.
          </div>";
    
    echo "<div class='steps'>
            <strong>Troubleshooting:</strong>
            <ol>
                <li>Check that <code>config/mail_config.php</code> has correct settings</li>
                <li>Verify Gmail App Password is correct (16 characters)</li>
                <li>Make sure PHPMailer files are in <code>lib/PHPMailer/</code></li>
                <li>Check PHP error log for details</li>
                <li>Try enabling debug mode in <code>mail_helper.php</code>:<br>
                    <code>\$mail->SMTPDebug = 2;</code></li>
            </ol>
          </div>";
}

echo "    </div>
</body>
</html>";
?>
