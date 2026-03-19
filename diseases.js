// =========================
// DISEASES.JS - SIMPLIFIED FOR BEGINNERS
// =========================
// WHAT THIS FILE DOES:
// 1. Shows all plant diseases in a grid
// 2. Lets you search for diseases by name, description, or plants affected
// 3. Lets you filter by plant type, severity, and disease type
// 4. Shows how many diseases match your search
// 5. Has a "Load More" button to show more diseases gradually
// 6. Shows active filters as little badges you can remove

// =========================
// PART 1: WAIT FOR PAGE TO LOAD
// =========================
// This waits until the entire HTML page is loaded before running our code
document.addEventListener('DOMContentLoaded', function() {
    
    console.log("✅ Diseases page loaded - getting all diseases...");
    
    // =========================
    // PART 2: FIND ALL THE HTML ELEMENTS
    // =========================
    // Think of this like finding all the tools we need to work with
    
    // Search input box
    const searchInput = document.getElementById('diseaseSearch');
    
    // Dropdown filters
    const plantFilter = document.getElementById('plantFilter');       // Filter by plant type
    const severityFilter = document.getElementById('severityFilter'); // Filter by severity (High/Medium/Low)
    const typeFilter = document.getElementById('typeFilter');         // Filter by disease type (Fungal/Bacterial/etc.)
    
    // Buttons
    const resetBtn = document.getElementById('resetFilters');         // Reset all filters button
    const loadMoreBtn = document.getElementById('loadMoreBtn');       // Load more diseases button
    
    // Containers
    const diseaseGrid = document.getElementById('diseaseGrid');       // Where disease cards go
    const resultsCount = document.getElementById('resultsCount');     // Shows number of results
    const activeFiltersContainer = document.getElementById('activeFilters'); // Where filter badges appear
    
    // =========================
    // PART 3: SETUP STATE VARIABLES
    // =========================
    // These keep track of what's happening in the page
    
    // Current filters that are active
    let currentFilters = {
        search: '',      // What the user typed in search box
        plant: 'all',    // Selected plant filter
        severity: 'all', // Selected severity filter
        type: 'all'      // Selected type filter
    };
    
    // How many diseases to show at once (start with 12)
    let visibleCount = 12;
    
    // Arrays to store disease cards
    let allDiseaseCards = [];     // ALL diseases (from the HTML)
    let filteredCards = [];        // Only diseases that match current filters
    
    // =========================
    // PART 4: INITIALIZATION - SET EVERYTHING UP
    // =========================
    function init() {
        console.log("🔧 Initializing diseases page...");
        
        // Step 1: Get all disease cards from the HTML
        // document.querySelectorAll finds all elements with class 'disease-card'
        // Array.from converts it to a regular array we can work with
        allDiseaseCards = Array.from(document.querySelectorAll('.disease-card'));
        
        console.log(`📦 Found ${allDiseaseCards.length} disease cards`);
        
        // Step 2: Initially, all cards are visible (no filters yet)
        filteredCards = [...allDiseaseCards]; // Copy all cards
        
        // Step 3: Log all disease names (helpful for debugging)
        console.log("=== ALL DISEASES IN DATABASE ===");
        allDiseaseCards.forEach((card, index) => {
            const title = card.querySelector('.disease-card-title')?.textContent || 'Unknown';
            console.log(`${index + 1}. ${title}`);
        });
        
        // Step 4: Hide cards beyond the visible count (show only first 12)
        updateVisibility();
        
        // Step 5: Update the results count display
        updateResultsCount();
        
        // Step 6: Set up all the event listeners (search, filters, buttons)
        setupEventListeners();
        
        console.log(`✅ Ready! Showing ${visibleCount} of ${allDiseaseCards.length} diseases`);
    }
    
    // =========================
    // PART 5: SETUP EVENT LISTENERS
    // =========================
    // This function tells the page what to do when users interact with it
    function setupEventListeners() {
        
        // ----- SEARCH INPUT -----
        if (searchInput) {
            // We use a timeout so we don't search on EVERY keystroke
            // This waits until the user stops typing for 300ms
            let searchTimeout;
            
            searchInput.addEventListener('input', function(e) {
                // Clear the previous timeout
                clearTimeout(searchTimeout);
                
                // Set a new timeout
                searchTimeout = setTimeout(() => {
                    // Get what the user typed, make it lowercase, remove extra spaces
                    currentFilters.search = e.target.value.toLowerCase().trim();
                    
                    console.log("🔍 Searching for:", currentFilters.search || "(empty)");
                    
                    // Reset to show first 12 results
                    visibleCount = 12;
                    
                    // Apply all filters
                    applyFilters();
                }, 300); // Wait 300ms after user stops typing
            });
        }
        
        // ----- PLANT FILTER DROPDOWN -----
        if (plantFilter) {
            plantFilter.addEventListener('change', function(e) {
                currentFilters.plant = e.target.value;
                console.log("🌱 Plant filter changed to:", currentFilters.plant);
                visibleCount = 12;
                applyFilters();
            });
        }
        
        // ----- SEVERITY FILTER DROPDOWN -----
        if (severityFilter) {
            severityFilter.addEventListener('change', function(e) {
                currentFilters.severity = e.target.value;
                console.log("⚠️ Severity filter changed to:", currentFilters.severity);
                visibleCount = 12;
                applyFilters();
            });
        }
        
        // ----- TYPE FILTER DROPDOWN -----
        if (typeFilter) {
            typeFilter.addEventListener('change', function(e) {
                currentFilters.type = e.target.value;
                console.log("🦠 Type filter changed to:", currentFilters.type);
                visibleCount = 12;
                applyFilters();
            });
        }
        
        // ----- RESET BUTTON -----
        if (resetBtn) {
            resetBtn.addEventListener('click', resetFilters);
        }
        
        // ----- LOAD MORE BUTTON -----
        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', loadMore);
        }
    }
    
    // =========================
    // PART 6: APPLY FILTERS - THE BRAINS OF THE OPERATION
    // =========================
    // This function decides which diseases to show based on all filters
    function applyFilters() {
        console.log("🔍 Applying filters. Search term:", `"${currentFilters.search}"`);
        
        // Go through ALL disease cards and keep only those that match ALL filters
        filteredCards = allDiseaseCards.filter(card => {
            
            // ----- GET ALL THE TEXT FROM THE CARD -----
            // This is like reading the whole card to see what's in it
            
            // Get ALL text content (everything in the card)
            const cardText = card.textContent.toLowerCase();
            
            // Get specific elements for more accurate searching
            const titleElem = card.querySelector('.disease-card-title');
            const title = titleElem ? titleElem.textContent.toLowerCase() : '';
            
            const descElem = card.querySelector('.disease-description');
            const desc = descElem ? descElem.textContent.toLowerCase() : '';
            
            const plantElem = card.querySelector('.disease-plant');
            const plants = plantElem ? plantElem.textContent.toLowerCase() : '';
            
            // ----- SEARCH FILTER -----
            let matchesSearch = true;
            
            if (currentFilters.search && currentFilters.search !== '') {
                // Check if search term appears ANYWHERE in the card
                matchesSearch = 
                    title.includes(currentFilters.search) ||
                    desc.includes(currentFilters.search) ||
                    plants.includes(currentFilters.search) ||
                    cardText.includes(currentFilters.search);
            }
            
            // ----- PLANT FILTER -----
            let matchesPlant = true;
            
            if (currentFilters.plant && currentFilters.plant !== 'all') {
                const plantSearch = currentFilters.plant.toLowerCase();
                matchesPlant = plants.includes(plantSearch);
            }
            
            // ----- SEVERITY FILTER -----
            let matchesSeverity = true;
            
            if (currentFilters.severity && currentFilters.severity !== 'all') {
                // Find the severity element in the card
                const severityElem = card.querySelector('.disease-severity');
                
                if (severityElem) {
                    const severityClass = severityElem.className;
                    
                    // Check if the class name contains the severity we're looking for
                    if (currentFilters.severity === 'high') {
                        matchesSeverity = severityClass.includes('high');
                    } else if (currentFilters.severity === 'medium') {
                        matchesSeverity = severityClass.includes('medium');
                    } else if (currentFilters.severity === 'low') {
                        matchesSeverity = severityClass.includes('low');
                    }
                } else {
                    // No severity element found - doesn't match
                    matchesSeverity = false;
                }
            }
            
            // ----- TYPE FILTER -----
            let matchesType = true;
            
            if (currentFilters.type && currentFilters.type !== 'all') {
                // Find the type badge in the card
                const typeBadge = card.querySelector('.disease-type-badge');
                
                if (typeBadge) {
                    const typeClass = typeBadge.className;
                    // Check if the class name contains the type we're looking for
                    matchesType = typeClass.includes(currentFilters.type);
                } else {
                    matchesType = false;
                }
            }
            
            // Card must match ALL filters to be shown
            return matchesSearch && matchesPlant && matchesSeverity && matchesType;
        });
        
        console.log(`📊 Found ${filteredCards.length} matching cards`);
        
        // Update the display with the filtered cards
        updateVisibility();
        updateResultsCount();
        updateActiveFilters();
        updateLoadMoreButton();
    }
    
    // =========================
    // PART 7: UPDATE CARD VISIBILITY
    // =========================
    // This function shows/hides cards based on filters and visible count
    function updateVisibility() {
        
        // Step 1: Hide ALL cards first
        allDiseaseCards.forEach(card => {
            card.style.display = 'none';
        });
        
        // Step 2: Show filtered cards (up to visibleCount)
        if (filteredCards.length > 0) {
            // Take only the first 'visibleCount' cards and show them
            filteredCards.slice(0, visibleCount).forEach(card => {
                card.style.display = 'block'; // Show this card
            });
        }
        
        // Step 3: Show "no results" message if needed
        if (filteredCards.length === 0) {
            showNoResults();
        } else {
            removeNoResults();
        }
    }
    
    // =========================
    // PART 8: SHOW NO RESULTS MESSAGE
    // =========================
    function showNoResults() {
        // Check if message already exists
        let noResultsMsg = document.querySelector('.no-results-message');
        
        // If no message exists and we have a grid to put it in
        if (!noResultsMsg && diseaseGrid) {
            // Create the message
            noResultsMsg = document.createElement('div');
            noResultsMsg.className = 'no-results-message';
            noResultsMsg.innerHTML = `
                <i class="fas fa-search"></i>
                <h3>No diseases found</h3>
                <p>Try adjusting your search or filters</p>
                <button class="reset-filters-btn" onclick="window.resetFilters()">
                    <i class="fas fa-redo-alt"></i> Reset Filters
                </button>
            `;
            
            // Add it to the grid
            diseaseGrid.appendChild(noResultsMsg);
        }
    }
    
    // =========================
    // PART 9: REMOVE NO RESULTS MESSAGE
    // =========================
    function removeNoResults() {
        const noResultsMsg = document.querySelector('.no-results-message');
        if (noResultsMsg) {
            noResultsMsg.remove(); // Remove it from the page
        }
    }
    
    // =========================
    // PART 10: UPDATE RESULTS COUNT
    // =========================
    function updateResultsCount() {
        if (resultsCount) {
            resultsCount.textContent = filteredCards.length;
            console.log(`🔢 Results count updated: ${filteredCards.length}`);
        }
    }
    
    // =========================
    // PART 11: UPDATE ACTIVE FILTERS DISPLAY
    // =========================
    // This shows little badges for each active filter
    function updateActiveFilters() {
        if (!activeFiltersContainer) return;
        
        // Clear all existing badges
        activeFiltersContainer.innerHTML = '';
        
        // Add a badge for search if active
        if (currentFilters.search && currentFilters.search !== '') {
            addFilterBadge(`Search: "${currentFilters.search}"`, 'search');
        }
        
        // Add a badge for plant filter if active
        if (currentFilters.plant && currentFilters.plant !== 'all') {
            // Get the nice display text from the dropdown
            const plantText = plantFilter?.options[plantFilter.selectedIndex]?.text || currentFilters.plant;
            addFilterBadge(`Plant: ${plantText}`, 'plant');
        }
        
        // Add a badge for severity filter if active
        if (currentFilters.severity && currentFilters.severity !== 'all') {
            const severityText = severityFilter?.options[severityFilter.selectedIndex]?.text || currentFilters.severity;
            addFilterBadge(`Severity: ${severityText}`, 'severity');
        }
        
        // Add a badge for type filter if active
        if (currentFilters.type && currentFilters.type !== 'all') {
            const typeText = typeFilter?.options[typeFilter.selectedIndex]?.text || currentFilters.type;
            addFilterBadge(`Type: ${typeText}`, 'type');
        }
    }
    
    // =========================
    // PART 12: ADD FILTER BADGE
    // =========================
    // Creates a little badge with an X to remove the filter
    function addFilterBadge(text, filterType) {
        // Create the badge element
        const badge = document.createElement('span');
        badge.className = 'filter-badge';
        badge.innerHTML = `
            ${text}
            <button class="remove-filter" data-filter="${filterType}">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        // Style the badge
        badge.style.cssText = `
            background: #f0f9f0;
            border: 1px solid #1f5e3a;
            border-radius: 40px;
            padding: 6px 12px 6px 16px;
            font-size: 0.9rem;
            color: #1e4f32;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-right: 10px;
            margin-bottom: 10px;
        `;
        
        // Style the remove button (the X)
        const removeBtn = badge.querySelector('.remove-filter');
        removeBtn.style.cssText = `
            background: none;
            border: none;
            color: #7a9a83;
            cursor: pointer;
            padding: 2px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s ease;
        `;
        
        // Hover effects for the remove button
        removeBtn.addEventListener('mouseenter', () => {
            removeBtn.style.color = '#b13e30'; // Turn red on hover
        });
        
        removeBtn.addEventListener('mouseleave', () => {
            removeBtn.style.color = '#7a9a83'; // Back to gray
        });
        
        // When X is clicked, remove this filter
        removeBtn.addEventListener('click', (e) => {
            e.stopPropagation(); // Don't trigger any other clicks
            removeFilter(filterType);
        });
        
        // Add the badge to the container
        activeFiltersContainer.appendChild(badge);
    }
    
    // =========================
    // PART 13: REMOVE INDIVIDUAL FILTER
    // =========================
    // This is called when user clicks the X on a filter badge
    function removeFilter(filterType) {
        console.log("❌ Removing filter:", filterType);
        
        // Update the appropriate filter based on type
        switch(filterType) {
            case 'search':
                if (searchInput) {
                    searchInput.value = '';           // Clear search box
                    currentFilters.search = '';        // Clear search filter
                }
                break;
                
            case 'plant':
                if (plantFilter) {
                    plantFilter.value = 'all';         // Reset dropdown
                    currentFilters.plant = 'all';       // Clear plant filter
                }
                break;
                
            case 'severity':
                if (severityFilter) {
                    severityFilter.value = 'all';      // Reset dropdown
                    currentFilters.severity = 'all';    // Clear severity filter
                }
                break;
                
            case 'type':
                if (typeFilter) {
                    typeFilter.value = 'all';          // Reset dropdown
                    currentFilters.type = 'all';        // Clear type filter
                }
                break;
        }
        
        // Reset to show first 12 results
        visibleCount = 12;
        
        // Apply all filters again
        applyFilters();
    }
    
    // =========================
    // PART 14: RESET ALL FILTERS
    // =========================
    // This clears every filter and shows all diseases
    window.resetFilters = function() {
        console.log("🔄 Resetting all filters");
        
        // Clear all input fields
        if (searchInput) searchInput.value = '';
        if (plantFilter) plantFilter.value = 'all';
        if (severityFilter) severityFilter.value = 'all';
        if (typeFilter) typeFilter.value = 'all';
        
        // Reset filter state
        currentFilters = {
            search: '',
            plant: 'all',
            severity: 'all',
            type: 'all'
        };
        
        // Show all cards
        filteredCards = [...allDiseaseCards];
        
        // Reset to show first 12
        visibleCount = 12;
        
        // Apply filters (which now show everything)
        applyFilters();
    };
    
    // =========================
    // PART 15: LOAD MORE DISEASES
    // =========================
    function loadMore() {
        // Increase visible count by 8
        visibleCount += 8;
        
        console.log(`📚 Loading more... now showing up to ${visibleCount} diseases`);
        
        // Show the additional cards
        if (filteredCards.length > 0) {
            // Take all cards up to visibleCount and show them
            filteredCards.slice(0, visibleCount).forEach(card => {
                card.style.display = 'block';
            });
        }
        
        // Update the Load More button (hide if no more to load)
        updateLoadMoreButton();
    }
    
    // =========================
    // PART 16: UPDATE LOAD MORE BUTTON
    // =========================
    function updateLoadMoreButton() {
        if (!loadMoreBtn) return;
        
        // If we're showing all filtered cards, hide the button
        if (visibleCount >= filteredCards.length) {
            loadMoreBtn.style.display = 'none';
            console.log("🚫 No more diseases to load");
        } else {
            // Otherwise show button with count of remaining diseases
            loadMoreBtn.style.display = 'inline-flex';
            const remaining = filteredCards.length - visibleCount;
            loadMoreBtn.innerHTML = `<i class="fas fa-sync-alt"></i> Load ${remaining} More Diseases`;
            console.log(`📌 Load More button: ${remaining} remaining`);
        }
    }
    
    // =========================
    // PART 17: DEBUG FUNCTION
    // =========================
    // This just lists all disease titles in the console
    function listAllDiseases() {
        console.log("=== DISEASE TITLES FOR SEARCHING ===");
        allDiseaseCards.forEach(card => {
            const title = card.querySelector('.disease-card-title')?.textContent || 'Unknown';
            console.log(`- "${title}"`);
        });
    }
    
    // =========================
    // PART 18: START EVERYTHING
    // =========================
    
    // Initialize the page
    init();
    
    // List all diseases in console (helpful for debugging)
    listAllDiseases();
    
    // Make resetFilters available globally so it can be called from HTML
    window.resetFilters = resetFilters;
    
    console.log("✅ Diseases page ready!");
});

// =========================
// SIMPLE EXPLANATION OF HOW IT WORKS:
// =========================
/*
 
 1. USER OPENS DISEASES PAGE
    ↓
 2. THIS CODE RUNS and:
    a. Finds all disease cards in the HTML
    b. Sets up search box and filters
    c. Shows first 12 diseases
    ↓
 3. USER CAN:
    a. TYPE in search box → filters diseases in real-time
    b. SELECT from dropdowns → filters by plant/severity/type
    c. SEE filter badges appear for active filters
    d. CLICK X on badges → removes that filter
    e. CLICK "Load More" → shows 8 more diseases
    f. CLICK "Reset" → clears all filters
    ↓
 4. FILTERING WORKS LIKE THIS:
    For each disease card, check:
    - Does its text contain the search term?
    - Does its plant list match the plant filter?
    - Does its severity match the severity filter?
    - Does its type match the type filter?
    
    If ALL are true → show the card
    If ANY are false → hide the card
 
 =========================
 WHAT IS A FILTER?
 =========================
 
 A filter is like a sieve that only lets certain things through.
 
 Example filters:
 - Show only diseases that affect "Tomatoes"
 - Show only diseases with "High" severity
 - Show only "Fungal" diseases
 
 =========================
 WHAT IS "visibleCount"?
 =========================
 
 visibleCount controls how many diseases to show at once.
 
 - Start with 12 (so page loads fast)
 - Click "Load More" → increase by 8
 - When visibleCount >= total diseases → hide Load More button
 
 This is called "pagination" and makes the page faster!
 
 =========================
 UNDERSTANDING THE CODE STRUCTURE:
 =========================
 
 diseases.js
 ├── PART 1: Wait for page load
 ├── PART 2: Find HTML elements
 ├── PART 3: Setup state variables
 ├── PART 4: init() ← MAIN SETUP
 ├── PART 5: setupEventListeners()
 ├── PART 6: applyFilters() ← MAIN LOGIC
 ├── PART 7: updateVisibility()
 ├── PART 8-9: No results message
 ├── PART 10: updateResultsCount()
 ├── PART 11-13: Filter badges
 ├── PART 14: resetFilters()
 ├── PART 15-16: Load More
 ├── PART 17: Debug function
 └── PART 18: Start everything
 
 =========================
 COMMON QUESTIONS:
 =========================
 
 Q: Why use setTimeout on search?
 A: So we don't search on EVERY keystroke.
    Waits until user stops typing (300ms) then searches.
 
 Q: What does "filter" do?
 A: Creates a new array with only items that match a condition.
 
 Q: What does "slice" do?
 A: Takes a portion of an array. slice(0, 12) takes first 12 items.
 
 Q: Why make resetFilters available on "window"?
 A: So it can be called from HTML onclick="resetFilters()"
 
 =========================
 TIPS FOR BEGINNERS:
 =========================
 
 1. Open browser console (F12) to see all the console.log messages
 2. Watch what happens when you type in search box
 3. Try different filters and watch the badges appear
 4. Click the X on badges and watch filters clear
 5. The code runs top to bottom, but functions only run when called
 
 =========================
*/