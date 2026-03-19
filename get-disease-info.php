<?php
// =========================
// GET-DISEASE-INFO.PHP - Get detailed information about a disease
// =========================
// WHAT THIS FILE DOES:
// 1. Looks up a disease by its class name or ID from the URL
// 2. Returns all disease information (symptoms, treatment, etc.) as JSON
// 3. Used by scan.js to show detailed results after a scan
// 4. Queries the ai_diseases table which stores all disease data

// =========================
// PART 1: LOAD DATABASE CONNECTION
// =========================

// Load only the database connection (config.php not needed here)
// db.php creates the $pdo object for database queries
require_once 'config/db.php';

// =========================
// PART 2: SET UP THE RESPONSE FORMAT
// =========================

// Tell the browser we're sending JSON data
// This is essential for JavaScript to parse the response correctly
header('Content-Type: application/json');

// =========================
// PART 3: GET THE DISEASE CLASS NAME FROM URL
// =========================

// Get the 'class' parameter from the URL
// Example: get-disease-info.php?class=early%20blight
// $_GET contains parameters from the URL query string
// The ?? operator provides a default empty string if not set
$class = $_GET['class'] ?? '';

// If no class name was provided, send an error
if (empty($class)) {
    echo json_encode(['success' => false, 'error' => 'No class specified']);
    exit(); // Stop the script here
}

// =========================
// PART 4: TRY TO FIND THE DISEASE IN DATABASE
// =========================

try {
    // =========================
    // PART 5: SEARCH FOR THE DISEASE
    // =========================
    
    // Prepare a SQL statement to search for the disease
    // We search in two places:
    // - class_name: the exact class name from the model (e.g., "early blight")
    // - disease_id: the short ID (e.g., "early-blight")
    // The ? are placeholders for safety (prevents SQL injection)
    $stmt = $pdo->prepare("SELECT * FROM ai_diseases WHERE class_name = ? OR disease_id = ?");
    
    // Execute the search with the class name (used for both placeholders)
    $stmt->execute([$class, $class]);
    
    // Get the result as an associative array
    // PDO::FETCH_ASSOC means we get column names as keys (e.g., $disease['name'])
    $disease = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // =========================
    // PART 6: SEND BACK THE RESULTS
    // =========================
    
    if ($disease) {
        // Found the disease! Send back all its information
        // $disease contains: name, description, symptoms, treatment, etc.
        echo json_encode(['success' => true, 'data' => $disease]);
    } else {
        // Disease not found in database
        echo json_encode(['success' => false, 'message' => 'Disease not found']);
    }
    
} catch(PDOException $e) {
    // =========================
    // PART 7: HANDLE DATABASE ERRORS
    // =========================
    
    // If something went wrong with the database, send error
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>