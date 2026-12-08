<?php
/**
 * NØVA Fashion Wear — Customer Account & Profile
 * File: pages/profile.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    redirect(BASE_URL . '/auth/login.php?redirect=profile.php');
}

$pageTitle = 'Account Settings — NØVA Fashion Wear';

$db = Database::getInstance();
$user = getCurrentUser();
$userId = (int)$user['id'];

$fullUser = $db->fetchOne('SELECT * FROM users WHERE id = :id LIMIT 1', [':id' => $userId]);
$addresses = $db->fetchAll('SELECT * FROM addresses WHERE user_id = :uid ORDER BY is_default DESC, id DESC', [':uid' => $userId]);

$successMsg = '';
$errorMsg = '';

// Handle Profile Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Update Profile Info
    if ($action === 'update_profile') {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');

        if (empty($firstName) || empty($lastName)) {
            $errorMsg = 'First and last name are required.';
        } else {
            $db->query(
                'UPDATE users SET first_name = :fn, last_name = :ln, phone = :ph WHERE id = :id',
                [':fn' => $firstName, ':ln' => $lastName, ':ph' => $phone, ':id' => $userId]
            );
            $_SESSION['user']['first_name'] = $firstName;
            $_SESSION['user']['last_name']  = $lastName;
            $successMsg = 'Profile updated successfully!';
            $fullUser = $db->fetchOne('SELECT * FROM users WHERE id = :id LIMIT 1', [':id' => $userId]);
        }
    }

    // Change Password
    if ($action === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass     = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (!password_verify($currentPass, $fullUser['password'])) {
            $errorMsg = 'Current password is incorrect.';
        } elseif (strlen($newPass) < 8) {
            $errorMsg = 'New password must be at least 8 characters long.';
        } elseif ($newPass !== $confirmPass) {
            $errorMsg = 'New passwords do not match.';
        } else {
            $newHash = password_hash($newPass, PASSWORD_BCRYPT);
            $db->query('UPDATE users SET password = :pw WHERE id = :id', [':pw' => $newHash, ':id' => $userId]);
            $successMsg = 'Password changed successfully.';
        }
    }

    // Add Address
    if ($action === 'add_address') {
        $label = trim($_POST['label'] ?? 'Home');
        $fn    = trim($_POST['full_name'] ?? '');
        $ph    = trim($_POST['phone'] ?? '');
        $line1 = trim($_POST['address_line1'] ?? '');
        $city  = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $zip   = trim($_POST['postal_code'] ?? '');
        $ctry  = trim($_POST['country'] ?? 'United States');

        if (!empty($fn) && !empty($line1) && !empty($city)) {
            $db->query(
                'INSERT INTO addresses (user_id, label, full_name, phone, address_line1, city, state, country, postal_code)
                 VALUES (:uid, :lbl, :fn, :ph, :l1, :city, :st, :ctry, :zip)',
                [':uid' => $userId, ':lbl' => $label, ':fn' => $fn, ':ph' => $ph, ':l1' => $line1, ':city' => $city, ':st' => $state, ':ctry' => $ctry, ':zip' => $zip]
            );
            $successMsg = 'Address saved successfully.';
            $addresses = $db->fetchAll('SELECT * FROM addresses WHERE user_id = :uid ORDER BY is_default DESC, id DESC', [':uid' => $userId]);
        } else {
            $errorMsg = 'Please complete all required address fields.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4 py-md-5" style="background-color: #080808; min-height: 80vh;">
    
    <div class="mb-4 pb-2 border-bottom border-secondary border-opacity-25">
        <h1 class="h2 text-white mb-1" style="font-family: 'Cinzel', serif;">Account Settings</h1>
        <p class="text-muted small mb-0">Manage your profile, saved shipping addresses, and security credentials.</p>
    </div>

    <?php if (!empty($successMsg)): ?>
        <div class="alert alert-success py-2 small mb-4"><?= htmlspecialchars($successMsg) ?></div>
    <?php endif; ?>
    <?php if (!empty($errorMsg)): ?>
        <div class="alert alert-danger py-2 small mb-4"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        
        <!-- SIDEBAR TABS (Left 4 cols) -->
        <div class="col-lg-3 col-md-4">
            <div class="list-group bg-dark border-secondary border-opacity-25" id="profileTab" role="tablist">
                <a class="list-group-item list-group-item-action bg-dark text-white active border-secondary" id="profile-info-tab" data-bs-toggle="list" href="#profile-info" role="tab">
                    <i class="fas fa-user me-2 text-warning"></i> Personal Details
                </a>
                <a class="list-group-item list-group-item-action bg-dark text-white border-secondary" id="profile-address-tab" data-bs-toggle="list" href="#profile-address" role="tab">
                    <i class="fas fa-location-dot me-2 text-warning"></i> Saved Addresses
                </a>
                <a class="list-group-item list-group-item-action bg-dark text-white border-secondary" id="profile-security-tab" data-bs-toggle="list" href="#profile-security" role="tab">
                    <i class="fas fa-shield-halved me-2 text-warning"></i> Security & Password
                </a>
                <a class="list-group-item list-group-item-action bg-dark text-white border-secondary" href="<?= BASE_URL ?>/orders.php">
                    <i class="fas fa-box me-2 text-warning"></i> Order History
                </a>
                <a class="list-group-item list-group-item-action bg-dark text-danger border-secondary" href="<?= BASE_URL ?>/auth/logout.php">
                    <i class="fas fa-arrow-right-from-bracket me-2"></i> Sign Out
                </a>
            </div>
        </div>

        <!-- TAB CONTENT (Right 8 cols) -->
        <div class="col-lg-9 col-md-8">
            <div class="tab-content" id="nav-tabContent">
                
                <!-- Tab 1: Profile Info -->
                <div class="tab-pane fade show active" id="profile-info" role="tabpanel">
                    <div class="card bg-dark text-white border-secondary border-opacity-25 p-4">
                        <h5 class="text-white mb-3 text-uppercase fs-6">Personal Details</h5>
                        <form method="POST" action="<?= BASE_URL ?>/profile.php">
                            <input type="hidden" name="action" value="update_profile">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label class="form-label text-muted small text-uppercase">First Name</label>
                                    <input type="text" name="first_name" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($fullUser['first_name']) ?>" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label text-muted small text-uppercase">Last Name</label>
                                    <input type="text" name="last_name" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($fullUser['last_name']) ?>" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label text-muted small text-uppercase">Email Address</label>
                                    <input type="email" class="form-control bg-dark text-muted border-secondary" value="<?= htmlspecialchars($fullUser['email']) ?>" readonly>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label text-muted small text-uppercase">Phone</label>
                                    <input type="tel" name="phone" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($fullUser['phone'] ?? '') ?>">
                                </div>
                            </div>
                            <button type="submit" class="btn px-4 py-2 mt-4 text-uppercase fw-semibold" style="background-color: #D6A33C; color: #080808;">
                                Save Changes
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Tab 2: Addresses -->
                <div class="tab-pane fade" id="profile-address" role="tabpanel">
                    <div class="card bg-dark text-white border-secondary border-opacity-25 p-4 mb-4">
                        <h5 class="text-white mb-3 text-uppercase fs-6">Saved Shipping Addresses</h5>
                        <?php if (empty($addresses)): ?>
                            <p class="text-muted small">No saved addresses yet.</p>
                        <?php else: ?>
                            <div class="row g-3 mb-4">
                                <?php foreach ($addresses as $addr): ?>
                                    <div class="col-md-6">
                                        <div class="p-3 rounded border border-secondary" style="background: #111;">
                                            <div class="fw-bold text-warning mb-1"><?= htmlspecialchars($addr['label']) ?></div>
                                            <div class="text-white small"><?= htmlspecialchars($addr['full_name']) ?></div>
                                            <div class="text-muted small"><?= htmlspecialchars($addr['address_line1']) ?></div>
                                            <div class="text-muted small"><?= htmlspecialchars($addr['city'] . ', ' . $addr['state'] . ' ' . $addr['postal_code']) ?></div>
                                            <div class="text-muted small"><?= htmlspecialchars($addr['country']) ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <h6 class="text-white text-uppercase small pt-3 border-top border-secondary">Add New Address</h6>
                        <form method="POST" action="<?= BASE_URL ?>/profile.php" class="mt-3">
                            <input type="hidden" name="action" value="add_address">
                            <div class="row g-2">
                                <div class="col-sm-4">
                                    <input type="text" name="label" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Label (e.g. Home, Office)">
                                </div>
                                <div class="col-sm-4">
                                    <input type="text" name="full_name" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Full Name" required>
                                </div>
                                <div class="col-sm-4">
                                    <input type="text" name="phone" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Phone">
                                </div>
                                <div class="col-12">
                                    <input type="text" name="address_line1" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Address Line" required>
                                </div>
                                <div class="col-sm-4">
                                    <input type="text" name="city" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="City" required>
                                </div>
                                <div class="col-sm-4">
                                    <input type="text" name="state" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="State">
                                </div>
                                <div class="col-sm-4">
                                    <input type="text" name="postal_code" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Postal Code">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-outline-warning btn-sm text-uppercase mt-3">Add Address</button>
                        </form>
                    </div>
                </div>

                <!-- Tab 3: Security -->
                <div class="tab-pane fade" id="profile-security" role="tabpanel">
                    <div class="card bg-dark text-white border-secondary border-opacity-25 p-4">
                        <h5 class="text-white mb-3 text-uppercase fs-6">Change Password</h5>
                        <form method="POST" action="<?= BASE_URL ?>/profile.php">
                            <input type="hidden" name="action" value="change_password">
                            <div class="mb-3">
                                <label class="form-label text-muted small text-uppercase">Current Password</label>
                                <input type="password" name="current_password" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted small text-uppercase">New Password</label>
                                <input type="password" name="new_password" class="form-control bg-dark text-white border-secondary" minlength="8" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label text-muted small text-uppercase">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control bg-dark text-white border-secondary" minlength="8" required>
                            </div>
                            <button type="submit" class="btn px-4 py-2 text-uppercase fw-semibold" style="background-color: #D6A33C; color: #080808;">
                                Update Password
                            </button>
                        </form>
                    </div>
                </div>

            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
