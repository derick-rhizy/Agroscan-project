<?php
// =========================
// DISEASE-DETAILS-MANAGER.PHP - Admin Disease Management
// =========================
// WHAT THIS FILE DOES:
// 1. Allows admin to manage detailed information for each disease
// 2. Shows a list of all diseases to choose from
// 3. Provides forms to edit basic information (name, type, severity, etc.)
// 4. Allows adding/removing symptoms, prevention tips, and similar diseases
// 5. Handles all form submissions for updating disease data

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
// PART 2: HANDLE FORM SUBMISSIONS
// =========================

// Check if form was submitted using POST method
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // =========================
    // Update basic disease field (name, scientific name, type, etc.)
    // =========================
    if (isset($_POST['update_disease'])) {
        $disease_id = $_POST['disease_id'];
        $field = $_POST['field'];      // Which field to update (e.g., 'name', 'category')
        $value = $_POST['value'];       // New value for that field
        
        // Update the specific field - WARNING: $field is interpolated directly into SQL
        // This could be vulnerable to SQL injection if not validated
        // Consider adding a whitelist of allowed fields
        $stmt = $pdo->prepare("UPDATE diseases SET $field = ? WHERE id = ?");
        $stmt->execute([$value, $disease_id]);
        
        $_SESSION['success'] = "Disease updated successfully";
        header("Location: disease-details-manager.php?id=" . $disease_id);
        exit();
    }
    
    // =========================
    // Add a new symptom
    // =========================
    if (isset($_POST['add_symptom'])) {
        $disease_id = $_POST['disease_id'];
        $new_symptom = trim($_POST['new_symptom']);
        
        // Get current symptoms from database
        $stmt = $pdo->prepare("SELECT symptoms FROM diseases WHERE id = ?");
        $stmt->execute([$disease_id]);
        $disease = $stmt->fetch();
        
        // Split symptoms by newline into an array
        $symptoms = explode("\n", trim($disease['symptoms'] ?? ''));
        
        // Add new symptom to array
        if ($symptoms[0] != '') {
            $symptoms[] = $new_symptom;  // Add to existing array
        } else {
            $symptoms = [$new_symptom];   // Create new array with first symptom
        }
        
        // Join array back into newline-separated string
        $updated = implode("\n", $symptoms);
        
        // Update database
        $stmt = $pdo->prepare("UPDATE diseases SET symptoms = ? WHERE id = ?");
        $stmt->execute([$updated, $disease_id]);
        
        $_SESSION['success'] = "Symptom added";
        header("Location: disease-details-manager.php?id=" . $disease_id);
        exit();
    }
    
    // =========================
    // Delete a symptom by index
    // =========================
    if (isset($_POST['delete_symptom'])) {
        $disease_id = $_POST['disease_id'];
        $index = (int)$_POST['index'];  // Which symptom to delete (0-based)
        
        // Get current symptoms
        $stmt = $pdo->prepare("SELECT symptoms FROM diseases WHERE id = ?");
        $stmt->execute([$disease_id]);
        $disease = $stmt->fetch();
        
        // Split into array
        $symptoms = explode("\n", trim($disease['symptoms'] ?? ''));
        
        // Remove the symptom at specified index
        if (isset($symptoms[$index])) {
            array_splice($symptoms, $index, 1);
        }
        
        // Join back into string
        $updated = implode("\n", $symptoms);
        
        // Update database
        $stmt = $pdo->prepare("UPDATE diseases SET symptoms = ? WHERE id = ?");
        $stmt->execute([$updated, $disease_id]);
        
        $_SESSION['success'] = "Symptom deleted";
        header("Location: disease-details-manager.php?id=" . $disease_id);
        exit();
    }
    
    // =========================
    // Add a new prevention tip
    // =========================
    if (isset($_POST['add_prevention_item'])) {
        $disease_id = $_POST['disease_id'];
        $item_text = trim($_POST['item_text']);
        
        // Get current prevention tips
        $stmt = $pdo->prepare("SELECT prevention FROM diseases WHERE id = ?");
        $stmt->execute([$disease_id]);
        $disease = $stmt->fetch();
        
        // Split into array
        $prevention = explode("\n", trim($disease['prevention'] ?? ''));
        
        // Add new tip
        if ($prevention[0] != '') {
            $prevention[] = $item_text;
        } else {
            $prevention = [$item_text];
        }
        
        // Join back into string
        $updated = implode("\n", $prevention);
        
        // Update database
        $stmt = $pdo->prepare("UPDATE diseases SET prevention = ? WHERE id = ?");
        $stmt->execute([$updated, $disease_id]);
        
        $_SESSION['success'] = "Prevention tip added";
        header("Location: disease-details-manager.php?id=" . $disease_id);
        exit();
    }
    
    // =========================
    // Delete a prevention tip by index
    // =========================
    if (isset($_POST['delete_prevention_item'])) {
        $disease_id = $_POST['disease_id'];
        $index = (int)$_POST['index'];
        
        // Get current prevention tips
        $stmt = $pdo->prepare("SELECT prevention FROM diseases WHERE id = ?");
        $stmt->execute([$disease_id]);
        $disease = $stmt->fetch();
        
        // Split into array
        $prevention = explode("\n", trim($disease['prevention'] ?? ''));
        
        // Remove tip at specified index
        if (isset($prevention[$index])) {
            array_splice($prevention, $index, 1);
        }
        
        // Join back into string
        $updated = implode("\n", $prevention);
        
        // Update database
        $stmt = $pdo->prepare("UPDATE diseases SET prevention = ? WHERE id = ?");
        $stmt->execute([$updated, $disease_id]);
        
        $_SESSION['success'] = "Prevention tip deleted";
        header("Location: disease-details-manager.php?id=" . $disease_id);
        exit();
    }
    
    // =========================
    // Add a similar disease (JSON format)
    // =========================
    if (isset($_POST['add_similar_disease'])) {
        $disease_id = $_POST['disease_id'];
        $similar_name = trim($_POST['similar_name']);
        $similar_url = trim($_POST['similar_url']);
        $similar_desc = trim($_POST['similar_description']);
        
        // Get current similar diseases (stored as JSON)
        $stmt = $pdo->prepare("SELECT similar_diseases FROM diseases WHERE id = ?");
        $stmt->execute([$disease_id]);
        $disease = $stmt->fetch();
        
        // Decode JSON to PHP array (empty array if null)
        $similar = json_decode($disease['similar_diseases'] ?? '[]', true);
        
        // Add new similar disease
        $similar[] = [
            'name' => $similar_name,
            'url' => $similar_url,
            'description' => $similar_desc
        ];
        
        // Encode back to JSON and update
        $stmt = $pdo->prepare("UPDATE diseases SET similar_diseases = ? WHERE id = ?");
        $stmt->execute([json_encode($similar), $disease_id]);
        
        $_SESSION['success'] = "Similar disease added";
        header("Location: disease-details-manager.php?id=" . $disease_id);
        exit();
    }
    
    // =========================
    // Delete a similar disease by index
    // =========================
    if (isset($_POST['delete_similar_disease'])) {
        $disease_id = $_POST['disease_id'];
        $index = (int)$_POST['index'];
        
        // Get current similar diseases
        $stmt = $pdo->prepare("SELECT similar_diseases FROM diseases WHERE id = ?");
        $stmt->execute([$disease_id]);
        $disease = $stmt->fetch();
        
        // Decode JSON to array
        $similar = json_decode($disease['similar_diseases'] ?? '[]', true);
        
        // Remove at specified index
        if (isset($similar[$index])) {
            array_splice($similar, $index, 1);
        }
        
        // Encode back to JSON and update
        $stmt = $pdo->prepare("UPDATE diseases SET similar_diseases = ? WHERE id = ?");
        $stmt->execute([json_encode($similar), $disease_id]);
        
        $_SESSION['success'] = "Similar disease deleted";
        header("Location: disease-details-manager.php?id=" . $disease_id);
        exit();
    }
}

// =========================
// PART 3: GET DISEASE ID FROM URL
// =========================

// Get disease ID from URL parameter (e.g., ?id=5)
$disease_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($disease_id === 0) {
    // No ID provided - show list of all diseases to choose from
    $diseases = $pdo->query("SELECT id, name, image_path FROM diseases ORDER BY name")->fetchAll();
} else {
    // ID provided - fetch details for specific disease
    $stmt = $pdo->prepare("SELECT * FROM diseases WHERE id = ?");
    $stmt->execute([$disease_id]);
    $disease = $stmt->fetch();
    
    // If disease not found, redirect back to list
    if (!$disease) {
        header("Location: disease-details-manager.php");
        exit();
    }
    
    // Parse multi-line text fields into arrays for display
    // array_filter removes empty lines
    $symptoms = array_filter(explode("\n", trim($disease['symptoms'] ?? '')));
    $prevention = array_filter(explode("\n", trim($disease['prevention'] ?? '')));
    
    // Similar diseases are stored as JSON - decode to array
    $similar_diseases = json_decode($disease['similar_diseases'] ?? '[]', true);
}

// =========================
// PART 4: GET SESSION MESSAGES
// =========================
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']); // Clear after displaying
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Disease Details Manager - AgroScan Admin</title>
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- =========================
    PART 5: CSS STYLES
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
        
        /* ===== DISEASE LIST GRID ===== */
        .disease-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .disease-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-decoration: none;
            color: inherit;
            transition: all 0.3s;
            border-left: 4px solid #27ae60;
        }
        
        .disease-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .disease-card h3 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .disease-card p {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* ===== DETAIL SECTIONS ===== */
        .detail-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #27ae60;
        }
        
        .section-header h2 {
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Info grid for basic fields (2 columns) */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .info-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
        }
        
        .info-item label {
            display: block;
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }
        
        .info-item .value {
            color: #333;
            font-weight: 500;
            line-height: 1.5;
        }
        
        /* Inline edit form */
        .edit-form {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        .edit-form input,
        .edit-form textarea,
        .edit-form select {
            flex: 1;
            padding: 8px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
        }
        
        .edit-form button {
            padding: 8px 15px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        /* Lists for symptoms, prevention, etc. */
        .items-list {
            list-style: none;
            margin-bottom: 15px;
        }
        
        .items-list li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background: #f8f9fa;
            margin-bottom: 5px;
            border-radius: 5px;
        }
        
        .delete-item {
            color: #e74c3c;
            cursor: pointer;
            background: none;
            border: none;
            font-size: 1rem;
        }
        
        /* Add new item form */
        .add-form {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .add-form input,
        .add-form select,
        .add-form textarea {
            flex: 1;
            padding: 8px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
        }
        
        .add-form button {
            padding: 8px 20px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        /* Back link */
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #27ae60;
            text-decoration: none;
        }
        
        .back-link:hover {
            text-decoration: underline;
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
            
            .info-grid {
                grid-template-columns: 1fr; /* Stack on mobile */
            }
            
            .edit-form,
            .add-form {
                flex-direction: column; /* Stack on mobile */
            }
        }
    </style>
</head>
<body>
    <!-- =========================
    PART 6: SIDEBAR NAVIGATION
    ========================= -->
    <div class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-leaf"></i>
            <h2>AgroScan</h2>
            <p>Admin Panel</p>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard.php" class="menu-item"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
            <a href="users.php" class="menu-item"><i class="fas fa-users"></i><span>Users</span></a>
            <a href="scans.php" class="menu-item"><i class="fas fa-camera"></i><span>Scans</span></a>
            <a href="diseases.php" class="menu-item"><i class="fas fa-leaf"></i><span>Diseases</span></a>
            <a href="disease-details-manager.php" class="menu-item active"><i class="fas fa-file-medical"></i><span>Disease Details</span></a>
            <a href="reviews.php" class="menu-item"><i class="fas fa-star"></i><span>Reviews</span></a>
            <a href="messages.php" class="menu-item"><i class="fas fa-envelope"></i><span>Messages</span></a>
        </div>
    </div>
    
    <!-- =========================
    PART 7: MAIN CONTENT
    ========================= -->
    <div class="main-content">
        
        <!-- =========================
        PART 8: TOP BAR
        ========================= -->
        <div class="top-bar">
            <div class="page-title">
                <h1><i class="fas fa-file-medical"></i> Disease Details Manager</h1>
            </div>
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span><?php echo $_SESSION['admin_name']; ?> (<?php echo $_SESSION['admin_role']; ?>)</span>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <!-- =========================
        PART 9: SUCCESS/ERROR MESSAGES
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
        PART 10: MAIN CONTENT - TWO POSSIBLE VIEWS
        ========================= -->
        
        <?php if ($disease_id === 0): ?>
            <!-- =========================
            VIEW 1: DISEASE SELECTION LIST
            ========================= -->
            <h2 style="margin-bottom: 20px;">Select a Disease to Manage Details</h2>
            <div class="disease-grid">
                <?php foreach ($diseases as $d): ?>
                <a href="?id=<?php echo $d['id']; ?>" class="disease-card">
                    <h3><?php echo htmlspecialchars($d['name']); ?></h3>
                    <p>Click to manage all details</p>
                </a>
                <?php endforeach; ?>
            </div>
            
        <?php else: ?>
            <!-- =========================
            VIEW 2: DETAILED MANAGEMENT FOR ONE DISEASE
            ========================= -->
            
            <!-- Back to list link -->
            <a href="disease-details-manager.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Disease List
            </a>
            
            <!-- =========================
            SECTION 1: BASIC INFORMATION
            ========================= -->
            <div class="detail-section">
                <div class="section-header">
                    <h2><i class="fas fa-info-circle"></i> Basic Information</h2>
                </div>
                
                <div class="info-grid">
                    <!-- Disease Name -->
                    <div class="info-item">
                        <label>Disease Name</label>
                        <div class="value"><?php echo htmlspecialchars($disease['name']); ?></div>
                        <form method="POST" class="edit-form">
                            <input type="hidden" name="disease_id" value="<?php echo $disease_id; ?>">
                            <input type="hidden" name="field" value="name">
                            <input type="text" name="value" value="<?php echo htmlspecialchars($disease['name']); ?>" required>
                            <button type="submit" name="update_disease">Update</button>
                        </form>
                    </div>
                    
                    <!-- Scientific Name -->
                    <div class="info-item">
                        <label>Scientific Name</label>
                        <div class="value"><?php echo htmlspecialchars($disease['scientific_name'] ?? 'Not set'); ?></div>
                        <form method="POST" class="edit-form">
                            <input type="hidden" name="disease_id" value="<?php echo $disease_id; ?>">
                            <input type="hidden" name="field" value="scientific_name">
                            <input type="text" name="value" value="<?php echo htmlspecialchars($disease['scientific_name'] ?? ''); ?>">
                            <button type="submit" name="update_disease">Update</button>
                        </form>
                    </div>
                    
                    <!-- Category/Type -->
                    <div class="info-item">
                        <label>Disease Type</label>
                        <div class="value"><?php echo htmlspecialchars($disease['category'] ?? 'Not set'); ?></div>
                        <form method="POST" class="edit-form">
                            <input type="hidden" name="disease_id" value="<?php echo $disease_id; ?>">
                            <input type="hidden" name="field" value="category">
                            <select name="value">
                                <option value="">Select Type</option>
                                <option value="fungal" <?php echo ($disease['category'] == 'fungal') ? 'selected' : ''; ?>>Fungal</option>
                                <option value="bacterial" <?php echo ($disease['category'] == 'bacterial') ? 'selected' : ''; ?>>Bacterial</option>
                                <option value="viral" <?php echo ($disease['category'] == 'viral') ? 'selected' : ''; ?>>Viral</option>
                                <option value="oomycete" <?php echo ($disease['category'] == 'oomycete') ? 'selected' : ''; ?>>Oomycete</option>
                            </select>
                            <button type="submit" name="update_disease">Update</button>
                        </form>
                    </div>
                    
                    <!-- Severity -->
                    <div class="info-item">
                        <label>Severity</label>
                        <div class="value"><?php echo htmlspecialchars($disease['severity'] ?? 'Not set'); ?></div>
                        <form method="POST" class="edit-form">
                            <input type="hidden" name="disease_id" value="<?php echo $disease_id; ?>">
                            <input type="hidden" name="field" value="severity">
                            <select name="value">
                                <option value="low" <?php echo ($disease['severity'] == 'low') ? 'selected' : ''; ?>>Low</option>
                                <option value="medium" <?php echo ($disease['severity'] == 'medium') ? 'selected' : ''; ?>>Medium</option>
                                <option value="high" <?php echo ($disease['severity'] == 'high') ? 'selected' : ''; ?>>High</option>
                            </select>
                            <button type="submit" name="update_disease">Update</button>
                        </form>
                    </div>
                    
                    <!-- Affected Plants -->
                    <div class="info-item">
                        <label>Affected Plants</label>
                        <div class="value"><?php echo htmlspecialchars($disease['affected_plants'] ?? 'Not set'); ?></div>
                        <form method="POST" class="edit-form">
                            <input type="hidden" name="disease_id" value="<?php echo $disease_id; ?>">
                            <input type="hidden" name="field" value="affected_plants">
                            <input type="text" name="value" value="<?php echo htmlspecialchars($disease['affected_plants'] ?? ''); ?>">
                            <button type="submit" name="update_disease">Update</button>
                        </form>
                    </div>
                    
                    <!-- Image Path -->
                    <div class="info-item">
                        <label>Image Path</label>
                        <div class="value"><?php echo htmlspecialchars($disease['image_path'] ?? 'Not set'); ?></div>
                        <form method="POST" class="edit-form">
                            <input type="hidden" name="disease_id" value="<?php echo $disease_id; ?>">
                            <input type="hidden" name="field" value="image_path">
                            <input type="text" name="value" value="<?php echo htmlspecialchars($disease['image_path'] ?? ''); ?>">
                            <button type="submit" name="update_disease">Update</button>
                        </form>
                    </div>
                </div>
                
                <!-- Description (full width) -->
                <div class="info-item" style="margin-top: 20px;">
                    <label>Description</label>
                    <div class="value"><?php echo nl2br(htmlspecialchars($disease['description'] ?? 'Not set')); ?></div>
                    <form method="POST" class="edit-form">
                        <input type="hidden" name="disease_id" value="<?php echo $disease_id; ?>">
                        <input type="hidden" name="field" value="description">
                        <textarea name="value" rows="4"><?php echo htmlspecialchars($disease['description'] ?? ''); ?></textarea>
                        <button type="submit" name="update_disease">Update</button>
                    </form>
                </div>
            </div>
            
            <!-- =========================
            SECTION 2: SYMPTOMS
            ========================= -->
            <div class="detail-section">
                <div class="section-header">
                    <h2><i class="fas fa-exclamation-triangle"></i> Symptoms</h2>
                </div>
                
                <!-- List existing symptoms -->
                <?php if (!empty($symptoms)): ?>
                <ul class="items-list">
                    <?php foreach ($symptoms as $index => $symptom): ?>
                    <li>
                        <?php echo htmlspecialchars($symptom); ?>
                        <!-- Delete button for each symptom -->
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="disease_id" value="<?php echo $disease_id; ?>">
                            <input type="hidden" name="index" value="<?php echo $index; ?>">
                            <button type="submit" name="delete_symptom" class="delete-item" onclick="return confirm('Delete this symptom?')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                
                <!-- Form to add new symptom -->
                <form method="POST" class="add-form">
                    <input type="hidden" name="disease_id" value="<?php echo $disease_id; ?>">
                    <input type="text" name="new_symptom" placeholder="New symptom" required>
                    <button type="submit" name="add_symptom">Add Symptom</button>
                </form>
            </div>
            
            <!-- =========================
            SECTION 3: PREVENTION TIPS
            ========================= -->
            <div class="detail-section">
                <div class="section-header">
                    <h2><i class="fas fa-shield-alt"></i> Prevention Tips</h2>
                </div>
                
                <!-- List existing prevention tips -->
                <?php if (!empty($prevention)): ?>
                <ul class="items-list">
                    <?php foreach ($prevention as $index => $item): ?>
                    <li>
                        <?php echo htmlspecialchars($item); ?>
                        <!-- Delete button for each tip -->
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="disease_id" value="<?php echo $disease_id; ?>">
                            <input type="hidden" name="index" value="<?php echo $index; ?>">
                            <button type="submit" name="delete_prevention_item" class="delete-item" onclick="return confirm('Delete this prevention tip?')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                
                <!-- Form to add new prevention tip -->
                <form method="POST" class="add-form">
                    <input type="hidden" name="disease_id" value="<?php echo $disease_id; ?>">
                    <input type="text" name="item_text" placeholder="New prevention tip" required>
                    <button type="submit" name="add_prevention_item">Add Prevention Tip</button>
                </form>
            </div>
            
            <!-- =========================
            SECTION 4: SIMILAR DISEASES
            ========================= -->
            <div class="detail-section">
                <div class="section-header">
                    <h2><i class="fas fa-search"></i> Similar Diseases</h2>
                </div>
                
                <!-- List existing similar diseases -->
                <?php if (!empty($similar_diseases)): ?>
                <ul class="items-list">
                    <?php foreach ($similar_diseases as $index => $sim): ?>
                    <li>
                        <div>
                            <strong><?php echo htmlspecialchars($sim['name']); ?></strong><br>
                            <small>URL: <?php echo htmlspecialchars($sim['url']); ?></small><br>
                            <small><?php echo htmlspecialchars($sim['description']); ?></small>
                        </div>
                        <!-- Delete button for each similar disease -->
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="disease_id" value="<?php echo $disease_id; ?>">
                            <input type="hidden" name="index" value="<?php echo $index; ?>">
                            <button type="submit" name="delete_similar_disease" class="delete-item" onclick="return confirm('Delete this similar disease?')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                
                <!-- Form to add new similar disease -->
                <form method="POST" class="add-form" style="flex-wrap: wrap;">
                    <input type="hidden" name="disease_id" value="<?php echo $disease_id; ?>">
                    <input type="text" name="similar_name" placeholder="Disease name" required style="flex: 1 1 200px;">
                    <input type="text" name="similar_url" placeholder="URL slug (e.g., early-blight)" required style="flex: 1 1 200px;">
                    <input type="text" name="similar_description" placeholder="Brief description" required style="flex: 2 1 300px;">
                    <button type="submit" name="add_similar_disease">Add Similar Disease</button>
                </form>
            </div>
            
        <?php endif; ?>
    </div>
</body>
</html>