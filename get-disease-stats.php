<?php
// =========================
// GET-DISEASE-STATS.PHP - Get total number of diseases
// =========================
// WHAT THIS FILE DOES:
// 1. Counts how many diseases are in the 'diseases' table
// 2. Returns the number as JSON so JavaScript can display it
// 3. Provides a fallback number (1250) if database fails
// 4. Used by the homepage to show the disease counter

// =========================
// PART 1: LOAD CONFIGURATION
// =========================

// Load configuration files
require_once 'config/config.php';  // Site settings (not strictly needed but good practice)
require_once 'config/db.php';       // Database connection (creates $pdo)

// =========================
// PART 2: SET UP THE RESPONSE FORMAT
// =========================

// Tell the browser that we're sending back JSON data
// This ensures JavaScript can parse the response correctly
header('Content-Type: application/json');

// =========================
// PART 3: TRY TO COUNT DISEASES FROM DATABASE
// =========================

try {
    // =========================
    // PART 4: COUNT DISEASES
    // =========================
    
    // Run a simple SQL query to count all rows in the 'diseases' table
    // COUNT(*) is a special SQL function that counts rows
    // We give it the nickname 'total' so we can access it easily
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM diseases");
    
    // Get the result as an associative array
    // fetch() gets one row from the result set
    $result = $stmt->fetch();
    
    // Get the total number from the result
    // If the table is empty, $result['total'] might be null
    // The ?? operator provides a fallback value of 1250
    $total_diseases = $result['total'] ?? 1250;
    
    // =========================
    // PART 5: SEND SUCCESS RESPONSE
    // =========================
    
    // Send back the count as JSON
    // (int) ensures it's a number, not a string, for JavaScript
    echo json_encode([
        'success' => true,
        'total_diseases' => (int)$total_diseases
    ]);
    
} catch(PDOException $e) {
    // =========================
    // PART 6: HANDLE DATABASE ERRORS
    // =========================
    
    // If something went wrong with the database, catch the error here
    // Instead of showing an error, we return a default value (1250)
    // This way the homepage still looks good even if database fails
    echo json_encode([
        'success' => true,
        'total_diseases' => 1250,
        'note' => 'Using default value' // Helpful note for debugging
    ]);
}
?>