<?php
// =========================
// GET-REVIEW.PHP - Fetch approved reviews from database
// =========================
// WHAT THIS FILE DOES:
// 1. Gets approved reviews from the database
// 2. Returns them as JSON so JavaScript can display them
// 3. Allows you to limit how many reviews to get via URL parameter
// 4. Only shows reviews that admins have approved (is_approved = 1)

// =========================
// PART 1: LOAD CONFIGURATION
// =========================

// Load configuration files
require_once 'config/config.php';  // Site settings (BASE_URL, paths, etc.)
require_once 'config/db.php';       // Database connection (creates $pdo)

// =========================
// PART 2: SET UP THE RESPONSE FORMAT
// =========================

// Tell the browser that we're sending back JSON data
// JSON is a format that JavaScript can easily understand
header('Content-Type: application/json');

// =========================
// PART 3: GET THE LIMIT PARAMETER
// =========================

// Check if a 'limit' was sent in the URL (e.g., get-review.php?limit=10)
// $_GET contains parameters from the URL query string
// If no limit provided, default to 6 reviews
// The (int) converts the value to a whole number for safety
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 6;

// Example URLs:
// get-review.php          → limit = 6 (default)
// get-review.php?limit=3  → limit = 3 (get only 3 reviews)
// get-review.php?limit=10 → limit = 10 (get 10 reviews)

// =========================
// PART 4: TRY TO FETCH REVIEWS FROM DATABASE
// =========================

try {
    // =========================
    // PART 5: PREPARE THE SQL QUERY
    // =========================
    
    // Prepare an SQL statement to get approved reviews
    // The ? is a placeholder that will be filled with the limit value
    // This prevents SQL injection attacks
    $stmt = $pdo->prepare("SELECT * FROM reviews WHERE is_approved = 1 ORDER BY created_at DESC LIMIT ?");
    
    // Execute the statement with the limit value
    // Only get reviews that are approved by admin (is_approved = 1)
    // Order by newest first (created_at DESC)
    // Limit the number of results to whatever was requested
    $stmt->execute([$limit]);
    
    // =========================
    // PART 6: FETCH ALL THE REVIEWS
    // =========================
    
    // fetchAll() gets all matching rows as an array
    // Each review becomes an associative array with properties like:
    // - id
    // - user_name
    // - rating
    // - review_text
    // - created_at
    // - is_approved, is_edited, etc.
    $reviews = $stmt->fetchAll();
    
    // =========================
    // PART 7: SEND SUCCESS RESPONSE
    // =========================
    
    // Send back a success message with all the reviews
    // This will look like:
    // {
    //   "success": true,
    //   "reviews": [
    //     { "id": 1, "user_name": "John", "rating": 5, ... },
    //     { "id": 2, "user_name": "Jane", "rating": 4, ... }
    //   ]
    // }
    echo json_encode([
        'success' => true,
        'reviews' => $reviews
    ]);
    
} catch(PDOException $e) {
    // =========================
    // PART 8: HANDLE DATABASE ERRORS
    // =========================
    
    // If something went wrong with the database, catch the error here
    // Send error message back to JavaScript
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>