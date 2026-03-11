<?php
/**
 * Authentication API - Edubook AI
 * Handles: login, register, logout, update_profile, user_data
 */

require_once __DIR__ . '/../confiq.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        handleLogin();
        break;
    case 'register':
        handleRegister();
        break;
    case 'logout':
        handleLogout();
        break;
    case 'update_profile':
        handleUpdateProfile();
        break;
    case 'user_data':
        handleGetUserData();
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Action not found'], 400);
}

/**
 * Handle user login
 */
function handleLogin(): void
{
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        jsonResponse(['success' => false, 'message' => 'Email dan password harus diisi']);
    }

    if (!isValidEmail($email)) {
        jsonResponse(['success' => false, 'message' => 'Format email tidak valid']);
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        jsonResponse(['success' => false, 'message' => 'Email atau password salah']);
    }

    if ($user['status'] !== 'active') {
        jsonResponse(['success' => false, 'message' => 'Akun Anda telah di-' . $user['status']]);
    }

    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['nama'];

    // Log device
    logDevice($user['id']);

    // Determine redirect
    $redirect = ($user['role'] === 'admin') ? '../admin/index.php' : '../user/dashboard.php';

    jsonResponse([
        'success' => true,
        'message' => 'Login berhasil!',
        'redirect' => $redirect,
        'user' => [
            'id' => $user['id'],
            'nama' => $user['nama'],
            'email' => $user['email'],
            'role' => $user['role'],
            'paket' => $user['paket']
        ]
    ]);
}

/**
 * Handle user registration
 */
function handleRegister(): void
{
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $no_wa = trim($_POST['no_wa'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $referral_code = trim($_POST['referral_code'] ?? '');

    // Validation
    $errors = [];
    if (empty($nama)) $errors[] = 'Nama harus diisi';
    if (empty($email)) $errors[] = 'Email harus diisi';
    if (!isValidEmail($email)) $errors[] = 'Format email tidak valid';
    if (empty($password)) $errors[] = 'Password harus diisi';
    if (strlen($password) < 6) $errors[] = 'Password minimal 6 karakter';
    if ($password !== $confirm_password) $errors[] = 'Konfirmasi password tidak sama';
    if (empty($kelas)) $errors[] = 'Kelas harus dipilih';

    if (!empty($errors)) {
        jsonResponse(['success' => false, 'message' => implode(', ', $errors)]);
    }

    $db = getDB();

    // Check if email already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Email sudah terdaftar']);
    }

    // Validate referral code if provided
    $referrerId = null;
    if (!empty($referral_code)) {
        $stmt = $db->prepare("SELECT id FROM users WHERE referral_code = ? AND status = 'active'");
        $stmt->execute([$referral_code]);
        $referrer = $stmt->fetch();
        if (!$referrer) {
            jsonResponse(['success' => false, 'message' => 'Kode referral tidak valid']);
        }
        $referrerId = $referrer['id'];
    }

    // Generate unique referral code
    $newReferralCode = generateReferralCode();
    $stmt = $db->prepare("SELECT id FROM users WHERE referral_code = ?");
    $stmt->execute([$newReferralCode]);
    while ($stmt->fetch()) {
        $newReferralCode = generateReferralCode();
        $stmt->execute([$newReferralCode]);
    }

    // Get demo settings
    $demoKuota = (int) getSetting('demo_kuota', '50');
    $demoDurasi = (int) getSetting('demo_durasi_hari', '3');
    $demoExpired = date('Y-m-d H:i:s', strtotime("+{$demoDurasi} days"));

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert user
    $stmt = $db->prepare("INSERT INTO users (nama, email, password, no_wa, level_kelas, referral_code, referred_by, sisa_kuota, kuota_total, demo_active, demo_expired_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)");
    $stmt->execute([
        sanitize($nama),
        $email,
        $hashedPassword,
        $no_wa ?: null,
        $kelas,
        $newReferralCode,
        $referrerId,
        $demoKuota,
        $demoKuota,
        $demoExpired
    ]);

    $newUserId = $db->lastInsertId();

    // Process referral if applicable
    if ($referrerId) {
        $stmt = $db->prepare("INSERT INTO referral (user_id, referral_code, referred_user_id, komisi, status) VALUES (?, ?, ?, 0, 'pending')");
        $stmt->execute([$referrerId, $referral_code, $newUserId]);
    }

    // Auto login after registration
    $_SESSION['user_id'] = $newUserId;
    $_SESSION['user_role'] = 'siswa';
    $_SESSION['user_name'] = $nama;

    jsonResponse([
        'success' => true,
        'message' => 'Registrasi berhasil! Selamat datang di Edubook AI.',
        'redirect' => '../user/dashboard.php'
    ]);
}

/**
 * Handle user logout
 */
function handleLogout(): void
{
    session_destroy();
    jsonResponse(['success' => true, 'message' => 'Logout berhasil', 'redirect' => '../login.php']);
}

/**
 * Handle update profile
 */
function handleUpdateProfile(): void
{
    requireLogin();
    $userId = getCurrentUserId();

    $nama = trim($_POST['nama'] ?? '');
    $no_wa = trim($_POST['no_wa'] ?? '');
    $kelas = trim($_POST['level_kelas'] ?? '');

    if (empty($nama)) {
        jsonResponse(['success' => false, 'message' => 'Nama harus diisi']);
    }

    $db = getDB();
    $stmt = $db->prepare("UPDATE users SET nama = ?, no_wa = ?, level_kelas = ? WHERE id = ?");
    $stmt->execute([sanitize($nama), $no_wa ?: null, $kelas, $userId]);

    $_SESSION['user_name'] = $nama;

    jsonResponse(['success' => true, 'message' => 'Profil berhasil diperbarui']);
}

/**
 * Handle get user data
 */
function handleGetUserData(): void
{
    requireLogin();
    $user = getCurrentUser();

    if (!$user) {
        jsonResponse(['success' => false, 'message' => 'User tidak ditemukan'], 404);
    }

    // Remove sensitive data
    unset($user['password']);

    // Get referral stats
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) as total_referral, COALESCE(SUM(komisi), 0) as total_komisi FROM referral WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $referralStats = $stmt->fetch();

    $user['total_referral'] = (int) $referralStats['total_referral'];
    $user['total_komisi'] = (float) $referralStats['total_komisi'];

    jsonResponse(['success' => true, 'user' => $user]);
}

/**
 * Log device information
 * @param int $userId
 */
function logDevice(int $userId): void
{
    $db = getDB();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $browser = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

    // Parse OS from user agent
    $os = 'Unknown';
    if (preg_match('/Windows/i', $browser)) $os = 'Windows';
    elseif (preg_match('/Mac/i', $browser)) $os = 'macOS';
    elseif (preg_match('/Linux/i', $browser)) $os = 'Linux';
    elseif (preg_match('/Android/i', $browser)) $os = 'Android';
    elseif (preg_match('/iPhone|iPad/i', $browser)) $os = 'iOS';

    $stmt = $db->prepare("INSERT INTO device_log (user_id, ip_address, browser, os) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $ip, substr($browser, 0, 255), $os]);
}
