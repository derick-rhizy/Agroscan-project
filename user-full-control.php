<?php
// =========================
// USER-FULL-CONTROL.PHP - Admin Full User Management
// =========================
// WHAT THIS FILE DOES:
// 1. Provides complete control over a single user account
// 2. Displays user profile information
// 3. Shows all scans and reviews by the user
// 4. Allows deleting individual scans or all scans
// 5. Allows approving/deleting individual reviews or all reviews
// 6. Allows resetting user password
// 7. Allows complete user deletion (with all related data)

// =========================
// PART 1: ERROR REPORTING AND AUTHENTICATION
// =========================

// Display all errors for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load admin configuration and check login status
require_once 'config.php';

// Redirect to login page if not authenticated as admin
requireAdminLogin();

// =========================
// PART 2: GET USER ID FROM URL
// =========================

// Get user ID from URL parameter (e.g., ?id=5)
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// If no ID provided, show error and redirect
if ($user_id === 0) {
    $_SESSION['error'] = "Invalid user ID";
    header("Location: users.php");
    exit();
}

// =========================
// PART 3: HANDLE VARIOUS ACTIONS
// =========================

if (isset($_GET['action'])) {
    $action = $_GET['action'];
    
    // =========================
    // ACTION: Delete a single scan
    // =========================
    if ($action == 'delete_scan' && isset($_GET['scan_id'])) {
        $scan_id = (int)$_GET['scan_id'];
        
        // Get image path to delete the file
        $stmt = $pdo->prepare("SELECT image_path FROM plant_scans WHERE id = ?");
        $stmt->execute([$scan_id]);
        $scan = $stmt->fetch();
        
        // Delete the image file if it exists and is not placeholder
        if ($scan && $scan['image_path'] != '../images/placeholder.jpg') {
            $file_path = '../' . $scan['image_path'];
            if (file_exists($file_path)) {
                unlink($file_path); // Delete the physical file
            }
        }
        
        // Delete the scan record
        $pdo->prepare("DELETE FROM plant_scans WHERE id = ?")->execute([$scan_id]);
        $_SESSION['success'] = "Scan deleted successfully";
        header("Location: user-full-control.php?id=$user_id");
        exit();
    }
    
    // =========================
    // ACTION: Delete a single review
    // =========================
    if ($action == 'delete_review' && isset($_GET['review_id'])) {
        $review_id = (int)$_GET['review_id'];
        $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$review_id]);
        $_SESSION['success'] = "Review deleted successfully";
        header("Location: user-full-control.php?id=$user_id");
        exit();
    }
    
    // =========================
    // ACTION: Approve a review
    // =========================
    if ($action == 'approve_review' && isset($_GET['review_id'])) {
        $review_id = (int)$_GET['review_id'];
        $pdo->prepare("UPDATE reviews SET is_approved = 1 WHERE id = ?")->execute([$review_id]);
        $_SESSION['success'] = "Review approved";
        header("Location: user-full-control.php?id=$user_id");
        exit();
    }
    
    // =========================
    // ACTION: Delete all scans for this user
    // =========================
    if ($action == 'delete_all_scans') {
        // Get all images to delete
        $stmt = $pdo->prepare("SELECT image_path FROM plant_scans WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $scans = $stmt->fetchAll();
        
        // Delete each image file
        foreach ($scans as $scan) {
            if ($scan['image_path'] != '../images/placeholder.jpg') {
                $file_path = '../' . $scan['image_path'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
        }
        
        // Delete all scan records
        $pdo->prepare("DELETE FROM plant_scans WHERE user_id = ?")->execute([$user_id]);
        $_SESSION['success'] = "All scans deleted";
        header("Location: user-full-control.php?id=$user_id");
        exit();
    }
    
    // =========================
    // ACTION: Delete all reviews for this user
    // =========================
    if ($action == 'delete_all_reviews') {
        $pdo->prepare("DELETE FROM reviews WHERE user_id = ?")->execute([$user_id]);
        $_SESSION['success'] = "All reviews deleted";
        header("Location: user-full-control.php?id=$user_id");
        exit();
    }
    
    // =========================
    // ACTION: Reset user password
    // =========================
    if ($action == 'reset_password') {
        // Generate random 8-character password (4 bytes = 8 hex chars)
        $new_password = bin2hex(random_bytes(4));
        
        // Hash the password for storage
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update database
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $user_id]);
        
        // Store the plain password to show to admin
        $_SESSION['new_password'] = $new_password;
        $_SESSION['success'] = "Password reset successfully";
        header("Location: user-full-control.php?id=$user_id");
        exit();
    }
    
    // =========================
    // ACTION: Delete user completely
    // =========================
    if ($action == 'delete_user') {
        try {
            // Start transaction - all or nothing
            $pdo->beginTransaction();
            
            // Get all scan images to delete
            $stmt = $pdo->prepare("SELECT image_path FROM plant_scans WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $scans = $stmt->fetchAll();
            
            // Delete image files
            foreach ($scans as $scan) {
                if ($scan['image_path'] != '../images/placeholder.jpg') {
                    $file_path = '../' . $scan['image_path'];
                    if (file_exists($file_path)) {
                        unlink($file_path);
                    }
                }
            }
            
            // Delete all reviews (no files to delete)
            $pdo->prepare("DELETE FROM reviews WHERE user_id = ?")->execute([$user_id]);
            
            // Delete all scans (records only, images already deleted)
            $pdo->prepare("DELETE FROM plant_scans WHERE user_id = ?")->execute([$user_id]);
            
            // Finally, delete the user record
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
            
            // Commit transaction - all changes saved
            $pdo->commit();
            
            $_SESSION['success'] = "User completely deleted";
            header("Location: users.php");
            exit();
            
        } catch(Exception $e) {
            // Rollback on error - no changes saved
            $pdo->rollBack();
            $_SESSION['error'] = "Error deleting user: " . $e->getMessage();
            header("Location: user-full-control.php?id=$user_id");
            exit();
        }
    }
}

// =========================
// PART 4: GET USER INFORMATION
// =========================

try {
    // Get basic user info
    $user_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $user_stmt->execute([$user_id]);
    $user = $user_stmt->fetch();
    
    // If user not found, redirect
    if (!$user) {
        $_SESSION['error'] = "User not found";
        header("Location: users.php");
        exit();
    }
    
    // Get all scans for this user (newest first)
    $scans = $pdo->prepare("SELECT * FROM plant_scans WHERE user_id = ? ORDER BY scanned_at DESC");
    $scans->execute([$user_id]);
    $scans = $scans->fetchAll();
    
    // Get all reviews for this user (newest first)
    $reviews = $pdo->prepare("SELECT * FROM reviews WHERE user_id = ? ORDER BY created_at DESC");
    $reviews->execute([$user_id]);
    $reviews = $reviews->fetchAll();
    
    // Calculate statistics
    $total_scans = count($scans);
    $total_reviews = count($reviews);
    
    // Count unique diseases detected
    $unique_diseases = $pdo->prepare("SELECT COUNT(DISTINCT disease_name) FROM plant_scans WHERE user_id = ? AND disease_name IS NOT NULL");
    $unique_diseases->execute([$user_id]);
    $unique_diseases_count = $unique_diseases->fetchColumn();
    
    // Calculate average confidence score
    $avg_confidence = $pdo->prepare("SELECT AVG(confidence_score) FROM plant_scans WHERE user_id = ?");
    $avg_confidence->execute([$user_id]);
    $avg_confidence_value = round($avg_confidence->fetchColumn() ?? 0, 1);
    
} catch(PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    header("Location: users.php");
    exit();
}

// =========================
// PART 5: GET SESSION MESSAGES
// =========================
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
$new_password = $_SESSION['new_password'] ?? '';
unset($_SESSION['success'], $_SESSION['error'], $_SESSION['new_password']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Control - AgroScan Admin</title>
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- =========================
    PART 6: CSS STYLES
    ========================= -->
    <style>
        /* Reset default browser styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        /* Body with flex layout for sidebar + main */
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f0f5f0;
            color: #1e2f23;
        }

        /* ===== LAYOUT ===== */
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* ===== SIDEBAR STYLES ===== */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1a4d2e 0%, #0f3a24 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 4px 0 15px rgba(0, 40, 0, 0.15);
        }

        .sidebar-header {
            padding: 30px 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .sidebar-logo i {
            font-size: 2rem;
            color: #a5d6a5;
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 25px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
            margin: 4px 10px;
            border-radius: 12px;
        }

        .nav-item i {
            width: 24px;
            font-size: 1.2rem;
        }

        .nav-item:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px); /* Slide right on hover */
        }

        .nav-item.active {
            background: white;
            color: #1a4d2e;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .sidebar-footer {
            padding: 20px 25px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            position: absolute;
            bottom: 0;
            width: 100%;
        }

        .admin-info {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }

        .admin-info i {
            font-size: 2.2rem;
            color: #a5d6a5;
        }

        .admin-info div {
            display: flex;
            flex-direction: column;
        }

        .admin-info strong {
            font-size: 0.95rem;
        }

        .admin-info span {
            font-size: 0.8rem;
            opacity: 0.7;
        }

        .logout-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* ===== MAIN CONTENT AREA ===== */
        .main-content {
            flex: 1;
            margin-left: 280px; /* Same as sidebar width */
            padding: 30px;
            background: #f0f5f0;
        }

        /* Top bar with user info */
        .top-bar {
            background: white;
            border-radius: 20px;
            padding: 15px 30px;
            margin-bottom: 30px;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            box-shadow: 0 5px 20px rgba(0, 40, 0, 0.05);
            border: 1px solid #e0f0e0;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info span {
            color: #2e5f3d;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .user-info i {
            font-size: 1.5rem;
            color: #27ae60;
        }

        .logout-top-btn {
            background: #e74c3c; /* Red */
            color: white;
            padding: 8px 16px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .logout-top-btn:hover {
            background: #c0392b; /* Darker red */
            transform: translateY(-2px);
        }

        /* ===== ALERT MESSAGES ===== */
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert.warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }

        /* ===== USER PROFILE CARD ===== */
        .profile-card {
            background: white;
            border-radius: 30px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 25px rgba(0, 40, 0, 0.05);
            border: 1px solid #e0f0e0;
        }

        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #27ae60;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            padding: 8px 16px;
            border-radius: 40px;
            background: #f0f9f0;
        }

        .back-link:hover {
            background: #27ae60;
            color: white;
            transform: translateX(-5px); /* Slide left on hover */
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #27ae60, #1a4d2e);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .profile-avatar i {
            font-size: 3rem;
            color: white;
        }

        .profile-name {
            font-size: 2rem;
            font-weight: 600;
            color: #1a4d2e;
            margin-bottom: 10px;
        }

        .profile-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 25px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 20px;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .info-item i {
            width: 24px;
            color: #27ae60;
            font-size: 1.2rem;
        }

        .info-item div {
            display: flex;
            flex-direction: column;
        }

        .info-label {
            font-size: 0.85rem;
            color: #7a9a83;
        }

        .info-value {
            font-size: 1rem;
            color: #1a4d2e;
            font-weight: 500;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .btn {
            padding: 12px 25px;
            border-radius: 40px;
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            cursor: pointer;
            border: none;
        }

        .btn-primary {
            background: #27ae60; /* Green */
            color: white;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
        }

        .btn-primary:hover {
            background: #219a52; /* Darker green */
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(39, 174, 96, 0.4);
        }

        .btn-danger {
            background: #e74c3c; /* Red */
            color: white;
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
        }

        .btn-danger:hover {
            background: #c0392b; /* Darker red */
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(231, 76, 60, 0.4);
        }

        /* ===== STATISTICS GRID ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 5px 15px rgba(0, 40, 0, 0.05);
            border: 1px solid #e0f0e0;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 40, 0, 0.1);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .stat-icon.scans {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .stat-icon.diseases {
            background: #fff3e0;
            color: #f57c00;
        }

        .stat-icon.reviews {
            background: #e3f2fd;
            color: #1976d2;
        }

        .stat-icon.confidence {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .stat-content h3 {
            font-size: 1.8rem;
            color: #1a4d2e;
            line-height: 1.2;
        }

        .stat-content p {
            color: #7a9a83;
            font-size: 0.9rem;
        }

        /* ===== SECTION CARDS ===== */
        .section-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 40, 0, 0.05);
            border: 1px solid #e0f0e0;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0f0e0;
        }

        .section-header h2 {
            color: #1a4d2e;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-header h2 i {
            color: #27ae60;
        }

        /* ===== TABLE STYLES ===== */
        .table-responsive {
            overflow-x: auto;
            border-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 15px;
            background: #f8f9fa;
            color: #1a4d2e;
            font-weight: 600;
            font-size: 0.9rem;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            color: #2e5f3d;
        }

        tr:hover td {
            background: #f8f9fa;
        }

        /* Badge styles for status indicators */
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .badge-high {
            background: #d4edda;
            color: #155724;
        }

        .badge-medium {
            background: #fff3cd;
            color: #856404;
        }

        .badge-low {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-approved {
            background: #d4edda;
            color: #155724;
        }

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }

        /* Action icon buttons */
        .action-icons {
            display: flex;
            gap: 8px;
        }

        .icon-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.2s;
            color: white;
        }

        .icon-btn.view {
            background: #27ae60;
        }

        .icon-btn.view:hover {
            background: #219a52;
            transform: scale(1.1);
        }

        .icon-btn.delete {
            background: #e74c3c;
        }

        .icon-btn.delete:hover {
            background: #c0392b;
            transform: scale(1.1);
        }

        .icon-btn.approve {
            background: #f39c12;
        }

        .icon-btn.approve:hover {
            background: #e67e22;
            transform: scale(1.1);
        }

        /* Empty state (no data) */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #7a9a83;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 15px;
            opacity: 0.3;
        }

        .empty-state p {
            font-size: 1.1rem;
        }

        /* ===== MODAL STYLES ===== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        .modal-content {
            background: white;
            border-radius: 30px;
            padding: 30px;
            max-width: 400px;
            width: 90%;
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                transform: translateY(-30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-icon {
            font-size: 3rem;
            color: #e74c3c;
            margin-bottom: 15px;
            text-align: center;
        }

        .modal-title {
            font-size: 1.5rem;
            color: #1a4d2e;
            margin-bottom: 15px;
            text-align: center;
        }

        .modal-text {
            color: #2e5f3d;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .modal-list {
            margin: 15px 0 15px 20px;
            color: #666;
        }

        .modal-list li {
            margin-bottom: 5px;
        }

        .modal-buttons {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 25px;
        }

        .modal-btn {
            padding: 10px 25px;
            border-radius: 40px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .modal-btn.cancel {
            background: #f0f9f0;
            color: #27ae60;
        }

        .modal-btn.cancel:hover {
            background: #27ae60;
            color: white;
        }

        .modal-btn.confirm {
            background: #e74c3c;
            color: white;
        }

        .modal-btn.confirm:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 80px;
            }
            
            .sidebar-logo span,
            .nav-item span,
            .admin-info div {
                display: none; /* Hide text, show only icons */
            }
            
            .main-content {
                margin-left: 80px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-info-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .modal-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- =========================
        PART 7: SIDEBAR NAVIGATION
        ========================= -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i class="fas fa-leaf"></i>
                    <span>AgroScan</span>
                </div>
            </div>
            
            <div class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="users.php" class="nav-item active">
                    <i class="fas fa-users"></i>
                    <span>Users</span>
                </a>
                <a href="scans.php" class="nav-item">
                    <i class="fas fa-camera"></i>
                    <span>Scans</span>
                </a>
                <a href="diseases.php" class="nav-item">
                    <i class="fas fa-leaf"></i>
                    <span>Diseases</span>
                </a>
                <a href="reviews.php" class="nav-item">
                    <i class="fas fa-star"></i>
                    <span>Reviews</span>
                </a>
                <a href="messages.php" class="nav-item">
                    <i class="fas fa-envelope"></i>
                    <span>Messages</span>
                </a>
            </div>
            
            <div class="sidebar-footer">
                <div class="admin-info">
                    <i class="fas fa-user-circle"></i>
                    <div>
                        <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></strong>
                        <span><?php echo htmlspecialchars($_SESSION['admin_role'] ?? 'Administrator'); ?></span>
                    </div>
                </div>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>

        <!-- =========================
        PART 8: MAIN CONTENT
        ========================= -->
        <div class="main-content">
            
            <!-- =========================
            PART 9: TOP BAR
            ========================= -->
            <div class="top-bar">
                <div class="user-info">
                    <span>
                        <i class="fas fa-user-circle"></i>
                        <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?> (<?php echo htmlspecialchars($_SESSION['admin_role'] ?? 'Administrator'); ?>)
                    </span>
                    <a href="logout.php" class="logout-top-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <!-- =========================
            PART 10: SUCCESS/ERROR MESSAGES
            ========================= -->
            <?php if ($success): ?>
                <div class="alert <?php echo $new_password ? 'warning' : 'success'; ?>">
                    <i class="fas <?php echo $new_password ? 'fa-exclamation-triangle' : 'fa-check-circle'; ?>"></i>
                    <div>
                        <?php echo htmlspecialchars($success); ?>
                        <?php if ($new_password): ?>
                            <br><strong style="font-size: 1.1rem;">New Password: <?php echo htmlspecialchars($new_password); ?></strong>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-circle"></i>
                    <div><?php echo htmlspecialchars($error); ?></div>
                </div>
            <?php endif; ?>

            <!-- =========================
            PART 11: USER PROFILE CARD
            ========================= -->
            <div class="profile-card">
                <div class="profile-header">
                    <a href="users.php" class="back-link">
                        <i class="fas fa-arrow-left"></i>
                        Back to Users
                    </a>
                </div>

                <div class="profile-avatar">
                    <i class="fas fa-user"></i>
                </div>

                <h1 class="profile-name">
                    <?php 
                    $full_name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                    echo htmlspecialchars($full_name ?: $user['email'] ?? 'Unknown User'); 
                    ?>
                </h1>

                <!-- User details grid -->
                <div class="profile-info-grid">
                    <div class="info-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <span class="info-label">Email</span>
                            <span class="info-value"><?php echo htmlspecialchars($user['email'] ?? 'No email'); ?></span>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-calendar-alt"></i>
                        <div>
                            <span class="info-label">Joined</span>
                            <span class="info-value"><?php echo isset($user['created_at']) ? date('F j, Y', strtotime($user['created_at'])) : 'Unknown'; ?></span>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-clock"></i>
                        <div>
                            <span class="info-label">Last Login</span>
                            <span class="info-value"><?php echo isset($user['last_login']) && $user['last_login'] ? date('F j, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></span>
                        </div>
                    </div>
                    <?php if (isset($user['phone']) && $user['phone']): ?>
                    <div class="info-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <span class="info-label">Phone</span>
                            <span class="info-value"><?php echo htmlspecialchars($user['phone']); ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Action buttons -->
                <div class="action-buttons">
                    <a href="?id=<?php echo $user_id; ?>&action=reset_password" class="btn btn-primary" onclick="return confirm('Reset password for this user?')">
                        <i class="fas fa-key"></i>
                        Reset Password
                    </a>
                    <a href="#" class="btn btn-danger" onclick="showDeleteModal()">
                        <i class="fas fa-user-slash"></i>
                        Delete User
                    </a>
                </div>
            </div>

            <!-- =========================
            PART 12: STATISTICS CARDS
            ========================= -->
            <div class="stats-grid">
                <!-- Total Scans -->
                <div class="stat-card">
                    <div class="stat-icon scans">
                        <i class="fas fa-camera"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $total_scans; ?></h3>
                        <p>Total Scans</p>
                    </div>
                </div>
                
                <!-- Unique Diseases Detected -->
                <div class="stat-card">
                    <div class="stat-icon diseases">
                        <i class="fas fa-leaf"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $unique_diseases_count; ?></h3>
                        <p>Unique Diseases</p>
                    </div>
                </div>
                
                <!-- Total Reviews -->
                <div class="stat-card">
                    <div class="stat-icon reviews">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $total_reviews; ?></h3>
                        <p>Reviews</p>
                    </div>
                </div>
                
                <!-- Average Confidence -->
                <div class="stat-card">
                    <div class="stat-icon confidence">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $avg_confidence_value; ?>%</h3>
                        <p>Avg Confidence</p>
                    </div>
                </div>
            </div>

            <!-- =========================
            PART 13: SCANS SECTION
            ========================= -->
            <div class="section-card">
                <div class="section-header">
                    <h2><i class="fas fa-camera"></i> Scan History</h2>
                    <?php if ($total_scans > 0): ?>
                    <a href="?id=<?php echo $user_id; ?>&action=delete_all_scans" class="btn btn-danger" style="padding: 8px 15px; font-size: 0.9rem;" onclick="return confirm('Delete ALL scans for this user? This cannot be undone.')">
                        <i class="fas fa-trash-alt"></i>
                        Delete All
                    </a>
                    <?php endif; ?>
                </div>
                
                <?php if ($total_scans > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Leaf Condition</th>
                                <th>Disease</th>
                                <th>Confidence</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($scans as $scan): 
                                $confidence = $scan['confidence_score'] ?? 0;
                                $badge_class = 'badge-medium';
                                if ($confidence >= 80) $badge_class = 'badge-high';
                                elseif ($confidence <= 50) $badge_class = 'badge-low';
                            ?>
                            <tr>
                                <td>#<?php echo $scan['id']; ?></td>
                                <td>
                                    <span class="badge <?php echo strtolower($scan['leaf_condition'] ?? 'Unknown') == 'affected' ? 'badge-high' : 'badge-medium'; ?>">
                                        <?php echo htmlspecialchars($scan['leaf_condition'] ?? 'Unknown'); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($scan['disease_name'] ?? 'Unknown'); ?></td>
                                <td><span class="badge <?php echo $badge_class; ?>"><?php echo $confidence; ?>%</span></td>
                                <td><?php echo isset($scan['scanned_at']) ? date('M j, Y H:i', strtotime($scan['scanned_at'])) : 'Unknown'; ?></td>
                                <td>
                                    <div class="action-icons">
                                        <a href="../html/result.php?id=<?php echo $scan['id']; ?>" target="_blank" class="icon-btn view" title="View Scan">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?id=<?php echo $user_id; ?>&action=delete_scan&scan_id=<?php echo $scan['id']; ?>" class="icon-btn delete" title="Delete Scan" onclick="return confirm('Delete this scan?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-camera"></i>
                    <p>No scans found for this user.</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- =========================
            PART 14: REVIEWS SECTION
            ========================= -->
            <div class="section-card">
                <div class="section-header">
                    <h2><i class="fas fa-star"></i> Reviews</h2>
                    <?php if ($total_reviews > 0): ?>
                    <a href="?id=<?php echo $user_id; ?>&action=delete_all_reviews" class="btn btn-danger" style="padding: 8px 15px; font-size: 0.9rem;" onclick="return confirm('Delete ALL reviews for this user? This cannot be undone.')">
                        <i class="fas fa-trash-alt"></i>
                        Delete All
                    </a>
                    <?php endif; ?>
                </div>
                
                <?php if ($total_reviews > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Rating</th>
                                <th>Review</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reviews as $review): ?>
                            <tr>
                                <td>
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php if ($i <= ($review['rating'] ?? 0)): ?>
                                            <i class="fas fa-star" style="color: #f39c12;"></i>
                                        <?php else: ?>
                                            <i class="far fa-star" style="color: #ccc;"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </td>
                                <td><?php echo htmlspecialchars(substr($review['review_text'] ?? '', 0, 100) . '...'); ?></td>
                                <td>
                                    <span class="badge <?php echo ($review['is_approved'] ?? 0) ? 'badge-approved' : 'badge-pending'; ?>">
                                        <?php echo ($review['is_approved'] ?? 0) ? 'Approved' : 'Pending'; ?>
                                    </span>
                                </td>
                                <td><?php echo isset($review['created_at']) ? date('M j, Y', strtotime($review['created_at'])) : 'Unknown'; ?></td>
                                <td>
                                    <div class="action-icons">
                                        <?php if (!($review['is_approved'] ?? 0)): ?>
                                        <a href="?id=<?php echo $user_id; ?>&action=approve_review&review_id=<?php echo $review['id']; ?>" class="icon-btn approve" title="Approve Review">
                                            <i class="fas fa-check"></i>
                                        </a>
                                        <?php endif; ?>
                                        <a href="?id=<?php echo $user_id; ?>&action=delete_review&review_id=<?php echo $review['id']; ?>" class="icon-btn delete" title="Delete Review" onclick="return confirm('Delete this review?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-star"></i>
                    <p>No reviews found for this user.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- =========================
    PART 15: DELETE USER MODAL
    ========================= -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3 class="modal-title">Delete User</h3>
            <p class="modal-text">Are you sure you want to completely delete this user? This will:</p>
            <ul class="modal-list">
                <li>Delete all scans (including uploaded images)</li>
                <li>Delete all reviews</li>
                <li>Delete user account permanently</li>
            </ul>
            <p class="modal-text" style="font-weight: bold; color: #e74c3c;">This action cannot be undone!</p>
            <div class="modal-buttons">
                <button onclick="closeModal()" class="modal-btn cancel">
                    <i class="fas fa-times"></i>
                    Cancel
                </button>
                <a href="?id=<?php echo $user_id; ?>&action=delete_user" class="modal-btn confirm">
                    <i class="fas fa-trash"></i>
                    Yes, Delete User
                </a>
            </div>
        </div>
    </div>

    <!-- =========================
    PART 16: JAVASCRIPT FOR MODAL
    ========================= -->
    <script>
        // Show the delete confirmation modal
        function showDeleteModal() {
            document.getElementById('deleteModal').style.display = 'flex';
        }
        
        // Close the modal
        function closeModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>