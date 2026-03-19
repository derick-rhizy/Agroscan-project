<?php
// =========================
// CONFIG.PHP - Main Configuration File
// =========================
// WHAT THIS FILE DOES:
// 1. Defines the base URL of your website (for links)
// 2. Sets the site name (for page titles, emails, etc.)
// 3. Defines the server path for file uploads

// =========================
// PART 1: BASE URL CONFIGURATION
// =========================
// This is the web address of your site's root folder
// Used to create absolute links that work from any page
define('BASE_URL', 'http://localhost:8080/Agroscan/');

// =========================
// PART 2: SITE NAME
// =========================
// This is the name of your website
// Used in page titles, email subjects, etc.
define('SITE_NAME', 'AgroScan');

// =========================
// PART 3: UPLOAD PATH CONFIGURATION
// =========================
// This defines where uploaded files should be stored on the server
// $_SERVER['DOCUMENT_ROOT'] is the root folder of your web server
// On XAMPP Linux, this is: /opt/lampp/htdocs/
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/Agroscan/uploads/');
?>