<?php
// =========================
// LOGIN.PHP - User Login Page
// =========================
// WHAT THIS FILE DOES:
// 1. Displays login form for regular users
// 2. Checks if user is already logged in (redirects to home)
// 3. Shows error messages from failed login attempts
// 4. Shows success messages from registration
// 5. Links to registration and password reset pages

// =========================
// PART 1: SESSION AND REDIRECT CHECK
// =========================

// Start session to access user login state and messages
session_start();

// Load main configuration (for BASE_URL if needed)
require_once '../config/config.php';

// If user is already logged in, redirect to homepage
if(isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Load database connection
require_once '../config/db.php';

// Initialize variables
$error = '';
$email = '';

// =========================
// PART 2: CHECK FOR MESSAGES FROM OTHER PAGES
// =========================

// Check if there's an error from login process
if(isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']); // Clear after displaying
}

// Check if there's a success message from registration
if(isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']); // Clear after displaying
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AgroScan</title>
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="../css/header.css">
    <link rel="stylesheet" href="../css/login.css">
    
    <!-- =========================
    PART 3: ADDITIONAL CSS STYLES
    ========================= -->
    <style>
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        
        /* Additional spacing for main content */
        main {
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include '../includes/header.php'; ?>

    <!-- =========================
    PART 4: MAIN CONTENT
    ========================= -->
    <main>
        <div class="auth-container">
            <!-- Login Form Card -->
            <div class="auth-card">
                <div class="auth-header">
                    <i class="fas fa-leaf auth-icon"></i>
                    <h1 class="auth-title">Welcome Back</h1>
                    <p class="auth-subtitle">Sign in to continue your plant health journey</p>
                </div>

                <!-- Display error message if any -->
                <?php if(!empty($error)): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Display success message if any -->
                <?php if(isset($success)): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <!-- Login Form -->
                <form class="auth-form" method="POST" action="login_process.php">
                    <!-- Email Field -->
                    <div class="form-group">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope"></i> 
                            Email Address
                        </label>
                        <input type="email" id="email" name="email" class="form-input" 
                               placeholder="gardener@example.com" 
                               value="<?php echo isset($_SESSION['login_email']) ? $_SESSION['login_email'] : ''; ?>"
                               required>
                    </div>
                    
                    <!-- Password Field with Toggle Visibility -->
                    <div class="form-group">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock"></i> 
                            Password
                        </label>
                        <input type="password" id="password" name="password" class="form-input" 
                               placeholder="••••••••" required>
                        <button type="button" class="password-toggle" id="passwordToggle">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>

                    <!-- Remember Me and Forgot Password Links -->
                    <div class="form-options">
                        <label class="checkbox-container">
                            <input type="checkbox" name="remember" class="checkbox-input">
                            <span class="checkbox-label">Remember me</span>
                        </label>
                        <a href="forgot.php" class="forgot-link">Forgot Password?</a>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="auth-button">
                        <i class="fas fa-sign-in-alt"></i>
                        Sign In
                    </button>
                </form>

                <!-- Register Link -->
                <div class="auth-footer">
                    <p class="footer-text">
                        Don't have an account? <a href="register.php" class="auth-link">Sign up</a>
                    </p>
                </div>
            </div>

            <!-- Benefits Section (Right Column) -->
            <div class="auth-benefits">
                <h2 class="benefits-title">Why Join AgroScan?</h2>
                <ul class="benefits-list">
                    <li class="benefit-item">
                        <i class="fas fa-check-circle benefit-icon"></i>
                        <span>Save unlimited plant scans</span>
                    </li>
                    <li class="benefit-item">
                        <i class="fas fa-check-circle benefit-icon"></i>
                        <span>Track plant health history</span>
                    </li>
                    <li class="benefit-item">
                        <i class="fas fa-check-circle benefit-icon"></i>
                        <span>Get personalized care tips</span>
                    </li>
                    <li class="benefit-item">
                        <i class="fas fa-check-circle benefit-icon"></i>
                        <span>Connect with gardening experts</span>
                    </li>
                    <li class="benefit-item">
                        <i class="fas fa-check-circle benefit-icon"></i>
                        <span>Access premium disease database</span>
                    </li>
                </ul>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <!-- =========================
    PART 5: JAVASCRIPT FOR PASSWORD TOGGLE
    ========================= -->
    <script>
        // Toggle password visibility (show/hide)
        document.getElementById('passwordToggle').addEventListener('click', function() {
            const password = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if(password.type === 'password') {
                password.type = 'text';      // Show password
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                password.type = 'password';  // Hide password
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    </script>
</body>
</html>
<?php
// Clear stored email after using it
unset($_SESSION['login_email']);
?>