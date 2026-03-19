<?php
// =========================
// REVIEWS.PHP - Admin Review Management
// =========================
// WHAT THIS FILE DOES:
// 1. Displays all user reviews in a grid layout
// 2. Shows review status (approved/pending) with visual indicators
// 3. Allows admin to approve or unapprove reviews
// 4. Allows admin to delete inappropriate reviews
// 5. Shows statistics (approved count, pending count, average rating)
// 6. Provides filter to show all, approved, or pending reviews
// 7. Shows pending count badge in sidebar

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
// PART 2: HANDLE REVIEW ACTIONS
// =========================

// Approve a review (set is_approved = 1)
if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];  // Convert to integer for safety
    $pdo->prepare("UPDATE reviews SET is_approved = 1 WHERE id = ?")->execute([$id]);
    $_SESSION['success'] = "Review approved successfully";
    header("Location: reviews.php");
    exit();
}

// Unapprove a review (set is_approved = 0) - move back to pending
if (isset($_GET['unapprove'])) {
    $id = (int)$_GET['unapprove'];
    $pdo->prepare("UPDATE reviews SET is_approved = 0 WHERE id = ?")->execute([$id]);
    $_SESSION['success'] = "Review unapproved successfully";
    header("Location: reviews.php");
    exit();
}

// Delete a review permanently
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$id]);
    $_SESSION['success'] = "Review deleted successfully";
    header("Location: reviews.php");
    exit();
}

// =========================
// PART 3: FETCH ALL REVIEWS WITH USER INFO
// =========================
// LEFT JOIN ensures we get reviews even if the user was deleted
$reviews = $pdo->query("
    SELECT r.*, u.first_name, u.last_name, u.email 
    FROM reviews r
    LEFT JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC  -- Newest first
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
    <title>Manage Reviews - AgroScan Admin</title>
    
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
        
        /* Notification badge for pending reviews */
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
        
        /* ===== STATISTICS CARDS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #27ae60, #1a4d2e);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .stat-icon i {
            font-size: 1.5rem;
            color: white;
        }
        
        .stat-details h3 {
            font-size: 1.8rem;
            color: #333;
        }
        
        .stat-details p {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* ===== REVIEWS GRID ===== */
        .reviews-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .review-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            border-left: 4px solid #27ae60; /* Green border for approved */
        }
        
        /* Pending reviews have orange left border and light orange background */
        .review-card.pending {
            border-left-color: #f39c12; /* Orange */
            background: #fffaf0; /* Very light orange */
        }
        
        .review-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .review-user {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .review-user i {
            font-size: 2rem;
            color: #27ae60;
        }
        
        .review-user-info h4 {
            color: #333;
            margin-bottom: 2px;
        }
        
        .review-user-info p {
            color: #666;
            font-size: 0.85rem;
        }
        
        /* Star rating display */
        .review-rating {
            color: #f39c12; /* Gold for stars */
        }
        
        .review-rating i {
            margin-right: 2px;
        }
        
        /* Review text with italics */
        .review-text {
            color: #555;
            line-height: 1.6;
            margin: 15px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            font-style: italic;
        }
        
        .review-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px solid #f0f0f0;
        }
        
        .review-date {
            color: #999;
            font-size: 0.85rem;
        }
        
        /* Action buttons (Approve/Unapprove/Delete) */
        .review-actions {
            display: flex;
            gap: 8px;
        }
        
        .action-btn {
            padding: 5px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.3s;
        }
        
        .approve-btn {
            background: #27ae60; /* Green */
            color: white;
        }
        
        .unapprove-btn {
            background: #f39c12; /* Orange */
            color: white;
        }
        
        .delete-btn {
            background: #e74c3c; /* Red */
            color: white;
        }
        
        .action-btn:hover {
            opacity: 0.8;
            transform: translateY(-2px);
        }
        
        /* Status badges */
        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-approved {
            background: #d4edda; /* Light green */
            color: #155724; /* Dark green text */
        }
        
        .status-pending {
            background: #fff3cd; /* Light yellow */
            color: #856404; /* Dark yellow text */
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
            <a href="users.php" class="menu-item">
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
            <!-- Reviews is the active page, with pending count badge -->
            <a href="reviews.php" class="menu-item active">
                <i class="fas fa-star"></i>
                <span>Reviews</span>
                <?php
                // Count pending reviews for the badge
                $pending = $pdo->query("SELECT COUNT(*) FROM reviews WHERE is_approved = 0")->fetchColumn();
                if ($pending > 0):
                ?>
                <span class="badge"><?php echo $pending; ?></span>
                <?php endif; ?>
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
                <h1>Manage Reviews <span><?php echo count($reviews); ?> total</span></h1>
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
        PART 9: STATISTICS CARDS
        ========================= -->
        <?php
        // Calculate statistics
        $total_reviews = count($reviews);
        $approved = $pdo->query("SELECT COUNT(*) FROM reviews WHERE is_approved = 1")->fetchColumn();
        $pending = $total_reviews - $approved;
        $avg_rating = $pdo->query("SELECT AVG(rating) FROM reviews WHERE is_approved = 1")->fetchColumn();
        ?>
        <div class="stats-grid">
            <!-- Approved count card -->
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $approved; ?></h3>
                    <p>Approved</p>
                </div>
            </div>
            
            <!-- Pending count card -->
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $pending; ?></h3>
                    <p>Pending</p>
                </div>
            </div>
            
            <!-- Average rating card -->
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $avg_rating ? number_format($avg_rating, 1) : '0.0'; ?></h3>
                    <p>Avg Rating</p>
                </div>
            </div>
        </div>
        
        <!-- =========================
        PART 10: FILTER DROPDOWN
        ========================= -->
        <div style="margin-bottom: 20px;">
            <select id="filterSelect" style="padding: 8px; border: 2px solid #e0e0e0; border-radius: 5px;">
                <option value="all">All Reviews</option>
                <option value="approved">Approved Only</option>
                <option value="pending">Pending Only</option>
            </select>
        </div>
        
        <!-- =========================
        PART 11: REVIEWS GRID
        ========================= -->
        <div class="reviews-grid" id="reviewsGrid">
            
            <?php foreach ($reviews as $review): ?>
            <div class="review-card <?php echo $review['is_approved'] ? '' : 'pending'; ?>" data-status="<?php echo $review['is_approved'] ? 'approved' : 'pending'; ?>">
                
                <!-- Review Header with User Info and Rating -->
                <div class="review-header">
                    <div class="review-user">
                        <i class="fas fa-user-circle"></i>
                        <div class="review-user-info">
                            <h4><?php echo htmlspecialchars($review['user_name'] ?? 'Anonymous'); ?></h4>
                            <p><?php echo htmlspecialchars($review['email'] ?? 'No email'); ?></p>
                        </div>
                    </div>
                    
                    <!-- Star Rating Display -->
                    <div class="review-rating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <?php if ($i <= $review['rating']): ?>
                                <i class="fas fa-star"></i> <!-- Filled star -->
                            <?php else: ?>
                                <i class="far fa-star"></i> <!-- Empty star -->
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                </div>
                
                <!-- Review Text (with quotes and line breaks preserved) -->
                <div class="review-text">
                    "<?php echo nl2br(htmlspecialchars($review['review_text'])); ?>"
                </div>
                
                <!-- Review Footer with Status and Date -->
                <div class="review-footer">
                    <div>
                        <!-- Status badge -->
                        <span class="status-badge <?php echo $review['is_approved'] ? 'status-approved' : 'status-pending'; ?>">
                            <?php echo $review['is_approved'] ? 'Approved' : 'Pending'; ?>
                        </span>
                        
                        <!-- "edited" indicator if applicable -->
                        <?php if ($review['is_edited']): ?>
                            <span style="margin-left: 5px; color: #999; font-size: 0.8rem;">(edited)</span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Creation date -->
                    <div class="review-date">
                        <i class="fas fa-calendar-alt"></i> <?php echo date('M j, Y', strtotime($review['created_at'])); ?>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="review-actions" style="margin-top: 15px;">
                    <?php if (!$review['is_approved']): ?>
                        <!-- Show Approve button for pending reviews -->
                        <a href="?approve=<?php echo $review['id']; ?>" class="action-btn approve-btn">
                            <i class="fas fa-check"></i> Approve
                        </a>
                    <?php else: ?>
                        <!-- Show Unapprove button for approved reviews -->
                        <a href="?unapprove=<?php echo $review['id']; ?>" class="action-btn unapprove-btn">
                            <i class="fas fa-times"></i> Unapprove
                        </a>
                    <?php endif; ?>
                    
                    <!-- Delete button (always shown) -->
                    <a href="?delete=<?php echo $review['id']; ?>" class="action-btn delete-btn" onclick="return confirm('Delete this review?')">
                        <i class="fas fa-trash"></i> Delete
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- =========================
    PART 12: JAVASCRIPT FOR FILTERING
    ========================= -->
    <script>
        // Get the filter dropdown element
        document.getElementById('filterSelect').addEventListener('change', function() {
            const filter = this.value; // 'all', 'approved', or 'pending'
            const cards = document.querySelectorAll('.review-card');
            
            // Loop through each review card
            cards.forEach(card => {
                if (filter === 'all') {
                    // Show all cards
                    card.style.display = 'block';
                } else {
                    // Get the card's status from data attribute
                    const status = card.dataset.status;
                    // Show only if status matches filter
                    card.style.display = status === filter ? 'block' : 'none';
                }
            });
        });
    </script>
</body>
</html>