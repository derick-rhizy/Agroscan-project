<?php
// =========================
// DISEASES.PHP - Plant Disease Library
// =========================
// WHAT THIS FILE DOES:
// 1. Shows all plant diseases in a grid layout
// 2. Allows users to search by disease name, plant, or symptoms
// 3. Allows filtering by disease type and severity
// 4. Each disease card links to detailed information
// 5. Has a "Need Help" section linking to the scanner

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
// PART 2: FETCH ALL DISEASES FROM DATABASE
// =========================

// Get all diseases from the 'diseases' table
// ORDER BY name sorts them alphabetically
// fetchAll() gets all rows as an array
$diseases = $pdo->query("SELECT * FROM diseases ORDER BY name")->fetchAll();

// Count how many diseases we have (for the results counter)
$total_diseases = count($diseases);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diseases Library - AgroScan</title>
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="../css/header.css">   <!-- Navigation styles -->
    <link rel="stylesheet" href="../css/disease.css">   <!-- This page's specific styles -->
    <link rel="stylesheet" href="../css/footer.css">    <!-- Footer styles -->
</head>
<body>
    <!-- =========================
    PART 3: HEADER (navigation menu)
    ========================= -->
    <?php include '../includes/header.php'; ?>

    <main>
        <!-- =========================
        PART 4: PAGE HEADER
        ========================= -->
        <div class="page-header">
            <h1 class="page-title">Plant Disease Library</h1>
            <p class="page-subtitle">
                Browse our comprehensive guide to plant diseases. 
                Click on any card to learn more about symptoms, causes, and treatments.
            </p>
        </div>

        <!-- =========================
        PART 5: SEARCH AND FILTER SECTION
        ========================= -->
        <div class="search-filter-section">
            
            <!-- Search box -->
            <div class="search-container">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="search-input" id="diseaseSearch" 
                       placeholder="Search by disease name, plant, or symptoms...">
            </div>
            
            <!-- Filter dropdowns -->
            <div class="filter-container">
                <!-- Type filter (Fungal, Bacterial, etc.) -->
                <select id="typeFilter" class="filter-select">
                    <option value="all">All Disease Types</option>
                    <option value="fungal">Fungal</option>
                    <option value="bacterial">Bacterial</option>
                    <option value="viral">Viral</option>
                    <option value="oomycete">Oomycete</option>
                </select>
                
                <!-- Severity filter (High, Medium, Low) -->
                <select id="severityFilter" class="filter-select">
                    <option value="all">All Severities</option>
                    <option value="high">High</option>
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                </select>
                
                <!-- Reset filters button -->
                <button class="reset-filters-btn" id="resetFilters">
                    <i class="fas fa-redo-alt"></i> Reset
                </button>
            </div>
        </div>

        <!-- =========================
        PART 6: RESULTS COUNT
        ========================= -->
        <div class="results-stats">
            <span class="results-count" id="resultsCount"><?php echo $total_diseases; ?></span>
            <span class="results-label">diseases found</span>
        </div>

        <!-- =========================
        PART 7: DISEASE GRID
        ========================= -->
        <div class="disease-grid" id="diseaseGrid">
            
            <?php 
            // Loop through each disease and create a card
            foreach ($diseases as $disease): 
                
                // Prepare data attributes for filtering (all lowercase)
                $type_class = strtolower($disease['category'] ?? 'unknown');
                $severity_class = strtolower($disease['severity'] ?? 'medium');
                $plants = strtolower($disease['affected_plants'] ?? '');
            ?>
            
            <!-- Disease Card with data attributes for filtering -->
            <div class="disease-card" 
                 data-type="<?php echo $type_class; ?>" 
                 data-severity="<?php echo $severity_class; ?>" 
                 data-plant="<?php echo $plants; ?>"
                 data-name="<?php echo strtolower($disease['name']); ?>"
                 data-desc="<?php echo strtolower(substr($disease['description'] ?? '', 0, 100)); ?>">
                
                <!-- Card Image -->
                <div class="card-image-container">
                    <img src="../<?php echo $disease['image_path'] ?? 'images/placeholder.jpg'; ?>" 
                         alt="<?php echo htmlspecialchars($disease['name']); ?>" 
                         class="card-image" 
                         loading="lazy"  <!-- Loads only when near viewport (faster) -->
                         onerror="this.src='https://via.placeholder.com/400x200?text=<?php echo urlencode($disease['name']); ?>'">
                    
                    <!-- Disease type badge (Fungal, Bacterial, etc.) -->
                    <span class="disease-badge <?php echo $type_class; ?>">
                        <?php echo ucfirst($type_class); ?>
                    </span>
                </div>
                
                <!-- Card Content -->
                <div class="card-content">
                    <!-- Disease name -->
                    <h3 class="card-title"><?php echo htmlspecialchars($disease['name']); ?></h3>
                    
                    <!-- Affected plants (if available) -->
                    <?php if (!empty($disease['affected_plants'])): ?>
                    <p class="card-plants">
                        <i class="fas fa-seedling"></i> 
                        <?php echo htmlspecialchars($disease['affected_plants']); ?>
                    </p>
                    <?php endif; ?>
                    
                    <!-- Short description (first 120 characters) -->
                    <p class="card-description">
                        <?php echo htmlspecialchars(substr($disease['description'] ?? '', 0, 120)); ?>...
                    </p>
                    
                    <!-- Card Footer with severity and link -->
                    <div class="card-footer">
                        <!-- Severity indicator (High/Medium/Low) -->
                        <span class="severity-indicator <?php echo $severity_class; ?>">
                            <?php echo ucfirst($severity_class); ?> Severity
                        </span>
                        
                        <!-- Link to detailed page -->
                        <a href="disease-details.php?id=<?php echo $disease['id']; ?>" class="details-link">
                            View Details <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- =========================
        PART 8: NEED HELP SECTION
        ========================= -->
        <section class="help-section">
            <div class="help-content">
                <h2 class="help-title">Can't find what you're looking for?</h2>
                <p class="help-text">Try our AI-powered scanner for instant diagnosis</p>
                <div class="help-buttons">
                    <a href="scan.php" class="help-scan-btn">
                        <i class="fas fa-cloud-upload-alt"></i> Scan Your Plant
                    </a>
                </div>
            </div>
        </section>
    </main>

    <!-- =========================
    PART 9: FOOTER
    ========================= -->
    <?php include '../includes/footer.php'; ?>

    <!-- =========================
    PART 10: JAVASCRIPT FOR FILTERING
    ========================= -->
    <script>
        // =========================
        // GET ALL THE ELEMENTS WE NEED
        // =========================
        const diseaseSearch = document.getElementById('diseaseSearch');  // Search input
        const typeFilter = document.getElementById('typeFilter');        // Type dropdown
        const severityFilter = document.getElementById('severityFilter'); // Severity dropdown
        const resetBtn = document.getElementById('resetFilters');        // Reset button
        const diseaseCards = document.querySelectorAll('.disease-card'); // All disease cards
        const resultsCount = document.getElementById('resultsCount');    // Results counter

        // =========================
        // FILTER DISEASES FUNCTION
        // =========================
        // This runs whenever someone types or changes a filter
        function filterDiseases() {
            // Get current filter values
            const searchTerm = diseaseSearch.value.toLowerCase();    // What user typed
            const typeVal = typeFilter.value;                        // Selected type
            const severityVal = severityFilter.value;                // Selected severity
            
            let visibleCount = 0;  // Count how many are visible
            
            // Check each card against the filters
            diseaseCards.forEach(card => {
                // Get the card's data attributes (set in PHP)
                const cardType = card.dataset.type;          // Disease type
                const cardSeverity = card.dataset.severity;  // Severity
                const cardName = card.dataset.name;          // Disease name
                const cardDesc = card.dataset.desc;          // Description snippet
                const cardPlant = card.dataset.plant;        // Affected plants
                
                // ===== SEARCH FILTER =====
                let matchesSearch = true;
                if (searchTerm) {
                    // Check if search term appears in name, description, or plants
                    matchesSearch = cardName.includes(searchTerm) || 
                                   cardDesc.includes(searchTerm) || 
                                   cardPlant.includes(searchTerm);
                }
                
                // ===== TYPE FILTER =====
                // Show all if 'all' selected, otherwise must match exactly
                const matchesType = typeVal === 'all' || cardType === typeVal;
                
                // ===== SEVERITY FILTER =====
                // Show all if 'all' selected, otherwise must match exactly
                const matchesSeverity = severityVal === 'all' || cardSeverity === severityVal;
                
                // If ALL filters match, show the card
                if (matchesSearch && matchesType && matchesSeverity) {
                    card.style.display = 'block';  // Show card
                    visibleCount++;                 // Count it
                } else {
                    card.style.display = 'none';    // Hide card
                }
            });
            
            // Update the results counter
            resultsCount.textContent = visibleCount;
        }

        // =========================
        // EVENT LISTENERS
        // =========================
        
        // Search when user types (real-time filtering)
        diseaseSearch.addEventListener('input', filterDiseases);
        
        // Filter when dropdown changes
        typeFilter.addEventListener('change', filterDiseases);
        severityFilter.addEventListener('change', filterDiseases);
        
        // Reset all filters when button clicked
        resetBtn.addEventListener('click', () => {
            diseaseSearch.value = '';      // Clear search box
            typeFilter.value = 'all';       // Reset type to "All"
            severityFilter.value = 'all';   // Reset severity to "All"
            filterDiseases();               // Re-run filtering
        });
    </script>
</body>
</html>