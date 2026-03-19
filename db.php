<?php
// =========================
// DB.PHP - Database Connection
// =========================
// WHAT THIS FILE DOES:
// 1. Loads main configuration
// 2. Defines database connection parameters
// 3. Creates a PDO connection to MySQL
// 4. Makes the $pdo object available to any file that includes this

// Load the main configuration file
require_once 'config.php';

// Database connection settings for XAMPP
$host = "localhost";      // database server
$dbname = "agroscan_db";   // database name
$username = "root";        // database username (default for XAMPP)
$password = "";            // database password (empty for XAMPP)

try {
    // Connect to database using PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    
    // Set error mode to exception so we can catch errors
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Optional: Uncomment next line to test if connection works
    // echo "Connected successfully!";
    
} catch(PDOException $e) {
    // If connection fails, show error and stop
    die("Connection failed: " . $e->getMessage());
}
?>