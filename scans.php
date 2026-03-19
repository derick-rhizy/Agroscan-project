<?php
// =========================
// SCANS.PHP - Admin Scan Management
// =========================
// WHAT THIS FILE DOES:
// 1. Displays all plant scans in a table
// 2. Shows user information for each scan
// 3. Allows admin to view individual scan results
// 4. Allows admin to delete scans (with image cleanup)
// 5. Shows statistics (average confidence, most common disease)
// 6. Provides search and filter functionality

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
// PART 2: HANDLE SCAN DELETION
// =========================
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];  // Convert to integer for safety
    
    try {
        // First, get the image path so we can delete the file too
        $stmt = $pdo->prepare("SELECT image_path FROM plant_scans WHERE id = ?");
        $stmt->execute([$id]);
        $scan = $stmt->fetch();
        
        // Delete the image file if it exists and is not the default placeholder
        if ($scan && $scan['image_path'] != '../images/placeholder.jpg') {
            $file_path = '../' . $scan['image_path'];  // Construct full path
            if (file_exists($file_path)) {
                unlink($file_path);  // Delete the physical file
            }
        }
        
        // Delete the scan record from database
        $delete = $pdo->prepare("DELETE FROM plant_scans WHERE id = ?");
        $delete->execute([$id]);
        
        $_SESSION['success'] = "Scan deleted successfully";
    } catch(PDOException $e) {
        $_SESSION['error'] = "Failed to delete scan: " . $e->getMessage();
    }
    
    // Redirect to avoid form resubmission on page refresh
    header("Location: scans.php");
    exit();
}

// =========================
// PART 3: FETCH ALL SCANS WITH USER INFO
// =========================
// JOIN with users table to get user names and emails
$scans = $pdo->query("
    SELECT s.*, u.first_name, u.last_name, u.email 
    FROM plant_scans s
    JOIN users u ON s.user_id = u.id
    ORDER BY s.scanned_at DESC  -- Newest first
")->fetchAll();

$total = count($scans);  // Total number of scans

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
    <title>Manage Scans - AgroScan Admin</title>
    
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
        
        /* ===== FILTERS SECTION ===== */
        .filters {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .filter-input {
            flex: 1;
            min-width: 200px;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
        }
        
        .filter-select {
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            min-width: 150px;
        }
        
        /* ===== TABLE STYLES ===== */
        .table-container {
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
        
        tr:hover {
            background: #f8f9fa; /* Light gray on hover */
        }
        
        /* Confidence level badges */
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 0.85rem;
        }
        
        .badge-high {
            background: #d4edda; /* Light green */
            color: #155724; /* Dark green text */
        }
        
        .badge-medium {
            background: #fff3cd; /* Light yellow */
            color: #856404; /* Dark yellow text */
        }
        
        .badge-low {
            background: #f8d7da; /* Light red */
            color: #721c24; /* Dark red text */
        }
        
        /* Action buttons */
        .action-btn {
            padding: 5px 10px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.85rem;
            margin-right: 5px;
            display: inline-block;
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
            
            .filters {
                flex-direction: column; /* Stack filters on mobile */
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
            <!-- Scans is the active page -->
            <a href="scans.php" class="menu-item active">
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
                <h1>Manage Scans <span><?php echo $total; ?> total</span></h1>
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
        // Calculate average confidence score across all scans
        $avg_confidence = $pdo->query("SELECT AVG(confidence_score) FROM plant_scans")->fetchColumn();
        
        // Find the most common disease (excluding NULL)
        $most_common = $pdo->query("
            SELECT disease_name, COUNT(*) as count 
            FROM plant_scans 
            WHERE disease_name IS NOT NULL 
            GROUP BY disease_name 
            ORDER BY count DESC 
            LIMIT 1
        ")->fetch();
        ?>
        <div class="stats-grid">
            <!-- Average Confidence Card -->
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $avg_confidence ? round($avg_confidence, 1) : '0'; ?>%</h3>
                    <p>Avg. Confidence</p>
                </div>
            </div>
            
            <!-- Most Common Disease Card -->
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-leaf"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $most_common ? htmlspecialchars($most_common['disease_name']) : 'N/A'; ?></h3>
                    <p>Most Common</p>
                </div>
            </div>
        </div>
        
        <!-- =========================
        PART 10: SEARCH AND FILTER CONTROLS
        ========================= -->
        <div class="filters">
            <!-- Search by user name -->
            <input type="text" id="searchInput" class="filter-input" placeholder="Search by user or disease...">
            
            <!-- Filter by disease name dropdown -->
            <select id="diseaseFilter" class="filter-select">
                <option value="">All Diseases</option>
                <?php
                // Get all unique disease names for the dropdown
                $diseases = $pdo->query("SELECT DISTINCT disease_name FROM plant_scans WHERE disease_name IS NOT NULL ORDER BY disease_name")->fetchAll();
                foreach ($diseases as $d) {
                    echo "<option value=\"" . htmlspecialchars($d['disease_name']) . "\">" . htmlspecialchars($d['disease_name']) . "</option>";
                }
                ?>
            </select>
        </div>
        
        <!-- =========================
        PART 11: SCANS TABLE
        ========================= -->
        <div class="table-container">
            <?php if ($total > 0): ?>
            <table id="scansTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Plant</th>
                        <th>Disease</th>
                        <th>Confidence</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($scans as $scan): 
                        // Determine confidence badge class based on score
                        $confidence_class = 'badge-medium'; // Default yellow
                        if ($scan['confidence_score'] >= 80) {
                            $confidence_class = 'badge-high'; // Green for high
                        } elseif ($scan['confidence_score'] <= 50) {
                            $confidence_class = 'badge-low'; // Red for low
                        }
                        
                        // Create lowercase versions for searching (stored in data attributes)
                        $search_user = strtolower($scan['first_name'] . ' ' . $scan['last_name']);
                        $search_disease = strtolower($scan['disease_name'] ?? '');
                    ?>
                    <tr class="scan-row" 
                        data-user="<?php echo $search_user; ?>" 
                        data-disease="<?php echo $search_disease; ?>">
                        
                        <!-- Scan ID -->
                        <td>#<?php echo $scan['id']; ?></td>
                        
                        <!-- User Full Name -->
                        <td><?php echo htmlspecialchars($scan['first_name'] . ' ' . $scan['last_name']); ?></td>
                        
                        <!-- Plant Name/Label -->
                        <td><?php echo htmlspecialchars($scan['plant_name'] ?? 'Unknown'); ?></td>
                        
                        <!-- Disease Name -->
                        <td><?php echo htmlspecialchars($scan['disease_name'] ?? 'Unknown'); ?></td>
                        
                        <!-- Confidence Score with color badge -->
                        <td>
                            <span class="badge <?php echo $confidence_class; ?>">
                                <?php echo $scan['confidence_score']; ?>%
                            </span>
                        </td>
                        
                        <!-- Scan Date/Time -->
                        <td><?php echo date('M j, Y H:i', strtotime($scan['scanned_at'])); ?></td>
                        
                        <!-- Action Buttons -->
                        <td>
                            <!-- View Scan (opens in new tab) -->
                            <a href="../html/result.php?id=<?php echo $scan['id']; ?>" target="_blank" class="action-btn view-btn" title="View Scan">
                                <i class="fas fa-eye"></i>
                            </a>
                            
                            <!-- Delete Scan (with confirmation) -->
                            <a href="?delete=<?php echo $scan['id']; ?>" class="action-btn delete-btn" title="Delete Scan" onclick="return confirm('Are you sure you want to delete this scan? This action cannot be undone.')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <!-- No scans found message -->
                <p style="text-align: center; padding: 50px; color: #666;">
                    <i class="fas fa-camera" style="font-size: 3rem; color: #ccc; margin-bottom: 15px; display: block;"></i>
                    No scans found in the database.
                </p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- =========================
    PART 12: JAVASCRIPT FOR FILTERING
    ========================= -->
    <script>
        // Get DOM elements
        const searchInput = document.getElementById('searchInput');
        const diseaseFilter = document.getElementById('diseaseFilter');
        const scanRows = document.querySelectorAll('.scan-row');
        
        /**
         * Filter scans based on search input and disease dropdown
         * Hides rows that don't match both criteria
         */
        function filterScans() {
            const searchTerm = searchInput.value.toLowerCase();
            const diseaseTerm = diseaseFilter.value.toLowerCase();
            
            // Loop through each scan row
            scanRows.forEach(row => {
                let show = true;
                
                // Apply search filter (if search term exists)
                if (searchTerm) {
                    const userName = row.dataset.user || '';
                    if (!userName.includes(searchTerm)) {
                        show = false; // Hide if user name doesn't match
                    }
                }
                
                // Apply disease filter (if disease selected)
                if (diseaseTerm) {
                    const disease = row.dataset.disease || '';
                    if (!disease.includes(diseaseTerm)) {
                        show = false; // Hide if disease doesn't match
                    }
                }
                
                // Show or hide the row based on filter results
                row.style.display = show ? '' : 'none';
            });
        }
        
        // Event listeners for real-time filtering
        searchInput.addEventListener('keyup', filterScans);      // Filter as user types
        diseaseFilter.addEventListener('change', filterScans);   // Filter when dropdown changes
    </script>
</body>
</html>