<?php
// =========================
// REGISTER_PROCESS.PHP - Process Registration Form Submission
// =========================
// WHAT THIS FILE DOES:
// 1. Receives registration data from register.php
// 2. Validates all form fields
// 3. Checks if email already exists
// 4. Hashes the password securely
// 5. Creates new user in database
// 6. Redirects to login with success or back with errors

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
    header("Location: register.php");
    exit();
}

// =========================
// PART 4: GET AND CLEAN FORM DATA
// =========================
$first_name = trim($_POST['first_name'] ?? '');
$last_name = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$terms = isset($_POST['terms']) ? true : false;

// =========================
// PART 5: VALIDATION
// =========================
$errors = [];

// Check each required field
if (empty($first_name)) $errors[] = "First name is required";
if (empty($last_name)) $errors[] = "Last name is required";
if (empty($email)) $errors[] = "Email is required";
if (empty($password)) $errors[] = "Password is required";

// Password validation
if ($password != $confirm_password) $errors[] = "Passwords do not match";
if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters";

// Terms agreement
if (!$terms) $errors[] = "You must agree to the Terms of Service";

// Email format validation
if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Invalid email format";
}

// =========================
// PART 6: HANDLE VALIDATION ERRORS
// =========================
if (!empty($errors)) {
    $_SESSION['register_errors'] = $errors;
    $_SESSION['form_data'] = $_POST; // Preserve form data for repopulation
    header("Location: register.php");
    exit();
}

// =========================
// PART 7: ATTEMPT REGISTRATION
// =========================
try {
    // =========================
    // Check if email already exists
    // =========================
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['register_errors'] = ["Email already registered. Please use a different email or login."];
        $_SESSION['form_data'] = $_POST;
        header("Location: register.php");
        exit();
    }
    
    // =========================
    // Hash password securely
    // =========================
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // =========================
    // Insert new user
    // =========================
    $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, created_at) VALUES (?, ?, ?, ?, NOW())");
    
    if ($stmt->execute([$first_name, $last_name, $email, $hashed_password])) {
        // Registration successful
        $_SESSION['success'] = "Registration successful! Please login.";
        header("Location: login.php");
        exit();
    } else {
        // Database insert failed
        $_SESSION['register_errors'] = ["Something went wrong. Please try again."];
        $_SESSION['form_data'] = $_POST;
        header("Location: register.php");
        exit();
    }
    
} catch(PDOException $e) {
    // Database error occurred
    $_SESSION['register_errors'] = ["Database error: " . $e->getMessage()];
    $_SESSION['form_data'] = $_POST;
    header("Location: register.php");
    exit();
}
?>