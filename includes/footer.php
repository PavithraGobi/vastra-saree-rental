<!-- ========================================================= -->
<!-- FOOTER - PROFESSIONAL MINIMAL DESIGN -->
<!-- ========================================================= -->
<footer class="site-footer">
    <div class="footer-container">
        
        <!-- Main Footer - 4 Columns -->
        <div class="footer-grid">
            
            <!-- Column 1: Brand -->
            <div class="footer-col">
                <div class="footer-logo">
                    <span class="logo-text">VASTRA<sup>™</sup></span>
                    <span class="logo-tag">RENT THE TRADITION</span>
                </div>
                <p class="footer-desc">India's premium saree rental platform. Experience luxury without the price tag.</p>
                <div class="social-links">
                    <a href="#" class="social-icon">📘</a>
                    <a href="#" class="social-icon">📷</a>
                    <a href="#" class="social-icon">▶️</a>
                </div>
            </div>
            
            <!-- Column 2: Quick Links -->
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="/vastra/index.php">Home</a></li>
                    <li><a href="/vastra/browse.php">Browse Sarees</a></li>
                    <li><a href="/vastra/how-it-works.php">How It Works</a></li>
                    <li><a href="/vastra/faq.php">FAQ</a></li>
                    <li><a href="/vastra/contact.php">Contact</a></li>
                    <li><a href="/vastra/about.php">About Us</a></li>
                </ul>
            </div>
            
            <!-- Column 3: Shop by Occasion -->
            <div class="footer-col">
                <h4>Shop by Occasion</h4>
                <ul>
                    <li><a href="/vastra/browse.php?occasion=Wedding">Wedding</a></li>
                    <li><a href="/vastra/browse.php?occasion=Festival">Festival</a></li>
                    <li><a href="/vastra/browse.php?occasion=Party">Party</a></li>
                    <li><a href="/vastra/browse.php?occasion=Reception">Reception</a></li>
                    <li><a href="/vastra/browse.php?occasion=Casual">Casual</a></li>
                    <li><a href="/vastra/browse.php?occasion=Sangeet">Sangeet</a></li>
                </ul>
            </div>
            
            <!-- Column 4: Contact -->
            <div class="footer-col">
                <h4>Support</h4>
                <ul class="contact-list">
                    <li>📞 <a href="tel:+919876543210">+91 98765 43210</a></li>
                    <li>✉️ <a href="mailto:support@vastra.com">support@vastra.com</a></li>
                    <li>⏰ Mon-Sat: 10AM - 7PM</li>
                    <li>📍 Chennai, India</li>
                </ul>
            </div>
        </div>
        
        <!-- Service Icons Row -->
        <div class="services-row">
            <div class="service-item">
                <span class="service-icon">🚚</span>
                <div class="service-text">
                    <h4>Free Delivery</h4>
                    <p>On all rentals across India</p>
                </div>
            </div>
            <div class="service-item">
                <span class="service-icon">🔒</span>
                <div class="service-text">
                    <h4>100% Refundable Deposit</h4>
                    <p>Full deposit refund after return</p>
                </div>
            </div>
            <div class="service-item">
                <span class="service-icon">✨</span>
                <div class="service-text">
                    <h4>Premium Quality</h4>
                    <p>Dry-cleaned & inspected</p>
                </div>
            </div>
            <div class="service-item">
                <span class="service-icon">💬</span>
                <div class="service-text">
                    <h4>24/7 Support</h4>
                    <p>WhatsApp & call support</p>
                </div>
            </div>
        </div>
        
        <!-- Copyright Row -->
        <div class="copyright-row">
            <div class="copyright-text">
                © <?= date('Y') ?> VASTRA™. All rights reserved.
            </div>
            <div class="payment-icons">
                <span>💳 UPI</span>
                <span>💳 Cards</span>
                <span>💵 COD</span>
            </div>
        </div>
        
    </div>
</footer>

<style>
.site-footer {
    background: #1a1a1a;
    color: #fff;
    padding: 48px 5% 24px;
    margin-top: 0;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
}

/* Footer Grid */
.footer-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 40px;
    padding-bottom: 40px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}

/* Footer Columns */
.footer-logo {
    margin-bottom: 16px;
}
.footer-logo .logo-text {
    font-family: 'Playfair Display', serif;
    font-size: 1.4rem;
    font-weight: 700;
    color: #C9A84C;
    letter-spacing: 2px;
}
.footer-logo .logo-tag {
    font-size: 0.6rem;
    color: rgba(255,255,255,0.4);
    letter-spacing: 2px;
    display: block;
    margin-top: 4px;
}
.footer-desc {
    color: rgba(255,255,255,0.5);
    font-size: 0.8rem;
    line-height: 1.6;
    margin-bottom: 20px;
}

/* Social Links */
.social-links {
    display: flex;
    gap: 12px;
}
.social-icon {
    color: rgba(255,255,255,0.5);
    text-decoration: none;
    font-size: 1.2rem;
    transition: color 0.2s;
}
.social-icon:hover {
    color: #C9A84C;
}

/* Column Headers */
.footer-col h4 {
    font-family: 'Playfair Display', serif;
    font-size: 0.9rem;
    color: #C9A84C;
    margin-bottom: 20px;
    letter-spacing: 1px;
}

/* Footer Lists */
.footer-col ul {
    list-style: none;
    padding: 0;
}
.footer-col ul li {
    margin-bottom: 10px;
}
.footer-col ul li a {
    color: rgba(255,255,255,0.5);
    text-decoration: none;
    font-size: 0.8rem;
    transition: color 0.2s;
}
.footer-col ul li a:hover {
    color: #C9A84C;
}

/* Contact List */
.contact-list li {
    color: rgba(255,255,255,0.5);
    font-size: 0.8rem;
    margin-bottom: 10px;
}
.contact-list li a {
    color: rgba(255,255,255,0.5);
    text-decoration: none;
}
.contact-list li a:hover {
    color: #C9A84C;
}

/* Services Row */
.services-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 30px;
    padding: 40px 0;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}
.service-item {
    display: flex;
    align-items: center;
    gap: 12px;
}
.service-icon {
    font-size: 1.8rem;
}
.service-text h4 {
    font-family: 'Playfair Display', serif;
    font-size: 0.8rem;
    color: #C9A84C;
    margin-bottom: 4px;
}
.service-text p {
    font-size: 0.65rem;
    color: rgba(255,255,255,0.4);
}

/* Copyright Row */
.copyright-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    padding: 24px 0 0;
}
.copyright-text {
    font-size: 0.7rem;
    color: rgba(255,255,255,0.3);
}
.payment-icons {
    display: flex;
    gap: 12px;
}
.payment-icons span {
    background: rgba(255,255,255,0.05);
    padding: 4px 12px;
    border-radius: 4px;
    font-size: 0.65rem;
    color: rgba(255,255,255,0.5);
}

/* Responsive */
@media (max-width: 900px) {
    .footer-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 30px;
    }
    .services-row {
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }
}

@media (max-width: 600px) {
    .footer-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }
    .services-row {
        grid-template-columns: 1fr;
    }
    .copyright-row {
        flex-direction: column;
        text-align: center;
    }
    .service-item {
        justify-content: center;
    }
}
</style>