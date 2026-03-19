<?php
// =========================
// SUBMIT-REVIEW.PHP - Save user reviews to database
// =========================
// WHAT THIS FILE DOES:
// 1. Receives review data from the JavaScript form
// 2. Validates the data (checks for errors)
// 3. Saves the review to the database
// 4. Returns a success or error message back to JavaScript

// =========================
// PART 1: START THE SESSION AND LOAD CONFIGURATION
// =========================

// Start or resume a session to access user login information
// This lets us know if the user is logged in and who they are
session_start();

// Load configuration files
require_once 'config/config.php';  // Site settings (URL, paths, etc.)
require_once 'config/db.php';       // Database connection

// =========================
// PART 2: SET UP THE RESPONSE FORMAT
// =========================

// Tell the browser that we're sending back JSON data
// JSON is a format that JavaScript can easily understand
header('Content-Type: application/json');

// =========================
// PART 3: CHECK IF FORM WAS SUBMITTED CORRECTLY
// =========================

// Check if the request method is POST (form submission)
// $_SERVER["REQUEST_METHOD"] tells us how the page was accessed
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    // If someone tries to access this page directly (not through the form)
    // Send back an error message and stop running
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit(); // Stop the script here
}

// =========================
// PART 4: GET AND CLEAN THE FORM DATA
// =========================

// Get the rating from the form, convert to integer, default to 0 if not set
// $_POST contains all data sent from the form
$rating = (int)($_POST['rating'] ?? 0);

// Get the review text, remove extra spaces at beginning/end
$review_text = trim($_POST['review_text'] ?? '');

// Get the user name, default to 'Anonymous' if not provided
$user_name = trim($_POST['user_name'] ?? 'Anonymous');

// =========================
// PART 5: VALIDATE THE DATA
// =========================
// Check for errors before saving to database

// Check if rating is between 1 and 5 stars
if ($rating < 1 || $rating > 5) {
    // Send error message back to JavaScript
    echo json_encode(['success' => false, 'error' => 'Rating must be between 1 and 5']);
    exit(); // Stop the script
}

// Check if review text is empty
if (empty($review_text)) {
    echo json_encode(['success' => false, 'error' => 'Review text is required']);
    exit();
}

// Check if review is at least 10 characters long
// This ensures users write meaningful reviews, not just "good"
if (strlen($review_text) < 10) {
    echo json_encode(['success' => false, 'error' => 'Review must be at least 10 characters']);
    exit();
}

// =========================
// PART 6: TRY TO SAVE TO DATABASE
// =========================

try {
    // Get the user ID from session if user is logged in
    // If not logged in, $user_id will be null
    $user_id = $_SESSION['user_id'] ?? null;
    
    // If user is logged in, use their name from the session
    // This ensures consistency (they can't fake a different name)
    if ($user_id && isset($_SESSION['user_name'])) {
        $user_name = $_SESSION['user_name'];
    }
    
    // =========================
    // PART 7: PREPARE AND EXECUTE SQL INSERT
    // =========================
    
    // Prepare an SQL statement to insert the review
    // The ? marks are placeholders that will be filled with actual values
    // This prevents SQL injection attacks (hackers can't mess with our database)
    $stmt = $pdo->prepare("INSERT INTO reviews (user_id, user_name, rating, review_text, created_at) VALUES (?, ?, ?, ?, NOW())");
    
    // Execute the statement with the actual values
    // The order matters: they match the ? placeholders above
    $stmt->execute([$user_id, $user_name, $rating, $review_text]);
    
    // =========================
    // PART 8: SEND SUCCESS RESPONSE
    // =========================
    
    // Everything worked! Send success message back to JavaScript
    echo json_encode([
        'success' => true,
        'message' => 'Thank you for your review!'
    ]);
    
} catch(PDOException $e) {
    // =========================
    // PART 9: HANDLE DATABASE ERRORS
    // =========================
    
    // If something went wrong with the database, catch the error here
    // Send error message back to JavaScript
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>