<?php
// No session needed in footer, but we'll keep it simple
?>
<footer>
    <div class="footer-wrapper">
        <div class="footer-grid">
            <div class="footer-about">
                <div class="footer-logo">
                    <i class="fas fa-leaf footer-logo-icon"></i>
                    <span class="footer-logo-text">AgroScan</span>
                </div>
                <p class="footer-description">Advanced plant disease identification using AI technology to help gardeners and farmers protect their plants.</p>
                <a href="<?php echo BASE_URL; ?>html/contact.php" class="contact-support-btn">
                    <i class="fas fa-headset"></i> Contact Support
                </a>
            </div>
            
            <div class="footer-quick-links">
                <h4 class="footer-heading">Quick Links</h4>
                <ul class="footer-links-list">
                    <li class="footer-list-item"><a href="<?php echo BASE_URL; ?>index.php" class="footer-link">Home</a></li>
                    <li class="footer-list-item"><a href="<?php echo BASE_URL; ?>html/diseases.php" class="footer-link">Diseases</a></li>
                    <li class="footer-list-item"><a href="<?php echo BASE_URL; ?>html/scan.php" class="footer-link">Scan Plant</a></li>
                    <li class="footer-list-item"><a href="<?php echo BASE_URL; ?>html/history.php" class="footer-link">History</a></li>
                    <li class="footer-list-item"><a href="<?php echo BASE_URL; ?>html/about.php" class="footer-link">About</a></li>
                    <li class="footer-list-item"><a href="<?php echo BASE_URL; ?>html/contact.php" class="footer-link">Contact Us</a></li>
                </ul>
            </div>
            
            <div class="footer-resources">
                <h4 class="footer-heading">Resources</h4>
                <ul class="footer-links-list">
                    <li class="footer-list-item"><a href="<?php echo BASE_URL; ?>html/contact.php?subject=Plant%20Care%20Guide" class="footer-link">Plant Care Guides</a></li>
                    <li class="footer-list-item"><a href="<?php echo BASE_URL; ?>html/contact.php?subject=Seasonal%20Tips" class="footer-link">Seasonal Tips</a></li>
                    <li class="footer-list-item"><a href="<?php echo BASE_URL; ?>html/contact.php?subject=Pest%20Control" class="footer-link">Pest Control Methods</a></li>
                    <li class="footer-list-item"><a href="<?php echo BASE_URL; ?>html/contact.php?subject=Organic%20Treatments" class="footer-link">Organic Treatments</a></li>
                    <li class="footer-list-item"><a href="<?php echo BASE_URL; ?>html/contact.php?subject=Gardening%20Community" class="footer-link">Gardening Community</a></li>
                </ul>
            </div>
            
            <div class="footer-connect">
                <h4 class="footer-heading">Connect With Us</h4>
                <div class="contact-info-item">
                    <i class="far fa-envelope contact-icon"></i>
                    <p class="contact-text">
                        <a href="mailto:support@agroscan.com" style="color: #1b482b; text-decoration: none;">support@agroscan.com</a>
                    </p>
                </div>
                <div class="contact-info-item">
                    <i class="fas fa-phone-alt contact-icon"></i>
                    <p class="contact-text">
                        <a href="tel:+18001234567" style="color: #1b482b; text-decoration: none;">+1 (800) 123-4567</a>
                    </p>
                </div>
                <div class="contact-info-item">
                    <i class="fas fa-map-pin contact-icon"></i>
                    <p class="contact-text">123 Garden Street, Green City</p>
                </div>
                
                <!-- Social Media Icons -->
                <div class="social-icons" style="display: flex; gap: 15px; margin-top: 20px;">
                    <a href="https://facebook.com/agroscan" target="_blank" style="color: #1c6e3e; font-size: 1.5rem; transition: color 0.2s ease;" onmouseover="this.style.color='#0d4d26'" onmouseout="this.style.color='#1c6e3e'">
                        <i class="fab fa-facebook"></i>
                    </a>
                    <a href="https://twitter.com/agroscan" target="_blank" style="color: #1c6e3e; font-size: 1.5rem; transition: color 0.2s ease;" onmouseover="this.style.color='#0d4d26'" onmouseout="this.style.color='#1c6e3e'">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="https://instagram.com/agroscan" target="_blank" style="color: #1c6e3e; font-size: 1.5rem; transition: color 0.2s ease;" onmouseover="this.style.color='#0d4d26'" onmouseout="this.style.color='#1c6e3e'">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="https://youtube.com/agroscan" target="_blank" style="color: #1c6e3e; font-size: 1.5rem; transition: color 0.2s ease;" onmouseover="this.style.color='#0d4d26'" onmouseout="this.style.color='#1c6e3e'">
                        <i class="fab fa-youtube"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="copyright-section">
            <p class="copyright-text">© <?php echo date('Y'); ?> AgroScan. All rights reserved | Designed with <span class="heart-icon" style="color: #c44545;">❤️</span> for plant lovers | <a href="<?php echo BASE_URL; ?>html/contact.php" style="color: #366f48; text-decoration: none;">Contact Us</a></p>
        </div>
    </div>
</footer>