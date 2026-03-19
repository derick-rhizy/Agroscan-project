<?php
// =========================
// CONTACT.PHP - Contact form page (in html/ folder)
// =========================
// WHAT THIS FILE DOES:
// 1. Displays a contact form for users to send messages
// 2. Handles form submission (POST requests)
// 3. Validates user input (name, email, message)
// 4. Saves messages to the database (contact_messages table)
// 5. Sends email notification to admin using PHPMailer
// 6. Shows success/error messages to the user

// =========================
// PART 1: ERROR REPORTING (for development)
// =========================
// These lines make PHP show all errors on the screen
// Very helpful for debugging during development
// Remove or comment out in production
ini_set('display_errors', 1);           // Show errors on the page
ini_set('display_startup_errors', 1);   // Show errors that happen when PHP starts
error_reporting(E_ALL);                  // Report all types of errors

// =========================
// PART 2: SESSION MANAGEMENT
// =========================
// Start a session to access user login information
// This is used by header.php to show correct navigation (login/logout buttons)
session_start();

// =========================
// PART 3: GET PRE-FILLED SUBJECT FROM URL
// =========================
// Check if a 'subject' parameter was passed in the URL
// Example: contact.php?subject=Plant%20Care%20Guide
// This allows links from footer to pre-fill the subject field
// urldecode() converts URL-encoded characters (%20 becomes space)
$preset_subject = isset($_GET['subject']) ? urldecode($_GET['subject']) : '';

// =========================
// PART 4: LOAD CONFIGURATION FILES
// =========================
// These files contain important settings and functions
// Note the paths use '../' because this file is in the 'html/' subfolder
require_once '../config/config.php';  // Site settings (BASE_URL, etc.)
require_once '../config/db.php';       // Database connection (creates $pdo object)
require_once '../config/mail.php';     // Email sending function (sendEmail())

// =========================
// PART 5: INITIALIZE MESSAGE VARIABLES
// =========================
$success = '';  // Will hold success message if form submits correctly
$error = '';    // Will hold error message if validation fails

// =========================
// PART 6: PROCESS FORM SUBMISSION
// =========================
// Check if the form was submitted using POST method
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // =========================
    // PART 7: GET AND CLEAN FORM DATA
    // =========================
    // $_POST contains all data sent from the form
    // trim() removes whitespace from beginning and end
    // The ?? operator provides a default value if the field is missing
    $name = trim($_POST['name'] ?? '');           // User's name (required)
    $email = trim($_POST['email'] ?? '');         // User's email (required)
    $subject = trim($_POST['subject'] ?? '');     // Message subject (optional)
    $message = trim($_POST['message'] ?? '');     // Message content (required)
    
    // =========================
    // PART 8: VALIDATE FORM DATA
    // =========================
    
    // Check if required fields are filled
    if (empty($name) || empty($email) || empty($message)) {
        $error = "Please fill in all required fields";
    } 
    // Check if email is in valid format (name@domain.com)
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } 
    else {
        // =========================
        // PART 9: TRY TO SAVE TO DATABASE
        // =========================
        try {
            // Prepare SQL statement to insert message into contact_messages table
            // The ? are placeholders for safety (prevents SQL injection)
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, NOW())");
            
            // Execute the statement with actual values
            $stmt->execute([$name, $email, $subject, $message]);
            
            // =========================
            // PART 10: SEND EMAIL NOTIFICATION
            // =========================
            
            // Admin email address - CHANGE THIS TO YOUR ACTUAL EMAIL
            $admin_email = "admin@agroscan.com"; // TODO: Update this!
            
            // Email subject line
            $email_subject = "New Contact Form Submission - AgroScan";
            
            // =========================
            // PART 11: BUILD HTML EMAIL BODY
            // =========================
            // Create a nicely formatted HTML email with all the details
            // This will be sent to the admin
            $email_body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: #1f5e3a; color: white; padding: 15px; text-align: center; }
                    .content { padding: 20px; background: #f9f9f9; }
                    .field { margin-bottom: 15px; }
                    .label { font-weight: bold; color: #1f5e3a; }
                    .value { padding: 8px; background: white; border-radius: 5px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>New Contact Form Submission</h2>
                    </div>
                    <div class='content'>
                        <div class='field'>
                            <div class='label'>Name:</div>
                            <div class='value'>" . htmlspecialchars($name) . "</div>
                        </div>
                        <div class='field'>
                            <div class='label'>Email:</div>
                            <div class='value'>" . htmlspecialchars($email) . "</div>
                        </div>
                        <div class='field'>
                            <div class='label'>Subject:</div>
                            <div class='value'>" . htmlspecialchars($subject ?: 'No subject') . "</div>
                        </div>
                        <div class='field'>
                            <div class='label'>Message:</div>
                            <div class='value'>" . nl2br(htmlspecialchars($message)) . "</div>
                        </div>
                    </div>
                </div>
            </body>
            </html>
            ";
            
            // =========================
            // PART 12: SEND THE EMAIL
            // =========================
            // Call the sendEmail function from mail.php
            $mail_result = sendEmail($admin_email, $email_subject, $email_body);
            
            // =========================
            // PART 13: HANDLE EMAIL RESULT
            // =========================
            if ($mail_result['success']) {
                // Both database save AND email worked
                $success = "Your message has been sent successfully! We'll get back to you soon.";
            } else {
                // Database saved but email failed - still tell user it worked
                // (they don't need to know about email problems)
                $success = "Your message has been received. We'll get back to you soon.";
                
                // Log the error for admin to see (in server error log)
                error_log("Email sending failed: " . $mail_result['message']);
            }
            
        } catch(PDOException $e) {
            // =========================
            // PART 14: HANDLE DATABASE ERRORS
            // =========================
            $error = "Failed to send message. Please try again.";
            
            // Log the detailed error for debugging
            error_log("Database error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - AgroScan</title>
    
    <!-- Font Awesome Icons - provides all the icons used on the page -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- =========================
    PART 15: CSS FILES
    ========================= -->
    <!-- Note the '../' paths because this file is in the 'html/' subfolder -->
    <link rel="stylesheet" href="../css/header.css">  <!-- Navigation menu styles -->
    <link rel="stylesheet" href="../css/footer.css">  <!-- Footer styles -->
    
    <!-- =========================
    PART 16: PAGE-SPECIFIC CSS STYLES
    ========================= -->
    <style>
        /* Reset default browser styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        /* Body styling with gradient background */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f9f4 0%, #e8f5e8 100%);
            min-height: 100vh;
        }
        
        /* ===== CONTACT FORM CONTAINER ===== */
        .contact-container {
            max-width: 800px;
            margin: 50px auto;
            padding: 40px;
            background: white;
            border-radius: 30px;
            box-shadow: 0 20px 40px rgba(0,40,0,0.1);
        }
        
        /* ===== HEADER SECTION ===== */
        .contact-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .contact-header h1 {
            color: #1a4d2e;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .contact-header p {
            color: #2e5f3d;
            font-size: 1.1rem;
        }
        
        .contact-header i {
            font-size: 4rem;
            color: #27ae60;
            margin-bottom: 20px;
        }
        
        /* ===== FORM STYLES ===== */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #1e4f32;
            font-weight: 500;
        }
        
        .form-group label i {
            color: #27ae60;
            margin-right: 8px;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0f0e0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s; /* Smooth transition for focus effect */
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none; /* Remove default browser outline */
            border-color: #27ae60; /* Green border when focused */
            box-shadow: 0 0 0 4px rgba(39,174,96,0.1); /* Subtle glow effect */
        }
        
        .form-group textarea {
            min-height: 150px;
            resize: vertical; /* Allow user to resize vertically only */
        }
        
        /* ===== SUBMIT BUTTON ===== */
        .submit-btn {
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 14px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .submit-btn:hover {
            background: #219a52;
            transform: translateY(-2px); /* Lifts up slightly on hover */
            box-shadow: 0 5px 15px rgba(39,174,96,0.3);
        }
        
        /* ===== MESSAGE STYLES ===== */
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* ===== BACK LINK ===== */
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #2e5f3d;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link:hover {
            color: #27ae60;
        }
        
        .back-link i {
            margin-right: 5px;
        }
        
        /* Required field indicator (red asterisk) */
        .required-field {
            color: #e74c3c;
            font-size: 0.9rem;
            margin-left: 5px;
        }
        
        /* ===== RESPONSIVE DESIGN FOR MOBILE ===== */
        @media (max-width: 768px) {
            .contact-container {
                margin: 20px;
                padding: 30px 20px;
            }
            
            .contact-header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- =========================
    PART 17: HEADER (navigation menu)
    ========================= -->
    <!-- Note the '../' path because this file is in the 'html/' subfolder -->
    <?php include '../includes/header.php'; ?>
    
    <main>
        <!-- =========================
        PART 18: MAIN CONTACT CONTAINER
        ========================= -->
        <div class="contact-container">
            
            <!-- =========================
            PART 19: HEADER ICON AND TEXT
            ========================= -->
            <div class="contact-header">
                <i class="fas fa-headset"></i>  <!-- Headset icon -->
                <h1>Contact Support</h1>
                <p>Have questions? We're here to help!</p>
            </div>
            
            <!-- =========================
            PART 20: SUCCESS/ERROR MESSAGES
            ========================= -->
            <!-- Display success message if form was submitted successfully -->
            <?php if ($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i> 
                    <div><?php echo $success; ?></div>
                </div>
            <?php endif; ?>
            
            <!-- Display error message if validation failed -->
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> 
                    <div><?php echo $error; ?></div>
                </div>
            <?php endif; ?>
            
            <!-- =========================
            PART 21: CONTACT FORM
            ========================= -->
            <!-- The form submits to itself (action="") for processing -->
            <form method="POST" action="">
                
                <!-- Name field (required) -->
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Your Name <span class="required-field">*</span></label>
                    <input type="text" name="name" placeholder="Enter your full name" required>
                </div>
                
                <!-- Email field (required) -->
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email Address <span class="required-field">*</span></label>
                    <input type="email" name="email" placeholder="your@email.com" required>
                </div>
                
                <!-- Subject field (optional, can be pre-filled from URL) -->
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Subject</label>
                    <input type="text" name="subject" 
                           value="<?php echo htmlspecialchars($preset_subject); ?>" 
                           placeholder="e.g., Technical Support, Billing, General Inquiry">
                </div>
                
                <!-- Message field (required) -->
                <div class="form-group">
                    <label><i class="fas fa-comment"></i> Message <span class="required-field">*</span></label>
                    <textarea name="message" placeholder="How can we help you?" required></textarea>
                </div>
                
                <!-- Submit button -->
                <button type="submit" class="submit-btn">
                    <i class="fas fa-paper-plane"></i> Send Message
                </button>
                
                <!-- Back to home link -->
                <div style="text-align: center; margin-top: 20px;">
                    <a href="../index.php" class="back-link">
                        <i class="fas fa-arrow-left"></i> Back to Home
                    </a>
                </div>
            </form>
            
            <!-- =========================
            PART 22: ALTERNATIVE CONTACT INFO
            ========================= -->
            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e0f0e0; text-align: center;">
                <p style="color: #2e5f3d; margin-bottom: 10px;">Or reach us directly:</p>
                
                <div style="display: flex; justify-content: center; gap: 30px; flex-wrap: wrap;">
                    <!-- Phone contact -->
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-phone" style="color: #27ae60;"></i>
                        <a href="tel:+18001234567" style="color: #2e5f3d; text-decoration: none;">+1 (800) 123-4567</a>
                    </div>
                    
                    <!-- Email contact -->
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-envelope" style="color: #27ae60;"></i>
                        <a href="mailto:support@agroscan.com" style="color: #2e5f3d; text-decoration: none;">support@agroscan.com</a>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- =========================
    PART 23: FOOTER
    ========================= -->
    <!-- Note the '../' path because this file is in the 'html/' subfolder -->
    <?php include '../includes/footer.php'; ?>
</body>
</html>