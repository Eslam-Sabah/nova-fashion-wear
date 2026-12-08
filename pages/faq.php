<?php
/**
 * NØVA Fashion Wear — Frequently Asked Questions
 * File: pages/faq.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'FAQ — NØVA Fashion Wear';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5" style="min-height: 80vh; max-width: 900px;">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php" class="text-muted text-decoration-none">Home</a></li>
            <li class="breadcrumb-item text-white active" aria-current="page">FAQ</li>
        </ol>
    </nav>

    <div class="text-center mb-5">
        <span class="badge px-3 py-2 text-uppercase mb-2" style="background: rgba(214, 163, 60, 0.15); color: #D6A33C; border: 1px solid rgba(214, 163, 60, 0.3); letter-spacing: 2px;">
            Help Center
        </span>
        <h1 class="display-5 fw-bold text-white mb-2" style="font-family: 'Cinzel', serif;">Frequently Asked Questions</h1>
        <p class="text-secondary">Find instant answers regarding shipping, sizing, payment methods, and orders.</p>
    </div>

    <!-- Accordion -->
    <div class="accordion accordion-flush" id="faqAccordion">
        
        <!-- Item 1 -->
        <div class="accordion-item bg-dark border-secondary border-opacity-25 mb-3 rounded overflow-hidden">
            <h2 class="accordion-header" id="headingOne">
                <button class="accordion-button bg-dark text-white fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true">
                    1. How long does standard and express shipping take?
                </button>
            </h2>
            <div id="collapseOne" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-secondary" style="line-height: 1.8;">
                    Domestic express orders within the US, UK, and UAE are delivered within <strong>1–3 business days</strong>. International shipments to other destinations typically take <strong>3–5 business days</strong> via DHL Express / FedEx Priority with full door-to-door tracking.
                </div>
            </div>
        </div>

        <!-- Item 2 -->
        <div class="accordion-item bg-dark border-secondary border-opacity-25 mb-3 rounded overflow-hidden">
            <h2 class="accordion-header" id="headingTwo">
                <button class="accordion-button collapsed bg-dark text-white fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo">
                    2. How can I ensure I choose the right size?
                </button>
            </h2>
            <div id="collapseTwo" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-secondary" style="line-height: 1.8;">
                    Every garment page features our <strong>Size Guide</strong> modal with chest, waist, and hip measurements. Most NØVA outerwear and tees feature our signature <em>tailored oversized cut</em>. If you prefer a closer slim fit, we recommend ordering one size down.
                </div>
            </div>
        </div>

        <!-- Item 3 -->
        <div class="accordion-item bg-dark border-secondary border-opacity-25 mb-3 rounded overflow-hidden">
            <h2 class="accordion-header" id="headingThree">
                <button class="accordion-button collapsed bg-dark text-white fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree">
                    3. What payment methods are supported?
                </button>
            </h2>
            <div id="collapseThree" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-secondary" style="line-height: 1.8;">
                    We support:
                    <ul class="mt-2 mb-0">
                        <li><strong>Cash on Delivery (COD)</strong> in eligible regions.</li>
                        <li><strong>Credit / Debit Cards:</strong> Visa, MasterCard, and American Express.</li>
                        <li><strong>Digital Wallets:</strong> Apple Pay, Google Pay, and PayPal.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Item 4 -->
        <div class="accordion-item bg-dark border-secondary border-opacity-25 mb-3 rounded overflow-hidden">
            <h2 class="accordion-header" id="headingFour">
                <button class="accordion-button collapsed bg-dark text-white fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour">
                    4. What is your return and exchange policy?
                </button>
            </h2>
            <div id="collapseFour" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-secondary" style="line-height: 1.8;">
                    We offer a <strong>30-day effortless return guarantee</strong>. All unworn, unwashed garments with original tags and authentication packaging intact can be returned for a full refund or instant size exchange.
                </div>
            </div>
        </div>

        <!-- Item 5 -->
        <div class="accordion-item bg-dark border-secondary border-opacity-25 mb-3 rounded overflow-hidden">
            <h2 class="accordion-header" id="headingFive">
                <button class="accordion-button collapsed bg-dark text-white fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFive">
                    5. How do I redeem discount coupons like NOVA10?
                </button>
            </h2>
            <div id="collapseFive" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-secondary" style="line-height: 1.8;">
                    In your <strong>Shopping Bag (`cart.php`)</strong>, simply enter the code into the "Discount Coupon" box and click <strong>Apply</strong>. The discount will calculate instantaneously before proceeding to checkout.
                </div>
            </div>
        </div>

    </div>

    <div class="text-center mt-5 pt-3">
        <p class="text-muted small">Can't find what you're looking for?</p>
        <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-outline-warning text-uppercase px-4">Contact Our Advisors</a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
