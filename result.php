<?php
// =========================
// RESULT.PHP - Scan results page
// =========================
// WHAT THIS FILE DOES:
// 1. Shows the results of a plant scan
// 2. Displays the image that was scanned
// 3. Shows disease name, confidence score, and details
// 4. Provides treatment and prevention information
// 5. Links to scan another plant or view history

// =========================
// PART 1: PHP SETUP AND SECURITY CHECKS
// =========================

// Start a session to access user login information
session_start();

// Load configuration files
require_once '../config/config.php';  // Site settings (BASE_URL)
require_once '../config/db.php';       // Database connection

// =========================
// PART 2: CHECK IF USER IS LOGGED IN
// =========================
// If not logged in, redirect to login page with error message
if (!isset($_SESSION['user_id'])) {
    $_SESSION['login_error'] = "Please login to view scan results";
    header("Location: ../auth/login.php");
    exit(); // Stop the script
}

// =========================
// PART 3: GET SCAN ID FROM URL
// =========================
// Get the scan ID from the URL (e.g., result.php?id=5)
// (int) converts to integer for safety (prevents hacking)
// If no ID provided, default to 0
$scan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Initialize variables
$scan = null;           // Will hold the scan data
$disease_info = null;   // Will hold additional disease info

// =========================
// PART 4: FETCH SCAN DATA FROM DATABASE
// =========================
if ($scan_id > 0) {
    // Prepare SQL to get the scan with this ID
    // Must match both ID AND user_id (so users can only see their own scans)
    $stmt = $pdo->prepare("SELECT * FROM plant_scans WHERE id = ? AND user_id = ?");
    $stmt->execute([$scan_id, $_SESSION['user_id']]);
    $scan = $stmt->fetch(); // Get the scan data
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan Results - AgroScan</title>

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <!-- CSS Files -->
    <link rel="stylesheet" href="../css/header.css">   <!-- Navigation styles -->
    <link rel="stylesheet" href="../css/result.css">    <!-- This page's specific styles -->
    <link rel="stylesheet" href="../css/footer.css">    <!-- Footer styles -->

    <!-- =========================
    PART 5: PAGE-SPECIFIC CSS
    ========================= -->
    <style>
        /* Main container */
        .result-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        /* Page header */
        .result-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .result-header h1 {
            font-size: 2.5rem;
            color: #1a4d2e;
            margin-bottom: 10px;
        }

        .result-header p {
            color: #2e5f3d;
            font-size: 1.2rem;
        }

        /* Two-column grid layout */
        .result-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;  /* Left column 1/3, right column 2/3 */
            gap: 30px;
            margin-bottom: 40px;
        }

        /* ===== LEFT COLUMN - Image Section ===== */
        .image-section {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            border: 1px solid #daecd9;
        }

        .image-wrapper {
            position: relative;
            margin-bottom: 15px;
        }

        .scan-image {
            width: 100%;
            height: 300px;
            object-fit: cover;        /* Makes image fit nicely without stretching */
            border-radius: 15px;
        }

        /* Confidence badge (top-right) */
        .confidence-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #27ae60;
            color: white;
            padding: 8px 15px;
            border-radius: 50px;
            font-weight: bold;
            font-size: 1.1rem;
        }

        /* Leaf condition badge (top-left) */
        .leaf-condition-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 8px 15px;
            border-radius: 50px;
            font-weight: bold;
            font-size: 1rem;
        }

        .leaf-condition-badge.affected {
            background: #e67e22;  /* Orange for affected */
            color: white;
        }

        .leaf-condition-badge.unaffected {
            background: #27ae60;  /* Green for unaffected/healthy */
            color: white;
        }

        /* Image info section (date, scan ID) */
        .image-info {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .info-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            color: #2e5f3d;
        }

        .info-row i {
            color: #27ae60;
            width: 20px;
        }

        /* ===== RIGHT COLUMN - Disease Details ===== */
        .disease-details {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            border: 1px solid #daecd9;
        }

        .disease-header {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0f0e0;
        }

        .disease-name {
            font-size: 2rem;
            color: #1a4d2e;
            margin-bottom: 5px;
        }

        .disease-scientific {
            color: #7a9a83;
            font-style: italic;
            font-size: 1.1rem;
        }

        /* Type badges (Fungal, Bacterial, etc.) */
        .type-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-top: 10px;
        }

        .type-badge.fungal { background: #fff2d4; color: #9e6300; }
        .type-badge.bacterial { background: #ffe1de; color: #b13e30; }
        .type-badge.viral { background: #e0e0ff; color: #4a4a9e; }
        .type-badge.oomycete { background: #d4f0e0; color: #1f7248; }
        .type-badge.healthy { background: #d4edda; color: #155724; }
        .type-badge.pest { background: #e1d4e0; color: #6b4a71; }

        /* Quick info cards (2-column grid) */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
        }

        .info-card h4 {
            color: #1a4d2e;
            margin-bottom: 10px;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-card h4 i {
            color: #27ae60;
        }

        .info-card p {
            color: #2e5f3d;
            line-height: 1.5;
        }

        /* Symptoms list (bulleted) */
        .symptoms-list {
            list-style: none;
            padding: 0;
        }

        .symptoms-list li {
            padding: 8px 0 8px 25px;
            position: relative;
            color: #2e5f3d;
            border-bottom: 1px solid #e0f0e0;
        }

        .symptoms-list li:last-child {
            border-bottom: none;
        }

        .symptoms-list li::before {
            content: "●";
            color: #27ae60;
            position: absolute;
            left: 0;
            font-weight: bold;
        }

        /* Treatment & Prevention cards */
        .prevention-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin: 20px 0;
        }

        .prevention-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            border-left: 4px solid #27ae60;
        }

        .prevention-card h4 {
            color: #1a4d2e;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .prevention-card ul {
            list-style: none;
            padding: 0;
        }

        .prevention-card li {
            padding: 5px 0 5px 20px;
            position: relative;
            color: #2e5f3d;
            font-size: 0.95rem;
        }

        .prevention-card li::before {
            content: "✓";
            color: #27ae60;
            position: absolute;
            left: 0;
        }

        /* Action buttons */
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }

        .action-btn {
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .primary-btn {
            background: #27ae60;
            color: white;
        }

        .primary-btn:hover {
            background: #219a52;
            transform: translateY(-2px);
        }

        .secondary-btn {
            background: white;
            color: #27ae60;
            border: 2px solid #27ae60;
        }

        .secondary-btn:hover {
            background: #f0f9f0;
            transform: translateY(-2px);
        }

        /* No data alert (when scan not found) */
        .no-data-alert {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 20px;
        }

        .no-data-alert i {
            font-size: 4rem;
            color: #f39c12;
            margin-bottom: 20px;
        }

        .no-data-alert h2 {
            color: #1a4d2e;
            margin-bottom: 10px;
        }

        .no-data-alert p {
            color: #2e5f3d;
            margin-bottom: 20px;
        }

        .no-data-alert a {
            display: inline-block;
            padding: 12px 30px;
            background: #27ae60;
            color: white;
            text-decoration: none;
            border-radius: 50px;
        }

        /* Responsive design for mobile */
        @media (max-width: 768px) {
            .result-grid {
                grid-template-columns: 1fr;  /* Stack columns on mobile */
            }
            
            .info-grid,
            .prevention-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- =========================
    PART 6: HEADER (navigation menu)
    ========================= -->
    <?php include '../includes/header.php'; ?>

    <main>
        <!-- =========================
        PART 7: MAIN RESULTS CONTAINER
        ========================= -->
        <div class="result-container">
            
            <!-- Page header -->
            <div class="result-header">
                <h1><i class="fas fa-leaf" style="color: #27ae60;"></i> Scan Results</h1>
                <p>AI-powered analysis complete. Here's what we found.</p>
            </div>

            <?php if ($scan): 
                // =========================
                // PART 8: PROCESS SCAN DATA
                // =========================
                // Default values in case disease not found
                $disease_type = 'unknown';
                $disease_scientific = 'Various species';
                $disease_description = 'No detailed description available.';
                $symptoms = ['No symptom data available'];
                $prevention_tips = ['No prevention tips available'];
                $treatment_tips = ['No treatment tips available'];
                $affected_plants = 'Various plants';
                $optimal_conditions = 'Varies by region';
                
                // Get disease name from scan (convert to lowercase for comparison)
                $disease_name = strtolower($scan['disease_name'] ?? '');
                
                // =========================
                // PART 9: MAP DISEASE NAMES TO DETAILS
                // =========================
                // This huge if-else block matches the disease name from the scan
                // to the correct information (symptoms, treatment, etc.)
                
                // EARLY BLIGHT
                if (strpos($disease_name, 'early blight') !== false) {
                    $disease_type = 'fungal';
                    $disease_scientific = 'Alternaria solani';
                    $affected_plants = 'Tomatoes, Potatoes, Peppers, Eggplants';
                    $optimal_conditions = 'Warm (75-85°F), humid conditions, wet leaves';
                    $disease_description = 'Early blight is a common fungal disease that appears as dark spots with concentric rings (target-like appearance) on lower leaves first.';
                    $symptoms = [
                        'Dark brown to black spots with concentric rings',
                        'Spots appear on older leaves first',
                        'Yellow halos surrounding leaf spots',
                        'Leaf yellowing and defoliation',
                        'Stem lesions – dark, slightly sunken areas'
                    ];
                    $treatment_tips = [
                        'Remove affected leaves immediately',
                        'Apply copper-based fungicide or neem oil',
                        'Improve air circulation around plants',
                        'Water at the base, not on leaves'
                    ];
                    $prevention_tips = [
                        'Practice crop rotation (3-4 years)',
                        'Use resistant varieties',
                        'Mulch around plants to prevent soil splash',
                        'Avoid overhead watering'
                    ];
                } 
                // LATE BLIGHT
                elseif (strpos($disease_name, 'late blight') !== false) {
                    $disease_type = 'oomycete';
                    $disease_scientific = 'Phytophthora infestans';
                    $affected_plants = 'Tomatoes, Potatoes';
                    $optimal_conditions = 'Cool (50-70°F), wet conditions, free moisture on leaves';
                    $disease_description = 'Late blight is a devastating disease that spreads rapidly in cool, wet conditions. It can destroy entire crops within days.';
                    $symptoms = [
                        'Dark, water-soaked lesions on leaves',
                        'White, cottony growth on leaf undersides',
                        'Rapid wilting and plant death',
                        'Brown lesions on stems',
                        'Firm, brown rot on fruits and tubers'
                    ];
                    $treatment_tips = [
                        'Remove and destroy infected plants immediately',
                        'Apply copper-based fungicide',
                        'Do NOT compost infected plants',
                        'Monitor nearby plants daily'
                    ];
                    $prevention_tips = [
                        'Plant resistant varieties',
                        'Avoid overhead watering',
                        'Ensure good air circulation',
                        'Use drip irrigation'
                    ];
                } 
                // BACTERIAL SPOT
                elseif (strpos($disease_name, 'bacterial spot') !== false) {
                    $disease_type = 'bacterial';
                    $disease_scientific = 'Xanthomonas spp.';
                    $affected_plants = 'Tomatoes, Peppers';
                    $optimal_conditions = 'Warm (75-90°F), wet conditions, high humidity';
                    $disease_description = 'Bacterial spot causes small, water-soaked spots that turn brown or black with yellow halos. Spreads rapidly in warm, wet weather.';
                    $symptoms = [
                        'Small, water-soaked spots on leaves',
                        'Spots turn brown or black with yellow halos',
                        'Lesions may coalesce, causing leaf blight',
                        'Raised, scabby spots on fruits'
                    ];
                    $treatment_tips = [
                        'Remove infected leaves',
                        'Apply copper-based bactericide',
                        'Avoid working when plants are wet',
                        'Remove infected fruit'
                    ];
                    $prevention_tips = [
                        'Use resistant varieties',
                        'Use disease-free seed',
                        'Practice crop rotation',
                        'Avoid overhead watering'
                    ];
                } 
                // LEAF MOLD
                elseif (strpos($disease_name, 'leaf mold') !== false) {
                    $disease_type = 'fungal';
                    $disease_scientific = 'Passalora fulva';
                    $affected_plants = 'Tomatoes (especially greenhouse)';
                    $optimal_conditions = 'High humidity (>85%), moderate temperatures (70-80°F)';
                    $disease_description = 'Leaf mold causes olive-green to brown velvety growth on leaf undersides. Common in greenhouses with high humidity.';
                    $symptoms = [
                        'Pale green to yellow spots on upper leaf surfaces',
                        'Olive-green to brown velvety mold on leaf undersides',
                        'Leaves turn yellow then brown and die',
                        'Defoliation starting from lower leaves'
                    ];
                    $treatment_tips = [
                        'Improve ventilation',
                        'Remove affected leaves',
                        'Reduce humidity',
                        'Apply sulfur-based fungicide'
                    ];
                    $prevention_tips = [
                        'Space plants properly',
                        'Water at the base',
                        'Remove lower leaves',
                        'Monitor humidity levels'
                    ];
                } 
                // TARGET SPOT
                elseif (strpos($disease_name, 'target spot') !== false || strpos($disease_name, 'target_spot') !== false) {
                    $disease_type = 'fungal';
                    $disease_scientific = 'Corynespora cassiicola';
                    $affected_plants = 'Tomatoes, Cucumbers, Soybeans';
                    $optimal_conditions = 'Warm, humid conditions';
                    $disease_description = 'Target spot causes circular lesions with concentric rings, similar to early blight but often with a target-like appearance.';
                    $symptoms = [
                        'Circular to irregular lesions with concentric rings',
                        'Lesions may have a target-like appearance',
                        'Leaf yellowing and defoliation',
                        'Stem lesions in severe cases',
                        'Fruit rot in tomatoes'
                    ];
                    $treatment_tips = [
                        'Remove affected leaves',
                        'Apply copper-based or chlorothalonil fungicides',
                        'Improve air circulation',
                        'Water at the base to keep foliage dry'
                    ];
                    $prevention_tips = [
                        'Rotate with non-host crops',
                        'Use resistant varieties when available',
                        'Avoid overhead watering',
                        'Space plants properly'
                    ];
                } 
                // YELLOW LEAF CURL VIRUS
                elseif (strpos($disease_name, 'yellow leaf curl') !== false || strpos($disease_name, 'yellowleaf_curl_virus') !== false) {
                    $disease_type = 'viral';
                    $disease_scientific = 'Begomovirus';
                    $affected_plants = 'Tomatoes, Peppers, Beans';
                    $optimal_conditions = 'Warm temperatures, whitefly presence';
                    $disease_description = 'Yellow leaf curl virus causes upward curling, yellowing, and stunted growth. Transmitted by whiteflies.';
                    $symptoms = [
                        'Upward curling of leaves',
                        'Yellowing of leaf margins and between veins',
                        'Stunted plant growth',
                        'Reduced fruit set',
                        'Flowers may drop prematurely'
                    ];
                    $treatment_tips = [
                        'Remove and destroy infected plants immediately',
                        'Control whiteflies with insecticidal soap or neem oil',
                        'Use reflective mulch to repel whiteflies',
                        'Do NOT compost infected plants'
                    ];
                    $prevention_tips = [
                        'Plant virus-resistant varieties',
                        'Use floating row covers on young plants',
                        'Monitor and control whitefly populations',
                        'Use yellow sticky traps to monitor'
                    ];
                } 
                // MOSAIC VIRUS
                elseif (strpos($disease_name, 'mosaic') !== false) {
                    $disease_type = 'viral';
                    $disease_scientific = 'Tobacco Mosaic Virus (TMV)';
                    $affected_plants = 'Tomatoes, Peppers, Cucurbits, Tobacco';
                    $optimal_conditions = 'Warm temperatures, aphid presence';
                    $disease_description = 'Mosaic virus causes mottled green and yellow patterns on leaves, often with curling and stunting.';
                    $symptoms = [
                        'Mottled light and dark green patterns on leaves',
                        'Leaf curling and distortion',
                        'Stunted plant growth',
                        'Reduced fruit yield and quality',
                        'Yellowing and necrosis in severe cases'
                    ];
                    $treatment_tips = [
                        'Remove and destroy infected plants',
                        'Disinfect pruning tools between plants',
                        'Wash hands after handling infected plants',
                        'Do NOT compost infected material'
                    ];
                    $prevention_tips = [
                        'Plant virus-resistant varieties',
                        'Control aphid populations',
                        'Use disease-free seed',
                        'Tobacco smokers should wash hands before handling plants'
                    ];
                } 
                // SPIDER MITES
                elseif (strpos($disease_name, 'spider mites') !== false || strpos($disease_name, 'spider_mites') !== false) {
                    $disease_type = 'pest';
                    $disease_scientific = 'Tetranychus urticae';
                    $affected_plants = 'Tomatoes, Cucumbers, Strawberries, Ornamentals';
                    $optimal_conditions = 'Hot, dry conditions';
                    $disease_description = 'Spider mites are tiny pests that cause stippling, yellowing, and fine webbing on leaves. They thrive in hot, dry conditions.';
                    $symptoms = [
                        'Small yellow or white spots on leaves (stippling)',
                        'Leaves turn bronze or brown',
                        'Fine webbing on leaves and stems',
                        'Leaf drop in severe cases',
                        'Stunted plant growth'
                    ];
                    $treatment_tips = [
                        'Strong water spray dislodges mites',
                        'Apply insecticidal soap or neem oil',
                        'Repeat treatment every 5-7 days',
                        'Increase humidity by misting plants'
                    ];
                    $prevention_tips = [
                        'Check undersides of leaves regularly',
                        'Keep plants healthy and well-watered',
                        'Introduce predatory mites or ladybugs',
                        'Avoid dusty conditions'
                    ];
                } 
                // POWDERY MILDEW
                elseif (strpos($disease_name, 'powdery mildew') !== false) {
                    $disease_type = 'fungal';
                    $disease_scientific = 'Erysiphales';
                    $affected_plants = 'Cucurbits, Roses, Grapes, Many ornamentals';
                    $optimal_conditions = 'Warm (68-80°F), moderate humidity, dry leaves';
                    $disease_description = 'Powdery mildew appears as white powdery spots on leaves and stems. It thrives in warm, dry conditions with high humidity.';
                    $symptoms = [
                        'White to gray powdery spots on leaves',
                        'Spots enlarge and cover leaf surfaces',
                        'Leaves yellow and become distorted',
                        'Premature leaf drop'
                    ];
                    $treatment_tips = [
                        'Apply sulfur or neem oil',
                        'Remove affected leaves',
                        'Improve air circulation',
                        'Use potassium bicarbonate sprays'
                    ];
                    $prevention_tips = [
                        'Plant resistant varieties',
                        'Avoid overhead watering',
                        'Space plants properly',
                        'Prune to improve airflow'
                    ];
                } 
                // HEALTHY PLANT
                elseif (strpos($disease_name, 'healthy') !== false) {
                    $disease_type = 'healthy';
                    $disease_scientific = 'Healthy Plant';
                    $affected_plants = 'All plant species';
                    $optimal_conditions = 'Varies by plant type';
                    $disease_description = 'Your plant appears to be healthy! No signs of disease were detected. Continue providing good care to keep your plant thriving.';
                    $symptoms = [
                        'No visible disease symptoms',
                        'Normal leaf coloration',
                        'Healthy growth pattern',
                        'No spots or lesions'
                    ];
                    $treatment_tips = [
                        'Continue regular care',
                        'Monitor for any changes',
                        'Maintain proper watering',
                        'Provide adequate light'
                    ];
                    $prevention_tips = [
                        'Water appropriately',
                        'Ensure good air circulation',
                        'Clean leaves regularly',
                        'Check weekly for changes'
                    ];
                }
                
                // =========================
                // PART 10: DETERMINE LEAF CONDITION
                // =========================
                $isHealthy = strpos($disease_name, 'healthy') !== false;
                $leaf_condition = $isHealthy ? 'Unaffected' : 'Affected';
                $condition_class = $isHealthy ? 'unaffected' : 'affected';
            ?>
            
            <!-- =========================
            PART 11: TWO-COLUMN RESULTS DISPLAY
            ========================= -->
            <div class="result-grid">
                
                <!-- LEFT COLUMN - Image -->
                <div class="image-section">
                    <div class="image-wrapper">
                        <!-- Scanned plant image -->
                        <img src="<?php echo $scan['image_path'] ?? '../images/placeholder.jpg'; ?>" 
                             alt="Scanned plant" 
                             class="scan-image"
                             onerror="this.src='https://via.placeholder.com/500x300?text=Plant+Image'">
                        
                        <!-- Confidence badge (top-right) -->
                        <div class="confidence-badge">
                            <?php echo $scan['confidence_score'] ?? '85'; ?>% Confidence
                        </div>
                        
                        <!-- Leaf condition badge (top-left) -->
                        <div class="leaf-condition-badge <?php echo $condition_class; ?>">
                            <?php echo $leaf_condition; ?>
                        </div>
                    </div>
                    
                    <!-- Image metadata (date, scan ID) -->
                    <div class="image-info">
                        <div class="info-row">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Scanned: <?php echo date('F j, Y \a\t g:i A', strtotime($scan['scanned_at'])); ?></span>
                        </div>
                        <div class="info-row">
                            <i class="fas fa-hashtag"></i>
                            <span>Scan ID: #<?php echo $scan['id']; ?></span>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN - Disease Details -->
                <div class="disease-details">
                    
                    <!-- Header with disease name and badges -->
                    <div class="disease-header">
                        <h1 class="disease-name"><?php echo htmlspecialchars($scan['disease_name'] ?? 'Unknown'); ?></h1>
                        <p class="disease-scientific"><?php echo $disease_scientific; ?></p>
                        <span class="type-badge <?php echo $disease_type; ?>">
                            <?php echo ucfirst($disease_type); ?>
                        </span>
                    </div>

                    <!-- Quick Info Cards -->
                    <div class="info-grid">
                        <div class="info-card">
                            <h4><i class="fas fa-seedling"></i> Affected Plants</h4>
                            <p><?php echo $affected_plants; ?></p>
                        </div>
                        <div class="info-card">
                            <h4><i class="fas fa-temperature-high"></i> Optimal Conditions</h4>
                            <p><?php echo $optimal_conditions; ?></p>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="info-card" style="margin-bottom: 20px;">
                        <h4><i class="fas fa-info-circle"></i> Description</h4>
                        <p><?php echo $disease_description; ?></p>
                    </div>

                    <!-- Symptoms -->
                    <div class="info-card" style="margin-bottom: 20px;">
                        <h4><i class="fas fa-exclamation-triangle"></i> Symptoms</h4>
                        <ul class="symptoms-list">
                            <?php foreach ($symptoms as $symptom): ?>
                                <li><?php echo $symptom; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <!-- Treatment & Prevention Section -->
                    <h3 style="color: #1a4d2e; margin: 30px 0 20px;">Treatment & Prevention</h3>
                    
                    <div class="prevention-grid">
                        <!-- Treatment card -->
                        <div class="prevention-card">
                            <h4><i class="fas fa-flask"></i> Treatment</h4>
                            <ul>
                                <?php foreach ($treatment_tips as $tip): ?>
                                    <li><?php echo $tip; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        
                        <!-- Prevention card -->
                        <div class="prevention-card">
                            <h4><i class="fas fa-shield-alt"></i> Prevention</h4>
                            <ul>
                                <?php foreach ($prevention_tips as $tip): ?>
                                    <li><?php echo $tip; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <a href="scan.php" class="action-btn primary-btn">
                            <i class="fas fa-camera"></i> Scan Another Plant
                        </a>
                        <a href="history.php" class="action-btn secondary-btn">
                            <i class="fas fa-history"></i> View History
                        </a>
                    </div>
                </div>
            </div>

            <?php else: ?>
                <!-- =========================
                PART 12: NO RESULTS FOUND
                ========================= -->
                <div class="no-data-alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <h2>No Scan Results Found</h2>
                    <p>We couldn't find any scan results to display. Please try scanning a plant first.</p>
                    <a href="scan.php">Go to Scan Page</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- =========================
    PART 13: FOOTER
    ========================= -->
    <?php include '../includes/footer.php'; ?>
</body>
</html>