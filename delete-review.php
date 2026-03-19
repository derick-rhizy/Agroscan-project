<?php
// =========================
// DELETE-REVIEW.PHP - Delete a user's review
// =========================
// WHAT THIS FILE DOES:
// 1. Checks if user is logged in
// 2. Verifies the review belongs to that user
// 3. Deletes the review from database
// 4. Returns success or error message as JSON

// =========================
// PART 1: START SESSION AND LOAD CONFIGURATION
// =========================

// Start or resume a session to access user login information
session_start();

// Load configuration files
require_once 'config/config.php';  // Site settings (BASE_URL, etc.)
require_once 'config/db.php';       // Database connection (creates $pdo)

// =========================
// PART 2: SET UP THE RESPONSE FORMAT
// =========================

// Tell the browser we're sending back JSON data
// This is important for JavaScript to understand the response
header('Content-Type: application/json');

// =========================
// PART 3: CHECK IF USER IS LOGGED IN
// =========================

// Check if user is logged in (user_id exists in session)
if (!isset($_SESSION['user_id'])) {
    // User not logged in - send error and stop
    echo json_encode(['success' => false, 'error' => 'You must be logged in to delete a review']);
    exit(); // Stop the script immediately
}

// =========================
// PART 4: CHECK IF FORM WAS SUBMITTED CORRECTLY
// =========================

// This file should only be accessed via POST request (from the delete button)
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit();
}

// =========================
// PART 5: GET AND VALIDATE THE REVIEW ID
// =========================

// Get the review ID from the POST data, convert to integer for safety
// The ?? operator provides a default value of 0 if 'review_id' is not set
$review_id = (int)($_POST['review_id'] ?? 0);

// Check if review ID is valid (must be a positive number)
if ($review_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid review ID']);
    exit();
}

// =========================
// PART 6: TRY TO DELETE THE REVIEW
// =========================

try {
    // =========================
    // PART 7: CHECK IF REVIEW EXISTS AND BELONGS TO USER
    // =========================
    
    // First, check if the review exists and who owns it
    $checkStmt = $pdo->prepare("SELECT user_id FROM reviews WHERE id = ?");
    $checkStmt->execute([$review_id]);
    $review = $checkStmt->fetch(); // Get the review data
    
    // If no review found with that ID
    if (!$review) {
        echo json_encode(['success' => false, 'error' => 'Review not found']);
        exit();
    }
    
    // Check if the logged-in user owns this review
    // $_SESSION['user_id'] is the logged-in user
    // $review['user_id'] is the user who wrote the review
    if ($review['user_id'] != $_SESSION['user_id']) {
        // User trying to delete someone else's review - not allowed
        echo json_encode(['success' => false, 'error' => 'You can only delete your own reviews']);
        exit();
    }
    
    // =========================
    // PART 8: DELETE THE REVIEW
    // =========================
    
    // Now we know the user owns it, so we can delete it
    $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt->execute([$review_id]);
    
    // =========================
    // PART 9: SEND SUCCESS RESPONSE
    // =========================
    
    // Everything worked! Send success message back to JavaScript
    echo json_encode([
        'success' => true,
        'message' => 'Review deleted successfully!'
    ]);
    
} catch(PDOException $e) {
    // =========================
    // PART 10: HANDLE DATABASE ERRORS
    // =========================
    
    // If something went wrong with the database, catch the error here
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>