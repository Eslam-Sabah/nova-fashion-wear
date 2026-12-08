<?php
/**
 * NØVA Fashion Wear — User Login
 * File: auth/login.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $user = getCurrentUser();
    if ($user && ($user['role'] ?? '') === 'admin') {
        redirect(BASE_URL . '/admin/dashboard.php');
    }
    redirect(BASE_URL . '/index.php');
}

$error = '';
$email = '';
$redirectUrl = $_GET['redirect'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $redirectUrl = $_POST['redirect'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        if (loginUser($email, $password)) {
            $user = getCurrentUser();
            flashMessage('success', 'Welcome back, ' . htmlspecialchars($user['first_name'] ?? 'Customer') . '!');
            
            if ($user && ($user['role'] ?? '') === 'admin') {
                redirect(BASE_URL . '/admin/dashboard.php');
            }
            
            if (!empty($redirectUrl) && !str_starts_with($redirectUrl, 'http')) {
                redirect(BASE_URL . '/' . ltrim($redirectUrl, '/'));
            } else {
                redirect(BASE_URL . '/index.php');
            }
        } else {
            $error = 'Invalid email address or password. Please try again.';
        }
    }
}

$pageTitle = 'Sign In — NØVA Fashion Wear';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="nova-auth-container py-5 d-flex align-items-center" style="min-height: 80vh; background: radial-gradient(circle at top, #161616 0%, #080808 100%);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="card nova-card border-secondary shadow-lg" style="background-color: #111111; border-color: #2a2a2a;">
                    <div class="card-body p-4 p-md-5">
                        
                        <div class="text-center mb-4">
                            <h2 class="nova-logo-text mb-1" style="font-size: 2.2rem; letter-spacing: 3px;">
                                NØ<span style="color: #D6A33C;">VA</span>
                            </h2>
                            <p class="text-muted small text-uppercase" style="letter-spacing: 2px;">Be Different • Sign In</p>
                        </div>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger py-2 small d-flex align-items-center gap-2 mb-4" role="alert" style="background: rgba(220,53,69,0.15); border-color: #dc3545; color: #ff8585;">
                                <i class="fas fa-circle-exclamation"></i>
                                <span><?= htmlspecialchars($error) ?></span>
                            </div>
                        <?php endif; ?>

                        <!-- Quick Demo Credentials Hint -->
                        <div class="p-3 mb-4 rounded border text-start small" style="background: rgba(214, 163, 60, 0.08); border-color: rgba(214, 163, 60, 0.3) !important; color: #C5C7CB;">
                            <div class="d-flex align-items-center gap-2 text-warning fw-semibold mb-1">
                                <i class="fas fa-key"></i> Demo Credentials:
                            </div>
                            <div><strong>Admin:</strong> admin@nova.com / admin123</div>
                            <div><strong>Customer:</strong> customer@nova.com / customer123</div>
                        </div>

                        <form method="POST" action="<?= BASE_URL ?>/auth/login.php" class="needs-validation" novalidate>
                            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectUrl) ?>">

                            <div class="mb-3">
                                <label for="email" class="form-label text-muted small text-uppercase">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-dark border-secondary text-muted"><i class="fas fa-envelope"></i></span>
                                    <input type="email" class="form-control bg-dark text-white border-secondary" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="name@example.com" required autocomplete="email">
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <label for="password" class="form-label text-muted small text-uppercase mb-0">Password</label>
                                    <a href="#" class="small text-decoration-none" style="color: #D6A33C;">Forgot?</a>
                                </div>
                                <div class="input-group mt-1">
                                    <span class="input-group-text bg-dark border-secondary text-muted"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control bg-dark text-white border-secondary" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
                                </div>
                            </div>

                            <div class="mb-4 form-check">
                                <input type="checkbox" class="form-check-input bg-dark border-secondary" id="remember" name="remember" checked>
                                <label class="form-check-label text-muted small" for="remember">Keep me signed in</label>
                            </div>

                            <button type="submit" class="btn w-100 py-2 fw-semibold text-uppercase" style="background-color: #D6A33C; color: #080808; letter-spacing: 1px; border: none; transition: 0.3s;">
                                <i class="fas fa-arrow-right-to-bracket me-2"></i> Sign In
                            </button>
                        </form>

                        <div class="text-center mt-4 pt-3 border-top border-secondary">
                            <span class="text-muted small">New to NØVA? </span>
                            <a href="<?= BASE_URL ?>/auth/register.php" class="small fw-semibold text-decoration-none" style="color: #D6A33C;">
                                Create an Account
                            </a>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
