// =========================
// SCAN HISTORY - SIMPLIFIED FOR BEGINNERS
// =========================
// WHAT THIS FILE DOES:
// 1. Saves your plant scans to your browser's memory (localStorage)
// 2. Shows you your past scans
// 3. Lets you delete old scans
// 4. Shows statistics (total scans, unique diseases, etc.)

// =========================
// PART 1: THE SCAN HISTORY CLASS
// =========================
// A "class" is like a blueprint for creating objects that store data and functions
// Think of it like a filing cabinet that organizes all your scan records

class ScanHistory {
    
    // =========================
    // PART 2: SETUP - Runs automatically when a new ScanHistory is created
    // =========================
    constructor() {
        // This is like a drawer label in your filing cabinet
        // It's the name we use to find our scans in the browser's storage
        this.STORAGE_KEY = 'agroscan_history';
        
        // When you create a new ScanHistory, it automatically knows to use this key
        console.log("📁 Scan History system ready - will use storage key:", this.STORAGE_KEY);
    }
    
    // =========================
    // PART 3: SAVING A NEW SCAN
    // =========================
    // This function saves a new plant scan to your browser's memory
    // scanData is an object containing all the scan information
    saveScan(scanData) {
        // Step 1: Get any existing scans from before
        // Think of this like taking out your old photo album before adding new photos
        let history = this.getHistory();
        
        console.log("💾 Saving new scan to history...");
        
        // Step 2: Create a new scan record with all the details
        // This is like filling out a new index card for your filing cabinet
        const newScan = {
            // Give it a unique ID (like a receipt number)
            id: this.generateId(),
            
            // Store the image (or use a placeholder if no image)
            image: scanData.image || 'images/placeholder.jpg',
            
            // Store the disease name
            diseaseName: scanData.diseaseName || 'Unknown',
            
            // Store the confidence score
            confidence: scanData.confidence || '0',
            
            // Store the current date and time
            date: new Date().toISOString(),
            
            // Store a nicely formatted version of the date
            formattedDate: this.formatDate(new Date()),
            
            // Store what kind of plant it was
            plantType: scanData.plantType || 'Unknown',
            
            // Store how severe the disease was
            severity: scanData.severity || 'Medium'
        };
        
        console.log("📋 New scan details:", newScan.diseaseName, "-", newScan.confidence + "% confident");
        
        // Step 3: Add the new scan to the BEGINNING of the list
        // unshift() adds to the front, so newest scans appear first
        history.unshift(newScan);
        
        // Step 4: Don't keep too many scans (prevents storage from getting too full)
        // If we have more than 50 scans, keep only the newest 50
        if (history.length > 50) {
            history = history.slice(0, 50);
            console.log("📊 Kept only the 50 most recent scans");
        }
        
        // Step 5: Save everything back to the browser's storage
        // JSON.stringify converts our data to text that can be saved
        localStorage.setItem(this.STORAGE_KEY, JSON.stringify(history));
        
        console.log("✅ Scan saved successfully! Total scans now:", history.length);
        
        // Step 6: Update the statistics display (if the history page is open)
        this.updateStats();
        
        // Return the new scan in case someone needs it
        return newScan;
    }
    
    // =========================
    // PART 4: GETTING ALL SCANS
    // =========================
    // This function retrieves all saved scans from browser storage
    getHistory() {
        // Try to get the saved scans from localStorage
        const history = localStorage.getItem(this.STORAGE_KEY);
        
        if (history) {
            // If we found scans, convert them from text back to objects
            // JSON.parse turns the saved text back into usable data
            console.log("📂 Loaded", JSON.parse(history).length, "scans from storage");
            return JSON.parse(history);
        } else {
            // If no scans found, return an empty list
            console.log("📂 No saved scans found - starting fresh");
            return [];
        }
    }
    
    // =========================
    // PART 5: FINDING A SPECIFIC SCAN
    // =========================
    // This function finds one scan by its ID number
    getScan(id) {
        // Get all scans
        const history = this.getHistory();
        
        // Look through all scans until we find the one with matching ID
        // find() stops when it finds a match
        const found = history.find(scan => scan.id === id);
        
        if (found) {
            console.log("🔍 Found scan with ID:", id);
        } else {
            console.log("🔍 No scan found with ID:", id);
        }
        
        return found;
    }
    
    // =========================
    // PART 6: DELETING A SCAN
    // =========================
    // This function removes one scan by its ID
    deleteScan(id) {
        // Get all scans
        let history = this.getHistory();
        
        console.log("🗑️ Deleting scan with ID:", id);
        
        // Keep only scans that DON'T have this ID
        // filter() creates a new list without the matching scan
        history = history.filter(scan => scan.id !== id);
        
        // Save the updated list back to storage
        localStorage.setItem(this.STORAGE_KEY, JSON.stringify(history));
        
        console.log("✅ Scan deleted. Remaining scans:", history.length);
        
        // Update statistics
        this.updateStats();
        
        return history;
    }
    
    // =========================
    // PART 7: CLEARING ALL HISTORY
    // =========================
    // This function removes ALL scans (be careful!)
    clearHistory() {
        console.log("⚠️ Clearing ALL scan history...");
        
        // Remove the entire storage item
        localStorage.removeItem(this.STORAGE_KEY);
        
        console.log("✅ All history cleared");
        
        // Update statistics
        this.updateStats();
    }
    
    // =========================
    // PART 8: GETTING STATISTICS
    // =========================
    // This function calculates summary information about your scans
    getStats() {
        // Get all scans
        const history = this.getHistory();
        
        // If there are no scans, return zeros
        if (history.length === 0) {
            console.log("📊 No scans to calculate stats");
            return {
                total: 0,
                uniqueDiseases: 0,
                lastScan: null
            };
        }
        
        // Count how many different diseases we've seen
        // Set automatically removes duplicates
        const uniqueDiseases = new Set(history.map(scan => scan.diseaseName)).size;
        
        // Find out when the last scan was
        const lastScan = new Date(history[0].date);
        const now = new Date();
        const diffDays = Math.floor((now - lastScan) / (1000 * 60 * 60 * 24));
        
        // Convert days to friendly text
        let lastScanText;
        if (diffDays === 0) {
            lastScanText = 'Today';
        } else if (diffDays === 1) {
            lastScanText = 'Yesterday';
        } else {
            lastScanText = `${diffDays} days ago`;
        }
        
        console.log("📊 Stats calculated:", history.length, "total scans,", uniqueDiseases, "unique diseases");
        
        // Return all the stats
        return {
            total: history.length,
            uniqueDiseases: uniqueDiseases,
            lastScan: lastScanText
        };
    }
    
    // =========================
    // PART 9: CREATING UNIQUE IDs
    // =========================
    // This function creates a unique ID for each scan
    // It combines the current time with random letters/numbers
    generateId() {
        // Get current time in milliseconds
        const timestamp = Date.now();
        
        // Generate random letters and numbers
        const random = Math.random().toString(36).substr(2, 9);
        
        // Combine them
        const id = 'scan_' + timestamp + '_' + random;
        
        console.log("🔑 Generated new ID:", id);
        
        return id;
    }
    
    // =========================
    // PART 10: FORMATTING DATES
    // =========================
    // This function makes dates look nice for display
    formatDate(date) {
        // These options control how the date looks
        const options = { 
            year: 'numeric',      // Show full year (2026)
            month: 'short',        // Show short month name (Mar, Apr)
            day: 'numeric',        // Show day number (19)
            hour: '2-digit',       // Show hour (09)
            minute: '2-digit'      // Show minutes (30)
        };
        
        // Convert to nice format like "Mar 19, 2026, 09:30 AM"
        const formatted = date.toLocaleDateString('en-US', options);
        
        return formatted;
    }
    
    // =========================
    // PART 11: UPDATING STATS DISPLAY
    // =========================
    // This function tells the history page to refresh its stats
    updateStats() {
        // Check if the history page has a function to update stats
        if (window.updateHistoryStats) {
            console.log("🔄 Updating stats on history page");
            window.updateHistoryStats();
        }
    }
}

// =========================
// PART 12: CREATE A READY-TO-USE INSTANCE
// =========================
// This creates one ScanHistory object that we can use anywhere
// Think of it like setting up your filing cabinet and leaving it open
const scanHistory = new ScanHistory();

console.log("✅ Scan History system is ready to use!");

// =========================
// PART 13: HOW TO USE THIS - EXAMPLES FOR BEGINNERS
// =========================
/*
=========================================================================
EXAMPLE 1: Saving a scan (put this in your scan.js after getting results)
=========================================================================

// After your AI model gives you results, you can save them like this:
function saveMyScan() {
    
    // Step 1: Create an object with all your scan data
    const myScanData = {
        diseaseName: "Early Blight",        // What the AI found
        confidence: "94",                    // How confident the AI is
        image: "data:image/jpeg;base64,...", // The actual image data
        plantType: "Tomato",                  // What plant was scanned
        severity: "High"                       // How severe it is
    };
    
    // Step 2: Save it using our scanHistory system
    const savedScan = scanHistory.saveScan(myScanData);
    
    // Step 3: You can use the returned data if needed
    console.log("Saved with ID:", savedScan.id);
}

=========================================================================
EXAMPLE 2: Getting all your past scans
=========================================================================

// To see all your saved scans:
function showAllScans() {
    const allScans = scanHistory.getHistory();
    
    console.log("You have", allScans.length, "saved scans");
    
    // Loop through each scan and display it
    allScans.forEach((scan, index) => {
        console.log(`${index + 1}. ${scan.diseaseName} - ${scan.confidence}% - ${scan.formattedDate}`);
    });
}

=========================================================================
EXAMPLE 3: Getting statistics
=========================================================================

// To see summary information:
function showStats() {
    const stats = scanHistory.getStats();
    
    console.log("📊 SCAN STATISTICS");
    console.log("   Total scans:", stats.total);
    console.log("   Different diseases:", stats.uniqueDiseases);
    console.log("   Last scan:", stats.lastScan);
}

=========================================================================
EXAMPLE 4: Deleting a scan
=========================================================================

// To delete a specific scan by its ID:
function deleteAScan(scanId) {
    if (confirm("Are you sure you want to delete this scan?")) {
        scanHistory.deleteScan(scanId);
        console.log("Scan deleted");
    }
}

=========================================================================
EXAMPLE 5: Clearing all history (use with caution!)
=========================================================================

// To delete ALL scans:
function clearEverything() {
    if (confirm("Are you sure you want to delete ALL scans? This cannot be undone!")) {
        scanHistory.clearHistory();
        console.log("All scans deleted");
    }
}

=========================================================================
HOW TO TEST THIS IN YOUR BROWSER:
=========================================================================

1. Open your website
2. Press F12 to open Developer Tools
3. Click on the "Console" tab
4. Type any of these commands and press Enter:

   scanHistory.getHistory()           - See all your scans
   scanHistory.getStats()              - See your statistics
   scanHistory.deleteScan("scan_123")  - Delete a specific scan (use a real ID)

=========================================================================
WHAT IS LOCALSTORAGE?
=========================================================================

- localStorage is like a small storage box in your browser
- It can save about 5-10 MB of data
- Data stays there even if you close the browser
- It's ONLY on YOUR computer - not on the server
- Perfect for saving your scan history!

=========================================================================
*/