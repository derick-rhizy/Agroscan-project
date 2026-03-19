<?php
// =========================
// USERS.PHP - Admin User Management
// =========================
// WHAT THIS FILE DOES:
// 1. Displays all registered users in a table
// 2. Shows user statistics (scans count, reviews count, last scan)
// 3. Allows admin to view full user details
// 4. Allows admin to delete users (with cleanup of related data)
// 5. Provides search functionality to filter users by name or email

// =========================
// PART 1: AUTHENTICATION AND SETUP
// =========================

// Load admin configuration and check login status
require_once 'config.php';

// Redirect to login page if not authenticated as admin
requireAdminLogin();

// =========================
// PART 2: HANDLE USER DELETION
// =========================
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];  // Convert to integer for safety
    
    try {
        // Due to foreign key constraints, we need to delete related records first
        
        // Delete all scans belonging to this user
        $pdo->prepare("DELETE FROM plant_scans WHERE user_id = ?")->execute([$id]);
        
        // Delete all reviews belonging to this user
        $pdo->prepare("DELETE FROM reviews WHERE user_id = ?")->execute([$id]);
        
        // Finally, delete the user record
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        
        $_SESSION['success'] = "User deleted successfully";
    } catch(PDOException $e) {
        $_SESSION['error'] = "Failed to delete user: " . $e->getMessage();
    }
    
    // Redirect to avoid form resubmission on page refresh
    header("Location: users.php");
    exit();
}

// =========================
// PART 3: FETCH ALL USERS WITH STATISTICS
// =========================
// This complex query gets:
// - All user fields (u.*)
// - Count of scans for each user
// - Count of reviews for each user
// - Date of most recent scan
$users = $pdo->query("
    SELECT u.*, 
           COUNT(DISTINCT s.id) as scan_count,
           COUNT(DISTINCT r.id) as review_count,
           MAX(s.scanned_at) as last_scan
    FROM users u
    LEFT JOIN plant_scans s ON u.id = s.user_id      -- Include users with no scans
    LEFT JOIN reviews r ON u.id = r.user_id          -- Include users with no reviews
    GROUP BY u.id                                     -- Group by user
    ORDER BY u.created_at DESC                        -- Newest users first
")->fetchAll();

// Get session messages
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']); // Clear after displaying
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - AgroScan Admin</title>
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- =========================
    PART 4: CSS STYLES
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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            display: flex;
        }
        
        /* ===== SIDEBAR STYLES ===== */
        .sidebar {
            width: 260px;
            background: #1a4d2e; /* Dark green */
            color: white;
            height: 100vh; /* Full viewport height */
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto; /* Scroll if content too tall */
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header i {
            font-size: 3rem;
            margin-bottom: 10px;
        }
        
        .sidebar-header h2 {
            font-size: 1.5rem;
        }
        
        .sidebar-header p {
            font-size: 0.85rem;
            opacity: 0.8;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .menu-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .menu-item:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        .menu-item.active {
            background: #27ae60; /* Bright green for active page */
            color: white;
        }
        
        .menu-item i {
            width: 20px;
        }
        
        /* ===== MAIN CONTENT AREA ===== */
        .main-content {
            flex: 1;
            margin-left: 260px; /* Same as sidebar width */
            padding: 20px;
        }
        
        /* Top bar with user info */
        .top-bar {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .page-title h1 {
            color: #333;
            font-size: 1.8rem;
        }
        
        .page-title span {
            background: #27ae60;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-left: 10px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-info span {
            color: #666;
        }
        
        .user-info i {
            font-size: 1.5rem;
            color: #27ae60;
        }
        
        .logout-btn {
            background: #e74c3c; /* Red */
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }
        
        .logout-btn:hover {
            background: #c0392b; /* Darker red */
        }
        
        /* ===== ALERT MESSAGES ===== */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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
        
        /* ===== SEARCH BOX ===== */
        .search-box {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .search-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #27ae60;
        }
        
        /* ===== USERS TABLE ===== */
        .users-table {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow-x: auto; /* Horizontal scroll on small screens */
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 15px;
            background: #f8f9fa;
            color: #555;
            font-weight: 600;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        /* User info cell with avatar and name/email */
        .user-info-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #27ae60, #1a4d2e);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .user-name {
            font-weight: 600;
            color: #333;
        }
        
        .user-email {
            font-size: 0.85rem;
            color: #666;
        }
        
        /* Badge for scan/review counts */
        .badge {
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        .badge.success {
            background: #d4edda; /* Light green */
            color: #155724; /* Dark green text */
        }
        
        .badge.warning {
            background: #fff3cd; /* Light yellow */
            color: #856404; /* Dark yellow text */
        }
        
        /* Action buttons */
        .action-btns {
            display: flex;
            gap: 8px;
        }
        
        .action-btn {
            padding: 5px 10px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.3s;
        }
        
        .view-btn {
            background: #27ae60; /* Green */
            color: white;
        }
        
        .delete-btn {
            background: #e74c3c; /* Red */
            color: white;
        }
        
        .action-btn:hover {
            opacity: 0.8;
            transform: translateY(-2px); /* Lift up on hover */
        }
        
        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar-header h2,
            .sidebar-header p,
            .menu-item span {
                display: none; /* Hide text, show only icons */
            }
            
            .main-content {
                margin-left: 70px;
            }
        }
    </style>
</head>
<body>
    <!-- =========================
    PART 5: SIDEBAR NAVIGATION
    ========================= -->
    <div class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-leaf"></i>
            <h2>AgroScan</h2>
            <p>Admin Panel</p>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard.php" class="menu-item">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <!-- Users is the active page -->
            <a href="users.php" class="menu-item active">
                <i class="fas fa-users"></i>
                <span>Users</span>
            </a>
            <a href="scans.php" class="menu-item">
                <i class="fas fa-camera"></i>
                <span>Scans</span>
            </a>
            <a href="diseases.php" class="menu-item">
                <i class="fas fa-leaf"></i>
                <span>Diseases</span>
            </a>
            <a href="reviews.php" class="menu-item">
                <i class="fas fa-star"></i>
                <span>Reviews</span>
            </a>
            <a href="messages.php" class="menu-item">
                <i class="fas fa-envelope"></i>
                <span>Messages</span>
            </a>
        </div>
    </div>
    
    <!-- =========================
    PART 6: MAIN CONTENT
    ========================= -->
    <div class="main-content">
        
        <!-- =========================
        PART 7: TOP BAR
        ========================= -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Manage Users <span><?php echo count($users); ?> total</span></h1>
            </div>
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span><?php echo $_SESSION['admin_name']; ?> (<?php echo $_SESSION['admin_role']; ?>)</span>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
        
        <!-- =========================
        PART 8: SUCCESS/ERROR MESSAGES
        ========================= -->
        <?php if ($success): ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- =========================
        PART 9: SEARCH BOX
        ========================= -->
        <div class="search-box">
            <input type="text" id="searchInput" class="search-input" placeholder="Search users by name or email...">
        </div>
        
        <!-- =========================
        PART 10: USERS TABLE
        ========================= -->
        <div class="users-table">
            <table id="usersTable">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Joined</th>
                        <th>Scans</th>
                        <th>Reviews</th>
                        <th>Last Scan</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <!-- Data attributes store lowercase name/email for searching -->
                    <tr class="user-row" 
                        data-name="<?php echo strtolower($user['first_name'] . ' ' . $user['last_name']); ?>" 
                        data-email="<?php echo strtolower($user['email']); ?>">
                        
                        <!-- User Info Column (Name, Email, Avatar) -->
                        <td>
                            <div class="user-info-cell">
                                <div class="user-avatar">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div>
                                    <div class="user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                                    <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                </div>
                            </div>
                        </td>
                        
                        <!-- Join Date -->
                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                        
                        <!-- Scan Count (with badge) -->
                        <td>
                            <span class="badge <?php echo $user['scan_count'] > 0 ? 'success' : ''; ?>">
                                <?php echo $user['scan_count']; ?> scans
                            </span>
                        </td>
                        
                        <!-- Review Count (with badge) -->
                        <td>
                            <span class="badge <?php echo $user['review_count'] > 0 ? 'success' : ''; ?>">
                                <?php echo $user['review_count']; ?> reviews
                            </span>
                        </td>
                        
                        <!-- Last Scan Date (or "Never") -->
                        <td><?php echo $user['last_scan'] ? date('M j, Y', strtotime($user['last_scan'])) : 'Never'; ?></td>
                        
                        <!-- Action Buttons -->
                        <td>
                            <div class="action-btns">
                                <!-- View Full Details Link -->
                                <a href="user-full-control.php?id=<?php echo $user['id']; ?>" class="action-btn view-btn">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                
                                <!-- Delete User Link (with confirmation) -->
                                <a href="?delete=<?php echo $user['id']; ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure you want to delete this user? This will also delete all their scans and reviews.')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- =========================
    PART 11: JAVASCRIPT FOR SEARCH
    ========================= -->
    <script>
        // Get the search input element
        document.getElementById('searchInput').addEventListener('keyup', function() {
            let searchText = this.value.toLowerCase(); // Convert search to lowercase
            let rows = document.querySelectorAll('.user-row'); // Get all user rows
            
            // Loop through each row and check if it matches search
            rows.forEach(row => {
                // Get the data-name and data-email attributes we set in PHP
                let name = row.getAttribute('data-name');
                let email = row.getAttribute('data-email');
                
                // Show row if name OR email contains the search text
                if (name.includes(searchText) || email.includes(searchText)) {
                    row.style.display = ''; // Show (default display)
                } else {
                    row.style.display = 'none'; // Hide
                }
            });
        });
    </script>
</body>
</html>