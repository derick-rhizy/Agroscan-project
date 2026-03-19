<?php
// =========================
// SAVE-SCAN.PHP - Save scan results to database
// =========================
// WHAT THIS FILE DOES:
// 1. Receives scan data from JavaScript (image, disease name, confidence)
// 2. Saves the image to the server
// 3. Saves the scan details to the database
// 4. Returns the new scan ID to JavaScript
// 5. Logs everything for debugging

// =========================
// PART 1: PHP SETUP
// =========================

// Start a session to access user login information
session_start();

// Load configuration files
require_once '../config/config.php';  // Site settings (BASE_URL)
require_once '../config/db.php';       // Database connection

// Tell the browser we're sending back JSON
header('Content-Type: application/json');

// =========================
// PART 2: DEBUG LOGGING
// =========================
// These will appear in your server's error log
// Great for troubleshooting!
error_log("===== SAVE-SCAN.PHP STARTED =====");

// =========================
// PART 3: CHECK IF USER IS LOGGED IN
// =========================
if (!isset($_SESSION['user_id'])) {
    error_log("ERROR: User not logged in");
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit(); // Stop the script
}

$user_id = $_SESSION['user_id'];
error_log("User ID: " . $user_id);

// =========================
// PART 4: GET FORM DATA
// =========================
// $_POST contains data sent from JavaScript
// The ?? operator provides a default value if the field is missing

$leaf_condition = $_POST['leaf_condition'] ?? 'Unknown';  // "Affected" or "Unaffected"
$disease_name = $_POST['disease_name'] ?? 'Unknown Disease';  // e.g., "Early Blight"
$confidence = $_POST['confidence'] ?? 85.0;  // Confidence percentage

// Log what we received (helpful for debugging)
error_log("Received data:");
error_log("  leaf_condition: " . $leaf_condition);
error_log("  disease_name: " . $disease_name);
error_log("  confidence: " . $confidence);

// =========================
// PART 5: HANDLE IMAGE UPLOAD
// =========================
// Start with placeholder image in case upload fails
$image_path = '../images/placeholder.jpg';

// Check if an image was uploaded
// $_FILES contains uploaded files
if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
    
    // Directory where scans will be stored
    $upload_dir = '../uploads/scans/';
    
    // Create directory if it doesn't exist
    // 0777 means read/write/execute permissions for everyone
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
        error_log("Created upload directory: " . $upload_dir);
    }
    
    // Get the file extension (jpg, png, etc.)
    $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    
    // Create a unique filename using:
    // - "scan_" prefix
    // - current timestamp (so no two files have same name)
    // - user ID
    // - the original extension
    $filename = 'scan_' . time() . '_' . $user_id . '.' . $extension;
    
    // Full path where the file will be saved
    $upload_path = $upload_dir . $filename;
    
    error_log("Attempting to upload to: " . $upload_path);
    
    // Move the uploaded file from temporary location to our folder
    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
        // Success! Update the image path
        $image_path = '../uploads/scans/' . $filename;
        error_log("Image uploaded successfully: " . $image_path);
    } else {
        error_log("ERROR: Failed to move uploaded file");
    }
} else {
    // No image uploaded or there was an error
    error_log("No image uploaded or upload error: " . ($_FILES['image']['error'] ?? 'No file'));
}

// =========================
// PART 6: SAVE TO DATABASE
// =========================
try {
    // Prepare SQL to insert the scan data
    // The ? are placeholders for safety (prevents SQL injection)
    $sql = "INSERT INTO plant_scans (user_id, image_path, leaf_condition, disease_name, confidence_score, scanned_at) 
            VALUES (?, ?, ?, ?, ?, NOW())";
    
    // Log what we're about to do
    error_log("SQL: " . $sql);
    error_log("Parameters: " . implode(", ", [$user_id, $image_path, $leaf_condition, $disease_name, $confidence]));
    
    // Prepare and execute the statement
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([$user_id, $image_path, $leaf_condition, $disease_name, $confidence]);
    
    if ($result) {
        // Get the ID of the newly inserted record
        $scan_id = $pdo->lastInsertId();
        error_log("SUCCESS: Scan saved with ID: " . $scan_id);
        
        // Send success response back to JavaScript
        echo json_encode([
            'success' => true,
            'scan_id' => $scan_id,
            'message' => 'Scan saved successfully'
        ]);
    } else {
        error_log("ERROR: Execute failed");
        echo json_encode([
            'success' => false,
            'error' => 'Failed to insert into database'
        ]);
    }
    
} catch(PDOException $e) {
    // Database error occurred
    error_log("DATABASE ERROR: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}

error_log("===== SAVE-SCAN.PHP FINISHED =====");
?>