<?php
// =========================
// DASHBOARD.PHP - Admin Dashboard
// =========================
// WHAT THIS FILE DOES:
// 1. Serves as the main landing page for the admin panel
// 2. Displays statistics (total users, scans, diseases, etc.)
// 3. Shows recent users and recent scans
// 4. Provides navigation to all admin sections
// 5. Requires admin authentication

// =========================
// PART 1: AUTHENTICATION AND SETUP
// =========================

// Load admin configuration and check login status
require_once 'config.php';

// Redirect to login page if not authenticated as admin
requireAdminLogin();

// =========================
// PART 2: FETCH STATISTICS
// =========================

// Initialize empty stats array
$stats = [];

// Get total number of registered users
$userStmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$stats['total_users'] = $userStmt->fetch()['total'];

// Get total number of plant scans performed
$scanStmt = $pdo->query("SELECT COUNT(*) as total FROM plant_scans");
$stats['total_scans'] = $scanStmt->fetch()['total'];

// Get total number of diseases in the database
$diseaseStmt = $pdo->query("SELECT COUNT(*) as total FROM diseases");
$stats['total_diseases'] = $diseaseStmt->fetch()['total'];

// Get total number of reviews submitted
$reviewStmt = $pdo->query("SELECT COUNT(*) as total FROM reviews");
$stats['total_reviews'] = $reviewStmt->fetch()['total'];

// Get count of unread contact messages (for notification badge)
$messageStmt = $pdo->query("SELECT COUNT(*) as total FROM contact_messages WHERE is_read = 0");
$stats['unread_messages'] = $messageStmt->fetch()['total'];

// =========================
// PART 3: FETCH RECENT DATA
// =========================

// Get the 5 most recently registered users
$recentUsers = $pdo->query("SELECT id, first_name, last_name, email, created_at FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Get the 5 most recent scans with user information (joined query)
$recentScans = $pdo->query("SELECT s.*, u.first_name, u.last_name FROM plant_scans s JOIN users u ON s.user_id = u.id ORDER BY s.scanned_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - AgroScan Admin</title>
    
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
        
        /* Body styling with flex layout for sidebar + main content */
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
            position: fixed; /* Stays fixed on left */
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
            color: #fff;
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
        
        /* Notification badge for unread messages */
        .badge {
            background: #e74c3c; /* Red */
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.7rem;
            margin-left: auto;
        }
        
        /* ===== MAIN CONTENT AREA ===== */
        .main-content {
            flex: 1;
            margin-left: 260px; /* Same as sidebar width */
            padding: 20px;
        }
        
        /* Top bar with user info and logout */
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
        
        /* ===== STATISTICS CARDS GRID ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.3s;
            text-decoration: none;
            color: inherit;
        }
        
        .stat-card:hover {
            transform: translateY(-5px); /* Lift up on hover */
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #27ae60, #1a4d2e);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .stat-icon i {
            font-size: 2rem;
            color: white;
        }
        
        .stat-details h3 {
            font-size: 2rem;
            color: #333;
        }
        
        .stat-details p {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* Small badge for "New" indicator */
        .stat-badge {
            background: #e74c3c;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.7rem;
            margin-left: 10px;
        }
        
        /* ===== RECENT SECTIONS (Users & Scans) ===== */
        .recent-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .section-header h2 {
            color: #333;
            font-size: 1.3rem;
        }
        
        .view-all {
            color: #27ae60;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        /* ===== TABLE STYLES ===== */
        .table-responsive {
            overflow-x: auto; /* Horizontal scroll on small screens */
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 12px;
            background: #f8f9fa;
            color: #555;
            font-weight: 600;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        /* Confidence badge colors */
        .badge-success {
            background: #d4edda;
            color: #155724;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.8rem;
        }
        
        .badge-warning {
            background: #fff3cd;
            color: #856404;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.8rem;
        }
        
        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 768px) {
            /* Collapsed sidebar on mobile */
            .sidebar {
                width: 70px;
            }
            
            .sidebar-header h2,
            .sidebar-header p,
            .menu-item span {
                display: none; /* Hide text, show only icons */
            }
            
            .menu-item {
                justify-content: center;
                padding: 15px;
            }
            
            .menu-item i {
                margin: 0;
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
            <!-- Dashboard (current page) -->
            <a href="dashboard.php" class="menu-item active">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            
            <!-- Users management -->
            <a href="users.php" class="menu-item">
                <i class="fas fa-users"></i>
                <span>Users</span>
            </a>
            
            <!-- Scans management -->
            <a href="scans.php" class="menu-item">
                <i class="fas fa-camera"></i>
                <span>Scans</span>
            </a>
            
            <!-- Diseases management -->
            <a href="diseases.php" class="menu-item">
                <i class="fas fa-leaf"></i>
                <span>Diseases</span>
            </a>
            
            <!-- Reviews management -->
            <a href="reviews.php" class="menu-item">
                <i class="fas fa-star"></i>
                <span>Reviews</span>
            </a>
            
            <!-- Messages - shows badge if unread -->
            <a href="messages.php" class="menu-item">
                <i class="fas fa-envelope"></i>
                <span>Messages</span>
                <?php if ($stats['unread_messages'] > 0): ?>
                    <span class="badge"><?php echo $stats['unread_messages']; ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>
    
    <!-- =========================
    PART 6: MAIN CONTENT
    ========================= -->
    <div class="main-content">
        
        <!-- =========================
        PART 7: TOP BAR WITH USER INFO
        ========================= -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Dashboard</h1>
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
        PART 8: STATISTICS CARDS
        ========================= -->
        <div class="stats-grid">
            
            <!-- Total Users Card -->
            <a href="users.php" class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo number_format($stats['total_users']); ?></h3>
                    <p>Total Users</p>
                </div>
            </a>
            
            <!-- Total Scans Card -->
            <a href="scans.php" class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-camera"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo number_format($stats['total_scans']); ?></h3>
                    <p>Total Scans</p>
                </div>
            </a>
            
            <!-- Total Diseases Card -->
            <a href="diseases.php" class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-leaf"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo number_format($stats['total_diseases']); ?></h3>
                    <p>Diseases</p>
                </div>
            </a>
            
            <!-- Unread Messages Card (with "New" badge if any) -->
            <a href="messages.php" class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo number_format($stats['unread_messages']); ?></h3>
                    <p>Unread Messages</p>
                    <?php if ($stats['unread_messages'] > 0): ?>
                        <span class="stat-badge">New</span>
                    <?php endif; ?>
                </div>
            </a>
        </div>
        
        <!-- =========================
        PART 9: RECENT USERS TABLE
        ========================= -->
        <div class="recent-section">
            <div class="section-header">
                <h2><i class="fas fa-users" style="color: #27ae60;"></i> Recent Users</h2>
                <a href="users.php" class="view-all">View All →</a>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentUsers as $user): ?>
                        <tr>
                            <td>#<?php echo $user['id']; ?></td>
                            <td><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></td>
                            <td><?php echo $user['email']; ?></td>
                            <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- =========================
        PART 10: RECENT SCANS TABLE
        ========================= -->
        <div class="recent-section">
            <div class="section-header">
                <h2><i class="fas fa-camera" style="color: #27ae60;"></i> Recent Scans</h2>
                <a href="scans.php" class="view-all">View All →</a>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Plant</th>
                            <th>Disease</th>
                            <th>Confidence</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentScans as $scan): ?>
                        <tr>
                            <td>#<?php echo $scan['id']; ?></td>
                            <td><?php echo $scan['first_name'] . ' ' . $scan['last_name']; ?></td>
                            <td><?php echo $scan['plant_name']; ?></td>
                            <td><?php echo $scan['disease_name']; ?></td>
                            <td>
                                <span class="badge-success"><?php echo $scan['confidence_score']; ?>%</span>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($scan['scanned_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>