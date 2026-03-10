<?php
// includes/mail_helper.php - Email sending helper using PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load PHPMailer (adjust path if needed)
require __DIR__ . '/../lib/PHPMailer/Exception.php';
require __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require __DIR__ . '/../lib/PHPMailer/SMTP.php';

// Load email configuration
require __DIR__ . '/../config/mail_config.php';

/**
 * Send verification email with 6-digit code
 * 
 * @param string $to_email Recipient email address
 * @param string $to_name Recipient full name
 * @param string $verification_code 6-digit verification code
 * @return bool True if email sent successfully, false otherwise
 */
function sendVerificationEmail($to_email, $to_name, $verification_code) {
    $mail = new PHPMailer(true);
    
    try {
        // SMTP configuration
        $mail->isSMTP();
        $mail->Host = MAIL_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = MAIL_USERNAME;
        $mail->Password = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = MAIL_PORT;
        
        // Enable verbose debug output (optional - comment out in production)
        $mail->SMTPDebug = 2;
        
        // Recipients
        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($to_email, $to_name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Verify Your Email - MindGuard AI';
        $mail->Body = "
            <!DOCTYPE html>
            <html lang='en'>
            <head>
                <meta charset='UTF-8'>
                <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                <style>
                    body { 
                        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; 
                        line-height: 1.6; 
                        color: #333; 
                        margin: 0;
                        padding: 0;
                    }
                    .container { 
                        max-width: 600px; 
                        margin: 0 auto; 
                        padding: 20px; 
                        background: #f9f9f9;
                    }
                    .header { 
                        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                        color: white; 
                        padding: 30px 20px; 
                        text-align: center;
                        border-radius: 10px 10px 0 0;
                    }
                    .header h1 {
                        margin: 0;
                        font-size: 28px;
                    }
                    .content { 
                        background: white; 
                        padding: 40px 30px;
                        border-radius: 0 0 10px 10px;
                        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                    }
                    .content h2 {
                        color: #111827;
                        margin-top: 0;
                    }
                    .code-box { 
                        background: #f3f4f6; 
                        border: 2px dashed #667eea; 
                        padding: 25px; 
                        text-align: center; 
                        margin: 25px 0;
                        border-radius: 8px;
                    }
                    .code { 
                        font-size: 36px; 
                        font-weight: bold; 
                        letter-spacing: 10px; 
                        color: #667eea;
                        font-family: 'Courier New', monospace;
                    }
                    .footer { 
                        text-align: center; 
                        padding: 20px; 
                        color: #6b7280; 
                        font-size: 12px;
                    }
                    .warning {
                        background: #fef2f2;
                        border-left: 4px solid #ef4444;
                        padding: 12px;
                        margin: 20px 0;
                        border-radius: 4px;
                        color: #991b1b;
                    }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>🧠 MindGuard AI</h1>
                        <p style='margin: 10px 0 0 0; opacity: 0.9;'>Child Mental Health Monitoring System</p>
                    </div>
                    <div class='content'>
                        <h2>Welcome, {$to_name}!</h2>
                        <p>Thank you for registering with <strong>MindGuard AI</strong>. To complete your registration, please verify your email address using the code below:</p>
                        
                        <div class='code-box'>
                            <div class='code'>{$verification_code}</div>
                        </div>
                        
                        <div class='warning'>
                            <strong>⏰ This code will expire in 24 hours.</strong>
                        </div>
                        
                        <p>If you didn't register for this account, please ignore this email and the account will not be activated.</p>
                        
                        <p style='margin-top: 30px;'>
                            Best regards,<br>
                            <strong>MindGuard AI Team</strong>
                        </p>
                    </div>
                    <div class='footer'>
                        <p>&copy; 2026 MindGuard AI System. All rights reserved.</p>
                        <p>This is an automated email. Please do not reply.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        // Plain text version for email clients that don't support HTML
        $mail->AltBody = "Welcome to MindGuard AI!\n\n"
                       . "Your verification code is: {$verification_code}\n\n"
                       . "This code will expire in 24 hours.\n\n"
                       . "If you didn't register, please ignore this email.";
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        // Log error for debugging
        error_log("Email sending failed: {$mail->ErrorInfo}");
        return false;
    }
}
?>
