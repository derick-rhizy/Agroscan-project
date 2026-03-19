<?php
// =========================
// LOGIN_PROCESS.PHP - Process Login Form Submission
// =========================
// WHAT THIS FILE DOES:
// 1. Receives login form data from login.php
// 2. Validates the credentials against database
// 3. Starts user session on success
// 4. Updates last login timestamp
// 5. Sets remember me cookie if requested
// 6. Redirects to home page or back to login with error

// =========================
// PART 1: START SESSION
// =========================
session_start();

// =========================
// PART 2: LOAD CONFIGURATION
// =========================
require_once '../config/config.php';  // Site settings
require_once '../config/db.php';       // Database connection

// =========================
// PART 3: CHECK FORM SUBMISSION METHOD
// =========================
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    // If not POST, redirect back to login
    header("Location: login.php");
    exit();
}

// =========================
// PART 4: GET AND CLEAN FORM DATA
// =========================
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']) ? true : false;

// =========================
// PART 5: VALIDATE INPUT
// =========================
if (empty($email) || empty($password)) {
    $_SESSION['login_error'] = "Email and password are required";
    header("Location: login.php");
    exit();
}

// =========================
// PART 6: ATTEMPT LOGIN
// =========================
try {
    // Get user from database by email
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Verify user exists and password matches
    if ($user && password_verify($password, $user['password'])) {
        // =========================
        // LOGIN SUCCESSFUL
        // =========================
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['user_email'] = $user['email'];
        
        // Update last login timestamp
        $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $updateStmt->execute([$user['id']]);
        
        // =========================
        // Handle "Remember Me" cookie
        // =========================
        if ($remember) {
            // Generate secure random token
            $token = bin2hex(random_bytes(32));
            
            // Set cookie for 30 days
            setcookie('remember_token', $token, time() + (86400 * 30), '/');
            
            // Store token in database (for persistent login)
            // Note: remember_token column needs to be added to users table
            $tokenStmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
            $tokenStmt->execute([$token, $user['id']]);
        }
        
        // Redirect to home page
        header("Location: ../index.php");
        exit();
    } else {
        // =========================
        // LOGIN FAILED
        // =========================
        $_SESSION['login_error'] = "Invalid email or password";
        $_SESSION['login_email'] = $email; // Preserve email for form
        header("Location: login.php");
        exit();
    }
    
} catch(PDOException $e) {
    // Database error occurred
    $_SESSION['login_error'] = "Login failed. Please try again.";
    header("Location: login.php");
    exit();
}
?>