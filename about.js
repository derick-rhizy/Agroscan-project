// =========================
// ABOUT.JS - SIMPLIFIED FOR BEGINNERS
// =========================
// WHAT THIS FILE DOES:
// 1. Makes the "Learn More" button smoothly scroll to the mission section
// 2. Makes cards fade in as you scroll down the page
// 3. Creates a nice visual experience for the About page

// =========================
// PART 1: WAIT FOR PAGE TO LOAD
// =========================
// This waits until the entire HTML page is loaded before running our code
document.addEventListener('DOMContentLoaded', function() {
    
    // Let us know the page is ready
    console.log("✅ About page loaded - setting up animations...");
    
    // =========================
    // PART 2: SMOOTH SCROLL FOR "LEARN MORE" BUTTON
    // =========================
    // Find the "Learn More" button on the page
    // The button has class="secondary-btn" in the HTML
    const learnMoreBtn = document.querySelector('.secondary-btn');
    
    // Check if the button exists on this page
    if (learnMoreBtn) {
        console.log("🔘 Found Learn More button, adding smooth scroll...");
        
        // When someone clicks the button, run this function
        learnMoreBtn.addEventListener('click', function(e) {
            
            // Stop the button from doing its normal behavior
            // (which might be jumping suddenly to the section)
            e.preventDefault();
            
            // Find the mission section by its ID "mission"
            const missionSection = document.getElementById('mission');
            
            // Check if the mission section exists
            if (missionSection) {
                console.log("📜 Smoothly scrolling to mission section...");
                
                // Scroll smoothly to the mission section
                // This is like a gentle slide instead of a sudden jump
                missionSection.scrollIntoView({
                    behavior: 'smooth',  // Makes it smooth like butter
                    block: 'start'        // Aligns to the top of the section
                });
            }
        });
    } else {
        console.log("ℹ️ No Learn More button found on this page");
    }
    
    // =========================
    // PART 3: FADE-IN ANIMATIONS ON SCROLL
    // =========================
    // Find all the cards that should fade in when you scroll to them
    // This finds elements with classes: mission-card, tech-card, or team-card
    const cards = document.querySelectorAll('.mission-card, .tech-card, .team-card');
    
    console.log(`🎴 Found ${cards.length} cards to animate`);
    
    // =========================
    // PART 4: FUNCTION TO CHECK WHICH CARDS ARE VISIBLE
    // =========================
    // This function runs whenever you scroll to see which cards
    // have appeared on screen and should fade in
    function checkScroll() {
        
        // Go through each card one by one
        cards.forEach(card => {
            
            // Get the card's position relative to the viewport
            // getBoundingClientRect() gives you the card's coordinates
            const cardTop = card.getBoundingClientRect().top;
            
            // Get the height of the browser window
            const windowHeight = window.innerHeight;
            
            // Check if the card is near the bottom of the screen
            // If the card's top is less than window height - 100px,
            // it means the card is almost visible
            if (cardTop < windowHeight - 100) {
                
                // Make the card fully visible (opacity 1)
                card.style.opacity = '1';
                
                // Move it back to its original position (no translation)
                card.style.transform = 'translateY(0)';
            }
        });
    }
    
    // =========================
    // PART 5: SET INITIAL HIDDEN STYLES
    // =========================
    // Before any scrolling happens, make all cards:
    // - Invisible (opacity 0)
    // - Shifted down 30px (so they can slide up)
    // - Ready to transition smoothly
    cards.forEach(card => {
        card.style.opacity = '0';                 // Start invisible
        card.style.transform = 'translateY(30px)'; // Start 30px lower
        card.style.transition = 'opacity 0.6s ease, transform 0.6s ease'; // Smooth animation
    });
    
    console.log("🎬 Cards set to initial hidden state");
    
    // =========================
    // PART 6: LISTEN FOR SCROLL AND PAGE LOAD
    // =========================
    // Check once when the page first loads
    window.addEventListener('load', checkScroll);
    
    // Check every time the user scrolls
    window.addEventListener('scroll', checkScroll);
    
    console.log("👂 Listening for scroll events...");
    console.log("✅ About page ready!");
});

// =========================
// SIMPLE EXPLANATION OF HOW IT WORKS:
// =========================
/*
 
 1. USER OPENS ABOUT PAGE
    ↓
 2. THIS CODE RUNS and:
    a. Finds the "Learn More" button
    b. Finds all the cards (mission, tech, team)
    c. Hides all cards (sets opacity to 0)
    d. Sets up listeners for scroll events
    ↓
 3. WHEN USER CLICKS "LEARN MORE":
    a. Page smoothly scrolls down to the mission section
    ↓
 4. WHEN USER SCROLLS:
    a. Code checks each card's position
    b. If card is near the bottom of screen → fade it in
    c. Card slides up from 30px below while becoming visible
 
 =========================
 WHAT IS scrollIntoView?
 =========================
 
 scrollIntoView is a built-in browser function that scrolls
 the page until an element becomes visible.
 
 With { behavior: 'smooth' }, it scrolls smoothly instead of jumping.
 
 =========================
 WHAT IS getBoundingClientRect?
 =========================
 
 getBoundingClientRect() gives you the position and size of an element.
 
 It returns an object with properties like:
 - top: distance from top of viewport
 - bottom: distance from bottom of viewport
 - left, right, width, height
 
 =========================
 HOW THE FADE-IN WORKS:
 =========================
 
 1. Cards start with:
    opacity: 0        (invisible)
    transform: translateY(30px)  (shifted down 30px)
 
 2. When you scroll near a card:
    opacity: 1        (becomes visible)
    transform: translateY(0)  (moves back to normal position)
 
 3. The transition makes it smooth:
    transition: opacity 0.6s ease, transform 0.6s ease
 
 =========================
 UNDERSTANDING THE CODE STRUCTURE:
 =========================
 
 about.js
 ├── PART 1: Wait for page load
 ├── PART 2: Learn More button smooth scroll
 ├── PART 3: Find all cards to animate
 ├── PART 4: checkScroll() function ← MAIN LOGIC
 ├── PART 5: Set initial hidden styles
 └── PART 6: Listen for scroll and load events
 
 =========================
 WHAT ARE CSS TRANSITIONS?
 =========================
 
 CSS Transitions make changes happen smoothly over time.
 
 Instead of:
    Opacity: 0 → 1 (instant jump)
 
 With transition:
    Opacity: 0 → 1 (takes 0.6 seconds, fades in nicely)
 
 =========================
 COMMON QUESTIONS:
 =========================
 
 Q: Why check on both 'load' and 'scroll'?
 A: 'load' catches cards that are already visible when page opens
    'scroll' catches cards that become visible as you scroll down
 
 Q: What does 'e.preventDefault()' do?
 A: It stops the default behavior. Without it, clicking the button
    might jump suddenly to the section. We want smooth scroll instead.
 
 Q: Why use -100 in the condition?
 A: windowHeight - 100 means "when the card is 100px from the bottom"
    This makes cards fade in a bit earlier, before they're fully visible.
 
 =========================
 TIPS FOR BEGINNERS:
 =========================
 
 1. Try changing the numbers:
    - Change 30px to 50px (cards start further down)
    - Change 0.6s to 2s (slower animation)
    - Change -100 to -200 (cards fade in earlier)
 
 2. Open browser console (F12) to see all the console.log messages
 
 3. Watch what happens when you scroll - cards fade in smoothly
 
 =========================
 EXAMPLE: If you wanted to add more cards
 =========================
 
 Just add the class to your HTML and this code will
 automatically find and animate them!
 
 <div class="new-card-type">...content...</div>
 
 Then in the code, add 'new-card-type' to the selector:
 const cards = document.querySelectorAll('.mission-card, .tech-card, .team-card, .new-card-type');
 
 =========================
*/