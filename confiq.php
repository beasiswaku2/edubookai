<?php
/**
 * Global Configuration - Edubook AI
 * File konfigurasi utama aplikasi
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Base URL - adjust for your environment
define('BASE_URL', '/');
define('APP_NAME', 'Edubook AI');
define('APP_VERSION', '1.0.0');

// Include database and API config
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/api.php';

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current logged in user ID
 * @return int|null
 */
function getCurrentUserId(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current logged in user data
 * @return array|null
 */
function getCurrentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND status = 'active'");
    $stmt->execute([getCurrentUserId()]);
    return $stmt->fetch() ?: null;
}

/**
 * Require login - redirect to login page if not logged in
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

/**
 * Require admin role
 */
function requireAdmin(): void
{
    requireLogin();
    $user = getCurrentUser();
    if (!$user || $user['role'] !== 'admin') {
        header('Location: ' . BASE_URL . 'user/dashboard.php');
        exit;
    }
}

/**
 * Generate a unique referral code
 * @return string
 */
function generateReferralCode(): string
{
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = 'EDU';
    for ($i = 0; $i < 7; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $code;
}

/**
 * Format currency to Rupiah
 * @param float $amount
 * @return string
 */
function formatRupiah(float $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Sanitize input
 * @param string $input
 * @return string
 */
function sanitize(string $input): string
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Send JSON response
 * @param array $data
 * @param int $statusCode
 */
function jsonResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Validate email format
 * @param string $email
 * @return bool
 */
function isValidEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Get user's initial from name
 * @param string $name
 * @return string
 */
function getInitial(string $name): string
{
    $words = explode(' ', trim($name));
    $initial = '';
    foreach ($words as $word) {
        if (!empty($word)) {
            $initial .= mb_strtoupper(mb_substr($word, 0, 1));
            if (mb_strlen($initial) >= 2) break;
        }
    }
    return $initial ?: 'U';
}
