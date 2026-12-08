<?php
/**
 * NØVA Fashion Wear — About Us
 * File: pages/about.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'About NØVA — Be Different';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5" style="min-height: 80vh;">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php" class="text-muted text-decoration-none">Home</a></li>
            <li class="breadcrumb-item text-white active" aria-current="page">About NØVA</li>
        </ol>
    </nav>

    <!-- Hero Header -->
    <div class="text-center py-4 mb-5">
        <span class="badge px-3 py-2 text-uppercase mb-2" style="background: rgba(214, 163, 60, 0.15); color: #D6A33C; border: 1px solid rgba(214, 163, 60, 0.3); letter-spacing: 2px;">
            The NØVA Manifesto
        </span>
        <h1 class="display-4 fw-bold text-white mb-3" style="font-family: 'Cinzel', serif;">
            Crafted To Be Different.
        </h1>
        <p class="lead text-secondary mx-auto" style="max-width: 750px; line-height: 1.8;">
            Born from an uncompromising desire to break away from fast fashion homogeneity. We craft architectural, timeless garments defined by precision tailoring and heavyweight luxury textiles.
        </p>
    </div>

    <!-- Editorial Story Section -->
    <div class="row align-items-center g-5 mb-5 pb-4">
        <div class="col-lg-6">
            <div class="position-relative p-2 rounded border border-secondary border-opacity-25 shadow-lg">
                <img src="https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=800&auto=format&fit=crop&q=80" alt="NØVA Atelier" class="img-fluid rounded w-100 object-fit-cover" style="min-height: 400px; max-height: 480px;">
                <div class="position-absolute bottom-0 start-0 m-4 p-3 rounded" style="background: rgba(8,8,8,0.85); border: 1px solid rgba(214,163,60,0.3); backdrop-filter: blur(8px);">
                    <div class="text-warning small text-uppercase fw-bold letter-spacing-1">Est. 2026</div>
                    <div class="text-white fw-bold">Haute Streetwear & Tailoring</div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <h2 class="text-white mb-3" style="font-family: 'Cinzel', serif;">Our Philosophy</h2>
            <p class="text-secondary mb-3" style="line-height: 1.8;">
                In a world dominated by disposable garments and ephemeral trends, NØVA was founded on a singular conviction: clothing is an extension of identity, a personal statement that commands respect and celebrates individuality.
            </p>
            <p class="text-secondary mb-4" style="line-height: 1.8;">
                Every garment in our catalog begins with bespoke pattern development. We meticulously source heavy-gauge certified organic cottons, Japanese raw selvedge, and European virgin wools, ensuring every stitch withstands the test of time and movement.
            </p>
            <div class="row g-3">
                <div class="col-sm-6">
                    <div class="p-3 rounded border border-secondary border-opacity-25" style="background: #121212;">
                        <i class="fas fa-gem text-warning fa-lg mb-2"></i>
                        <h6 class="text-white mb-1">Unmatched Materials</h6>
                        <p class="text-muted small mb-0">High-density weaves, custom-dyed yarns, and robust metallic trims.</p>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 rounded border border-secondary border-opacity-25" style="background: #121212;">
                        <i class="fas fa-leaf text-success fa-lg mb-2"></i>
                        <h6 class="text-white mb-1">Conscious Production</h6>
                        <p class="text-muted small mb-0">Limited small-batch drops that eradicate excess inventory waste.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Values & Pillars -->
    <div class="py-5 border-top border-secondary border-opacity-25 text-center">
        <h3 class="text-white mb-4" style="font-family: 'Cinzel', serif;">The Three Pillars of NØVA</h3>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-secondary border-opacity-25 p-4 text-center" style="background: #111111;">
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px;">
                        <i class="fas fa-ruler-combined fa-2x"></i>
                    </div>
                    <h5 class="text-white mb-2">Precision Silhouette</h5>
                    <p class="text-muted small mb-0">Architectural drop shoulders, structured chest contours, and tailored hems engineered for modern posture.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-secondary border-opacity-25 p-4 text-center" style="background: #111111;">
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px;">
                        <i class="fas fa-shield-halved fa-2x"></i>
                    </div>
                    <h5 class="text-white mb-2">Authenticity & Quality</h5>
                    <p class="text-muted small mb-0">Double-needle lockstitch construction and reinforced stress points designed to last years, not weeks.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-secondary border-opacity-25 p-4 text-center" style="background: #111111;">
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px;">
                        <i class="fas fa-truck-fast fa-2x"></i>
                    </div>
                    <h5 class="text-white mb-2">White-Glove Fulfillment</h5>
                    <p class="text-muted small mb-0">Bespoke presentation packaging, verified serial authentication, and priority express international delivery.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
