// =========================
// SCAN.JS - SIMPLIFIED FOR BEGINNERS
// =========================
// This file handles:
// 1. Loading the AI model
// 2. Uploading images
// 3. Running predictions
// 4. Showing results or error messages

// =========================
// PART 1: SETUP - Like preparing your tools before starting work
// =========================

// This is the folder where your AI model is stored
const URL = "../model/";

// These are like containers that will hold our AI model and its settings
let model;              // Will store the actual AI model
let maxPredictions;     // Will store how many diseases the model knows
let modelLoaded = false; // Tracks if model is ready (starts as false)
let isScanning = false;  // Prevents clicking scan multiple times

// =========================
// PART 2: FINDING HTML ELEMENTS - Like finding tools in a toolbox
// =========================

// This function safely finds HTML elements by their ID
// If it can't find one, it shows a warning but doesn't crash
function getElementSafe(id) {
    const element = document.getElementById(id);
    if (!element) {
        console.warn(`⚠️ Couldn't find element: ${id}`);
    }
    return element;
}

// Get all the important elements from your HTML page
const uploadArea = getElementSafe("uploadArea");        // The box where you drag images
const fileInput = getElementSafe("fileInput");          // The actual file picker
const browseButton = getElementSafe("browseButton");    // The "Browse" button
const previewContainer = getElementSafe("previewContainer"); // Shows uploaded image
const previewImage = getElementSafe("previewImage");    // The image itself
const removeButton = getElementSafe("removeButton");    // Button to remove image
const scanButton = getElementSafe("scanButton");        // The "Scan" button
const analysisStatus = getElementSafe("analysisStatus"); // Shows "Analyzing..." message
const progressFill = getElementSafe("progressFill");    // The progress bar

// =========================
// PART 3: HELPER FUNCTIONS - Like small tools that do specific jobs
// =========================

// This function decides if a disease is High, Medium, or Low severity
// based on the confidence score
function getSeverityFromConfidence(confidence) {
    const confValue = parseFloat(confidence); // Convert text to number
    
    if (confValue >= 80) return 'High';      // 80% or higher = High severity
    if (confValue >= 60) return 'Medium';    // 60-79% = Medium severity
    return 'Low';                             // Below 60% = Low severity
}

// This function converts the model's class names into simple IDs
// Example: "early blight" becomes "early-blight" (easier to use in code)
function getStatusFromClass(className) {
    const classLower = className.toLowerCase(); // Convert to lowercase for easy comparison
    
    // Check what the class name contains and return a simple ID
    if (classLower.includes('not a plant')) {
        return 'non-plant';
    } else if (classLower.includes('healthy')) {
        return 'healthy';
    } else if (classLower.includes('early blight')) {
        return 'early-blight';
    } else if (classLower.includes('late blight')) {
        return 'late-blight';
    } else if (classLower.includes('bacterial spot')) {
        return 'bacterial-spot';
    } else if (classLower.includes('leaf mold')) {
        return 'leaf-mold';
    } else if (classLower.includes('mosaic')) {
        return 'mosaic-virus';
    } else if (classLower.includes('target_spot')) {
        return 'target-spot';
    } else if (classLower.includes('spider_mites')) {
        return 'spider-mites';
    } else if (classLower.includes('yellowleaf_curl_virus')) {
        return 'yellow-leaf-curl-virus';
    }
    
    // If nothing matches, return 'unknown'
    return 'unknown';
}

// This function converts class names into nice display names
// Example: "early blight" becomes "Early Blight" (looks better to users)
function getDisplayNameFromClass(className) {
    const classLower = className.toLowerCase();
    
    // Check each possible disease and return the nice version
    if (classLower.includes('not a plant')) return 'Not a Plant';
    if (classLower.includes('healthy')) return 'Healthy Plant';
    if (classLower.includes('early blight')) return 'Early Blight';
    if (classLower.includes('late blight')) return 'Late Blight';
    if (classLower.includes('bacterial spot')) return 'Bacterial Spot';
    if (classLower.includes('leaf mold')) return 'Leaf Mold';
    if (classLower.includes('mosaic')) return 'Mosaic Virus';
    if (classLower.includes('target_spot')) return 'Target Spot';
    if (classLower.includes('spider_mites')) return 'Spider Mites';
    if (classLower.includes('yellowleaf_curl_virus')) return 'Yellow Leaf Curl Virus';
    
    // If no match, just return the original
    return className;
}

// =========================
// PART 4: GETTING DISEASE INFO FROM DATABASE
// =========================

// This function asks the database for information about a disease
// It's like looking up a word in a dictionary
async function getDiseaseInfoFromDB(className) {
    try {
        console.log("🔍 Looking up disease in database:", className);
        
        // Ask the server for disease info (like making a phone call)
        const response = await fetch('../get-disease-info.php?class=' + encodeURIComponent(className));
        const data = await response.json(); // Convert response to readable format
        
        // If we found the disease, return its information
        if (data.success && data.data) {
            console.log("✅ Found disease:", data.data.display_name);
            return data.data;
        } else {
            console.log("⚠️ Disease not found in database");
            return null; // Nothing found
        }
    } catch (error) {
        console.error("❌ Error contacting database:", error);
        return null; // Something went wrong
    }
}

// =========================
// PART 5: CHECKING IF IMAGE IS A PLANT
// =========================

// This function checks if an image actually contains a plant
// It uses both the AI model AND a green pixel check
async function isPlantImage(predictions, imageElement) {
    // Get the top prediction from the AI
    const topPrediction = predictions[0];
    const topClass = topPrediction.className.toLowerCase();
    const topConfidence = topPrediction.probability;
    
    console.log(`🔍 Checking if image is a plant... Top guess: ${topClass} (${(topConfidence*100).toFixed(1)}% sure)`);
    
    // SPECIAL CASE: If AI thinks it's "not a plant"
    if (topClass.includes('not a plant')) {
        
        // If AI is VERY sure (>80%), definitely not a plant
        if (topConfidence > 0.8) {
            console.log("🚫 AI is very sure this is NOT a plant");
            return false;
        }
        
        // If AI is moderately sure (40-80%), check for green pixels
        if (topConfidence > 0.4 && topConfidence <= 0.8) {
            console.log("🔍 AI unsure - checking for green pixels...");
            const hasGreen = await quickGreenCheck(imageElement);
            
            if (hasGreen) {
                console.log("✅ Found green pixels - treating as plant");
                return true; // It IS a plant despite AI's guess
            } else {
                console.log("🚫 No green pixels - confirming NOT a plant");
                return false;
            }
        }
        
        // If AI is unsure (<40%), trust the green check more
        if (topConfidence <= 0.4) {
            console.log("🔍 AI very unsure - checking green pixels...");
            const hasGreen = await quickGreenCheck(imageElement);
            return hasGreen; // Return whatever green check says
        }
    }
    
    // For ANY other prediction, do a basic confidence check
    if (topConfidence < 0.4) {
        console.log("🚫 AI very unsure - rejecting");
        return false;
    }
    
    // For medium confidence predictions (40-60%), double-check with green pixels
    if (topConfidence < 0.6) {
        console.log("🔍 Medium confidence - verifying with green check...");
        const hasGreen = await quickGreenCheck(imageElement);
        if (!hasGreen) {
            console.log("🚫 No green pixels found");
            return false;
        }
        console.log("✅ Green pixels confirmed");
    }
    
    console.log("✅ Image passed all plant checks");
    return true; // It's a plant!
}

// =========================
// PART 6: CHECKING FOR GREEN PIXELS
// =========================

// This function looks for green and brown pixels in the image
// Plants usually have lots of green (leaves) or brown (stems/soil)
function quickGreenCheck(imageElement) {
    return new Promise((resolve) => {
        try {
            // Create a hidden canvas to analyze the image
            const canvas = document.createElement('canvas');
            canvas.width = 100;  // Small size for speed
            canvas.height = 100;
            const ctx = canvas.getContext('2d');
            
            // Make sure image is fully loaded before analyzing
            if (!imageElement.complete || imageElement.naturalWidth === 0) {
                // Wait for image to load
                imageElement.onload = () => {
                    ctx.drawImage(imageElement, 0, 0, 100, 100);
                    const data = ctx.getImageData(0, 0, 100, 100).data;
                    const result = analyzeGreenPixels(data);
                    resolve(result);
                };
                return;
            }
            
            // Image already loaded, analyze immediately
            ctx.drawImage(imageElement, 0, 0, 100, 100);
            const data = ctx.getImageData(0, 0, 100, 100).data;
            const result = analyzeGreenPixels(data);
            resolve(result);
            
        } catch (error) {
            console.error("Error in green check:", error);
            resolve(true); // If check fails, assume it might be a plant
        }
    });
}

// This function actually counts the green and brown pixels
function analyzeGreenPixels(data) {
    let greenPixels = 0;
    let brownPixels = 0;
    const totalPixels = data.length / 4; // Each pixel has 4 values (R,G,B,A)
    
    // Loop through every pixel in the image
    for (let i = 0; i < data.length; i += 4) {
        const r = data[i];     // Red value (0-255)
        const g = data[i + 1]; // Green value (0-255)
        const b = data[i + 2]; // Blue value (0-255)
        
        // Check for green pixels (typical healthy leaves)
        if (g > r && g > b && g > 60) {
            greenPixels++;
        }
        
        // Check for brown pixels (soil, stems, dead leaves)
        if (r > 100 && g > 50 && g < 150 && b < 100 && r > g) {
            brownPixels++;
        }
        
        // Check for yellow/orange pixels (diseased leaves)
        if (r > 150 && g > 100 && b < 100 && r > g && g > b) {
            greenPixels++; // Count as plant-related
        }
    }
    
    // Calculate percentage of plant-like pixels
    const plantPixels = greenPixels + brownPixels;
    const plantPercentage = (plantPixels / totalPixels) * 100;
    
    console.log(`🌱 Plant pixels: ${plantPercentage.toFixed(1)}% (Green: ${(greenPixels/totalPixels*100).toFixed(1)}%, Brown: ${(brownPixels/totalPixels*100).toFixed(1)}%)`);
    
    // If more than 5% of pixels are plant-like, it's probably a plant
    return plantPercentage > 5;
}

// =========================
// PART 7: COMPRESSING IMAGES
// =========================

// This makes images smaller so they upload faster
function compressImage(dataUrl, maxWidth = 800, quality = 0.6) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.src = dataUrl;
        
        img.onload = function() {
            try {
                const canvas = document.createElement('canvas');
                let width = img.width;
                let height = img.height;
                
                // If image is too wide, shrink it
                if (width > maxWidth) {
                    height = Math.round(height * (maxWidth / width));
                    width = maxWidth;
                }
                
                // If image is too tall, shrink it
                const maxHeight = 600;
                if (height > maxHeight) {
                    width = Math.round(width * (maxHeight / height));
                    height = maxHeight;
                }
                
                canvas.width = width;
                canvas.height = height;
                
                // Draw the image at the new size
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, width, height);
                
                // Convert to JPEG with reduced quality
                let compressedDataUrl = canvas.toDataURL('image/jpeg', quality);
                
                // If still too big, compress more
                if (compressedDataUrl.length > 2.5 * 1024 * 1024) {
                    compressedDataUrl = canvas.toDataURL('image/jpeg', 0.4);
                }
                
                console.log(`📸 Image size reduced: ${Math.round(dataUrl.length/1024)}KB → ${Math.round(compressedDataUrl.length/1024)}KB`);
                resolve(compressedDataUrl);
                
            } catch (error) {
                console.error("❌ Compression failed:", error);
                reject(error);
            }
        };
        
        img.onerror = function() {
            reject(new Error("Failed to load image for compression"));
        };
    });
}

// =========================
// PART 8: LOADING THE AI MODEL
// =========================

async function loadModel() {
    if (!scanButton) return; // Safety check
    
    try {
        console.log("Loading AI model from:", URL);
        
        const modelURL = URL + "model.json";
        const metadataURL = URL + "metadata.json";
        
        // Check if model files exist before loading
        const modelCheck = await fetch(modelURL, { method: 'HEAD' }).catch(() => null);
        
        if (!modelCheck) {
            console.warn("Model files not found - using DEMO MODE");
            modelLoaded = false;
            scanButton.disabled = false;
            showModelStatus("⚠️ Using DEMO MODE", true);
            return;
        }
        
        // Load the actual model
        model = await tmImage.load(modelURL, metadataURL);
        maxPredictions = model.getTotalClasses();
        modelLoaded = true;
        scanButton.disabled = false;
        
        console.log("✅ Model loaded! It knows", maxPredictions, "diseases");
        
        // Show what diseases the model knows
        try {
            const metadata = await fetch(metadataURL).then(res => res.json());
            console.log("📋 Diseases it can detect:", metadata.labels);
        } catch (e) {
            console.log("Couldn't load disease list");
        }
        
        showModelStatus("✅ AI Model Ready", false);
        
    } catch (error) {
        console.error("❌ Model loading failed:", error);
        modelLoaded = false;
        scanButton.disabled = false;
        showModelStatus("⚠️ Model error - using DEMO MODE", true);
    }
}

// Start loading as soon as page loads
if (scanButton) {
    loadModel();
}

// =========================
// PART 9: HANDLING FILE UPLOADS
// =========================

// When user clicks upload area, open file picker
if (uploadArea && fileInput) {
    uploadArea.addEventListener("click", function() {
        fileInput.click();
    });
}

// When user clicks browse button, open file picker
if (browseButton && fileInput) {
    browseButton.addEventListener("click", function(e) {
        e.stopPropagation();
        fileInput.click();
    });
}

// When user selects a file
if (fileInput) {
    fileInput.addEventListener("change", function() {
        const file = this.files[0];
        if (!file) return;

        // Check if file type is allowed
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            alert("❌ Please select a valid image file (JPG, PNG, or WEBP)");
            fileInput.value = "";
            return;
        }

        // Check if file is too big
        const maxSize = 10 * 1024 * 1024; // 10MB
        if (file.size > maxSize) {
            alert("❌ File too large. Maximum size is 10MB.");
            fileInput.value = "";
            return;
        }

        // Read and display the image
        const reader = new FileReader();

        reader.onload = function(e) {
            if (previewImage) previewImage.src = e.target.result;
            if (previewContainer) previewContainer.classList.remove("hidden");
            if (uploadArea) uploadArea.classList.add("hidden");
            if (scanButton) scanButton.disabled = false;
            
            if (progressFill) progressFill.style.width = "0%";
            
            console.log("✅ Image loaded:", file.name, "Size:", Math.round(file.size/1024), "KB");
        };

        reader.onerror = function() {
            alert("❌ Error reading file. Please try again.");
        };

        reader.readAsDataURL(file);
    });
}

// =========================
// PART 10: REMOVING IMAGES
// =========================

if (removeButton) {
    removeButton.addEventListener("click", function() {
        if (fileInput) fileInput.value = "";           // Clear file input
        if (previewImage) previewImage.src = "#";       // Clear preview
        if (previewContainer) previewContainer.classList.add("hidden"); // Hide preview
        if (uploadArea) uploadArea.classList.remove("hidden"); // Show upload area
        if (scanButton) scanButton.disabled = true;     // Disable scan button
        if (analysisStatus) analysisStatus.classList.add("hidden"); // Hide status
        if (progressFill) progressFill.style.width = "0%"; // Reset progress
        
        console.log("✅ Image removed");
    });
}

// =========================
// PART 11: DRAG AND DROP
// =========================

if (uploadArea) {
    // Highlight when dragging over
    uploadArea.addEventListener("dragover", function(e) {
        e.preventDefault();
        this.classList.add("dragover");
    });

    // Remove highlight when leaving
    uploadArea.addEventListener("dragleave", function(e) {
        e.preventDefault();
        this.classList.remove("dragover");
    });

    // Handle dropped file
    uploadArea.addEventListener("drop", function(e) {
        e.preventDefault();
        this.classList.remove("dragover");
        
        const file = e.dataTransfer.files[0];
        if (file && file.type.match('image.*')) {
            if (fileInput) {
                fileInput.files = e.dataTransfer.files;
                const event = new Event('change', { bubbles: true });
                fileInput.dispatchEvent(event);
            }
        } else {
            alert("❌ Please drop an image file");
        }
    });
}

// =========================
// PART 12: SCAN BUTTON CLICK
// =========================

if (scanButton) {
    scanButton.addEventListener("click", async function() {
        // Prevent multiple clicks
        if (isScanning) return;
        
        // Make sure there's an image
        if (!previewImage || !previewImage.src || previewImage.src === "#" || previewImage.src === window.location.href) {
            alert("❌ Please upload an image first.");
            return;
        }

        // Start scanning
        isScanning = true;
        scanButton.disabled = true;
        
        if (analysisStatus) analysisStatus.classList.remove("hidden");
        
        // Start progress bar animation
        let progress = 0;
        if (progressFill) progressFill.style.width = "0%";
        
        const interval = setInterval(() => {
            progress += 5;
            if (progressFill) progressFill.style.width = progress + "%";
            
            if (progress >= 100) {
                clearInterval(interval);
            }
        }, 100);
        
        // Wait 2 seconds (for dramatic effect)
        await new Promise(resolve => setTimeout(resolve, 2000));
        
        // Run the actual prediction
        await runPrediction();
    });
}

// =========================
// PART 13: THE MAIN PREDICTION FUNCTION
// =========================

async function runPrediction() {
    try {
        let diseaseName = "Unknown";
        let confidence = 0;
        let status = "unknown";
        let displayName = "Unknown";
        let diseaseInfo = null;
        
        // ===== STEP 1: Get prediction from model =====
        if (modelLoaded && model) {
            console.log("🔍 AI is analyzing the image...");
            
            const predictions = await model.predict(previewImage);
            
            // Sort predictions (highest confidence first)
            predictions.sort((a, b) => b.probability - a.probability);
            let highest = predictions[0];
            
            // Show all predictions (useful for debugging)
            console.log("📊 AI's guesses:");
            predictions.forEach((p, index) => {
                console.log(`   ${index + 1}. ${p.className}: ${(p.probability * 100).toFixed(2)}% sure`);
            });
            
            diseaseName = highest.className;
            confidence = (highest.probability * 100).toFixed(2);
            
            // Try to get more info from database
            diseaseInfo = await getDiseaseInfoFromDB(diseaseName);
            
            if (diseaseInfo) {
                // Use database info if available
                displayName = diseaseInfo.display_name;
                status = diseaseInfo.disease_type;
                console.log(`🏆 AI thinks it's: ${displayName} (${confidence}% sure) - Type: ${status}`);
            } else {
                // Use fallback functions if database fails
                status = getStatusFromClass(diseaseName);
                displayName = getDisplayNameFromClass(diseaseName);
                console.log(`🏆 AI thinks it's: ${displayName} (${confidence}% sure) - using fallback`);
            }
            
            // ===== STEP 2: Check if it's actually a plant =====
            const isPlant = await isPlantImage(predictions, previewImage);
            
            if (!isPlant || status === 'non-plant' || status === 'invalid') {
                console.log("🚫 Not a plant - showing message");
                showNonPlantPopup();
                resetScanState();
                return;
            }
            
        } else {
            // ===== DEMO MODE (when model isn't available) =====
            console.log("🎮 DEMO MODE - making up a random disease");
            
            await new Promise(resolve => setTimeout(resolve, 1000));
            
            // Pick a random disease for demonstration
            const randomValue = Math.random();
            let selected;
            
            if (randomValue < 0.1) {
                selected = { name: "not a plant", probability: 0.92 };
            } else if (randomValue < 0.2) {
                selected = { name: "healthy plant", probability: 0.88 };
            } else if (randomValue < 0.3) {
                selected = { name: "early blight", probability: 0.85 };
            } else if (randomValue < 0.4) {
                selected = { name: "late blight", probability: 0.87 };
            } else if (randomValue < 0.5) {
                selected = { name: "bacterial spot", probability: 0.86 };
            } else if (randomValue < 0.6) {
                selected = { name: "leaf mold", probability: 0.83 };
            } else if (randomValue < 0.7) {
                selected = { name: "mosaic", probability: 0.84 };
            } else if (randomValue < 0.8) {
                selected = { name: "target_spot", probability: 0.82 };
            } else if (randomValue < 0.9) {
                selected = { name: "spider_mites", probability: 0.81 };
            } else {
                selected = { name: "yellowleaf_curl_virus", probability: 0.89 };
            }
            
            diseaseName = selected.name;
            confidence = (selected.probability * 100).toFixed(2);
            status = getStatusFromClass(diseaseName);
            displayName = getDisplayNameFromClass(diseaseName);
            
            console.log(`🎮 DEMO says: ${displayName} (${confidence}% sure)`);
            
            if (status === 'non-plant') {
                showNonPlantPopup();
                resetScanState();
                return;
            }
        }
        
        // ===== STEP 3: THE MAGIC PART - Confidence Threshold! =====
        // This is what solves your problem with unknown diseases like Rust
        
        // Set a threshold - if AI is less than 70% sure, we don't trust it
        const CONFIDENCE_THRESHOLD = 70; // You can change this number!
        
        // Check if AI is confident enough
        if (confidence < CONFIDENCE_THRESHOLD) {
            console.log(`⚠️ AI is not confident enough (${confidence}% < ${CONFIDENCE_THRESHOLD}%)`);
            console.log("❓ This might be a disease the model hasn't seen before (like Rust)");
            
            // Show "No Match Found" message instead of a wrong disease
            showNoResultPopup();
            resetScanState();
            return; // Stop here - don't save or redirect
        }
        
        // ===== STEP 4: Save the scan (only for confident predictions) =====
        console.log("✅ AI is confident! Saving results...");
        
        // Decide if plant is healthy or affected
        const isHealthy = diseaseName.toLowerCase().includes('healthy');
        const leafCondition = isHealthy ? 'Unaffected' : 'Affected';
        
        console.log(`📋 Leaf condition: ${leafCondition}`);
        
        // Compress and prepare image
        const compressedImage = await compressImage(previewImage.src, 600, 0.6);
        const blob = dataURLtoBlob(compressedImage);
        
        // Prepare data to send to server
        const formData = new FormData();
        formData.append('image', blob, 'scan.jpg');
        formData.append('leaf_condition', leafCondition);
        formData.append('disease_name', displayName);
        formData.append('confidence', confidence);
        
        // Send to server
        try {
            const response = await fetch('save-scan.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                console.log("✅ Scan saved with ID:", data.scan_id);
                
                // Also save a copy in browser storage (backup)
                saveScanToLocalStorage({
                    diseaseName: displayName,
                    confidence: confidence,
                    status: status,
                    leafCondition: leafCondition,
                    image: compressedImage,
                    scanId: data.scan_id
                });
                
                // Go to results page
                window.location.href = `result.php?id=${data.scan_id}`;
            } else {
                console.error("❌ Failed to save scan");
                // Fallback - save locally only
                saveScanToLocalStorage({
                    diseaseName: displayName,
                    confidence: confidence,
                    status: status,
                    leafCondition: leafCondition,
                    image: compressedImage
                });
                window.location.href = "result.php?scan=success";
            }
        } catch (error) {
            console.error("❌ Error saving:", error);
            saveScanToLocalStorage({
                diseaseName: displayName,
                confidence: confidence,
                status: status,
                leafCondition: leafCondition,
                image: compressedImage
            });
            window.location.href = "result.php?scan=success";
        }
        
    } catch (error) {
        console.error("❌ Prediction error:", error);
        resetScanState();
        alert("❌ Analysis failed: " + error.message);
    }
}

// =========================
// PART 14: HELPER FUNCTIONS
// =========================

function resetScanState() {
    if (analysisStatus) analysisStatus.classList.add("hidden");
    if (scanButton) scanButton.disabled = false;
    if (progressFill) progressFill.style.width = "0%";
    isScanning = false;
}

// Convert data URL to a file blob (for uploading)
function dataURLtoBlob(dataURL) {
    const arr = dataURL.split(',');
    const mime = arr[0].match(/:(.*?);/)[1];
    const bstr = atob(arr[1]);
    let n = bstr.length;
    const u8arr = new Uint8Array(n);
    
    while (n--) {
        u8arr[n] = bstr.charCodeAt(n);
    }
    
    return new Blob([u8arr], { type: mime });
}

// Save scan to browser's local storage (backup)
function saveScanToLocalStorage(scanData) {
    try {
        let scans = [];
        const savedScans = localStorage.getItem('plantScans');
        
        if (savedScans) {
            scans = JSON.parse(savedScans);
        }
        
        const newScan = {
            ...scanData,
            id: Date.now(),
            formattedDate: new Date().toLocaleDateString('en-US', { 
                year: 'numeric', month: 'long', day: 'numeric' 
            })
        };
        
        scans.unshift(newScan);
        
        // Keep only last 15 scans (prevent storage overflow)
        if (scans.length > 15) {
            scans = scans.slice(0, 15);
        }
        
        localStorage.setItem('plantScans', JSON.stringify(scans));
        console.log("✅ Scan saved to browser storage");
        
    } catch (error) {
        console.error("❌ Failed to save to browser storage:", error);
    }
}

// =========================
// PART 15: POPUP MESSAGES
// =========================

function showNonPlantPopup() {
    removeExistingPopup(".non-plant-popup");
    
    const overlay = createOverlay();
    const popup = createPopup(`
        <i class="fas fa-exclamation-triangle" style="font-size: 4rem; color: #f0b000; margin-bottom: 20px;"></i>
        <h2 style="color: #1a4d2e; margin-bottom: 15px;">Not a Plant Image</h2>
        <p style="color: #2e5f3d; margin-bottom: 25px;">
            Please upload a clear photo of a plant leaf.
        </p>
        <button id="popupOkBtn" class="popup-btn">OK</button>
    `);
    
    overlay.appendChild(popup);
    document.body.appendChild(overlay);
    
    document.getElementById("popupOkBtn").addEventListener("click", function() {
        document.body.removeChild(overlay);
        if (removeButton) removeButton.click();
    });
}

function showNoResultPopup() {
    removeExistingPopup(".no-result-popup");
    
    const overlay = createOverlay();
    const popup = createPopup(`
        <i class="fas fa-question-circle" style="font-size: 4rem; color: #7a9a83; margin-bottom: 20px;"></i>
        <h2 style="color: #1a4d2e; margin-bottom: 15px;">Disease Not Recognized</h2>
        <p style="color: #2e5f3d; margin-bottom: 15px;">
            The AI isn't confident about this image.
        </p>
        <p style="color: #5e7d68; margin-bottom: 25px; font-size: 0.95rem;">
            This could be because:<br>
            • The disease is not in our database (like Rust)<br>
            • The image quality is low<br>
            • The symptoms aren't clear
        </p>
        <button id="noResultOkBtn" class="popup-btn">Try Again</button>
    `);
    
    overlay.appendChild(popup);
    document.body.appendChild(overlay);
    
    document.getElementById("noResultOkBtn").addEventListener("click", function() {
        document.body.removeChild(overlay);
        if (removeButton) removeButton.click();
    });
}

// Helper functions for popups
function removeExistingPopup(selector) {
    const existing = document.querySelector(selector);
    if (existing) existing.remove();
}

function createOverlay() {
    const overlay = document.createElement("div");
    overlay.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    `;
    return overlay;
}

function createPopup(content) {
    const popup = document.createElement("div");
    popup.style.cssText = `
        background: white;
        border-radius: 20px;
        padding: 30px;
        max-width: 400px;
        width: 90%;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    `;
    popup.innerHTML = content;
    
    // Add style for the OK button
    const style = document.createElement('style');
    style.textContent = `
        .popup-btn {
            background: #1f5e3a;
            color: white;
            border: none;
            border-radius: 40px;
            padding: 12px 40px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }
        .popup-btn:hover {
            background: #154e2b;
        }
    `;
    document.head.appendChild(style);
    
    return popup;
}

function showModelStatus(message, isError = false) {
    const container = document.querySelector(".scan-container");
    if (!container) return;
    
    removeExistingPopup(".model-status");
    
    const statusDiv = document.createElement("div");
    statusDiv.className = "model-status";
    statusDiv.style.cssText = `
        padding: 12px 20px;
        border-radius: 12px;
        margin: 15px 0;
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        gap: 10px;
        animation: slideDown 0.3s ease;
    `;
    
    if (isError) {
        statusDiv.style.background = "#f8d7da";
        statusDiv.style.color = "#721c24";
        statusDiv.style.border = "1px solid #f5c6cb";
        statusDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${message}`;
    } else {
        statusDiv.style.background = "#d4edda";
        statusDiv.style.color = "#155724";
        statusDiv.style.border = "1px solid #c3e6cb";
        statusDiv.innerHTML = `<i class="fas fa-check-circle"></i> ${message}`;
    }
    
    container.prepend(statusDiv);
    
    if (!isError) {
        setTimeout(() => {
            statusDiv.style.opacity = "0";
            statusDiv.style.transition = "opacity 0.5s";
            setTimeout(() => {
                if (statusDiv.parentNode) statusDiv.remove();
            }, 500);
        }, 3000);
    }
}

// =========================
// PART 16: PAGE LOAD SETUP
// =========================

document.addEventListener("DOMContentLoaded", function() {
    console.log("✅ Scan page ready");
    console.log("📁 Looking for model in:", URL);
    
    // Add animation styles if they don't exist
    if (!document.querySelector('#scan-animations')) {
        const style = document.createElement('style');
        style.id = 'scan-animations';
        style.textContent = `
            @keyframes slideDown {
                from {
                    opacity: 0;
                    transform: translateY(-10px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            .upload-area.dragover {
                border-color: #1f5e3a !important;
                background: #e8f5e8 !important;
                transform: scale(1.02);
                transition: all 0.2s ease;
            }
        `;
        document.head.appendChild(style);
    }
});

// =========================
// PART 17: ERROR HANDLING
// =========================

if (previewImage) {
    previewImage.addEventListener("error", function() {
        console.error("Image failed to load");
        
        const container = document.querySelector(".scan-container");
        if (container) {
            const errorDiv = document.createElement("div");
            errorDiv.style.cssText = `
                background: #f8d7da;
                color: #721c24;
                padding: 15px;
                border-radius: 12px;
                margin: 10px 0;
                text-align: center;
            `;
            errorDiv.innerHTML = `
                <i class="fas fa-exclamation-circle"></i>
                Failed to load image. Please try another file.
            `;
            
            container.prepend(errorDiv);
            setTimeout(() => errorDiv.remove(), 3000);
        }
        
        if (fileInput) fileInput.value = "";
        if (previewContainer) previewContainer.classList.add("hidden");
        if (uploadArea) uploadArea.classList.remove("hidden");
        if (scanButton) scanButton.disabled = true;
    });
}