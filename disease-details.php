<?php
// =========================
// DISEASE-DETAILS.PHP - Detailed information about one disease
// =========================
// WHAT THIS FILE DOES:
// 1. Gets a disease ID from the URL (disease-details.php?id=5)
// 2. Fetches that disease's details from the database
// 3. Displays all information (name, symptoms, treatment, etc.)
// 4. Shows a "Scan Now" button to encourage action

// =========================
// PART 1: PHP SETUP
// =========================

// Start a session to check if user is logged in
// This affects what the header shows (login buttons vs user menu)
session_start();

// Load configuration files
require_once '../config/config.php';  // Site settings (BASE_URL)
require_once '../config/db.php';       // Database connection

// =========================
// PART 2: GET DISEASE ID FROM URL
// =========================

// Check if 'id' is in the URL (e.g., disease-details.php?id=5)
// (int) converts to integer for safety (prevents hacking)
// If no ID provided, default to 0
$disease_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// If ID is 0 (not provided or invalid), go back to diseases list
if ($disease_id === 0) {
    header("Location: diseases.php");
    exit(); // Stop the script
}

// =========================
// PART 3: FETCH DISEASE FROM DATABASE
// =========================

// Prepare SQL to get the disease with this ID
// The ? is a placeholder for safety (prevents SQL injection)
$stmt = $pdo->prepare("SELECT * FROM diseases WHERE id = ?");

// Execute with the disease ID
$stmt->execute([$disease_id]);

// Fetch the result as an associative array
// $disease now contains all the disease data
$disease = $stmt->fetch();

// If no disease found with that ID, go back to diseases list
if (!$disease) {
    header("Location: diseases.php");
    exit();
}

// =========================
// PART 4: PARSE TEXT DATA INTO ARRAYS
// =========================
// In the database, symptoms, prevention, and treatment are stored
// as text with one item per line. We convert them to arrays.

// explode("\n", ...) splits the text at each new line
// trim() removes extra spaces at beginning and end
// array_filter() removes any empty lines

// Symptoms - one per line
$symptoms = array_filter(explode("\n", trim($disease['symptoms'] ?? '')));

// Prevention tips - one per line
$prevention = array_filter(explode("\n", trim($disease['prevention'] ?? '')));

// Treatment tips - one per line
$treatment = array_filter(explode("\n", trim($disease['treatment'] ?? '')));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Page title includes disease name for better SEO -->
    <title><?php echo htmlspecialchars($disease['name']); ?> - AgroScan</title>

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <!-- CSS files -->
    <link rel="stylesheet" href="../css/header.css">           <!-- Navigation styles -->
    <link rel="stylesheet" href="../css/disease-details.css">  <!-- This page's specific styles -->
    <link rel="stylesheet" href="../css/footer.css">           <!-- Footer styles -->
</head>
<body>
    <!-- =========================
    PART 5: HEADER (navigation menu)
    ========================= -->
    <?php include '../includes/header.php'; ?>

    <!-- =========================
    PART 6: MAIN CONTENT
    ========================= -->
    <main>
        <!-- =========================
        PART 7: BREADCRUMB NAVIGATION
        ========================= -->
        <!-- Shows users where they are: Home > Disease Library > Disease Name -->
        <div class="breadcrumb">
            <a href="../index.php" class="breadcrumb-link">Home</a>
            <i class="fas fa-chevron-right breadcrumb-separator"></i>
            <a href="diseases.php" class="breadcrumb-link">Disease Library</a>
            <i class="fas fa-chevron-right breadcrumb-separator"></i>
            <span class="breadcrumb-current"><?php echo htmlspecialchars($disease['name']); ?></span>
        </div>

        <!-- =========================
        PART 8: BACK BUTTON
        ========================= -->
        <div class="back-nav">
            <a href="diseases.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Disease Library
            </a>
        </div>

        <!-- =========================
        PART 9: MAIN DISEASE DETAIL CONTAINER
        ========================= -->
        <div class="disease-detail-container">
            
            <!-- =========================
            PART 10: HEADER SECTION (Title and badges)
            ========================= -->
            <div class="detail-header">
                <div class="title-section">
                    <!-- Disease name (e.g., "Early Blight") -->
                    <h1 class="disease-title"><?php echo htmlspecialchars($disease['name']); ?></h1>
                    
                    <!-- Scientific name (e.g., "Alternaria solani") -->
                    <p class="scientific-name"><?php echo htmlspecialchars($disease['scientific_name'] ?? 'Various species'); ?></p>
                </div>
                
                <!-- Badges (type and severity) -->
                <div class="header-badges">
                    <!-- Disease type badge (Fungal, Bacterial, etc.) -->
                    <span class="type-badge <?php echo strtolower($disease['category'] ?? 'unknown'); ?>">
                        <?php echo ucfirst($disease['category'] ?? 'Unknown'); ?>
                    </span>
                    
                    <!-- Severity badge (High, Medium, Low) -->
                    <span class="severity-badge <?php echo strtolower($disease['severity'] ?? 'medium'); ?>">
                        <?php echo ucfirst($disease['severity'] ?? 'Medium'); ?> Severity
                    </span>
                </div>
            </div>

            <!-- =========================
            PART 11: QUICK INFO CARDS (4 cards)
            ========================= -->
            <div class="quick-info-grid">
                
                <!-- Card 1: Affected Plants -->
                <div class="info-card">
                    <i class="fas fa-seedling"></i>
                    <div>
                        <span class="info-label">Affected Plants</span>
                        <span class="info-value"><?php echo htmlspecialchars($disease['affected_plants'] ?? 'Various plants'); ?></span>
                    </div>
                </div>
                
                <!-- Card 2: Optimal Conditions -->
                <div class="info-card">
                    <i class="fas fa-temperature-high"></i>
                    <div>
                        <span class="info-label">Optimal Conditions</span>
                        <span class="info-value"><?php echo htmlspecialchars($disease['optimal_conditions'] ?? 'Varies by region'); ?></span>
                    </div>
                </div>
                
                <!-- Card 3: Humidity Needs -->
                <div class="info-card">
                    <i class="fas fa-tint"></i>
                    <div>
                        <span class="info-label">Humidity Needs</span>
                        <span class="info-value"><?php echo htmlspecialchars($disease['humidity_needs'] ?? 'Moderate to high'); ?></span>
                    </div>
                </div>
                
                <!-- Card 4: Common Regions -->
                <div class="info-card">
                    <i class="fas fa-globe"></i>
                    <div>
                        <span class="info-label">Common Regions</span>
                        <span class="info-value"><?php echo htmlspecialchars($disease['common_regions'] ?? 'Worldwide'); ?></span>
                    </div>
                </div>
            </div>

            <!-- =========================
            PART 12: MAIN CONTENT GRID (2 columns)
            ========================= -->
            <div class="detail-grid">
                
                <!-- =========================
                PART 13: LEFT COLUMN - Image
                ========================= -->
                <div class="detail-left">
                    <div class="image-gallery">
                        <div class="main-image">
                            <!-- Disease image -->
                            <img src="../<?php echo $disease['image_path'] ?? 'images/placeholder.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($disease['name']); ?>"
                                 onerror="this.src='https://via.placeholder.com/500x300?text=<?php echo urlencode($disease['name']); ?>'">
                            <!-- onerror provides fallback if image doesn't load -->
                        </div>
                    </div>
                </div>

                <!-- =========================
                PART 14: RIGHT COLUMN - Text Information
                ========================= -->
                <div class="detail-right">
                    
                    <!-- =========================
                    PART 15: DESCRIPTION SECTION
                    ========================= -->
                    <div class="info-section">
                        <h3><i class="fas fa-info-circle"></i> Description</h3>
                        <p class="disease-description">
                            <?php 
                            // nl2br converts new lines to <br> tags for HTML display
                            echo nl2br(htmlspecialchars($disease['description'] ?? 'No description available.')); 
                            ?>
                        </p>
                    </div>

                    <!-- =========================
                    PART 16: SYMPTOMS SECTION (only if there are symptoms)
                    ========================= -->
                    <?php if (!empty($symptoms)): ?>
                    <div class="info-section">
                        <h3><i class="fas fa-exclamation-triangle"></i> Symptoms</h3>
                        <ul class="symptoms-list">
                            <!-- Loop through each symptom and display as list item -->
                            <?php foreach ($symptoms as $symptom): ?>
                                <li><?php echo htmlspecialchars($symptom); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <!-- =========================
                    PART 17: TREATMENT & PREVENTION SECTION
                    ========================= -->
                    <div class="prevention-section">
                        <h3><i class="fas fa-shield-alt"></i> Treatment & Prevention</h3>
                        
                        <div class="prevention-grid">
                            
                            <!-- Treatment card (only if there are treatments) -->
                            <?php if (!empty($treatment)): ?>
                            <div class="prevention-card">
                                <i class="fas fa-flask"></i>
                                <h4>Treatment</h4>
                                <ul>
                                    <?php foreach ($treatment as $tip): ?>
                                        <li><?php echo htmlspecialchars($tip); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Prevention card (only if there are prevention tips) -->
                            <?php if (!empty($prevention)): ?>
                            <div class="prevention-card">
                                <i class="fas fa-shield-alt"></i>
                                <h4>Prevention</h4>
                                <ul>
                                    <?php foreach ($prevention as $tip): ?>
                                        <li><?php echo htmlspecialchars($tip); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- =========================
            PART 18: CALL TO ACTION SECTION
            ========================= -->
            <div class="disease-cta">
                <div class="cta-content">
                    <h3>Think your plant has this disease?</h3>
                    <p>Use our AI scanner to get an instant, accurate diagnosis.</p>
                    <a href="scan.php" class="scan-now-btn">
                        <i class="fas fa-camera"></i> Scan Your Plant Now
                    </a>
                </div>
            </div>
        </div>
    </main>

    <!-- =========================
    PART 19: FOOTER
    ========================= -->
    <?php include '../includes/footer.php'; ?>
</body>
</html>