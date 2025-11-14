        </div>
    </main>
    
    <footer class="bg-dark text-light mt-5 py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <h5><?php echo SITE_NAME; ?></h5>
                    <p class="text-muted">Your trusted marketplace for exotic pets and reptile enthusiasts.</p>
                    <div class="social-links">
                        <a href="#" class="text-light me-3"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="text-light me-3"><i class="bi bi-twitter"></i></a>
                        <a href="#" class="text-light me-3"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="text-light"><i class="bi bi-youtube"></i></a>
                    </div>
                </div>
                
                <div class="col-md-2 mb-3">
                    <h6>Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo SITE_URL; ?>/browse.php" class="text-muted">Browse</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/subscriptions.php" class="text-muted">Subscriptions</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/about.php" class="text-muted">About Us</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/contact.php" class="text-muted">Contact</a></li>
                    </ul>
                </div>
                
                <div class="col-md-2 mb-3">
                    <h6>Support</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo SITE_URL; ?>/help.php" class="text-muted">Help Center</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/faq.php" class="text-muted">FAQ</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/shipping.php" class="text-muted">Shipping Info</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/returns.php" class="text-muted">Returns</a></li>
                    </ul>
                </div>
                
                <div class="col-md-2 mb-3">
                    <h6>Legal</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo SITE_URL; ?>/terms.php" class="text-muted">Terms of Service</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/privacy.php" class="text-muted">Privacy Policy</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/cookies.php" class="text-muted">Cookie Policy</a></li>
                    </ul>
                </div>
                
                <div class="col-md-2 mb-3">
                    <h6>Account</h6>
                    <ul class="list-unstyled">
                        <?php if (is_logged_in()): ?>
                            <li><a href="<?php echo SITE_URL; ?>/dashboard.php" class="text-muted">Dashboard</a></li>
                            <li><a href="<?php echo SITE_URL; ?>/orders.php" class="text-muted">Orders</a></li>
                            <li><a href="<?php echo SITE_URL; ?>/profile.php" class="text-muted">Settings</a></li>
                        <?php else: ?>
                            <li><a href="<?php echo SITE_URL; ?>/login.php" class="text-muted">Login</a></li>
                            <li><a href="<?php echo SITE_URL; ?>/register.php" class="text-muted">Sign Up</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            
            <hr class="bg-secondary">
            
            <div class="row">
                <div class="col-md-6 text-center text-md-start">
                    <p class="text-muted mb-0">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p class="text-muted mb-0">
                        <i class="bi bi-shield-check"></i> Secure & CIS Compliant
                    </p>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
    
    <?php if (isset($extra_js)): ?>
        <?php echo $extra_js; ?>
    <?php endif; ?>
</body>
</html>
