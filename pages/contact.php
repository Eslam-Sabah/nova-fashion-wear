<?php
/**
 * NØVA Fashion Wear — Contact Us
 * File: pages/contact.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$sentSuccess = false;
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($message)) {
        $errorMsg = 'Please complete all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Please provide a valid email address.';
    } else {
        $sentSuccess = true;
    }
}

$pageTitle = 'Contact Us — NØVA Fashion Wear';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5" style="min-height: 80vh;">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php" class="text-muted text-decoration-none">Home</a></li>
            <li class="breadcrumb-item text-white active" aria-current="page">Contact Us</li>
        </ol>
    </nav>

    <div class="row g-5">
        <!-- Contact Information -->
        <div class="col-lg-5">
            <span class="badge px-3 py-2 text-uppercase mb-2" style="background: rgba(214, 163, 60, 0.15); color: #D6A33C; border: 1px solid rgba(214, 163, 60, 0.3); letter-spacing: 2px;">
                Concierge Service
            </span>
            <h1 class="display-6 fw-bold text-white mb-3" style="font-family: 'Cinzel', serif;">Get In Touch</h1>
            <p class="text-secondary mb-4" style="line-height: 1.8;">
                Have questions regarding custom sizing, private showroom appointments, or tracking your order? Our client advisory team is at your disposal 7 days a week.
            </p>

            <div class="d-flex flex-column gap-3 mb-4">
                <div class="d-flex align-items-center gap-3 p-3 rounded border border-secondary border-opacity-25" style="background: #111;">
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; flex-shrink: 0;">
                        <i class="fas fa-location-dot"></i>
                    </div>
                    <div>
                        <div class="text-white small fw-bold">Flagship Atelier</div>
                        <div class="text-muted small">NØVA Fashion House, Fifth Avenue, New York / Dubai Design District</div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-3 p-3 rounded border border-secondary border-opacity-25" style="background: #111;">
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; flex-shrink: 0;">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div>
                        <div class="text-white small fw-bold">Client Assistance</div>
                        <div class="text-muted small">support@nova-fashion.com / concierge@nova-fashion.com</div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-3 p-3 rounded border border-secondary border-opacity-25" style="background: #111;">
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; flex-shrink: 0;">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div>
                        <div class="text-white small fw-bold">Direct Line</div>
                        <div class="text-muted small">+1 (800) 668-2932 / +971 4 234 5678 (24/7 Priority)</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Form -->
        <div class="col-lg-7">
            <div class="card bg-dark text-white border-secondary border-opacity-25 p-4 p-md-5 shadow-lg">
                <h4 class="text-white mb-2" style="font-family: 'Cinzel', serif;">Direct Inquiry</h4>
                <p class="text-muted small mb-4">Send a message directly to our atelier staff. Expect a response within 4 hours.</p>

                <?php if ($sentSuccess): ?>
                    <div class="alert alert-success d-flex align-items-center gap-2 mb-4" role="alert">
                        <i class="fas fa-circle-check fa-lg"></i>
                        <div>Your inquiry has been received. Our concierge will contact you shortly.</div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errorMsg)): ?>
                    <div class="alert alert-danger py-2 small mb-4"><?= htmlspecialchars($errorMsg) ?></div>
                <?php endif; ?>

                <form method="POST" action="<?= BASE_URL ?>/pages/contact.php">
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label text-muted small text-uppercase">Full Name *</label>
                            <input type="text" name="name" class="form-control bg-dark text-white border-secondary" required placeholder="Eslam ...">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label text-muted small text-uppercase">Email Address *</label>
                            <input type="email" name="email" class="form-control bg-dark text-white border-secondary" required placeholder="your@email.com">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase">Subject / Inquiry Type</label>
                        <select name="subject" class="form-select bg-dark text-white border-secondary">
                            <option value="order">Order Status & Tracking</option>
                            <option value="sizing">Sizing & Custom Fit Assistance</option>
                            <option value="wholesale">Bespoke / Press Inquiries</option>
                            <option value="return">Exchange & Return Request</option>
                            <option value="general">General Question</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-muted small text-uppercase">Message *</label>
                        <textarea name="message" rows="5" class="form-control bg-dark text-white border-secondary" required placeholder="Describe your inquiry with detail..."></textarea>
                    </div>

                    <button type="submit" class="btn w-100 py-3 fw-semibold text-uppercase" style="background-color: #D6A33C; color: #080808; letter-spacing: 1px; border: none;">
                        <i class="fas fa-paper-plane me-2"></i> Submit Inquiry
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
