    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <a href="index.php" class="logo" style="display:flex;align-items:center;gap:12px;margin-bottom:20px;text-decoration:none;">
                        <img src="<?php echo $base_url ?? ''; ?>assets/images/logo.jpg" alt="Oromia Science Cafe Library" style="height:50px;border-radius:8px;">
                        <div style="display:flex;flex-direction:column;">
                            <span style="font-family:'Lora',serif;font-size:1.3rem;font-weight:700;color:white;"><span style="color:var(--primary);">Oromia Science Cafe</span></span>
                        </div>
                    </a>
                    <p>Your Gateway to Knowledge. Committed to excellence in digital information services for the Oromia Science and Technology Authority.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-telegram-plane"></i></a>
                    </div>
                </div>
                
                <div>
                    <h4><i class="fas fa-link" style="color:var(--primary);margin-right:10px;"></i>Quick Links</h4>
                    <ul>
                        <li><a href="index.php"><i class="fas fa-chevron-right"></i>Home</a></li>
                        <li><a href="opac.php"><i class="fas fa-chevron-right"></i>Book Catalog</a></li>
                        <li><a href="eresources.php"><i class="fas fa-chevron-right"></i>E-Resources</a></li>
                        <li><a href="events.php"><i class="fas fa-chevron-right"></i>Events</a></li>
                        <li><a href="rooms.php"><i class="fas fa-chevron-right"></i>Study Rooms</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4><i class="fas fa-concierge-bell" style="color:var(--primary);margin-right:10px;"></i>Services</h4>
                    <ul>
                        <li><a href="my-account.php"><i class="fas fa-chevron-right"></i>My Account</a></li>
                        <li><a href="new-arrivals.php"><i class="fas fa-chevron-right"></i>New Arrivals</a></li>
                        <li><a href="staff-picks.php"><i class="fas fa-chevron-right"></i>Staff Picks</a></li>
                        <li><a href="children.php"><i class="fas fa-chevron-right"></i>Children's Section</a></li>
                        <li><a href="help.php"><i class="fas fa-chevron-right"></i>Help & FAQ</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4><i class="fas fa-envelope" style="color:var(--primary);margin-right:10px;"></i>Contact Us</h4>
                    <p><i class="fas fa-map-marker-alt" style="color:var(--primary);width:20px;margin-right:10px;"></i>Adama, Oromia Region, Ethiopia</p>
                    <p><i class="fas fa-phone" style="color:var(--primary);width:20px;margin-right:10px;"></i>+251 22 123 4567</p>
                    <p><i class="fas fa-envelope" style="color:var(--primary);width:20px;margin-right:10px;"></i>admin@ostsc.org.et</p>
                    <p><i class="fas fa-clock" style="color:var(--primary);width:20px;margin-right:10px;"></i>Mon-Sat: 8:00 AM - 8:00 PM</p>
                    
                    <a href="contact.php" class="btn btn-primary" style="margin-top:15px;">
                        <i class="fas fa-paper-plane"></i> Contact Us
                    </a>
                </div>
            </div>
            
            <div style="border-top:1px solid rgba(255,255,255,0.1);padding-top:25px;margin-top:40px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:20px;">
                <div style="display:flex;align-items:center;gap:15px;">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/4/4f/Coat_of_arms_of_Ethiopia.svg/120px-Coat_of_arms_of_Ethiopia.svg.png" alt="Ethiopia" style="height:40px;opacity:0.8;" onerror="this.style.display='none'">
                    <span style="color:rgba(255,255,255,0.6);font-size:0.9rem;">Federal Democratic Republic of Ethiopia</span>
                </div>
                <p style="color:rgba(255,255,255,0.6);font-size:0.9rem;margin:0;">&copy; <?php echo date('Y'); ?> Oromia Science Cafe Library. All Rights Reserved.</p>
                <div style="display:flex;gap:20px;">
                    <a href="privacy.php" style="color:rgba(255,255,255,0.6);text-decoration:none;font-size:0.9rem;">Privacy Policy</a>
                    <a href="terms.php" style="color:rgba(255,255,255,0.6);text-decoration:none;font-size:0.9rem;">Terms of Use</a>
                    <a href="sitemap.php" style="color:rgba(255,255,255,0.6);text-decoration:none;font-size:0.9rem;">Sitemap</a>
                </div>
            </div>
        </div>
    </footer>
    
    <button class="back-to-top" onclick="window.scrollTo({top:0,behavior:'smooth'})" style="position:fixed;bottom:30px;right:30px;width:50px;height:50px;background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:white;border:none;border-radius:50%;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:1.2rem;box-shadow:0 4px 15px rgba(220,38,38,0.4);opacity:0;visibility:hidden;transform:translateY(20px);transition:all 0.3s ease;z-index:999;border-radius:50%;">
        <i class="fas fa-arrow-up"></i>
    </button>
    
    <script>
        window.addEventListener('scroll', function() {
            var backToTop = document.querySelector('.back-to-top');
            if (window.scrollY > 300) {
                backToTop.style.opacity = '1';
                backToTop.style.visibility = 'visible';
                backToTop.style.transform = 'translateY(0)';
            } else {
                backToTop.style.opacity = '0';
                backToTop.style.visibility = 'hidden';
                backToTop.style.transform = 'translateY(20px)';
            }
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            var observer = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
            
            document.querySelectorAll('.scroll-animate').forEach(function(el) {
                observer.observe(el);
            });
        });
    </script>
</body>
</html>
