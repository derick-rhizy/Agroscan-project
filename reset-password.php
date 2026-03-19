<?php
// =========================
// RESET-PASSWORD.PHP - Reset forgotten password
// =========================
// WHAT THIS FILE DOES:
// 1. Verifies the reset token from email link is valid
// 2. Displays form to enter new password
// 3. Updates password in database when submitted
// 4. Redirects to login page on success

// =========================
// PART 1: START SESSION AND LOAD CONFIGURATION
// =========================

// Start or resume a session to store success messages
session_start();

// Load configuration files
require_once '../config/config.php';  // Site settings (paths, URLs, etc.)
require_once '../config/db.php';       // Database connection (creates $pdo object)

// =========================
// PART 2: INITIALIZE VARIABLES
// =========================

$error = '';      // Error message to display (if any)
$success = '';    // Success message (not used directly, uses session instead)
$token = $_GET['token'] ?? '';  // Get token from URL (e.g., reset-password.php?token=abc123)
$email = '';      // Email of user requesting reset

// =========================
// PART 3: VERIFY RESET TOKEN
// =========================

// Check if token was provided in the URL
if (!empty($token)) {
    try {
        // Look up token in database
        // Conditions:
        // 1. reset_token must match the token from URL
        // 2. reset_expiry must be greater than current time (token not expired)
        $stmt = $pdo->prepare("SELECT id, email FROM users WHERE reset_token = ? AND reset_expiry > NOW()");
        $stmt->execute([$token]);
        $user = $stmt->fetch();  // Get user data if token is valid
        
        if ($user) {
            // Token is valid - store email to display to user
            $email = $user['email'];
        } else {
            // Token is invalid or expired
            $error = "Invalid or expired reset token.";
        }
    } catch(PDOException $e) {
        // Database error occurred
        $error = "Database error.";
    }
} else {
    // No token provided in URL
    $error = "Missing reset token.";
}

// =========================
// PART 4: PROCESS FORM SUBMISSION
// =========================

// Check if form was submitted (POST request) AND we have a valid token
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($token)) {
    // Get password values from form
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    // =========================
    // PART 5: VALIDATE PASSWORD
    // =========================
    
    if (empty($password)) {
        $error = "Password is required";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match";
    } else {
        // =========================
        // PART 6: UPDATE PASSWORD IN DATABASE
        // =========================
        try {
            // Verify token again (in case it expired while user was typing)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expiry > NOW()");
            $stmt->execute([$token]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Hash the new password for security
                // NEVER store passwords in plain text!
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                
                // Update user's password and clear reset token fields
                // Setting token to NULL prevents reuse of the same link
                $update = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expiry = NULL WHERE id = ?");
                $update->execute([$hashed, $user['id']]);
                
                // Store success message in session and redirect to login
                $_SESSION['success'] = "Password reset successful! Please login.";
                header("Location: login.php");
                exit();  // Stop script execution after redirect
            } else {
                $error = "Invalid or expired reset token.";
            }
        } catch(PDOException $e) {
            $error = "Database error.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - AgroScan</title>
    
    <!-- =========================
    PART 7: CSS FILES AND FONTS
    ========================= -->
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- Custom CSS files -->
    <link rel="stylesheet" href="../css/header.css">  <!-- Navigation styles -->
    <link rel="stylesheet" href="../css/footer.css">  <!-- Footer styles -->
    
    <!-- =========================
    PART 8: PAGE-SPECIFIC CSS STYLES
    ========================= -->
    <style>
        /* Reset default browser styles */
        *{margin:0; padding:0; box-sizing:border-box;}
        
        /* Body styles with gradient background */
        body{font-family:'Segoe UI',sans-serif; background:linear-gradient(135deg,#f5f9f4,#e8f5e8); min-height:100vh;}
        
        /* Main container - centers the card on page */
        .container{max-width:500px; margin:60px auto; padding:0 20px;}
        
        /* White card with shadow */
        .card{background:white; border-radius:30px; padding:40px; box-shadow:0 20px 40px rgba(0,40,0,0.1); border:1px solid #daecd9;}
        
        /* Header section with icon */
        .header{text-align:center; margin-bottom:30px;}
        .icon{font-size:4rem; color:#27ae60; background:#e8f5e8; width:100px; height:100px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 20px;}
        h1{color:#1a4d2e; margin-bottom:10px;}
        p{color:#2e5f3d;}
        
        /* Error message styling */
        .error{background:#f8d7da; color:#721c24; padding:15px; border-radius:10px; margin-bottom:20px; display:flex; align-items:center; gap:10px;}
        
        /* Success message styling */
        .success{background:#d4edda; color:#155724; padding:15px; border-radius:10px; margin-bottom:20px;}
        
        /* Info box styling */
        .info{background:#e8f5e8; border-radius:12px; padding:15px; margin-bottom:20px; display:flex; gap:12px;}
        .info i{color:#27ae60; font-size:1.2rem;}
        
        /* Email display box */
        .email-box{background:#f0f9f0; padding:10px; border-radius:8px; margin-bottom:20px; text-align:center; color:#1e4f32; font-weight:500;}
        .email-box i{color:#27ae60; margin-right:8px;}
        
        /* Form field styles */
        .form-group{margin-bottom:20px;}
        label{display:block; margin-bottom:8px; color:#1e4f32; font-weight:500;}
        label i{color:#27ae60; margin-right:8px;}
        input{width:100%; padding:14px 16px; border:2px solid #e0f0e0; border-radius:12px; font-size:1rem;}
        input:focus{outline:none; border-color:#27ae60; box-shadow:0 0 0 4px rgba(39,174,96,0.1);}  /* Focus effect */
        .hint{font-size:0.85rem; color:#7a9a83; margin-top:5px;}
        
        /* Submit button styles */
        button{width:100%; padding:16px; background:linear-gradient(135deg,#27ae60,#1e8449); color:white; border:none; border-radius:12px; font-size:1.1rem; font-weight:600; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:10px; margin:30px 0 20px;}
        button:hover{transform:translateY(-2px); box-shadow:0 10px 20px rgba(39,174,96,0.3);}  /* Hover effect */
        
        /* Footer with link back to login */
        .footer{text-align:center; margin-top:20px; padding-top:20px; border-top:1px solid #e0f0e0;}
        .login-link{color:#27ae60; text-decoration:none; font-weight:600; display:inline-flex; align-items:center; gap:8px;}
        .login-link:hover{text-decoration:underline;}
    </style>
</head>
<body>
    <!-- =========================
    PART 9: SITE HEADER
    ========================= -->
    <?php include '../includes/header.php'; ?>
    
    <main>
        <div class="container">
            <div class="card">
                <!-- =========================
                PART 10: PAGE HEADER
                ========================= -->
                <div class="header">
                    <div class="icon"><i class="fas fa-lock"></i></div>  <!-- Lock icon -->
                    <h1>Reset Password</h1>
                    <p>Create a new password for your account</p>
                </div>

                <!-- =========================
                PART 11: ERROR MESSAGE DISPLAY
                ========================= -->
                <?php if ($error): ?>
                    <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
                <?php endif; ?>

                <!-- =========================
                PART 12: PASSWORD RESET FORM
                ========================= -->
                <?php if ($email && !$error): ?>
                    <!-- Show email being reset (for confirmation) -->
                    <div class="email-box">
                        <i class="fas fa-envelope"></i> Resetting password for: <strong><?php echo htmlspecialchars($email); ?></strong>
                    </div>

                    <!-- Helpful info box -->
                    <div class="info">
                        <i class="fas fa-info-circle"></i>
                        <p>Choose a strong password with at least 6 characters.</p>
                    </div>

                    <!-- Reset password form -->
                    <form method="POST">
                        <!-- Keep token in hidden field so it's sent with form -->
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                        
                        <!-- New password field -->
                        <div class="form-group">
                            <label><i class="fas fa-key"></i> New Password</label>
                            <input type="password" name="password" placeholder="Enter new password" required minlength="6">
                            <div class="hint"><i class="fas fa-info-circle"></i> Minimum 6 characters</div>
                        </div>

                        <!-- Confirm password field -->
                        <div class="form-group">
                            <label><i class="fas fa-check-circle"></i> Confirm Password</label>
                            <input type="password" name="confirm_password" placeholder="Re-enter new password" required minlength="6">
                        </div>

                        <!-- Submit button -->
                        <button type="submit"><i class="fas fa-sync-alt"></i> Reset Password</button>
                    </form>
                <?php endif; ?>

                <!-- =========================
                PART 13: BACK TO LOGIN LINK
                ========================= -->
                <div class="footer">
                    <a href="login.php" class="login-link"><i class="fas fa-arrow-left"></i> Back to Login</a>
                </div>
            </div>
        </div>
    </main>

    <!-- =========================
    PART 14: SITE FOOTER
    ========================= -->
    <?php include '../includes/footer.php'; ?>
</body>
</html>