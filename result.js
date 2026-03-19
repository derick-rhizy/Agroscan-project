// =========================
// RESULT.JS - SIMPLIFIED FOR BEGINNERS
// =========================
// WHAT THIS FILE DOES:
// 1. Shows the results of your plant scan
// 2. Displays disease information, symptoms, treatments
// 3. Shows similar diseases
// 4. Handles tabs (Treatment, Prevention, Products)

// =========================
// PART 1: WAIT FOR PAGE TO LOAD
// =========================
// This waits until the entire HTML page is loaded before running our code
document.addEventListener("DOMContentLoaded", function() {
    
    // Let us know the page is ready
    console.log("✅ Results page loaded - getting your scan results...");
    
    // =========================
    // PART 2: FIND ALL THE HTML ELEMENTS
    // =========================
    // Think of this like finding all the empty boxes on your page
    // that we need to fill with information
    
    const elements = {
        // ----- Basic Info Boxes -----
        diseaseName: document.getElementById("diseaseName"),           // Where the disease name goes
        confidenceValue: document.getElementById("confidenceValue"),   // Where confidence % goes
        confidenceBadge: document.getElementById("confidenceBadge"),   // The confidence badge
        confidenceDetail: document.getElementById("confidenceDetail"), // Detailed confidence
        scanDate: document.getElementById("scanDate"),                 // When the scan happened
        scanId: document.getElementById("scanId"),                     // The scan ID number
        resultImage: document.getElementById("resultImage"),           // The plant image
        
        // ----- Disease Details Boxes -----
        scientificName: document.getElementById("scientificName"),     // Scientific name of disease
        diseaseDescription: document.getElementById("diseaseDescription"), // Description
        diseaseType: document.getElementById("diseaseType"),           // Type (fungal, bacterial, etc.)
        diseaseTypeBadge: document.getElementById("diseaseTypeBadge"), // The type badge
        severityText: document.getElementById("severityText"),         // How severe (High/Medium/Low)
        diseaseIcon: document.getElementById("diseaseIcon"),           // Icon for the disease
        
        // ----- Plant Info -----
        plantType: document.getElementById("plantType"),               // What plant was scanned
        
        // ----- Similar Diseases Box -----
        similarDiseases: document.getElementById("similarDiseases"),   // List of similar diseases
        
        // ----- Recommendations Boxes -----
        treatmentList: document.getElementById("treatmentList"),       // Treatment tips
        preventionList: document.getElementById("preventionList"),     // Prevention tips
        productsList: document.getElementById("productsList"),         // Product recommendations
        
        // ----- Tab Buttons (like tabs in a notebook) -----
        tabTreatment: document.getElementById("tabTreatment"),         // Treatment tab button
        tabPrevention: document.getElementById("tabPrevention"),       // Prevention tab button
        tabProducts: document.getElementById("tabProducts"),           // Products tab button
        treatmentContent: document.getElementById("treatmentContent"), // Treatment content area
        preventionContent: document.getElementById("preventionContent"), // Prevention content area
        productsContent: document.getElementById("productsContent"),   // Products content area
        
        // ----- Action Buttons -----
        printResult: document.getElementById("printResult"),           // Print button
        shareResult: document.getElementById("shareResult"),           // Share button
        newScanBtn: document.getElementById("newScanBtn"),             // New Scan button
        learnMoreBtn: document.getElementById("learnMoreBtn")          // Learn More button
    };
    
    // =========================
    // PART 3: CHECK IF WE HAVE SCAN DATA
    // =========================
    // Look in localStorage (browser memory) for scan results
    
    function checkForData() {
        // Get data that was saved during the scan
        const diseaseName = localStorage.getItem("diseaseName");    // Name of disease
        const confidence = localStorage.getItem("confidence");      // Confidence percentage
        const scanDate = localStorage.getItem("scanDate");          // Date of scan
        const scanId = localStorage.getItem("scanId");              // Scan ID number
        const scannedImage = localStorage.getItem("scannedImage");  // The actual image
        const plantStatus = localStorage.getItem("plantStatus");    // Status (healthy, early-blight, etc.)
        const diseaseId = localStorage.getItem("diseaseId");        // Disease ID
        
        // Show what we found (for debugging)
        console.log("📊 Found this scan data:", { 
            diseaseName, 
            confidence, 
            plantStatus
        });
        
        // If there's no disease name or confidence, show error message
        if (!diseaseName || !confidence) {
            console.log("❌ No scan data found - showing error message");
            showNoDataMessage();
            return; // Stop here
        }
        
        // We have data! Load it into the page
        console.log("✅ Scan data found! Loading results...");
        loadResults({
            diseaseName: diseaseName,
            confidence: confidence,
            scanDate: scanDate,
            scanId: scanId,
            scannedImage: scannedImage,
            plantStatus: plantStatus,
            diseaseId: diseaseId
        });
    }
    
    // =========================
    // PART 4: SHOW ERROR MESSAGE (NO DATA FOUND)
    // =========================
    
    function showNoDataMessage() {
        // Put "No Scan Found" in the disease name box
        if (elements.diseaseName) {
            elements.diseaseName.textContent = "No Scan Found";
        }
        
        // Put helpful message in description box
        if (elements.diseaseDescription) {
            elements.diseaseDescription.textContent = "Please scan a plant first to see results here.";
        }
        
        // Set confidence to 0
        if (elements.confidenceValue) {
            elements.confidenceValue.textContent = "0";
        }
        
        // Find the container and add a big alert box
        const container = document.querySelector(".results-container");
        if (container) {
            const alertDiv = document.createElement("div");
            alertDiv.className = "no-data-alert";
            
            // Style the alert box
            alertDiv.style.cssText = `
                background: #f8d7da;
                color: #721c24;
                padding: 30px;
                border-radius: 15px;
                text-align: center;
                margin: 20px;
            `;
            
            // Add content to the alert box
            alertDiv.innerHTML = `
                <i class="fas fa-exclamation-triangle" style="font-size: 3rem; margin-bottom: 15px;"></i>
                <h3>No scan results found</h3>
                <p>Please scan a plant first to see diagnosis results.</p>
                <a href="scan.html" style="
                    display: inline-block;
                    background: #1f5e3a;
                    color: white;
                    padding: 12px 30px;
                    border-radius: 30px;
                    text-decoration: none;
                    margin-top: 15px;
                ">
                    <i class="fas fa-camera"></i> Go to Scan
                </a>
            `;
            
            // Add it to the page
            container.prepend(alertDiv);
        }
    }
    
    // =========================
    // PART 5: LOAD RESULTS INTO THE PAGE
    // =========================
    
    function loadResults(data) {
        console.log("📊 Now loading these results:", data);
        
        // Try to get detailed disease info from AiDiseaseData
        // AiDiseaseData is like a dictionary that knows all about plant diseases
        let diseaseInfo = null;
        
        // Check if AiDiseaseData exists and we have a plant status
        if (typeof AiDiseaseData !== 'undefined' && data.plantStatus) {
            // Look up the disease by its status ID
            diseaseInfo = AiDiseaseData.getDiseaseByStatus(data.plantStatus);
            console.log("📚 Found disease in database:", diseaseInfo);
        }
        
        // ===== STEP 1: Fill in BASIC INFORMATION =====
        
        // Disease name - use database info if available, otherwise use saved data
        if (elements.diseaseName) {
            elements.diseaseName.textContent = diseaseInfo ? diseaseInfo.name : (data.diseaseName || "Unknown");
        }
        
        // Confidence percentage
        if (elements.confidenceValue) {
            elements.confidenceValue.textContent = data.confidence || "0";
        }
        
        // Confidence detail (adds % sign)
        if (elements.confidenceDetail) {
            elements.confidenceDetail.textContent = data.confidence + "%";
        }
        
        // Scan date
        if (elements.scanDate) {
            elements.scanDate.textContent = data.scanDate || new Date().toLocaleDateString();
        }
        
        // Scan ID
        if (elements.scanId) {
            elements.scanId.textContent = data.scanId || "N/A";
        }
        
        // ===== STEP 2: Show the IMAGE =====
        if (elements.resultImage && data.scannedImage && data.scannedImage !== "#") {
            elements.resultImage.src = data.scannedImage;
        }
        
        // ===== STEP 3: Fill in DISEASE DETAILS (if we have database info) =====
        if (diseaseInfo) {
            // Scientific name
            if (elements.scientificName) {
                elements.scientificName.textContent = diseaseInfo.scientificName || "Unknown species";
            }
            
            // Description
            if (elements.diseaseDescription) {
                elements.diseaseDescription.textContent = diseaseInfo.description || "No description available.";
            }
            
            // Disease type (fungal, bacterial, etc.)
            if (elements.diseaseType) {
                elements.diseaseType.textContent = diseaseInfo.type || "Unknown";
            }
            
            // Disease type badge (with color)
            if (elements.diseaseTypeBadge) {
                elements.diseaseTypeBadge.textContent = diseaseInfo.type || "Unknown";
                elements.diseaseTypeBadge.className = "disease-type " + (diseaseInfo.type || "unknown").toLowerCase();
            }
            
            // Icon
            if (elements.diseaseIcon) {
                elements.diseaseIcon.className = `fas ${diseaseInfo.icon || 'fa-leaf'}`;
                if (diseaseInfo.color) {
                    elements.diseaseIcon.style.color = diseaseInfo.color;
                }
            }
            
            // "Learn More" button - only show for actual diseases (not healthy or non-plant)
            if (elements.learnMoreBtn && diseaseInfo.id && diseaseInfo.id !== 'non-plant' && diseaseInfo.id !== 'healthy') {
                elements.learnMoreBtn.href = `disease-details.html?id=${diseaseInfo.id}`;
                elements.learnMoreBtn.style.display = 'inline-block';
            } else if (elements.learnMoreBtn) {
                elements.learnMoreBtn.style.display = 'none'; // Hide button
            }
            
            // Severity (High/Medium/Low)
            // Ask AiDiseaseData to calculate severity based on disease and confidence
            const severity = AiDiseaseData.getSeverity(data.plantStatus, parseFloat(data.confidence));
            if (elements.severityText) {
                elements.severityText.textContent = severity;
            }
            
            // Update the severity bars
            updateSeverityBars(severity);
            
            // Load treatment, prevention, and product recommendations
            loadRecommendations(diseaseInfo);
            
        } else {
            // No database info found - use simple defaults
            console.warn("⚠️ No disease info found, using default values");
            
            // Set severity to Medium
            if (elements.severityText) {
                elements.severityText.textContent = "Medium";
            }
            updateSeverityBars("Medium");
        }
        
        // ===== STEP 4: Load similar diseases =====
        loadSimilarDiseases(data.plantStatus);
    }
    
    // =========================
    // PART 6: LOAD RECOMMENDATIONS
    // =========================
    
    function loadRecommendations(diseaseInfo) {
        
        // ----- TREATMENT recommendations -----
        if (elements.treatmentList && diseaseInfo.treatment) {
            let html = ''; // Start with empty HTML
            
            // Go through each treatment item and create HTML for it
            diseaseInfo.treatment.forEach(item => {
                html += `
                    <li class="recommendation-item">
                        <div class="recommendation-item-header">
                            <i class="fas fa-check-circle recommendation-icon"></i>
                            <strong class="recommendation-name">${item.name}</strong>
                        </div>
                        <p class="recommendation-desc">${item.description || item.desc || ''}</p>
                        ${item.tip ? `
                        <div class="recommendation-tip">
                            <i class="fas fa-lightbulb"></i> ${item.tip}
                        </div>
                        ` : ''}
                    </li>
                `;
            });
            
            // Put the HTML into the page (or show "No information" if empty)
            elements.treatmentList.innerHTML = html || '<li class="recommendation-item">No treatment information available.</li>';
        }
        
        // ----- PREVENTION recommendations -----
        if (elements.preventionList && diseaseInfo.prevention) {
            let html = '';
            
            diseaseInfo.prevention.forEach(item => {
                html += `
                    <li class="recommendation-item">
                        <div class="recommendation-item-header">
                            <i class="fas fa-shield-alt recommendation-icon"></i>
                            <strong class="recommendation-name">${item.name}</strong>
                        </div>
                        <p class="recommendation-desc">${item.description || item.desc || ''}</p>
                        ${item.tip ? `
                        <div class="recommendation-tip">
                            <i class="fas fa-lightbulb"></i> ${item.tip}
                        </div>
                        ` : ''}
                    </li>
                `;
            });
            
            elements.preventionList.innerHTML = html || '<li class="recommendation-item">No prevention information available.</li>';
        }
        
        // ----- PRODUCT recommendations -----
        if (elements.productsList && diseaseInfo.products) {
            let html = '';
            
            diseaseInfo.products.forEach(item => {
                // Create star rating display (e.g., ★★★★☆ for 4.5)
                const rating = item.rating || 4.5;
                const fullStars = Math.floor(rating);        // Number of full stars
                const halfStar = rating % 1 >= 0.5;          // Whether to show half star
                
                // Build the stars HTML
                let stars = '';
                for (let i = 0; i < fullStars; i++) stars += '<i class="fas fa-star"></i>';
                if (halfStar) stars += '<i class="fas fa-star-half-alt"></i>';
                for (let i = 0; i < 5 - fullStars - (halfStar ? 1 : 0); i++) stars += '<i class="far fa-star"></i>';
                
                // Create product card HTML
                html += `
                    <div class="product-card">
                        <div class="product-icon">
                            <i class="fas ${item.icon || 'fa-flask'}"></i>
                        </div>
                        <h4 class="product-name">${item.name}</h4>
                        <p class="product-desc">${item.description || ''}</p>
                        <div class="product-rating">
                            ${stars} <span>(${rating})</span>
                        </div>
                        ${item.price ? `<div class="product-price">${item.price}</div>` : ''}
                        <button class="product-btn">View Details</button>
                    </div>
                `;
            });
            
            // Add to page
            elements.productsList.innerHTML = html || '<p class="no-products">No product recommendations available.</p>';
            
            // Add click handlers to all product buttons
            document.querySelectorAll('.product-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const productName = this.closest('.product-card').querySelector('.product-name').textContent;
                    // In a real app, this would open a product page
                    alert(`🔍 Viewing details for: ${productName}\n\n(This is a demo - in the full version, this would take you to the product page.)`);
                });
            });
        }
    }
    
    // =========================
    // PART 7: UPDATE SEVERITY BARS
    // =========================
    
    function updateSeverityBars(severity) {
        // Find the severity indicator element
        const indicator = document.getElementById("severityIndicator");
        if (!indicator) return; // Stop if not found
        
        // Find all the bars inside it
        const bars = indicator.querySelectorAll(".severity-bar");
        if (!bars.length) return;
        
        // First, remove "active" class from all bars (turn them off)
        bars.forEach(bar => bar.classList.remove("active"));
        
        // Then turn on the right number of bars based on severity
        if (severity === "High") {
            // High severity = all 3 bars on
            if (bars[0]) bars[0].classList.add("active");
            if (bars[1]) bars[1].classList.add("active");
            if (bars[2]) bars[2].classList.add("active");
        } else if (severity === "Medium") {
            // Medium severity = first 2 bars on
            if (bars[0]) bars[0].classList.add("active");
            if (bars[1]) bars[1].classList.add("active");
        } else if (severity === "Low") {
            // Low severity = only first bar on
            if (bars[0]) bars[0].classList.add("active");
        }
    }
    
    // =========================
    // PART 8: LOAD SIMILAR DISEASES
    // =========================
    
    function loadSimilarDiseases(currentStatus) {
        // If no similar diseases element or AiDiseaseData missing, stop
        if (!elements.similarDiseases || typeof AiDiseaseData === 'undefined') return;
        
        // Get ALL diseases from the database
        const allDiseases = AiDiseaseData.getAllDiseases();
        
        // Filter out the current disease and "non-plant"
        const similar = allDiseases.filter(d => d.id !== currentStatus && d.id !== 'non-plant');
        
        // Take only the first 4 similar diseases
        const displayDiseases = similar.slice(0, 4);
        
        // If no similar diseases found, show a message
        if (displayDiseases.length === 0) {
            elements.similarDiseases.innerHTML = `
                <div class="similar-item">
                    <span class="similar-name">No similar diseases</span>
                </div>
            `;
            return;
        }
        
        // Build HTML for each similar disease
        let html = '';
        displayDiseases.forEach(disease => {
            html += `
                <a href="disease-details.html?id=${disease.id}" class="similar-item" style="text-decoration: none;">
                    <span class="similar-name">
                        <i class="fas ${disease.icon || 'fa-leaf'}" style="color: ${disease.color || '#7f8c8d'}; margin-right: 8px;"></i>
                        ${disease.name}
                    </span>
                    <span class="similar-match">Learn more</span>
                </a>
            `;
        });
        
        // Put the HTML into the page
        elements.similarDiseases.innerHTML = html;
    }
    
    // =========================
    // PART 9: TAB FUNCTIONALITY
    // =========================
    // This makes the tabs (Treatment, Prevention, Products) work
    
    function setupTabs() {
        
        // This function switches between tabs
        function switchTab(tab) {
            console.log("🔄 Switching to tab:", tab);
            
            // Remove "active" class from all tab buttons
            if (elements.tabTreatment) elements.tabTreatment.classList.remove("active");
            if (elements.tabPrevention) elements.tabPrevention.classList.remove("active");
            if (elements.tabProducts) elements.tabProducts.classList.remove("active");
            
            // Hide all content sections
            if (elements.treatmentContent) elements.treatmentContent.classList.add("hidden");
            if (elements.preventionContent) elements.preventionContent.classList.add("hidden");
            if (elements.productsContent) elements.productsContent.classList.add("hidden");
            
            // Show the selected tab
            if (tab === "treatment") {
                if (elements.tabTreatment) elements.tabTreatment.classList.add("active");
                if (elements.treatmentContent) elements.treatmentContent.classList.remove("hidden");
            } else if (tab === "prevention") {
                if (elements.tabPrevention) elements.tabPrevention.classList.add("active");
                if (elements.preventionContent) elements.preventionContent.classList.remove("hidden");
            } else if (tab === "products") {
                if (elements.tabProducts) elements.tabProducts.classList.add("active");
                if (elements.productsContent) elements.productsContent.classList.remove("hidden");
            }
        }
        
        // Add click listeners to all tab buttons
        if (elements.tabTreatment) {
            elements.tabTreatment.addEventListener("click", () => switchTab("treatment"));
        }
        if (elements.tabPrevention) {
            elements.tabPrevention.addEventListener("click", () => switchTab("prevention"));
        }
        if (elements.tabProducts) {
            elements.tabProducts.addEventListener("click", () => switchTab("products"));
        }
    }
    
    // =========================
    // PART 10: ACTION BUTTONS
    // =========================
    
    function setupActionButtons() {
        
        // ----- PRINT button -----
        if (elements.printResult) {
            elements.printResult.addEventListener("click", () => {
                // window.print() opens the browser's print dialog
                window.print();
            });
        }
        
        // ----- SHARE button -----
        if (elements.shareResult) {
            elements.shareResult.addEventListener("click", function() {
                // Get disease info from localStorage
                const disease = localStorage.getItem("diseaseName") || "Unknown";
                const confidence = localStorage.getItem("confidence") || "0";
                
                // Check if the browser supports native sharing (mobile)
                if (navigator.share) {
                    // Use native share dialog
                    navigator.share({
                        title: 'AgroScan Diagnosis',
                        text: `My plant was diagnosed with: ${disease} (${confidence}% confidence)`,
                        url: window.location.href
                    });
                } else {
                    // Fallback: copy to clipboard
                    navigator.clipboard.writeText(
                        `AgroScan Diagnosis: ${disease} (${confidence}% confidence)`
                    );
                    alert("📋 Results copied to clipboard!");
                }
            });
        }
        
        // ----- NEW SCAN button -----
        if (elements.newScanBtn) {
            elements.newScanBtn.addEventListener("click", function() {
                // Go back to the scan page
                window.location.href = "scan.html";
            });
        }
    }
    
    // =========================
    // PART 11: START EVERYTHING
    // =========================
    
    // Set up tabs and buttons
    setupTabs();
    setupActionButtons();
    
    // Check if AiDiseaseData is available
    if (typeof AiDiseaseData !== 'undefined') {
        console.log("✅ Disease database ready with", Object.keys(AiDiseaseData.diseases).length, "diseases");
    } else {
        console.warn("⚠️ Warning: AiDiseaseData not found - make sure ai-disease-data.js is loaded before result.js");
    }
    
    // START THE WHOLE PROCESS by checking for data
    checkForData();
    
});

// =========================
// SIMPLE EXPLANATION OF HOW IT WORKS:
// =========================
/*
 
 1. USER SCANS A PLANT in scan.html
    ↓
 2. SCAN RESULTS ARE SAVED to localStorage (browser memory)
    ↓
 3. USER IS REDIRECTED to result.html
    ↓
 4. THIS FILE (result.js) RUNS and:
    a. Grabs the saved data from localStorage
    b. Looks up disease details in AiDiseaseData
    c. Fills all the HTML boxes with the information
    d. Sets up tabs and buttons
    ↓
 5. USER SEES their results!
 
 =========================
 WHAT IS localStorage?
 =========================
 
 localStorage is like a small storage box in your browser.
 It can save text data that stays there even if you close the browser.
 
 In this app, we use it to pass scan results from scan.html to result.html.
 
 =========================
 WHAT IS AiDiseaseData?
 =========================
 
 AiDiseaseData is a JavaScript object (like a dictionary) that contains
 information about all the plant diseases your app knows about:
 
 - What they're called
 - What their symptoms are
 - How to treat them
 - What products to use
 - What colors and icons to show
 
 =========================
 WHAT ARE TABS?
 =========================
 
 Tabs are like dividers in a notebook. They let you organize information:
 
 - TREATMENT tab: How to cure the disease
 - PREVENTION tab: How to stop it from happening
 - PRODUCTS tab: What products you can buy
 
 =========================
*/