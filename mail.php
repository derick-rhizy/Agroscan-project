<?php
// =========================
// MAIL.PHP - Email Configuration
// =========================
// WHAT THIS FILE DOES:
// 1. Imports PHPMailer classes
// 2. Includes PHPMailer via Composer autoloader
// 3. Defines email configuration constants
// 4. Provides a reusable sendEmail() function

// Tell PHP we're going to use these PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// =========================
// PART 1: INCLUDE PHPMailer
// =========================

// Load Composer's autoloader (if you installed via Composer)
require_once __DIR__ . '/../vendor/autoload.php';

// =========================
// PART 2: EMAIL CONFIGURATION
// =========================

// SMTP server settings
define('SMTP_HOST', 'smtp.gmail.com');      // Gmail SMTP server
define('SMTP_PORT', 587);                    // TLS port
define('SMTP_SECURE', 'tls');                 // Encryption type (tls or ssl)
define('SMTP_USER', 'your-email@gmail.com');  // YOUR Gmail address
define('SMTP_PASS', 'your-app-password');     // YOUR Gmail App Password
define('SMTP_FROM', 'your-email@gmail.com');  // From email address
define('SMTP_FROM_NAME', 'AgroScan');         // From name
define('SMTP_REPLY_TO', 'your-email@gmail.com'); // Reply-to address

// =========================
// PART 3: EMAIL SENDING FUNCTION
// =========================

/**
 * Send an email using PHPMailer
 * 
 * @param string $to      Recipient email address
 * @param string $subject Email subject
 * @param string $body    HTML email content
 * @param string $altBody Plain text alternative (optional)
 * @return array          ['success' => bool, 'message' => string]
 */
function sendEmail($to, $subject, $body, $altBody = '') {
    // Create a new PHPMailer instance
    $mail = new PHPMailer(true);
    
    try {
        // =========================
        // Server settings
        // =========================
        $mail->isSMTP();                                      // Use SMTP
        $mail->Host       = SMTP_HOST;                        // SMTP server
        $mail->SMTPAuth   = true;                             // Enable authentication
        $mail->Username   = SMTP_USER;                        // SMTP username
        $mail->Password   = SMTP_PASS;                        // SMTP password
        $mail->SMTPSecure = SMTP_SECURE;                      // Encryption
        $mail->Port       = SMTP_PORT;                        // Port
        
        // =========================
        // Recipients
        // =========================
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);            // From address
        $mail->addAddress($to);                                // Add recipient
        $mail->addReplyTo(SMTP_REPLY_TO, SMTP_FROM_NAME);     // Reply-to address
        
        // =========================
        // Content
        // =========================
        $mail->isHTML(true);                                   // Set email format to HTML
        $mail->Subject = $subject;                             // Email subject
        $mail->Body    = $body;                                // HTML body
        $mail->AltBody = $altBody ?: strip_tags($body);       // Plain text body
        
        // =========================
        // Send the email
        // =========================
        $mail->send();
        
        return [
            'success' => true,
            'message' => 'Email sent successfully'
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => "Email could not be sent. Error: {$mail->ErrorInfo}"
        ];
    }
}
?>