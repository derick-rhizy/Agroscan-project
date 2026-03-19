<?php
// =========================
// LOGOUT.PHP - User Logout
// =========================
// WHAT THIS FILE DOES:
// 1. Destroys the user's session
// 2. Clears all session variables
// 3. Deletes the session cookie
// 4. Clears remember me cookie if exists
// 5. Redirects to login page with success message

// =========================
// PART 1: START SESSION
// =========================
session_start();

// =========================
// PART 2: LOAD CONFIGURATION
// =========================
require_once '../config/config.php';  // For BASE_URL if needed

// =========================
// PART 3: CLEAR ALL SESSION VARIABLES
// =========================
// This empties the $_SESSION array
$_SESSION = array();

// =========================
// PART 4: DESTROY SESSION COOKIE
// =========================
// Check if session uses cookies
if (ini_get("session.use_cookies")) {
    // Get current session cookie parameters
    $params = session_get_cookie_params();
    
    // Delete the session cookie by setting expiration to past
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// =========================
// PART 5: DESTROY SESSION
// =========================
session_destroy();

// =========================
// PART 6: CLEAR REMEMBER ME COOKIE
// =========================
if (isset($_COOKIE['remember_token'])) {
    // Delete remember me cookie
    setcookie('remember_token', '', time() - 3600, '/');
}

// =========================
// PART 7: REDIRECT TO LOGIN
// =========================
// Restart session to set success message
session_start();
$_SESSION['success'] = 'You have been successfully logged out.';
header("Location: login.php");
exit();
?>