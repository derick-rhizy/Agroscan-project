<?php
// =========================
// REGISTER.PHP - User Registration Page
// =========================
// WHAT THIS FILE DOES:
// 1. Displays the registration form for new users
// 2. Shows any errors from previous registration attempts
// 3. Repopulates form fields with previously entered data
// 4. Provides client-side password strength validation
// 5. Redirects logged-in users to the homepage

// =========================
// PART 1: START SESSION AND CHECK LOGIN STATUS
// =========================

// Start or resume a session to access user information and store errors
session_start();

// Load main configuration file (contains constants like paths, site settings)
require_once '../config/config.php';

// If user is already logged in, redirect them to homepage
// No need to show registration form to logged-in users
if(isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); // Send them to homepage
    exit(); // Stop script execution after redirect
}

// =========================
// PART 2: LOAD DATABASE CONNECTION
// =========================

// Include database connection file which creates the $pdo object
// $pdo is used to interact with the MySQL database
require_once '../config/db.php';

// =========================
// PART 3: INITIALIZE ERROR AND FORM DATA ARRAYS
// =========================

$errors = [];      // Array to store error messages
$form_data = [];   // Array to store previously entered form data

// =========================
// PART 4: RETRIEVE ANY SESSION ERRORS FROM PREVIOUS ATTEMPT
// =========================

// Check if there are errors stored in session from registration process
// This happens when register_process.php finds validation errors
if(isset($_SESSION['register_errors'])) {
    $errors = $_SESSION['register_errors'];      // Get the errors
    unset($_SESSION['register_errors']);          // Clear them from session (one-time use)
}

// =========================
// PART 5: RETRIEVE FORM DATA FOR REPOPULATING FIELDS
// =========================

// Check if there's form data stored to repopulate fields
// This saves users from retyping everything when there are errors
if(isset($_SESSION['form_data'])) {
    $form_data = $_SESSION['form_data'];          // Get the form data
    unset($_SESSION['form_data']);                 // Clear it from session (one-time use)
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - AgroScan</title>
    
    <!-- =========================
    PART 6: EXTERNAL CSS AND FONTS
    ========================= -->
    <!-- Font Awesome for icons (user icon, lock icon, envelope, etc.) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- Custom CSS files for consistent styling across the site -->
    <link rel="stylesheet" href="../css/header.css">   <!-- Navigation menu styles -->
    <link rel="stylesheet" href="../css/register.css">  <!-- Registration page specific styles -->
    
    <!-- =========================
    PART 7: PAGE-SPECIFIC CSS STYLES
    ========================= -->
    <style>
        /* Error message container styling */
        .error-message {
            background: #f8d7da;      /* Light red background */
            color: #721c24;            /* Dark red text */
            padding: 12px;              /* Space inside the box */
            border-radius: 8px;         /* Rounded corners */
            margin-bottom: 20px;        /* Space below the box */
            border: 1px solid #f5c6cb;  /* Light red border */
        }
        
        /* Bullet point list for multiple errors */
        .error-list {
            margin: 5px 0 5px 20px;    /* Indent the list */
        }
        
        /* Password strength indicator text */
        .password-strength {
            margin-top: 5px;            /* Space above the indicator */
            font-size: 0.85rem;         /* Slightly smaller text */
        }
        
        /* Color coding for password strength levels */
        .strength-weak { color: #dc3545; }    /* Red for weak passwords */
        .strength-medium { color: #ffc107; }   /* Yellow for medium passwords */
        .strength-strong { color: #28a745; }   /* Green for strong passwords */
        
        /* Additional spacing for main content area */
        main {
            margin-top: 20px;           /* Space below header */
        }
    </style>
</head>
<body>
    <!-- =========================
    PART 8: SITE HEADER (navigation menu)
    ========================= -->
    <!-- Include the same header used throughout the site for consistency -->
    <?php include '../includes/header.php'; ?>

    <!-- =========================
    PART 9: MAIN CONTENT AREA
    ========================= -->
    <main>
        <div class="register-container">
            <div class="register-card">
                <!-- =========================
                PART 10: REGISTRATION HEADER
                ========================= -->
                <div class="register-header">
                    <i class="fas fa-seedling register-icon"></i>  <!-- Plant icon -->
                    <h1 class="register-title">Create Account</h1>
                    <p class="register-subtitle">Join thousands of gardeners protecting their plants</p>
                </div>

                <!-- =========================
                PART 11: ERROR DISPLAY SECTION
                ========================= -->
                <!-- Show error messages if there were problems with previous submission -->
                <?php if(!empty($errors)): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>  <!-- Warning icon -->
                        <strong>Please fix the following errors:</strong>
                        <ul class="error-list">
                            <?php foreach($errors as $error): ?>
                                <li><?php echo $error; ?></li>  <!-- Display each error -->
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- =========================
                PART 12: REGISTRATION FORM
                ========================= -->
                <form class="register-form" method="POST" action="register_process.php" id="registerForm">
                    
                    <!-- First Row: First Name and Last Name (side by side) -->
                    <div class="form-row">
                        <!-- First Name Field -->
                        <div class="form-group">
                            <label for="first_name" class="form-label">
                                <i class="fas fa-user"></i> First Name
                            </label>
                            <input type="text" id="first_name" name="first_name" class="form-input" 
                                   placeholder="Emma" 
                                   value="<?php echo isset($form_data['first_name']) ? htmlspecialchars($form_data['first_name']) : ''; ?>" 
                                   required>  <!-- required attribute prevents empty submission -->
                        </div>
                        
                        <!-- Last Name Field -->
                        <div class="form-group">
                            <label for="last_name" class="form-label">
                                <i class="fas fa-user"></i> Last Name
                            </label>
                            <input type="text" id="last_name" name="last_name" class="form-input" 
                                   placeholder="Lazaro" 
                                   value="<?php echo isset($form_data['last_name']) ? htmlspecialchars($form_data['last_name']) : ''; ?>" 
                                   required>
                        </div>
                    </div>

                    <!-- Email Field (full width) -->
                    <div class="form-group">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope"></i> Email Address
                        </label>
                        <input type="email" id="email" name="email" class="form-input" 
                               placeholder="emma@example.com" 
                               value="<?php echo isset($form_data['email']) ? htmlspecialchars($form_data['email']) : ''; ?>" 
                               required>
                    </div>

                    <!-- Password Field -->
                    <div class="form-group">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock"></i> Password
                        </label>
                        <input type="password" id="password" name="password" class="form-input" 
                               placeholder="Create a strong password" required>
                        <!-- Password strength indicator (updated by JavaScript) -->
                        <div class="password-strength" id="passwordStrength">
                            Use 6+ characters with letters and numbers
                        </div>
                    </div>
                    
                    <!-- Confirm Password Field -->
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">
                            <i class="fas fa-lock"></i> Confirm Password
                        </label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input" 
                               placeholder="Re-enter password" required>
                        <!-- Password match indicator (updated by JavaScript) -->
                        <div id="passwordMatch" style="font-size: 0.85rem; margin-top: 5px;"></div>
                    </div>

                    <!-- Terms and Conditions Checkbox -->
                    <div class="terms-group">
                        <label class="checkbox-container">
                            <input type="checkbox" name="terms" class="checkbox-input" required>
                            <span class="checkbox-label">I agree to the <a href="#" class="terms-link">Terms of Service</a> and <a href="#" class="terms-link">Privacy Policy</a></span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="register-button" id="submitBtn">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </form>

                <!-- =========================
                PART 13: LOGIN LINK FOR EXISTING USERS
                ========================= -->
                <div class="register-footer">
                    <p class="footer-text">Already have an account? <a href="login.php" class="register-link">Sign in</a></p>
                </div>
            </div>

            <!-- =========================
            PART 14: BENEFITS SECTION (right column)
            ========================= -->
            <div class="register-benefits">
                <div class="benefits-content">
                    <h2 class="benefits-title">Free Account Benefits</h2>
                    
                    <!-- Grid of 4 benefit cards -->
                    <div class="benefits-grid">
                        <!-- Benefit 1: Free Scans -->
                        <div class="benefit-card">
                            <i class="fas fa-cloud-upload-alt benefit-card-icon"></i>
                            <h3 class="benefit-card-title">50 Free Scans</h3>
                            <p class="benefit-card-text">Get 50 AI-powered scans every month</p>
                        </div>
                        
                        <!-- Benefit 2: Scan History -->
                        <div class="benefit-card">
                            <i class="fas fa-history benefit-card-icon"></i>
                            <h3 class="benefit-card-title">Scan History</h3>
                            <p class="benefit-card-text">Access your complete plant health history</p>
                        </div>
                        
                        <!-- Benefit 3: Disease Library -->
                        <div class="benefit-card">
                            <i class="fas fa-book-open benefit-card-icon"></i>
                            <h3 class="benefit-card-title">Disease Library</h3>
                            <p class="benefit-card-text">Full access to disease database</p>
                        </div>
                        
                        <!-- Benefit 4: Care Reminders -->
                        <div class="benefit-card">
                            <i class="fas fa-calendar-check benefit-card-icon"></i>
                            <h3 class="benefit-card-title">Care Reminders</h3>
                            <p class="benefit-card-text">Set watering and treatment reminders</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- =========================
    PART 15: JAVASCRIPT FOR FORM VALIDATION
    ========================= -->
    <script>
        // =========================
        // PASSWORD STRENGTH CHECKER
        // =========================
        // This function runs every time the user types in the password field
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;  // Get the current password value
            const strengthDiv = document.getElementById('passwordStrength');  // Get the strength indicator element
            
            // Check password strength based on criteria
            if(password.length < 6) {
                // Too short - always weak
                strengthDiv.className = 'password-strength strength-weak';
                strengthDiv.textContent = '❌ Too short (minimum 6 characters)';
            } else if(password.match(/[a-z]/i) && password.match(/[0-9]/) && password.length >= 8) {
                // Has letters AND numbers AND at least 8 characters = strong
                strengthDiv.className = 'password-strength strength-strong';
                strengthDiv.textContent = '✅ Strong password';
            } else if(password.match(/[a-z]/i) && password.match(/[0-9]/)) {
                // Has letters AND numbers but less than 8 characters = medium
                strengthDiv.className = 'password-strength strength-medium';
                strengthDiv.textContent = '⚠️ Medium strength (add special characters for strong)';
            } else {
                // Has only letters OR only numbers = weak
                strengthDiv.className = 'password-strength strength-weak';
                strengthDiv.textContent = '❌ Weak - mix letters and numbers';
            }
            
            // Check if passwords match after updating strength
            checkPasswordMatch();
        });

        // =========================
        // PASSWORD MATCH CHECKER
        // =========================
        // This function runs when user types in confirm password field
        document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);
        
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;        // Get password
            const confirm = document.getElementById('confirm_password').value; // Get confirm password
            const matchDiv = document.getElementById('passwordMatch');         // Get match indicator element
            
            if(confirm === '') {
                // Confirm field is empty - show nothing
                matchDiv.innerHTML = '';
            } else if(password === confirm) {
                // Passwords match - show success message in green
                matchDiv.innerHTML = '✅ Passwords match';
                matchDiv.style.color = '#28a745';
            } else {
                // Passwords don't match - show error message in red
                matchDiv.innerHTML = '❌ Passwords do not match';
                matchDiv.style.color = '#dc3545';
            }
        }

        // =========================
        // FORM VALIDATION BEFORE SUBMIT
        // =========================
        // This runs when user clicks the submit button
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;           // Get password
            const confirm = document.getElementById('confirm_password').value;   // Get confirm password
            const terms = document.querySelector('input[name="terms"]').checked; // Check if terms checkbox is checked
            
            // Check if passwords match
            if(password !== confirm) {
                e.preventDefault();  // Stop form submission
                alert('Passwords do not match!');  // Show alert to user
                return;
            }
            
            // Check password minimum length
            if(password.length < 6) {
                e.preventDefault();  // Stop form submission
                alert('Password must be at least 6 characters!');  // Show alert
                return;
            }
            
            // Check if terms are accepted
            if(!terms) {
                e.preventDefault();  // Stop form submission
                alert('You must agree to the Terms of Service!');  // Show alert
                return;
            }
            
            // If all checks pass, form submits normally to register_process.php
        });
    </script>
</body>
</html>