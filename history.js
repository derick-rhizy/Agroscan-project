// =========================
// HISTORY.JS - SIMPLIFIED FOR BEGINNERS
// =========================
// WHAT THIS FILE DOES:
// 1. Shows all your past plant scans in a grid
// 2. Lets you search through your scans
// 3. Lets you filter scans by time (recent, this month, all)
// 4. Shows statistics (total scans, unique diseases, last scan)
// 5. Lets you delete individual scans or clear all history

// =========================
// PART 1: WAIT FOR PAGE TO LOAD
// =========================
// This waits until the entire HTML page is loaded before running our code
document.addEventListener('DOMContentLoaded', function() {
    
    console.log("✅ History page loaded - getting your scan history...");
    
    // =========================
    // PART 2: FIND ALL THE HTML ELEMENTS
    // =========================
    // Think of this like finding all the boxes on your page that we need to work with
    
    // The grid where all the history cards will go
    const historyGrid = document.getElementById('historyGrid');
    
    // The message to show when there's no history
    const noHistory = document.getElementById('noHistory');
    
    // The search box where you can type to find scans
    const searchInput = document.getElementById('searchHistory');
    
    // All the filter buttons (All, Recent, This Month)
    const filterButtons = document.querySelectorAll('.filter-btn');
    
    // The button to clear all history
    const clearHistoryBtn = document.getElementById('clearHistory');
    
    // Stats display elements
    const totalScansEl = document.getElementById('totalScans');           // Shows total number of scans
    const uniqueDiseasesEl = document.getElementById('uniqueDiseases');   // Shows how many different diseases
    const lastScanEl = document.getElementById('lastScan');               // Shows when you last scanned
    
    // =========================
    // PART 3: SETUP VARIABLES
    // =========================
    // These keep track of what the user is doing
    
    // What filter is currently selected ('all', 'recent', or 'month')
    let currentFilter = 'all';
    
    // What the user is searching for (from the search box)
    let searchTerm = '';
    
    // =========================
    // PART 4: START LOADING HISTORY
    // =========================
    // This kicks everything off
    loadHistory();
    
    // Make the updateStats function available to other files (like scan-history.js)
    // This way, when a new scan is saved, it can tell this page to update
    window.updateHistoryStats = updateStats;
    
    // =========================
    // PART 5: LOAD HISTORY - MAIN FUNCTION
    // =========================
    // This function gets all scans and displays them
    function loadHistory() {
        console.log("📂 Loading scan history...");
        
        // Get all scans from the scanHistory system (from scan-history.js)
        const history = scanHistory.getHistory();
        
        console.log(`📊 Found ${history.length} total scans`);
        
        // Update the statistics display
        updateStats();
        
        // Check if there are any scans at all
        if (history.length === 0) {
            // No scans - show the "no history" message
            console.log("📭 No scans found - showing empty message");
            historyGrid.innerHTML = '';           // Clear the grid
            noHistory.classList.remove('hidden'); // Show the "no history" message
            return; // Stop here
        }
        
        // We have scans - hide the "no history" message
        noHistory.classList.add('hidden');
        
        // Apply filters (search and date filter)
        let filteredHistory = filterHistory(history);
        
        console.log(`🔍 After filtering: ${filteredHistory.length} scans match`);
        
        // Display the filtered scans
        displayHistory(filteredHistory);
    }
    
    // =========================
    // PART 6: FILTER HISTORY
    // =========================
    // This function filters scans based on search term and date filter
    function filterHistory(history) {
        
        // Go through each scan and decide if it should be shown
        return history.filter(scan => {
            
            // ----- SEARCH FILTER -----
            // Check if the disease name contains what the user typed
            let matchesSearch = true; // Start as true
            
            if (searchTerm !== '') {
                // User typed something - check if disease name includes it
                // .toLowerCase() makes both lowercase so "Blight" matches "blight"
                matchesSearch = scan.diseaseName.toLowerCase().includes(searchTerm.toLowerCase());
            }
            
            // ----- DATE FILTER -----
            let matchesDate = true; // Start as true
            
            // Convert the scan's date string into a real Date object for comparison
            const scanDate = new Date(scan.date);
            const now = new Date(); // Current date and time
            
            if (currentFilter === 'recent') {
                // "Recent" means last 7 days
                const sevenDaysAgo = new Date();
                sevenDaysAgo.setDate(sevenDaysAgo.getDate() - 7);
                matchesDate = scanDate >= sevenDaysAgo;
                
            } else if (currentFilter === 'month') {
                // "This Month" means from the 1st of this month until now
                const firstDayOfMonth = new Date(now.getFullYear(), now.getMonth(), 1);
                matchesDate = scanDate >= firstDayOfMonth;
            }
            // If filter is 'all', matchesDate stays true
            
            // Scan must match BOTH search AND date to be shown
            return matchesSearch && matchesDate;
        });
    }
    
    // =========================
    // PART 7: DISPLAY HISTORY CARDS
    // =========================
    // This function creates HTML cards for each scan and puts them on the page
    function displayHistory(history) {
        
        // If no scans match after filtering, show a message
        if (history.length === 0) {
            console.log("🔍 No scans match your search/filter");
            historyGrid.innerHTML = `
                <div class="no-history" style="grid-column: 1/-1;">
                    <i class="fas fa-search"></i>
                    <h3>No matching scans</h3>
                    <p>Try adjusting your search or filter</p>
                </div>
            `;
            return;
        }
        
        console.log(`🖼️ Displaying ${history.length} scans`);
        
        // Start with empty HTML
        let html = '';
        
        // Loop through each scan and create a card for it
        history.forEach(scan => {
            
            // ----- Choose confidence color -----
            // Green for high confidence, yellow for medium, red for low
            let confidenceColor = '#2e8b57'; // Default green
            const confValue = parseFloat(scan.confidence);
            
            if (confValue < 70) {
                confidenceColor = '#f0b000'; // Yellow for <70%
            } 
            if (confValue < 50) {
                confidenceColor = '#b13e30'; // Red for <50%
            }
            
            // ----- Build the HTML for one card -----
            html += `
                <div class="history-card" data-id="${scan.id}">
                    <!-- Card Image Section -->
                    <div class="card-image">
                        <img src="${scan.image}" alt="Plant scan" class="scan-image" 
                             onerror="this.src='images/placeholder.jpg'">
                        <span class="scan-badge">${scan.confidence}%</span>
                    </div>
                    
                    <!-- Card Content Section -->
                    <div class="card-content">
                        <h3 class="disease-name">${scan.diseaseName}</h3>
                        
                        <!-- Meta info (date and plant type) -->
                        <div class="scan-meta">
                            <span><i class="fas fa-calendar"></i> ${scan.formattedDate}</span>
                            <span><i class="fas fa-seedling"></i> ${scan.plantType}</span>
                        </div>
                        
                        <!-- Confidence bar (shows confidence visually) -->
                        <div class="confidence-bar">
                            <div class="confidence-fill" 
                                 style="width: ${scan.confidence}%; background: ${confidenceColor};">
                            </div>
                        </div>
                        
                        <!-- Card Footer with buttons -->
                        <div class="card-footer">
                            <button class="view-details-btn" onclick="viewScanDetails('${scan.id}')">
                                View Details <i class="fas fa-arrow-right"></i>
                            </button>
                            <button class="delete-scan" onclick="deleteScan('${scan.id}')">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });
        
        // Put all the cards into the grid
        historyGrid.innerHTML = html;
        
        console.log("✅ Cards displayed successfully");
    }
    
    // =========================
    // PART 8: UPDATE STATISTICS
    // =========================
    // This function updates the numbers at the top of the page
    function updateStats() {
        // Get statistics from scanHistory
        const stats = scanHistory.getStats();
        
        console.log("📊 Updating stats:", stats);
        
        // Update the HTML elements with the new numbers
        totalScansEl.textContent = stats.total;
        uniqueDiseasesEl.textContent = stats.uniqueDiseases;
        lastScanEl.textContent = stats.lastScan || '-'; // Show dash if no scans
    }
    
    // =========================
    // PART 9: VIEW SCAN DETAILS
    // =========================
    // This function shows more details about a scan
    // It's attached to window so it can be called from HTML onclick
    window.viewScanDetails = function(id) {
        console.log("🔍 Viewing details for scan:", id);
        
        // Find the scan in history
        const scan = scanHistory.getScan(id);
        
        // If scan not found, stop
        if (!scan) {
            console.log("❌ Scan not found");
            return;
        }
        
        // For now, just show an alert with the details
        // In a real app, you might open a modal or go to a details page
        alert(`
📋 Scan Details
━━━━━━━━━━━━━━━━━━
Disease: ${scan.diseaseName}
Confidence: ${scan.confidence}%
Date: ${scan.formattedDate}
Plant: ${scan.plantType}
Severity: ${scan.severity}
        `);
    };
    
    // =========================
    // PART 10: DELETE A SINGLE SCAN
    // =========================
    // This function deletes one scan
    // It's attached to window so it can be called from HTML onclick
    window.deleteScan = function(id) {
        console.log("🗑️ Attempting to delete scan:", id);
        
        // Ask for confirmation (so user doesn't delete by accident)
        if (confirm('Are you sure you want to delete this scan?')) {
            
            // Tell scanHistory to delete it
            scanHistory.deleteScan(id);
            
            console.log("✅ Scan deleted, reloading history...");
            
            // Reload the history display
            loadHistory();
        }
    };
    
    // =========================
    // PART 11: SEARCH FUNCTIONALITY
    // =========================
    // This runs whenever the user types in the search box
    searchInput.addEventListener('input', function(e) {
        // Get what the user typed
        searchTerm = e.target.value;
        
        console.log("🔍 Searching for:", searchTerm || "(empty)");
        
        // Reload history with the new search term
        loadHistory();
    });
    
    // =========================
    // PART 12: FILTER BUTTONS
    // =========================
    // This runs when user clicks on filter buttons (All, Recent, This Month)
    filterButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            
            console.log("📅 Filter clicked:", this.dataset.filter);
            
            // Remove 'active' class from ALL filter buttons
            filterButtons.forEach(b => b.classList.remove('active'));
            
            // Add 'active' class to the clicked button
            this.classList.add('active');
            
            // Get the filter value from the button's data-filter attribute
            if (this.dataset.filter) {
                currentFilter = this.dataset.filter;
            }
            
            // Reload history with the new filter
            loadHistory();
        });
    });
    
    // =========================
    // PART 13: CLEAR ALL HISTORY
    // =========================
    // This runs when user clicks "Clear All" button
    clearHistoryBtn.addEventListener('click', function() {
        console.log("⚠️ Attempting to clear ALL history");
        
        // Double-check with user (this is permanent!)
        if (confirm('Are you sure you want to clear ALL scan history? This cannot be undone.')) {
            
            // Tell scanHistory to clear everything
            scanHistory.clearHistory();
            
            console.log("✅ All history cleared, reloading...");
            
            // Reload the history display (will show empty)
            loadHistory();
        }
    });
    
    // =========================
    // PART 14: ADD SAMPLE DATA FOR TESTING
    // =========================
    // This is helpful when you're developing and don't have real scans yet
    function addSampleData() {
        console.log("🧪 Adding sample data for testing...");
        
        const sampleScans = [
            {
                diseaseName: 'Early Blight',
                confidence: '94',
                image: 'images/sample1.jpg',
                plantType: 'Tomato',
                severity: 'High',
                date: new Date().toISOString()
            },
            {
                diseaseName: 'Powdery Mildew',
                confidence: '87',
                image: 'images/sample2.jpg',
                plantType: 'Cucumber',
                severity: 'Medium',
                date: new Date(Date.now() - 86400000).toISOString() // Yesterday
            },
            {
                diseaseName: 'Black Spot',
                confidence: '91',
                image: 'images/sample3.jpg',
                plantType: 'Rose',
                severity: 'Medium',
                date: new Date(Date.now() - 172800000).toISOString() // 2 days ago
            }
        ];
        
        // Save each sample scan
        sampleScans.forEach(scan => {
            scanHistory.saveScan(scan);
        });
        
        console.log("✅ Sample data added");
        
        // Reload to show the new data
        loadHistory();
    }
    
    // UNCOMMENT THE NEXT LINES IF YOU WANT SAMPLE DATA FOR TESTING
    // This will add sample scans if you have no history yet
    // if (scanHistory.getHistory().length === 0) {
    //     addSampleData();
    // }
    
    console.log("✅ History page ready!");
});

// =========================
// SIMPLE EXPLANATION OF HOW IT WORKS:
// =========================
/*
 
 1. USER OPENS HISTORY PAGE
    ↓
 2. THIS CODE RUNS and:
    a. Finds all HTML elements (grid, search box, buttons)
    b. Calls loadHistory() to get scans
    ↓
 3. loadHistory():
    a. Gets all scans from scanHistory (browser storage)
    b. Updates stats at the top
    c. If no scans → shows "no history" message
    d. If scans exist → filters them by search/filter
    e. Passes filtered scans to displayHistory()
    ↓
 4. displayHistory():
    a. Creates HTML cards for each scan
    b. Each card shows: image, disease name, date, confidence bar
    c. Each card has: View Details and Delete buttons
    d. Puts all cards into the grid
    ↓
 5. USER CAN:
    a. Type in search box → filters in real-time
    b. Click filter buttons → shows All/Recent/This Month
    c. Click "View Details" → shows more info
    d. Click trash icon → deletes that scan
    e. Click "Clear All" → deletes EVERYTHING
 
 =========================
 WHAT IS scanHistory?
 =========================
 
 scanHistory is a helper object from scan-history.js that:
 - Saves scans to browser storage
 - Loads scans from browser storage
 - Deletes scans
 - Calculates statistics
 
 Think of it like a librarian that handles all the
 messy work of saving and organizing your scans!
 
 =========================
 WHAT ARE FILTERS?
 =========================
 
 - ALL: Shows every scan you've ever made
 - RECENT: Shows only scans from the last 7 days
 - THIS MONTH: Shows only scans from this calendar month
 
 =========================
 WHAT IS localStorage?
 =========================
 
 localStorage is like a small storage box in your browser.
 It can save data that stays there even if you close the browser.
 
 Your scan history is saved here, so it's always available
 even after you close and reopen the browser!
 
 =========================
 UNDERSTANDING THE CODE STRUCTURE:
 =========================
 
 history.js
 ├── PART 1: Wait for page load
 ├── PART 2: Find HTML elements
 ├── PART 3: Setup variables
 ├── PART 4: Start loading
 ├── PART 5: loadHistory() ← MAIN FUNCTION
 ├── PART 6: filterHistory()
 ├── PART 7: displayHistory()
 ├── PART 8: updateStats()
 ├── PART 9: viewScanDetails()
 ├── PART 10: deleteScan()
 ├── PART 11: Search listener
 ├── PART 12: Filter button listeners
 ├── PART 13: Clear all listener
 └── PART 14: Sample data (optional)
 
 =========================
 COMMON QUESTIONS:
 =========================
 
 Q: Why are some functions attached to "window"?
 A: So they can be called from HTML onclick attributes!
    Example: onclick="deleteScan('123')"
 
 Q: What does "filter" do?
 A: It creates a new array with only items that match a condition
 
 Q: What does "forEach" do?
 A: It goes through each item in an array and does something
 
 Q: What's "addEventListener"?
 A: It's like telling the browser "when this happens, run this code"
 
 =========================
 TIPS FOR BEGINNERS:
 =========================
 
 1. Follow the console.log messages - they show you what's happening
 2. Open browser console (F12) to see the logs
 3. Try typing in the search box - watch the logs change
 4. Click filter buttons - see how the logs change
 5. The code runs top to bottom, but functions only run when called
 
 =========================
*/