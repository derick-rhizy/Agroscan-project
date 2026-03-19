<?php
// =========================
// SCAN.PHP - Plant scan page (in html/ folder)
// =========================
// WHAT THIS FILE DOES:
// 1. Provides an interface for users to upload plant images
// 2. Requires user to be logged in
// 3. Displays the user's 3 most recent scans
// 4. Loads TensorFlow.js and Teachable Machine for AI analysis
// 5. Includes scan.js which handles the actual AI prediction

// =========================
// PART 1: SESSION MANAGEMENT
// =========================
// Start a session to access user login information
session_start();

// =========================
// PART 2: LOAD CONFIGURATION FILES
// =========================
// Note the '../' paths because this file is in the 'html/' subfolder
require_once '../config/config.php';  // Site settings (BASE_URL, etc.)
require_once '../config/db.php';       // Database connection (creates $pdo object)

// =========================
// PART 3: CHECK IF USER IS LOGGED IN
// =========================
// If not logged in, redirect to login page with error message
if (!isset($_SESSION['user_id'])) {
    $_SESSION['login_error'] = "Please login first to access the scan feature.";
    header("Location: ../auth/login.php");
    exit(); // Stop the script immediately
}

// Get the logged-in user's ID for later use (e.g., recent scans)
$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan Plant - AgroScan</title>
    
    <!-- Font Awesome Icons - provides all icons used on the page -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- =========================
    PART 4: CSS FILES
    ========================= -->
    <!-- Note the '../' paths because this file is in the 'html/' subfolder -->
    <link rel="stylesheet" href="../css/header.css">  <!-- Navigation menu styles -->
    <link rel="stylesheet" href="../css/scan.css">    <!-- Scan page specific styles -->
    <link rel="stylesheet" href="../css/footer.css">  <!-- Footer styles -->
</head>
<body>
    <!-- =========================
    PART 5: HEADER (navigation menu)
    ========================= -->
    <!-- Note the '../' path because this file is in the 'html/' subfolder -->
    <?php include '../includes/header.php'; ?>

    <main>
        <!-- =========================
        PART 6: PAGE HEADER
        ========================= -->
        <div class="page-header">
            <h1 class="page-title">Scan Your Plant</h1>
            <p class="page-description">Upload a clear photo of the affected plant leaf for AI-powered disease detection</p>
        </div>

        <!-- =========================
        PART 7: USER INFO (shows who's logged in)
        ========================= -->
        <div class="user-info" style="background: #e8f5e9; padding: 15px; border-radius: 10px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px; color: #2c3e50; max-width: 800px; margin-left: auto; margin-right: auto;">
            <i class="fas fa-user-circle" style="font-size: 2rem; color: #27ae60;"></i>
            <div>
                <strong>Logged in as:</strong> <?php echo htmlspecialchars($_SESSION['user_name']); ?><br>
                <small><?php echo htmlspecialchars($_SESSION['user_email']); ?></small>
            </div>
        </div>

        <!-- =========================
        PART 8: MAIN SCAN CONTAINER
        ========================= -->
        <div class="scan-container">
            
            <!-- =========================
            PART 9: UPLOAD AREA
            ========================= -->
            <!-- This is the drag & drop zone for image upload -->
            <div class="upload-area" id="uploadArea">
                <i class="fas fa-cloud-upload-alt upload-icon"></i>
                <h3 class="upload-title">Drag & Drop or Click to Upload</h3>
                <p class="upload-hint">Supported formats: JPG, PNG, JPEG (Max: 10MB)</p>
                
                <!-- Hidden file input (triggered by clicking the upload area) -->
                <input type="file" class="file-input" id="fileInput" accept="image/*">
                
                <!-- Browse button as alternative to drag & drop -->
                <div class="browse-button" id="browseButton">
                    <i class="fas fa-folder-open"></i> Select Image
                </div>
            </div>

            <!-- =========================
            PART 10: PREVIEW CONTAINER
            ========================= -->
            <!-- Hidden by default, shows after user selects an image -->
            <div class="preview-container hidden" id="previewContainer">
                <img src="" alt="Preview" class="preview-image" id="previewImage">
                <button class="remove-button" id="removeButton">
                    <i class="fas fa-times"></i> Remove
                </button>
            </div>

            <!-- =========================
            PART 11: ANALYSIS STATUS
            ========================= -->
            <!-- Hidden by default, shows during AI analysis -->
            <div class="analysis-status hidden" id="analysisStatus">
                <div class="status-loader">
                    <i class="fas fa-spinner fa-spin"></i> <!-- Spinning icon -->
                </div>
                <p class="status-text">Analyzing your plant...</p>
                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill"></div> <!-- Fills up as analysis progresses -->
                </div>
            </div>

            <!-- =========================
            PART 12: SCAN BUTTON
            ========================= -->
            <!-- Disabled until an image is uploaded -->
            <button class="scan-button" id="scanButton" disabled>
                <i class="fas fa-search"></i> Analyze Plant
            </button>

            <!-- =========================
            PART 13: TIPS FOR BETTER RESULTS
            ========================= -->
            <div class="tips-container">
                <h3 class="tips-title">
                    <i class="fas fa-lightbulb"></i> Tips for Best Results:
                </h3>
                <ul class="tips-list">
                    <li class="tip-item">Take photo in natural lighting</li>
                    <li class="tip-item">Focus on the affected area</li>
                    <li class="tip-item">Include both healthy and diseased tissue</li>
                    <li class="tip-item">Avoid blurry or dark images</li>
                    <li class="tip-item">Ensure the leaf is clean and dry</li>
                    <li class="tip-item">Take multiple angles if possible</li>
                </ul>
            </div>
        </div>

        <!-- =========================
        PART 14: RECENT SCANS SECTION
        ========================= -->
        <?php
        // Get the user's 3 most recent scans from the database
        $recent_stmt = $pdo->prepare("SELECT * FROM plant_scans WHERE user_id = ? ORDER BY scanned_at DESC LIMIT 3");
        $recent_stmt->execute([$_SESSION['user_id']]);
        $recent_scans = $recent_stmt->fetchAll();

        // Only show this section if there are recent scans
        if (count($recent_scans) > 0):
        ?>
        <div class="recent-scans">
            <h2 class="recent-title">Your Recent Scans</h2>
            <div class="scans-grid">
                
                <?php foreach ($recent_scans as $scan): ?>
                <div class="scan-history-card">
                    <!-- Scan image -->
                    <img src="<?php echo $scan['image_path'] ?? '../images/placeholder.jpg'; ?>" 
                         alt="Recent scan" 
                         class="scan-thumbnail"
                         onerror="this.src='https://via.placeholder.com/70x70?text=Plant'">
                    
                    <!-- Scan information -->
                    <div class="scan-info">
                        <!-- Leaf condition (Affected/Unaffected) -->
                        <h4 class="scan-plant"><?php echo htmlspecialchars($scan['leaf_condition'] ?? 'Unknown'); ?></h4>
                        <!-- Disease name -->
                        <p class="scan-result"><?php echo htmlspecialchars($scan['disease_name'] ?? 'Processing'); ?></p>
                        <!-- Scan date (formatted as "Mar 19, 2026") -->
                        <p class="scan-date"><?php echo date('M j, Y', strtotime($scan['scanned_at'])); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <!-- =========================
    PART 15: FOOTER
    ========================= -->
    <!-- Note the '../' path because this file is in the 'html/' subfolder -->
    <?php include '../includes/footer.php'; ?>
    
    <!-- =========================
    PART 16: JAVASCRIPT LIBRARIES
    ========================= -->
    <!-- TensorFlow.js - Machine learning library for running AI models in browser -->
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs@2.0.0/dist/tf.min.js"></script>
    
    <!-- Teachable Machine - Library for loading and using Teachable Machine models -->
    <script src="https://cdn.jsdelivr.net/npm/@teachablemachine/image@0.8/dist/teachablemachine-image.min.js"></script>
    
    <!-- =========================
    PART 17: CUSTOM JAVASCRIPT FILES
    ========================= -->
    <!-- ai-disease-data.js - Contains database of disease information (fallback) -->
    <script src="../js/ai-disease-data.js"></script>
    
    <!-- scan.js - Main scan logic (handles image upload, AI prediction, etc.) -->
    <script src="../js/scan.js"></script>
</body>
</html>