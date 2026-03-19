<?php
// =========================
// MESSAGES.PHP - Admin Contact Messages Management
// =========================
// WHAT THIS FILE DOES:
// 1. Displays all contact form submissions from users
// 2. Shows message status (read/unread) with visual indicators
// 3. Allows admin to mark messages as read/unread
// 4. Allows admin to delete messages
// 5. Shows unread count badge in sidebar
// 6. Provides filter to show all, read, or unread messages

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
// PART 2: HANDLE MESSAGE ACTIONS
// =========================

// Mark message as read (when admin clicks "read" button)
if (isset($_GET['read'])) {
    $id = (int)$_GET['read'];  // Convert to integer for safety
    $pdo->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?")->execute([$id]);
    // Redirect back to messages page to reflect changes
    header("Location: messages.php");
    exit();
}

// Mark message as unread (when admin clicks "unread" button)
if (isset($_GET['unread'])) {
    $id = (int)$_GET['unread'];
    $pdo->prepare("UPDATE contact_messages SET is_read = 0 WHERE id = ?")->execute([$id]);
    header("Location: messages.php");
    exit();
}

// Delete a message permanently
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$id]);
    $_SESSION['success'] = "Message deleted successfully";
    header("Location: messages.php");
    exit();
}

// =========================
// PART 3: FETCH MESSAGES AND STATISTICS
// =========================

// Get all messages, newest first
$messages = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC")->fetchAll();

// Get count of unread messages for the badge
$unread_count = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();

// Get success message from session (if any)
$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']); // Clear after displaying
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages - AgroScan Admin</title>
    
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
        
        /* ===== MESSAGES GRID ===== */
        .messages-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .message-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            border-left: 4px solid #27ae60; /* Green border for read messages */
        }
        
        /* Unread messages have red left border and light red background */
        .message-card.unread {
            border-left-color: #e74c3c; /* Red */
            background: #fff8f8; /* Very light red */
        }
        
        .message-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .message-sender {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .message-sender i {
            font-size: 1.5rem;
            color: #27ae60;
        }
        
        .message-sender h4 {
            color: #333;
        }
        
        /* Read/Unread status badge */
        .message-status {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        .status-unread {
            background: #e74c3c; /* Red */
            color: white;
        }
        
        .status-read {
            background: #95a5a6; /* Gray */
            color: white;
        }
        
        .message-email {
            color: #666;
            margin-bottom: 10px;
            font-size: 0.9rem;
        }
        
        .message-subject {
            background: #f8f9fa;
            padding: 8px;
            border-radius: 5px;
            margin: 10px 0;
            font-weight: 600;
            color: #333;
        }
        
        .message-content {
            color: #555;
            line-height: 1.6;
            margin: 15px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            max-height: 150px; /* Limit height */
            overflow-y: auto; /* Add scroll if content too long */
        }
        
        .message-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px solid #f0f0f0;
        }
        
        .message-date {
            color: #999;
            font-size: 0.85rem;
        }
        
        /* Action buttons (Read/Unread/Delete) */
        .message-actions {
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
        
        .read-btn {
            background: #27ae60; /* Green */
            color: white;
        }
        
        .unread-btn {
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
            <a href="reviews.php" class="menu-item">
                <i class="fas fa-star"></i>
                <span>Reviews</span>
            </a>
            <!-- Messages is the active page, with unread count badge -->
            <a href="messages.php" class="menu-item active">
                <i class="fas fa-envelope"></i>
                <span>Messages</span>
                <?php if ($unread_count > 0): ?>
                    <span class="badge"><?php echo $unread_count; ?></span>
                <?php endif; ?>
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
                <h1>Contact Messages <span><?php echo $unread_count; ?> unread</span></h1>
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
        PART 8: SUCCESS MESSAGE
        ========================= -->
        <?php if ($success): ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <!-- =========================
        PART 9: FILTER DROPDOWN
        ========================= -->
        <div style="margin-bottom: 20px;">
            <select id="filterSelect" style="padding: 8px; border: 2px solid #e0e0e0; border-radius: 5px;">
                <option value="all">All Messages</option>
                <option value="unread">Unread Only</option>
                <option value="read">Read Only</option>
            </select>
        </div>
        
        <!-- =========================
        PART 10: MESSAGES GRID
        ========================= -->
        <div class="messages-grid" id="messagesGrid">
            
            <?php if (count($messages) > 0): ?>
                <!-- Loop through each message and create a card -->
                <?php foreach ($messages as $msg): ?>
                <div class="message-card <?php echo $msg['is_read'] ? '' : 'unread'; ?>" data-status="<?php echo $msg['is_read'] ? 'read' : 'unread'; ?>">
                    
                    <!-- Message Header -->
                    <div class="message-header">
                        <div class="message-sender">
                            <i class="fas fa-user-circle"></i>
                            <div>
                                <h4><?php echo htmlspecialchars($msg['name']); ?></h4>
                                <span class="message-status <?php echo $msg['is_read'] ? 'status-read' : 'status-unread'; ?>">
                                    <?php echo $msg['is_read'] ? 'Read' : 'Unread'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Email Address -->
                    <div class="message-email">
                        <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($msg['email']); ?>
                    </div>
                    
                    <!-- Subject (if provided) -->
                    <?php if (!empty($msg['subject'])): ?>
                    <div class="message-subject">
                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($msg['subject']); ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Message Content (with line breaks preserved) -->
                    <div class="message-content">
                        <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                    </div>
                    
                    <!-- Message Footer with Date and Actions -->
                    <div class="message-footer">
                        <div class="message-date">
                            <i class="fas fa-calendar-alt"></i> <?php echo date('M j, Y H:i', strtotime($msg['created_at'])); ?>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="message-actions">
                            <?php if ($msg['is_read']): ?>
                                <!-- If read, show "Mark as unread" button -->
                                <a href="?unread=<?php echo $msg['id']; ?>" class="action-btn unread-btn" title="Mark as unread">
                                    <i class="fas fa-envelope"></i>
                                </a>
                            <?php else: ?>
                                <!-- If unread, show "Mark as read" button -->
                                <a href="?read=<?php echo $msg['id']; ?>" class="action-btn read-btn" title="Mark as read">
                                    <i class="fas fa-check"></i>
                                </a>
                            <?php endif; ?>
                            
                            <!-- Delete button (always shown) -->
                            <a href="?delete=<?php echo $msg['id']; ?>" class="action-btn delete-btn" title="Delete" onclick="return confirm('Delete this message?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
            <?php else: ?>
                <!-- No messages found -->
                <p style="grid-column: 1/-1; text-align: center; padding: 50px; color: #666;">No messages found.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- =========================
    PART 11: JAVASCRIPT FOR FILTERING
    ========================= -->
    <script>
        // Get the filter dropdown element
        document.getElementById('filterSelect').addEventListener('change', function() {
            const filter = this.value; // 'all', 'unread', or 'read'
            const cards = document.querySelectorAll('.message-card');
            
            // Loop through each message card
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