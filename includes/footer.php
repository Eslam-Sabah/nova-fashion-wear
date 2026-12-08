<?php
/**
 * NØVA Fashion Wear — Footer partial
 * File: includes/footer.php
 *
 * Include at the bottom of every page, just before </body></html>.
 */
?>
<!-- ============================================================
     FOOTER
============================================================ -->
<footer class="nova-footer text-white pt-5 pb-3 mt-auto">
    <div class="container">
        <div class="row g-4">

            <!-- Brand Column -->
            <div class="col-lg-4 col-md-6">
                <a href="<?= BASE_URL ?>/index.php" class="text-decoration-none d-inline-block mb-3">
                    <span class="nova-logo-text fs-2 fw-bold">NØ<span class="nova-gold">VA</span></span>
                </a>
                <p class="text-muted small lh-lg">
                    Premium fashion crafted for those who wear the difference.
                    Every stitch, every silhouette — designed with intention.
                </p>
                <div class="d-flex gap-3 mt-3">
                    <a href="#" class="nova-social-icon" aria-label="Instagram">
                        <i class="fab fa-instagram fa-lg"></i>
                    </a>
                    <a href="#" class="nova-social-icon" aria-label="Twitter / X">
                        <i class="fab fa-x-twitter fa-lg"></i>
                    </a>
                    <a href="#" class="nova-social-icon" aria-label="Facebook">
                        <i class="fab fa-facebook-f fa-lg"></i>
                    </a>
                    <a href="#" class="nova-social-icon" aria-label="Pinterest">
                        <i class="fab fa-pinterest-p fa-lg"></i>
                    </a>
                    <a href="#" class="nova-social-icon" aria-label="TikTok">
                        <i class="fab fa-tiktok fa-lg"></i>
                    </a>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="col-lg-2 col-md-6 col-6">
                <h6 class="nova-gold fw-semibold text-uppercase letter-spacing-1 mb-3">Shop</h6>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= BASE_URL ?>/shop.php">All Products</a></li>
                    <li><a href="<?= BASE_URL ?>/shop.php?category=mens-tops">Men's Tops</a></li>
                    <li><a href="<?= BASE_URL ?>/shop.php?category=mens-bottoms">Men's Bottoms</a></li>
                    <li><a href="<?= BASE_URL ?>/shop.php?category=womens-tops">Women's Tops</a></li>
                    <li><a href="<?= BASE_URL ?>/shop.php?category=womens-bottoms">Women's Bottoms</a></li>
                    <li><a href="<?= BASE_URL ?>/shop.php?category=outerwear">Outerwear</a></li>
                    <li><a href="<?= BASE_URL ?>/shop.php?category=accessories">Accessories</a></li>
                </ul>
            </div>

            <!-- Account Links -->
            <div class="col-lg-2 col-md-6 col-6">
                <h6 class="nova-gold fw-semibold text-uppercase letter-spacing-1 mb-3">Account</h6>
                <ul class="list-unstyled footer-links">
                    <?php if (isLoggedIn()): ?>
                        <li><a href="<?= BASE_URL ?>/account/dashboard.php">My Dashboard</a></li>
                        <li><a href="<?= BASE_URL ?>/account/orders.php">My Orders</a></li>
                        <li><a href="<?= BASE_URL ?>/account/wishlist.php">Wishlist</a></li>
                        <li><a href="<?= BASE_URL ?>/account/profile.php">Profile Settings</a></li>
                        <li><a href="<?= BASE_URL ?>/auth/logout.php">Sign Out</a></li>
                    <?php else: ?>
                        <li><a href="<?= BASE_URL ?>/auth/login.php">Sign In</a></li>
                        <li><a href="<?= BASE_URL ?>/auth/register.php">Create Account</a></li>
                        <li><a href="<?= BASE_URL ?>/account/orders.php">Track Order</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Help & Info -->
            <div class="col-lg-4 col-md-6">
                <h6 class="nova-gold fw-semibold text-uppercase letter-spacing-1 mb-3">Help & Info</h6>
                <ul class="list-unstyled footer-links mb-3">
                    <li><a href="<?= BASE_URL ?>/pages/about.php">About NØVA</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/contact.php">Contact Us</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/faq.php">FAQ</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/shipping.php">Shipping & Returns</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/privacy.php">Privacy Policy</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/terms.php">Terms of Service</a></li>
                </ul>
                <!-- Newsletter -->
                <h6 class="nova-gold fw-semibold text-uppercase letter-spacing-1 mb-2">Newsletter</h6>
                <p class="text-muted small mb-2">Get early access to new arrivals and exclusive offers.</p>
                <form class="d-flex gap-2" action="<?= BASE_URL ?>/api/newsletter.php" method="POST">
                    <?= csrfField() ?>
                    <input type="email"
                           name="email"
                           class="form-control form-control-sm nova-input bg-dark text-white border-secondary"
                           placeholder="Your email address"
                           required>
                    <button type="submit" class="btn btn-sm nova-btn-gold text-nowrap">Subscribe</button>
                </form>
            </div>

        </div><!-- /.row -->

        <hr class="border-secondary mt-5 mb-3">

        <!-- Bottom bar -->
        <div class="d-flex flex-wrap justify-content-between align-items-center">
            <p class="text-secondary small mb-0">
                &copy; <?= date('Y') ?> <strong class="text-white">NØVA Fashion Wear</strong>. All rights reserved.
            </p>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2 mt-md-0 payment-badges">
                <span class="badge bg-white text-dark py-2 px-3 border shadow-sm d-inline-flex align-items-center gap-2" style="border-radius: 6px;">
                    <i class="fa-brands fa-cc-visa fa-xl" style="color: #1a1f71 !important;"></i>
                    <span class="fw-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">VISA</span>
                </span>
                <span class="badge bg-white text-dark py-2 px-3 border shadow-sm d-inline-flex align-items-center gap-2" style="border-radius: 6px;">
                    <i class="fa-brands fa-cc-mastercard fa-xl" style="color: #eb001b !important;"></i>
                    <span class="fw-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Mastercard</span>
                </span>
                <span class="badge bg-white text-dark py-2 px-3 border shadow-sm d-inline-flex align-items-center gap-2" style="border-radius: 6px;">
                    <i class="fa-brands fa-cc-amex fa-xl" style="color: #006fcf !important;"></i>
                    <span class="fw-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">AMEX</span>
                </span>
                <span class="badge bg-white text-dark py-2 px-3 border shadow-sm d-inline-flex align-items-center gap-2" style="border-radius: 6px;">
                    <i class="fa-brands fa-cc-paypal fa-xl" style="color: #003087 !important;"></i>
                    <span class="fw-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">PayPal</span>
                </span>
                <span class="badge bg-white text-dark py-2 px-3 border shadow-sm d-inline-flex align-items-center gap-2" style="border-radius: 6px;">
                    <i class="fa-brands fa-cc-apple-pay fa-xl text-dark"></i>
                    <span class="fw-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Apple Pay</span>
                </span>
            </div>
        </div>

    </div><!-- /.container -->
</footer>

<!-- ============================================================
     FLOATING BACK TO TOP BUTTON
============================================================ -->
<button type="button" id="btnBackToTop" class="btn rounded-circle shadow-lg d-none align-items-center justify-content-center" 
        style="position: fixed; bottom: 28px; right: 28px; width: 46px; height: 46px; z-index: 1040; background: #D6A33C; color: #080808; border: 2px solid #b88628; transition: all 0.3s ease; cursor: pointer;"
        title="العودة لأعلى الصفحة / Back to Top" aria-label="Back to Top">
    <i class="fas fa-arrow-up fa-lg"></i>
</button>

<!-- ============================================================
     QUICK VIEW MODAL
============================================================ -->
<div class="modal fade" id="quickViewModal" tabindex="-1" aria-labelledby="quickViewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-secondary border-opacity-25" style="background-color: var(--card-bg, #141416); color: var(--text-color, #ffffff);">
            <div class="modal-header border-secondary border-opacity-25">
                <h5 class="modal-title font-cinzel" id="quickViewModalLabel" style="color: #D6A33C;">معاينة سريعة للمنتج</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="quickViewModalBody">
                <div class="row g-4 align-items-center">
                    <div class="col-md-6 text-center">
                        <img id="qvImage" src="" alt="Product" class="img-fluid rounded border border-secondary border-opacity-25" style="max-height: 380px; width: 100%; object-fit: cover;">
                    </div>
                    <div class="col-md-6">
                        <span id="qvCategory" class="badge text-uppercase mb-2 px-2 py-1" style="background: rgba(214, 163, 60, 0.15); color: #D6A33C;">Category</span>
                        <h4 id="qvTitle" class="fw-bold mb-2 font-cinzel">Product Name</h4>
                        <div class="mb-3">
                            <span id="qvPrice" class="fs-4 fw-bold" style="color: #D6A33C;">$0.00</span>
                            <span id="qvOldPrice" class="text-muted text-decoration-line-through ms-2 small d-none">$0.00</span>
                        </div>
                        <p id="qvDescription" class="text-secondary small mb-3 lh-base">Product description goes here.</p>
                        
                        <div class="mb-3">
                            <label class="form-label small text-uppercase fw-semibold">المقاس:</label>
                            <div class="d-flex gap-2" id="qvSizesContainer">
                                <span class="badge bg-secondary">M</span>
                                <span class="badge bg-secondary">L</span>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="button" id="qvAddToCartBtn" class="btn btn-gold flex-grow-1 py-2 fw-semibold">
                                <i class="fas fa-bag-shopping me-1"></i> أضف للسلة
                            </button>
                            <a id="qvFullDetailsLink" href="#" class="btn btn-outline-secondary py-2">
                                التفاصيل الكاملة
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5.3 JS Bundle CDN (Popper included) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc4s9bIOgUxi8T/jzmLnOgrk/ZuSAFqkKmBon4+e9j="
        crossorigin="anonymous"></script>

<!-- NØVA Custom JavaScript -->
<script src="<?= ASSETS_URL ?>/js/nova.js"></script>

<?php if (isset($extraJs)): ?>
    <!-- Page-specific JS -->
    <?= $extraJs ?>
<?php endif; ?>

</body>
</html>
