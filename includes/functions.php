<?php
/**
 * NØVA Fashion Wear — Global Helper Functions
 * File: includes/functions.php
 */

// ----------------------------------------------------------------
// Input Sanitization
// ----------------------------------------------------------------

/**
 * Sanitize a string input: trim whitespace and escape HTML special chars.
 */
function sanitize(mixed $input): string
{
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim((string)$input), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Strip all HTML tags and sanitize.
 */
function sanitizePlain(string $input): string
{
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// ----------------------------------------------------------------
// Redirect
// ----------------------------------------------------------------

/**
 * Perform an HTTP redirect and terminate.
 *
 * @param string $url  Absolute or root-relative URL.
 * @param int    $code HTTP status code (301 or 302).
 */
function redirect(string $url, int $code = 302): never
{
    // Resolve relative URLs against BASE_URL
    if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://') && !str_starts_with($url, '/')) {
        $url = BASE_URL . '/' . ltrim($url, '/');
    }
    header('Location: ' . $url, true, $code);
    exit();
}

// ----------------------------------------------------------------
// Slug Generator
// ----------------------------------------------------------------

/**
 * Convert a string to a URL-friendly slug.
 * Example: "Men's Slim-Fit Oxford Shirt!" → "mens-slim-fit-oxford-shirt"
 */
function generateSlug(string $string): string
{
    // Transliterate accented / special characters to ASCII
    $slug = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $string);
    if ($slug === false) {
        // Fallback: strtolower + iconv
        $slug = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', strtolower($string));
    }
    // Replace non-alphanumeric characters with hyphens
    $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($slug ?? $string));
    // Trim leading / trailing hyphens
    return trim($slug, '-');
}

// ----------------------------------------------------------------
// Order Number Generator
// ----------------------------------------------------------------

/**
 * Generate a unique order number in the format ORD-YYYYMMDD-XXXXX.
 */
function generateOrderNumber(): string
{
    $date   = date('Ymd');
    $random = strtoupper(substr(bin2hex(random_bytes(4)), 0, 5));
    return "ORD-{$date}-{$random}";
}

// ----------------------------------------------------------------
// Price Formatter
// ----------------------------------------------------------------

/**
 * Format a numeric price as a dollar string: $X.XX
 */
function formatPrice(float|int|string $amount, string $currency = '$'): string
{
    return $currency . number_format((float)$amount, 2);
}

// ----------------------------------------------------------------
// Date Formatter
// ----------------------------------------------------------------

/**
 * Format a MySQL date/datetime string into a human-readable date.
 * Example: "2024-11-20 14:35:00" → "November 20, 2024"
 */
function formatDate(string $date, string $format = 'F j, Y'): string
{
    $ts = strtotime($date);
    if ($ts === false) {
        return $date;
    }
    return date($format, $ts);
}

/**
 * Format a datetime with time included.
 * Example: "November 20, 2024 at 2:35 PM"
 */
function formatDateTime(string $date): string
{
    return formatDate($date, 'F j, Y \a\t g:i A');
}

// ----------------------------------------------------------------
// Session / Auth Helpers
// ----------------------------------------------------------------

/**
 * Check whether a user is logged in.
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user']);
}

/**
 * Check whether the logged-in user has the admin role.
 */
function isAdmin(): bool
{
    return isLoggedIn() && (($_SESSION['user']['role'] ?? '') === 'admin');
}

/**
 * Return the current logged-in user's session data, or null.
 */
function getCurrentUser(): ?array
{
    return isLoggedIn() ? $_SESSION['user'] : null;
}

// ----------------------------------------------------------------
// Flash Messages
// ----------------------------------------------------------------

/**
 * Store a flash message in the session (shown once on next page load).
 *
 * @param string $type  'success' | 'error' | 'warning' | 'info'
 * @param string $msg   The message text (HTML-escaped before display).
 */
function flashMessage(string $type, string $msg): void
{
    $_SESSION['_flash'][] = [
        'type'    => $type,
        'message' => $msg,
    ];
}

/**
 * Retrieve and clear all flash messages.
 *
 * @return array<array{type: string, message: string}>
 */
function getFlashMessages(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

/**
 * Render Bootstrap alert HTML for all flash messages.
 */
function renderFlashMessages(): string
{
    $messages = getFlashMessages();
    if (empty($messages)) {
        return '';
    }

    $map  = ['error' => 'danger', 'success' => 'success', 'warning' => 'warning', 'info' => 'info'];
    $html = '';

    foreach ($messages as $msg) {
        $bsType = $map[$msg['type']] ?? 'info';
        $icon   = match($msg['type']) {
            'success' => 'fa-check-circle',
            'error'   => 'fa-exclamation-circle',
            'warning' => 'fa-exclamation-triangle',
            default   => 'fa-info-circle',
        };
        $safeMsg = htmlspecialchars($msg['message'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $html   .= <<<HTML
<div class="alert alert-{$bsType} alert-dismissible fade show d-flex align-items-center" role="alert">
    <i class="fas {$icon} me-2"></i>
    <span>{$safeMsg}</span>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
HTML;
    }

    return $html;
}

// ----------------------------------------------------------------
// Image Upload Handler
// ----------------------------------------------------------------

/**
 * Resolve product image URL with fallback to curated high-res fashion images.
 */
function getProductImageUrl(?string $imagePath, string $slug = ''): string
{
    $curated = [
        'obsidian' => 'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=800&auto=format&fit=crop&q=80',
        'pique'    => 'https://images.unsplash.com/photo-1586363104862-3a5e2ab60d99?w=800&auto=format&fit=crop&q=80',
        'chino'    => 'https://images.unsplash.com/photo-1473966968600-fa801b869a1a?w=800&auto=format&fit=crop&q=80',
        'blouse'   => 'https://images.unsplash.com/photo-1598554747436-c9293d6a588f?w=800&auto=format&fit=crop&q=80',
        'trousers' => 'https://images.unsplash.com/photo-1509631179647-0177331693ae?w=800&auto=format&fit=crop&q=80',
        'blazer'   => 'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?w=800&auto=format&fit=crop&q=80',
        'sherpa'   => 'https://images.unsplash.com/photo-1544441893-675973e31985?w=800&auto=format&fit=crop&q=80',
        'belt'     => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=800&auto=format&fit=crop&q=80',
    ];

    if (!empty($imagePath)) {
        if (str_starts_with($imagePath, 'http://') || str_starts_with($imagePath, 'https://')) {
            return $imagePath;
        }

        $cleanName = basename($imagePath);
        $localPath = UPLOAD_PATH . '/products/' . $cleanName;
        if (file_exists($localPath)) {
            return UPLOADS_URL . '/products/' . $cleanName;
        }
    }

    foreach ($curated as $key => $url) {
        if (str_contains(strtolower($slug), $key) || (!empty($imagePath) && str_contains(strtolower($imagePath), $key))) {
            return $url;
        }
    }

    return 'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80';
}

/**
 * Handle a file upload from $_FILES, validate, and move to destination.
 *
 * @param array  $file  The element from $_FILES (e.g. $_FILES['image'])
 * @param string $dir   Subdirectory under UPLOAD_PATH (e.g. 'products')
 * @return string|false  Relative path on success (e.g. 'uploads/products/abc.jpg'), false on failure.
 */
function uploadImage(array $file, string $dir = 'products'): string|false
{
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    // Size check
    if ($file['size'] > MAX_FILE_SIZE) {
        flashMessage('error', 'File is too large. Maximum allowed size is ' . (MAX_FILE_SIZE / 1024 / 1024) . ' MB.');
        return false;
    }

    // MIME type check (use finfo for security — do not trust $_FILES['type'])
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES, true)) {
        flashMessage('error', 'Invalid file type. Allowed: JPG, PNG, WebP, GIF.');
        return false;
    }

    // Extension check
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
        flashMessage('error', 'Invalid file extension.');
        return false;
    }

    // Build destination
    $destDir = UPLOAD_PATH . '/' . trim($dir, '/');
    if (!is_dir($destDir) && !mkdir($destDir, 0755, true)) {
        flashMessage('error', 'Upload directory could not be created.');
        return false;
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = $destDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        flashMessage('error', 'File upload failed. Please try again.');
        return false;
    }

    return 'uploads/' . trim($dir, '/') . '/' . $filename;
}

// ----------------------------------------------------------------
// Pagination
// ----------------------------------------------------------------

/**
 * Calculate pagination metadata.
 *
 * @param int $total    Total number of records.
 * @param int $page     Current page (1-based).
 * @param int $perPage  Records per page.
 * @return array{total: int, per_page: int, current_page: int, last_page: int, from: int, to: int, offset: int, has_prev: bool, has_next: bool}
 */
function paginate(int $total, int $page = 1, int $perPage = DEFAULT_PER_PAGE): array
{
    $perPage   = max(1, min($perPage, MAX_PER_PAGE));
    $page      = max(1, $page);
    $lastPage  = max(1, (int)ceil($total / $perPage));
    $page      = min($page, $lastPage);
    $offset    = ($page - 1) * $perPage;
    $from      = $total === 0 ? 0 : $offset + 1;
    $to        = min($offset + $perPage, $total);

    return [
        'total'        => $total,
        'per_page'     => $perPage,
        'current_page' => $page,
        'last_page'    => $lastPage,
        'from'         => $from,
        'to'           => $to,
        'offset'       => $offset,
        'has_prev'     => $page > 1,
        'has_next'     => $page < $lastPage,
    ];
}

/**
 * Render Bootstrap 5 pagination HTML.
 *
 * @param array  $paginator  Result of paginate()
 * @param string $baseUrl    URL to append ?page= to
 * @param array  $params     Additional query parameters to preserve
 */
function renderPagination(array $paginator, string $baseUrl, array $params = []): string
{
    if ($paginator['last_page'] <= 1) {
        return '';
    }

    $current  = $paginator['current_page'];
    $last     = $paginator['last_page'];
    $html     = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';

    $buildUrl = function(int $page) use ($baseUrl, $params): string {
        $params['page'] = $page;
        return $baseUrl . '?' . http_build_query($params);
    };

    // Previous
    if ($paginator['has_prev']) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $buildUrl($current - 1) . '">&laquo;</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">&laquo;</span></li>';
    }

    // Page numbers (window of 5)
    $start = max(1, $current - 2);
    $end   = min($last, $current + 2);

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $buildUrl(1) . '">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $current ? ' active' : '';
        $html  .= '<li class="page-item' . $active . '"><a class="page-link" href="' . $buildUrl($i) . '">' . $i . '</a></li>';
    }

    if ($end < $last) {
        if ($end < $last - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . $buildUrl($last) . '">' . $last . '</a></li>';
    }

    // Next
    if ($paginator['has_next']) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $buildUrl($current + 1) . '">&raquo;</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">&raquo;</span></li>';
    }

    $html .= '</ul></nav>';
    return $html;
}

// ----------------------------------------------------------------
// Cart Count
// ----------------------------------------------------------------

/**
 * Get the total number of items (sum of quantities) in the current cart.
 * Uses DB if the user is logged in, otherwise falls back to session.
 */
function getCartCount(): int
{
    if (isLoggedIn()) {
        try {
            $db  = Database::getInstance();
            $row = $db->fetchOne(
                'SELECT COALESCE(SUM(ci.quantity), 0) AS total
                   FROM carts c
                   JOIN cart_items ci ON ci.cart_id = c.id
                  WHERE c.user_id = :uid',
                [':uid' => $_SESSION['user_id']]
            );
            return (int)($row['total'] ?? 0);
        } catch (\Throwable $e) {
            // Fall through to session count
        }
    }

    // Guest cart stored in session
    $sessionCart = $_SESSION['cart'] ?? [];
    return array_sum(array_column($sessionCart, 'quantity'));
}

// ----------------------------------------------------------------
// CSRF Protection
// ----------------------------------------------------------------

/**
 * Generate (or retrieve) a CSRF token stored in the session.
 */
function csrfToken(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(TOKEN_LENGTH / 2));
    }
    return $_SESSION['_csrf_token'];
}

/**
 * Validate a submitted CSRF token.
 */
function verifyCsrf(string $token): bool
{
    return hash_equals(csrfToken(), $token);
}

/**
 * Render a hidden CSRF input field.
 */
function csrfField(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES) . '">';
}

// ----------------------------------------------------------------
// JSON Response Helper
// ----------------------------------------------------------------

/**
 * Output a JSON response and terminate (for API endpoints).
 */
function jsonResponse(array $data, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

// ----------------------------------------------------------------
// String Utilities
// ----------------------------------------------------------------

/**
 * Truncate a string to a maximum number of characters, appending ellipsis.
 */
function truncate(string $str, int $maxLength = 150, string $ellipsis = '…'): string
{
    if (mb_strlen($str) <= $maxLength) {
        return $str;
    }
    return mb_substr($str, 0, $maxLength - mb_strlen($ellipsis)) . $ellipsis;
}

/**
 * Generate a random alphanumeric token.
 */
function generateToken(int $length = 64): string
{
    return bin2hex(random_bytes((int)ceil($length / 2)));
}
