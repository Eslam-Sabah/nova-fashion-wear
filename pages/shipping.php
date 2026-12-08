<?php
/**
 * NØVA Fashion Wear — Shipping & Returns
 * File: pages/shipping.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Shipping & Returns — NØVA Fashion Wear';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5" style="min-height: 80vh; max-width: 900px;">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php" class="text-muted text-decoration-none">Home</a></li>
            <li class="breadcrumb-item text-white active" aria-current="page">Shipping & Returns</li>
        </ol>
    </nav>

    <div class="mb-5 pb-3 border-bottom border-secondary border-opacity-25">
        <h1 class="display-6 fw-bold text-white mb-2" style="font-family: 'Cinzel', serif;">Shipping & Returns Policy</h1>
        <p class="text-muted small">Updated November 2026 • Worldwide White-Glove Logistics</p>
    </div>

    <!-- Section 1 -->
    <div class="card bg-dark text-white border-secondary border-opacity-25 p-4 mb-4">
        <h4 class="text-warning fs-5 fw-bold mb-3"><i class="fas fa-truck-fast me-2"></i> 1. Shipping Methods & Rates</h4>
        <p class="text-secondary small mb-3">All orders are dispatched from our bonded fulfillment centers in specialized protective branded garment sleeves.</p>
        
        <div class="table-responsive">
            <table class="table table-dark table-sm table-bordered text-center align-middle mb-0">
                <thead class="table-secondary text-dark">
                    <tr><th>Delivery Tier</th><th>Estimated Transit</th><th>Cost</th></tr>
                </thead>
                <tbody>
                    <tr><td>Standard Ground</td><td>3–5 Business Days</td><td>$9.99 (Free on orders > $150)</td></tr>
                    <tr><td>Express Air Priority</td><td>1–2 Business Days</td><td>$19.99</td></tr>
                    <tr><td>International White Glove</td><td>3–6 Business Days</td><td>Calculated at Checkout</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 2 -->
    <div class="card bg-dark text-white border-secondary border-opacity-25 p-4 mb-4">
        <h4 class="text-warning fs-5 fw-bold mb-3"><i class="fas fa-rotate-left me-2"></i> 2. 30-Day Return Guarantee</h4>
        <p class="text-secondary small" style="line-height: 1.8;">
            We pride ourselves on the perfection of our garments. If your item does not meet your expectations or requires an alternate size, you may return it within 30 days of receipt.
        </p>
        <ul class="text-secondary small mb-0" style="line-height: 1.8;">
            <li>Items must be unworn, undamaged, and unwashed with original tags attached.</li>
            <li>Return shipping is complimentary for all domestic exchanges.</li>
            <li>Refunds are credited to your original payment method within 3–5 business days after inspection.</li>
        </ul>
    </div>

    <!-- Section 3 -->
    <div class="card bg-dark text-white border-secondary border-opacity-25 p-4">
        <h4 class="text-warning fs-5 fw-bold mb-3"><i class="fas fa-location-crosshairs me-2"></i> 3. Live Order Tracking</h4>
        <p class="text-secondary small mb-3" style="line-height: 1.8;">
            Every order receives an automated tracking code (e.g. `ORD-20261120-XXXXX`). You can monitor real-time shipping milestones directly on our <a href="<?= BASE_URL ?>/orders.php" style="color: #D6A33C;">Order Tracking Portal</a>.
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
