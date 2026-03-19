<?php
// =========================
// FORGOT.PHP - Password Reset Request Page
// =========================
// WHAT THIS FILE DOES:
// 1. Displays a form for users to enter their email
// 2. Checks if the email exists in the database
// 3. Generates a secure reset token
// 4. Stores the token with expiration time
// 5. Shows a reset link (for development) or would email it in production

// =========================
// PART 1: SESSION AND CONFIGURATION
// =========================

// Start session to store messages
session_start();

// Load configuration files (note the '../' paths for auth folder)
require_once '../config/config.php';
require_once '../config/db.php';

// Initialize message variables
$error = '';
$success = '';
$email = ''; // Preserve email input on form submission

// =========================
// PART 2: PROCESS FORM SUBMISSION
// =========================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get and clean email input
    $email = trim($_POST['email'] ?? '');
    
    // =========================
    // Validate email
    // =========================
    if (empty($email)) {
        $error = "Please enter your email address";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } else {
        try {
            // =========================
            // Check if email exists in database
            // =========================
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // =========================
                // Generate secure reset token
                // =========================
                // random_bytes(32) creates 32 random bytes
                // bin2hex converts to hexadecimal string (64 characters)
                $token = bin2hex(random_bytes(32));
                
                // Set expiration to 24 hours from now
                $expiry = date('Y-m-d H:i:s', strtotime('+24 hours'));
                
                // =========================
                // Store token in database
                // =========================
                $updateStmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expiry = ? WHERE id = ?");
                $updateStmt->execute([$token, $expiry, $user['id']]);
                
                // =========================
                // Create reset link
                // =========================
                $resetLink = "http://localhost:8080/Agroscan/auth/reset-password.php?token=" . $token;
                
                // =========================
                // Show the link (development only)
                // In production, this would be emailed
                // =========================
                $success = "✅ Password reset link generated:<br>";
                $success .= "<a href='$resetLink' style='color: #27ae60; word-break: break-all;'>$resetLink</a><br>";
                $success .= "<small style='color: #666;'>This link will expire in 24 hours.</small>";
            } else {
                // Security: Don't reveal if email exists or not
                // Show same message whether email exists or not
                $success = "If your email exists in our system, you'll receive a reset link shortly.";
            }
        } catch(PDOException $e) {
            $error = "Database error. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - AgroScan</title>
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="../css/header.css">
    <link rel="stylesheet" href="../css/footer.css">
    
    <!-- =========================
    PART 3: PAGE-SPECIFIC CSS
    ========================= -->
    <style>
        *{margin:0; padding:0; box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif; background:linear-gradient(135deg,#f5f9f4,#e8f5e8); min-height:100vh;}
        .container{max-width:500px; margin:60px auto; padding:0 20px;}
        .card{background:white; border-radius:30px; padding:40px; box-shadow:0 20px 40px rgba(0,40,0,0.1); border:1px solid #daecd9;}
        .header{text-align:center; margin-bottom:30px;}
        .icon{font-size:4rem; color:#27ae60; background:#e8f5e8; width:100px; height:100px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 20px;}
        h1{color:#1a4d2e; margin-bottom:10px;}
        p{color:#2e5f3d;}
        .error{background:#f8d7da; color:#721c24; padding:15px; border-radius:10px; margin-bottom:20px; display:flex; align-items:center; gap:10px;}
        .success{background:#d4edda; color:#155724; padding:15px; border-radius:10px; margin-bottom:20px; word-break:break-all;}
        .success a{color:#155724; font-weight:bold;}
        .info{background:#e8f5e8; border-radius:12px; padding:15px; margin-bottom:20px; display:flex; gap:12px;}
        .info i{color:#27ae60; font-size:1.2rem;}
        .form-group{margin-bottom:20px;}
        label{display:block; margin-bottom:8px; color:#1e4f32; font-weight:500;}
        label i{color:#27ae60; margin-right:8px;}
        input{width:100%; padding:14px 16px; border:2px solid #e0f0e0; border-radius:12px; font-size:1rem;}
        input:focus{outline:none; border-color:#27ae60; box-shadow:0 0 0 4px rgba(39,174,96,0.1);}
        button{width:100%; padding:16px; background:linear-gradient(135deg,#27ae60,#1e8449); color:white; border:none; border-radius:12px; font-size:1.1rem; font-weight:600; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:10px; margin:30px 0 20px;}
        button:hover{transform:translateY(-2px); box-shadow:0 10px 20px rgba(39,174,96,0.3);}
        .footer{text-align:center; margin-top:20px; padding-top:20px; border-top:1px solid #e0f0e0;}
        .back-link{color:#2e5f3d; text-decoration:none; display:inline-flex; align-items:center; gap:8px;}
        .back-link:hover{color:#27ae60;}
        .login-link{margin-top:10px;}
        .login-link a{color:#27ae60; text-decoration:none; font-weight:600;}
        .login-link a:hover{text-decoration:underline;}
    </style>
</head>
<body>
    <!-- Header -->
    <?php include '../includes/header.php'; ?>
    
    <main>
        <div class="container">
            <div class="card">
                <div class="header">
                    <div class="icon"><i class="fas fa-key"></i></div>
                    <h1>Forgot Password?</h1>
                    <p>Enter your email to receive a reset link</p>
                </div>

                <!-- Display error message if any -->
                <?php if ($error): ?>
                    <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
                <?php endif; ?>

                <!-- Display success message if any -->
                <?php if ($success): ?>
                    <div class="success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
                <?php endif; ?>

                <!-- Info note about reset link -->
                <div class="info">
                    <i class="fas fa-info-circle"></i>
                    <p>The reset link will be valid for 24 hours. In production, this would be emailed to you.</p>
                </div>

                <!-- Reset request form -->
                <form method="POST">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="your@email.com" required>
                    </div>
                    <button type="submit"><i class="fas fa-paper-plane"></i> Send Reset Link</button>
                </form>

                <!-- Footer links -->
                <div class="footer">
                    <a href="login.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Login</a>
                    <div class="login-link">Don't have an account? <a href="register.php">Sign up</a></div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>
</body>
</html>