<?php
/**
 * NØVA Fashion Wear — User Registration
 * File: auth/register.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    redirect(BASE_URL . '/index.php');
}

$error = '';
$success = '';
$firstName = '';
$lastName = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName       = trim($_POST['first_name'] ?? '');
    $lastName        = trim($_POST['last_name'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $phone           = trim($_POST['phone'] ?? '');
    $password        = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } else {
        $res = registerUser([
            'first_name' => $firstName,
            'last_name'  => $lastName,
            'email'      => $email,
            'password'   => $password,
            'phone'      => $phone,
        ]);

        if ($res === true) {
            loginUser($email, $password);
            flashMessage('success', 'Account created successfully! Welcome to NØVA.');
            redirect(BASE_URL . '/index.php');
        } else {
            $error = is_string($res) ? $res : 'Registration failed. Please try again.';
        }
    }
}

$pageTitle = 'Create Account — NØVA Fashion Wear';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="nova-auth-container py-5 d-flex align-items-center" style="min-height: 80vh; background: radial-gradient(circle at top, #161616 0%, #080808 100%);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-9 col-lg-6">
                <div class="card nova-card border-secondary shadow-lg" style="background-color: #111111; border-color: #2a2a2a;">
                    <div class="card-body p-4 p-md-5">
                        
                        <div class="text-center mb-4">
                            <h2 class="nova-logo-text mb-1" style="font-size: 2.2rem; letter-spacing: 3px;">
                                NØ<span style="color: #D6A33C;">VA</span>
                            </h2>
                            <p class="text-muted small text-uppercase" style="letter-spacing: 2px;">Join The Movement • Be Different</p>
                        </div>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger py-2 small d-flex align-items-center gap-2 mb-4" role="alert" style="background: rgba(220,53,69,0.15); border-color: #dc3545; color: #ff8585;">
                                <i class="fas fa-circle-exclamation"></i>
                                <span><?= htmlspecialchars($error) ?></span>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="<?= BASE_URL ?>/auth/register.php" class="needs-validation" novalidate>
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label for="first_name" class="form-label text-muted small text-uppercase">First Name *</label>
                                    <input type="text" class="form-control bg-dark text-white border-secondary" id="first_name" name="first_name" value="<?= htmlspecialchars($firstName) ?>" required>
                                </div>
                                <div class="col-sm-6">
                                    <label for="last_name" class="form-label text-muted small text-uppercase">Last Name *</label>
                                    <input type="text" class="form-control bg-dark text-white border-secondary" id="last_name" name="last_name" value="<?= htmlspecialchars($lastName) ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label text-muted small text-uppercase">Email Address *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-dark border-secondary text-muted"><i class="fas fa-envelope"></i></span>
                                    <input type="email" class="form-control bg-dark text-white border-secondary" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="you@domain.com" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="phone" class="form-label text-muted small text-uppercase">Phone Number (Optional)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-dark border-secondary text-muted"><i class="fas fa-phone"></i></span>
                                    <input type="tel" class="form-control bg-dark text-white border-secondary" id="phone" name="phone" value="<?= htmlspecialchars($phone) ?>" placeholder="+1 (555) 000-0000">
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-sm-6">
                                    <label for="password" class="form-label text-muted small text-uppercase">Password *</label>
                                    <input type="password" class="form-control bg-dark text-white border-secondary" id="password" name="password" minlength="8" placeholder="At least 8 chars" required>
                                </div>
                                <div class="col-sm-6">
                                    <label for="password_confirm" class="form-label text-muted small text-uppercase">Confirm Password *</label>
                                    <input type="password" class="form-control bg-dark text-white border-secondary" id="password_confirm" name="password_confirm" minlength="8" placeholder="Repeat password" required>
                                </div>
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input bg-dark border-secondary" type="checkbox" id="terms" required checked>
                                <label class="form-check-label text-muted small" for="terms">
                                    I agree to the <a href="#" style="color: #D6A33C;">Terms of Service</a> & <a href="#" style="color: #D6A33C;">Privacy Policy</a>.
                                </label>
                            </div>

                            <button type="submit" class="btn w-100 py-2 fw-semibold text-uppercase" style="background-color: #D6A33C; color: #080808; letter-spacing: 1px; border: none;">
                                <i class="fas fa-user-plus me-2"></i> Create Account
                            </button>
                        </form>

                        <div class="text-center mt-4 pt-3 border-top border-secondary">
                            <span class="text-muted small">Already have an account? </span>
                            <a href="<?= BASE_URL ?>/auth/login.php" class="small fw-semibold text-decoration-none" style="color: #D6A33C;">
                                Sign In
                            </a>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
