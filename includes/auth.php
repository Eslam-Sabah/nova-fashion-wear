<?php
/**
 * NØVA Fashion Wear — Authentication Functions
 * File: includes/auth.php
 */

// ----------------------------------------------------------------
// Login
// ----------------------------------------------------------------

/**
 * Attempt to log a user in by email and password.
 *
 * Sets session data on success.
 *
 * @return bool  true on success, false on failure.
 */
function loginUser(string $email, string $password): bool
{
    $email = strtolower(trim($email));
    if (empty($email) || empty($password)) {
        return false;
    }

    // Brute-force protection: check lockout
    $lockKey     = 'login_attempts_' . md5($email);
    $attemptsKey = 'login_attempts_count_' . md5($email);
    $lockUntil   = $_SESSION[$lockKey] ?? 0;

    if ($lockUntil > time()) {
        return false; // Still locked out
    }

    try {
        $db   = Database::getInstance();
        $user = $db->fetchOne(
            'SELECT u.*, r.name AS role
               FROM users u
               JOIN roles r ON r.id = u.role_id
              WHERE u.email = :email
              LIMIT 1',
            [':email' => $email]
        );

        if (!$user || !password_verify($password, $user['password'])) {
            // Increment failed attempts
            $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
            if ($_SESSION[$attemptsKey] >= MAX_LOGIN_ATTEMPTS) {
                $_SESSION[$lockKey]      = time() + LOCKOUT_DURATION;
                $_SESSION[$attemptsKey]  = 0;
            }
            return false;
        }

        if (!$user['is_active']) {
            return false; // Account disabled
        }

        // Clear failed-attempt counters
        unset($_SESSION[$lockKey], $_SESSION[$attemptsKey]);

        // Regenerate session ID to prevent fixation attacks
        session_regenerate_id(true);

        // Store user data in session (omit password hash)
        $_SESSION['user_id']         = $user['id'];
        $_SESSION['user_role']       = $user['role'];
        $_SESSION['user_first_name'] = $user['first_name'];
        $_SESSION['user_last_name']  = $user['last_name'];
        $_SESSION['user']    = [
            'id'         => $user['id'],
            'first_name' => $user['first_name'],
            'last_name'  => $user['last_name'],
            'email'      => $user['email'],
            'role'       => $user['role'],
            'avatar'     => $user['avatar'],
        ];

        return true;

    } catch (\Throwable $e) {
        error_log('[NOVA AUTH] loginUser error: ' . $e->getMessage());
        return false;
    }
}

// ----------------------------------------------------------------
// Logout
// ----------------------------------------------------------------

/**
 * Log the current user out, destroying the session.
 */
function logoutUser(): void
{
    // Unset all session variables
    $_SESSION = [];

    // Destroy the session cookie
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

// ----------------------------------------------------------------
// Registration
// ----------------------------------------------------------------

/**
 * Register a new customer account.
 *
 * @param array $data  Expects keys: first_name, last_name, email, password, phone (optional)
 * @return bool|string  true on success, error message string on failure.
 */
function registerUser(array $data): bool|string
{
    $firstName = trim($data['first_name'] ?? '');
    $lastName  = trim($data['last_name']  ?? '');
    $email     = strtolower(trim($data['email']    ?? ''));
    $password  = $data['password'] ?? '';
    $phone     = trim($data['phone'] ?? '');

    // Validation
    if (empty($firstName) || empty($lastName)) {
        return 'First and last name are required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }

    try {
        $db = Database::getInstance();

        // Check for existing email
        $existing = $db->fetchOne('SELECT id FROM users WHERE email = :email LIMIT 1', [':email' => $email]);
        if ($existing) {
            return 'An account with that email address already exists.';
        }

        // Find customer role ID
        $customerRole = $db->fetchOne('SELECT id FROM roles WHERE name = :name LIMIT 1', [':name' => 'customer']);
        if (!$customerRole) {
            return 'Registration is temporarily unavailable. Please try again later.';
        }

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);

        $db->query(
            'INSERT INTO users (role_id, first_name, last_name, email, password, phone)
             VALUES (:role_id, :first_name, :last_name, :email, :password, :phone)',
            [
                ':role_id'    => $customerRole['id'],
                ':first_name' => $firstName,
                ':last_name'  => $lastName,
                ':email'      => $email,
                ':password'   => $hash,
                ':phone'      => $phone ?: null,
            ]
        );

        return true;

    } catch (\Throwable $e) {
        error_log('[NOVA AUTH] registerUser error: ' . $e->getMessage());
        return 'Registration failed. Please try again.';
    }
}

// ----------------------------------------------------------------
// Access Guards
// ----------------------------------------------------------------

/**
 * Redirect to login page if the user is not logged in.
 */
function requireLogin(string $redirectUrl = ''): void
{
    if (!isLoggedIn()) {
        $returnTo = $redirectUrl ?: ($_SERVER['REQUEST_URI'] ?? '');
        $query    = $returnTo ? '?return_to=' . urlencode($returnTo) : '';
        redirect(BASE_URL . '/auth/login.php' . $query);
    }
}

/**
 * Redirect to home page if the user is not an admin.
 */
function requireAdmin(): void
{
    requireLogin();
    if (!isAdmin()) {
        flashMessage('error', 'You do not have permission to access that page.');
        redirect(BASE_URL . '/index.php');
    }
}

/**
 * Redirect logged-in users away from guest-only pages (login, register).
 */
function requireGuest(): void
{
    if (isLoggedIn()) {
        redirect(BASE_URL . '/index.php');
    }
}

// ----------------------------------------------------------------
// Password Update
// ----------------------------------------------------------------

/**
 * Update a user's password.
 *
 * @param int    $userId       The user's ID.
 * @param string $newPassword  The plain-text new password (will be hashed).
 * @return bool  true on success, false on failure.
 */
function updatePassword(int $userId, string $newPassword): bool
{
    if ($userId <= 0 || strlen($newPassword) < 8) {
        return false;
    }

    try {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $db   = Database::getInstance();
        $db->query(
            'UPDATE users SET password = :password WHERE id = :id',
            [':password' => $hash, ':id' => $userId]
        );
        return true;
    } catch (\Throwable $e) {
        error_log('[NOVA AUTH] updatePassword error: ' . $e->getMessage());
        return false;
    }
}

// ----------------------------------------------------------------
// User Lookup
// ----------------------------------------------------------------

/**
 * Retrieve a user record (with role name) by their ID.
 *
 * @return array|null  Associative row or null if not found.
 */
function getUserById(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    try {
        $db   = Database::getInstance();
        $user = $db->fetchOne(
            'SELECT u.*, r.name AS role
               FROM users u
               JOIN roles r ON r.id = u.role_id
              WHERE u.id = :id
              LIMIT 1',
            [':id' => $id]
        );

        return $user ?: null;

    } catch (\Throwable $e) {
        error_log('[NOVA AUTH] getUserById error: ' . $e->getMessage());
        return null;
    }
}

/**
 * Retrieve a user record by email address.
 *
 * @return array|null
 */
function getUserByEmail(string $email): ?array
{
    try {
        $db   = Database::getInstance();
        $user = $db->fetchOne(
            'SELECT u.*, r.name AS role
               FROM users u
               JOIN roles r ON r.id = u.role_id
              WHERE u.email = :email
              LIMIT 1',
            [':email' => strtolower(trim($email))]
        );
        return $user ?: null;
    } catch (\Throwable $e) {
        error_log('[NOVA AUTH] getUserByEmail error: ' . $e->getMessage());
        return null;
    }
}

/**
 * Refresh the current user's session data from the database.
 * Call this after profile updates so the navbar shows fresh data.
 */
function refreshUserSession(): void
{
    if (!isLoggedIn()) {
        return;
    }

    $user = getUserById((int)$_SESSION['user_id']);
    if (!$user) {
        logoutUser();
        return;
    }

    $_SESSION['user'] = [
        'id'         => $user['id'],
        'first_name' => $user['first_name'],
        'last_name'  => $user['last_name'],
        'email'      => $user['email'],
        'role'       => $user['role'],
        'avatar'     => $user['avatar'],
    ];
}
