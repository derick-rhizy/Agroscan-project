<?php
// =========================
// EDIT-REVIEW.PHP - Edit a user's review
// =========================
// WHAT THIS FILE DOES:
// 1. Checks if user is logged in
// 2. Validates the edited review data (rating, text)
// 3. Verifies the review belongs to that user
// 4. Updates the review in database
// 5. Marks it as edited (is_edited = 1)
// 6. Returns success or error message with updated review

// =========================
// PART 1: START SESSION AND LOAD CONFIGURATION
// =========================

// Start or resume a session to access user login information
session_start();

// Load configuration files
require_once 'config/config.php';  // Site settings
require_once 'config/db.php';       // Database connection

// =========================
// PART 2: SET UP THE RESPONSE FORMAT
// =========================

// Tell the browser we're sending back JSON data
header('Content-Type: application/json');

// =========================
// PART 3: CHECK IF USER IS LOGGED IN
// =========================

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'You must be logged in to edit a review']);
    exit();
}

// =========================
// PART 4: CHECK IF FORM WAS SUBMITTED CORRECTLY
// =========================

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit();
}

// =========================
// PART 5: GET AND CLEAN THE FORM DATA
// =========================

// Get review ID from form, convert to integer for safety
$review_id = (int)($_POST['review_id'] ?? 0);

// Get rating from form, convert to integer
$rating = (int)($_POST['rating'] ?? 0);

// Get review text, remove extra spaces at beginning and end
$review_text = trim($_POST['review_text'] ?? '');

// =========================
// PART 6: VALIDATE THE DATA
// =========================

// Check if review ID is valid (must be positive)
if ($review_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid review ID']);
    exit();
}

// Check if rating is between 1 and 5 stars
if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'error' => 'Rating must be between 1 and 5']);
    exit();
}

// Check if review text is empty
if (empty($review_text)) {
    echo json_encode(['success' => false, 'error' => 'Review text is required']);
    exit();
}

// Check if review is at least 10 characters long
if (strlen($review_text) < 10) {
    echo json_encode(['success' => false, 'error' => 'Review must be at least 10 characters']);
    exit();
}

// =========================
// PART 7: TRY TO UPDATE THE REVIEW
// =========================

try {
    // =========================
    // PART 8: CHECK IF REVIEW EXISTS AND BELONGS TO USER
    // =========================
    
    // First, check if the review exists and who owns it
    $checkStmt = $pdo->prepare("SELECT user_id FROM reviews WHERE id = ?");
    $checkStmt->execute([$review_id]);
    $review = $checkStmt->fetch();
    
    if (!$review) {
        echo json_encode(['success' => false, 'error' => 'Review not found']);
        exit();
    }
    
    // Check if the logged-in user owns this review
    if ($review['user_id'] != $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'error' => 'You can only edit your own reviews']);
        exit();
    }
    
    // =========================
    // PART 9: UPDATE THE REVIEW
    // =========================
    
    // Update the review with new rating and text
    // Set is_edited = 1 to show it's been modified
    // updated_at = NOW() to record when it was edited
    $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, review_text = ?, is_edited = 1, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$rating, $review_text, $review_id]);
    
    // =========================
    // PART 10: GET THE UPDATED REVIEW
    // =========================
    
    // Fetch the updated review to send back to JavaScript
    $fetchStmt = $pdo->prepare("SELECT * FROM reviews WHERE id = ?");
    $fetchStmt->execute([$review_id]);
    $updatedReview = $fetchStmt->fetch();
    
    // =========================
    // PART 11: SEND SUCCESS RESPONSE
    // =========================
    
    echo json_encode([
        'success' => true,
        'message' => 'Review updated successfully!',
        'review' => $updatedReview  // Send back updated data for display
    ]);
    
} catch(PDOException $e) {
    // =========================
    // PART 12: HANDLE DATABASE ERRORS
    // =========================
    
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>