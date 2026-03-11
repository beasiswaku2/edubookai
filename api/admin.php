<?php
/**
 * Admin API - Edubook AI
 * Handles admin operations: users, transactions, promo, stats, broadcast
 */

require_once __DIR__ . '/../confiq.php';

header('Content-Type: application/json; charset=utf-8');

requireAdmin();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    // Dashboard
    case 'dashboard_stats':
        handleDashboardStats();
        break;

    // Users
    case 'list_users':
        handleListUsers();
        break;
    case 'toggle_user_status':
        handleToggleUserStatus();
        break;
    case 'export_users':
        handleExportUsers();
        break;

    // Transactions
    case 'list_transactions':
        handleListTransactions();
        break;
    case 'approve_transaction':
        handleApproveTransaction();
        break;
    case 'reject_transaction':
        handleRejectTransaction();
        break;

    // Promo
    case 'list_promos':
        handleListPromos();
        break;
    case 'create_promo':
        handleCreatePromo();
        break;
    case 'update_promo':
        handleUpdatePromo();
        break;
    case 'toggle_promo':
        handleTogglePromo();
        break;

    // AI Stats
    case 'ai_stats':
        handleAIStats();
        break;

    // Chat Logs
    case 'all_chat_logs':
        handleAllChatLogs();
        break;

    // Settings
    case 'get_settings':
        handleGetSettings();
        break;
    case 'update_settings':
        handleUpdateSettings();
        break;

    // WhatsApp
    case 'wa_send':
        handleWASend();
        break;
    case 'wa_broadcast':
        handleWABroadcast();
        break;

    default:
        jsonResponse(['success' => false, 'message' => 'Action not found'], 400);
}

/* =========================================
   DASHBOARD
   ========================================= */

function handleDashboardStats(): void
{
    $db = getDB();

    // Total users
    $totalUsers = $db->query("SELECT COUNT(*) as c FROM users WHERE role = 'siswa'")->fetch()['c'];

    // Active users (logged in last 30 days)
    $activeUsers = $db->query("SELECT COUNT(DISTINCT user_id) as c FROM device_log WHERE tgl_login >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetch()['c'];

    // Total revenue
    $totalRevenue = $db->query("SELECT COALESCE(SUM(harga), 0) as c FROM transactions WHERE status = 'paid'")->fetch()['c'];

    // Pending transactions
    $pendingTx = $db->query("SELECT COUNT(*) as c FROM transactions WHERE status = 'pending'")->fetch()['c'];

    // Total chats today
    $todayChats = $db->query("SELECT COUNT(*) as c FROM chat_log WHERE DATE(tgl) = CURDATE()")->fetch()['c'];

    // Total chats all time
    $totalChats = $db->query("SELECT COUNT(*) as c FROM chat_log")->fetch()['c'];

    // Package distribution
    $packages = $db->query("SELECT paket, COUNT(*) as c FROM users WHERE role = 'siswa' GROUP BY paket")->fetchAll();

    // Revenue this month
    $monthRevenue = $db->query("SELECT COALESCE(SUM(harga), 0) as c FROM transactions WHERE status = 'paid' AND MONTH(tgl_transaksi) = MONTH(NOW()) AND YEAR(tgl_transaksi) = YEAR(NOW())")->fetch()['c'];

    // New users this month
    $newUsers = $db->query("SELECT COUNT(*) as c FROM users WHERE role = 'siswa' AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())")->fetch()['c'];

    jsonResponse([
        'success' => true,
        'stats' => [
            'total_users' => (int) $totalUsers,
            'active_users' => (int) $activeUsers,
            'total_revenue' => (float) $totalRevenue,
            'pending_transactions' => (int) $pendingTx,
            'today_chats' => (int) $todayChats,
            'total_chats' => (int) $totalChats,
            'packages' => $packages,
            'month_revenue' => (float) $monthRevenue,
            'new_users' => (int) $newUsers
        ]
    ]);
}

/* =========================================
   USERS
   ========================================= */

function handleListUsers(): void
{
    $db = getDB();
    $status = $_GET['status'] ?? '';
    $paket = $_GET['paket'] ?? '';
    $search = $_GET['search'] ?? '';

    $query = "SELECT id, nama, email, no_wa, level_kelas, role, paket, sisa_kuota, kuota_total, saldo_komisi, referral_code, status, created_at FROM users WHERE role = 'siswa'";
    $params = [];

    if ($status) {
        $query .= " AND status = ?";
        $params[] = $status;
    }
    if ($paket) {
        $query .= " AND paket = ?";
        $params[] = $paket;
    }
    if ($search) {
        $query .= " AND (nama LIKE ? OR email LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }

    $query .= " ORDER BY created_at DESC";

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    jsonResponse(['success' => true, 'users' => $users]);
}

function handleToggleUserStatus(): void
{
    $userId = (int) ($_POST['user_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';

    if (!in_array($newStatus, ['active', 'suspended', 'banned'])) {
        jsonResponse(['success' => false, 'message' => 'Status tidak valid']);
    }

    $db = getDB();
    $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'siswa'");
    $stmt->execute([$newStatus, $userId]);

    jsonResponse(['success' => true, 'message' => 'Status user berhasil diubah']);
}

function handleExportUsers(): void
{
    $db = getDB();
    $users = $db->query("SELECT nama, email, no_wa, level_kelas, paket, sisa_kuota, saldo_komisi, referral_code, status, created_at FROM users WHERE role = 'siswa' ORDER BY created_at DESC")->fetchAll();

    // Return as CSV-friendly JSON
    jsonResponse(['success' => true, 'users' => $users, 'format' => 'csv']);
}

/* =========================================
   TRANSACTIONS
   ========================================= */

function handleListTransactions(): void
{
    $db = getDB();
    $status = $_GET['status'] ?? '';

    $query = "SELECT t.*, u.nama, u.email FROM transactions t JOIN users u ON t.user_id = u.id";
    $params = [];

    if ($status) {
        $query .= " WHERE t.status = ?";
        $params[] = $status;
    }

    $query .= " ORDER BY t.tgl_transaksi DESC";

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll();

    jsonResponse(['success' => true, 'transactions' => $transactions]);
}

function handleApproveTransaction(): void
{
    $txId = (int) ($_POST['transaction_id'] ?? 0);

    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM transactions WHERE id = ? AND status = 'pending'");
    $stmt->execute([$txId]);
    $tx = $stmt->fetch();

    if (!$tx) {
        jsonResponse(['success' => false, 'message' => 'Transaksi tidak ditemukan atau sudah diproses']);
    }

    $kuota = (int) getSetting('kuota_' . $tx['paket'], '0');
    $komisiPersen = (int) getSetting('komisi_persen', '10');

    $db->beginTransaction();
    try {
        // Update transaction status
        $stmt = $db->prepare("UPDATE transactions SET status = 'paid' WHERE id = ?");
        $stmt->execute([$txId]);

        // Update user package and quota
        $stmt = $db->prepare("UPDATE users SET paket = ?, sisa_kuota = ?, kuota_total = ?, tanggal_reset = DATE_ADD(NOW(), INTERVAL 30 DAY), demo_active = 0 WHERE id = ?");
        $stmt->execute([$tx['paket'], $kuota, $kuota, $tx['user_id']]);

        // Process referral commission
        $stmt = $db->prepare("SELECT r.*, u.referral_code as ref_code FROM referral r JOIN users u ON r.user_id = u.id WHERE r.referred_user_id = ? AND r.status = 'pending'");
        $stmt->execute([$tx['user_id']]);
        $referral = $stmt->fetch();

        if ($referral) {
            $komisi = $tx['harga'] * ($komisiPersen / 100);

            // Update referral record
            $stmt = $db->prepare("UPDATE referral SET komisi = ?, status = 'paid' WHERE id = ?");
            $stmt->execute([$komisi, $referral['id']]);

            // Add commission to referrer
            $stmt = $db->prepare("UPDATE users SET saldo_komisi = saldo_komisi + ? WHERE id = ?");
            $stmt->execute([$komisi, $referral['user_id']]);
        }

        // Check and apply promo bonus quota
        $today = date('Y-m-d');
        $stmt = $db->prepare("SELECT bonus_kuota FROM promo WHERE is_active = 1 AND tanggal_mulai <= ? AND tanggal_akhir >= ? AND (paket = 'all' OR paket = ?) AND tipe_diskon = 'bonus_kuota' AND bonus_kuota > 0 LIMIT 1");
        $stmt->execute([$today, $today, $tx['paket']]);
        $promoBonus = $stmt->fetch();

        if ($promoBonus && $promoBonus['bonus_kuota'] > 0) {
            $stmt = $db->prepare("UPDATE users SET sisa_kuota = sisa_kuota + ?, kuota_total = kuota_total + ? WHERE id = ?");
            $stmt->execute([$promoBonus['bonus_kuota'], $promoBonus['bonus_kuota'], $tx['user_id']]);
        }

        $db->commit();
        jsonResponse(['success' => true, 'message' => 'Transaksi berhasil diapprove']);
    } catch (\Exception $e) {
        $db->rollBack();
        jsonResponse(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()]);
    }
}

function handleRejectTransaction(): void
{
    $txId = (int) ($_POST['transaction_id'] ?? 0);
    $alasan = trim($_POST['alasan'] ?? '');

    $db = getDB();
    $stmt = $db->prepare("UPDATE transactions SET status = 'failed', alasan_tolak = ? WHERE id = ? AND status = 'pending'");
    $stmt->execute([$alasan ?: 'Ditolak oleh admin', $txId]);

    if ($stmt->rowCount() > 0) {
        jsonResponse(['success' => true, 'message' => 'Transaksi berhasil ditolak']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Transaksi tidak ditemukan atau sudah diproses']);
    }
}

/* =========================================
   PROMO
   ========================================= */

function handleListPromos(): void
{
    $db = getDB();
    $promos = $db->query("SELECT * FROM promo ORDER BY created_at DESC")->fetchAll();
    jsonResponse(['success' => true, 'promos' => $promos]);
}

function handleCreatePromo(): void
{
    $nama = trim($_POST['nama_promo'] ?? '');
    $tipe = $_POST['tipe_diskon'] ?? '';
    $nilai = (float) ($_POST['nilai_diskon'] ?? 0);
    $bonus = (int) ($_POST['bonus_kuota'] ?? 0);
    $paket = $_POST['paket'] ?? 'all';
    $mulai = $_POST['tanggal_mulai'] ?? '';
    $akhir = $_POST['tanggal_akhir'] ?? '';

    if (empty($nama) || empty($tipe) || empty($mulai) || empty($akhir)) {
        jsonResponse(['success' => false, 'message' => 'Semua field harus diisi']);
    }

    if (!in_array($tipe, ['persen', 'nominal', 'bonus_kuota'])) {
        jsonResponse(['success' => false, 'message' => 'Tipe diskon tidak valid']);
    }

    $db = getDB();
    $stmt = $db->prepare("INSERT INTO promo (nama_promo, tipe_diskon, nilai_diskon, bonus_kuota, paket, tanggal_mulai, tanggal_akhir) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$nama, $tipe, $nilai, $bonus, $paket, $mulai, $akhir]);

    jsonResponse(['success' => true, 'message' => 'Promo berhasil dibuat']);
}

function handleUpdatePromo(): void
{
    $id = (int) ($_POST['id'] ?? 0);
    $nama = trim($_POST['nama_promo'] ?? '');
    $tipe = $_POST['tipe_diskon'] ?? '';
    $nilai = (float) ($_POST['nilai_diskon'] ?? 0);
    $bonus = (int) ($_POST['bonus_kuota'] ?? 0);
    $paket = $_POST['paket'] ?? 'all';
    $mulai = $_POST['tanggal_mulai'] ?? '';
    $akhir = $_POST['tanggal_akhir'] ?? '';

    $db = getDB();
    $stmt = $db->prepare("UPDATE promo SET nama_promo = ?, tipe_diskon = ?, nilai_diskon = ?, bonus_kuota = ?, paket = ?, tanggal_mulai = ?, tanggal_akhir = ? WHERE id = ?");
    $stmt->execute([$nama, $tipe, $nilai, $bonus, $paket, $mulai, $akhir, $id]);

    jsonResponse(['success' => true, 'message' => 'Promo berhasil diperbarui']);
}

function handleTogglePromo(): void
{
    $id = (int) ($_POST['id'] ?? 0);

    $db = getDB();
    $stmt = $db->prepare("UPDATE promo SET is_active = NOT is_active WHERE id = ?");
    $stmt->execute([$id]);

    jsonResponse(['success' => true, 'message' => 'Status promo berhasil diubah']);
}

/* =========================================
   AI STATS
   ========================================= */

function handleAIStats(): void
{
    $db = getDB();

    // Last 30 days stats
    $daily = $db->query("SELECT tanggal, total_queries, total_tokens, estimated_cost FROM ai_cost_log WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) ORDER BY tanggal ASC")->fetchAll();

    // Totals
    $totals = $db->query("SELECT SUM(total_queries) as queries, SUM(total_tokens) as tokens, SUM(estimated_cost) as cost FROM ai_cost_log")->fetch();

    // Today
    $today = $db->query("SELECT total_queries, total_tokens, estimated_cost FROM ai_cost_log WHERE tanggal = CURDATE()")->fetch();

    jsonResponse([
        'success' => true,
        'daily' => $daily,
        'totals' => [
            'total_queries' => (int) ($totals['queries'] ?? 0),
            'total_tokens' => (int) ($totals['tokens'] ?? 0),
            'estimated_cost' => (float) ($totals['cost'] ?? 0)
        ],
        'today' => $today ?: ['total_queries' => 0, 'total_tokens' => 0, 'estimated_cost' => 0]
    ]);
}

/* =========================================
   CHAT LOGS (ALL USERS)
   ========================================= */

function handleAllChatLogs(): void
{
    $db = getDB();
    $limit = min((int) ($_GET['limit'] ?? 100), 500);
    $userId = (int) ($_GET['user_id'] ?? 0);

    $query = "SELECT c.*, u.nama, u.email FROM chat_log c JOIN users u ON c.user_id = u.id";
    $params = [];

    if ($userId > 0) {
        $query .= " WHERE c.user_id = ?";
        $params[] = $userId;
    }

    $query .= " ORDER BY c.tgl DESC LIMIT ?";
    $params[] = $limit;

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();

    jsonResponse(['success' => true, 'logs' => $logs]);
}

/* =========================================
   SETTINGS
   ========================================= */

function handleGetSettings(): void
{
    $db = getDB();
    $settings = $db->query("SELECT * FROM settings ORDER BY setting_key")->fetchAll();
    jsonResponse(['success' => true, 'settings' => $settings]);
}

function handleUpdateSettings(): void
{
    $key = trim($_POST['setting_key'] ?? '');
    $value = trim($_POST['setting_value'] ?? '');

    if (empty($key)) {
        jsonResponse(['success' => false, 'message' => 'Key tidak boleh kosong']);
    }

    updateSetting($key, $value);
    jsonResponse(['success' => true, 'message' => 'Setting berhasil diperbarui']);
}

/* =========================================
   WHATSAPP MESSAGING
   ========================================= */

function handleWASend(): void
{
    $phone = trim($_POST['phone'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($phone) || empty($message)) {
        jsonResponse(['success' => false, 'message' => 'Nomor telepon dan pesan harus diisi']);
    }

    // Format phone number
    $phone = formatPhoneNumber($phone);
    $waUrl = generateWAUrl($phone, $message);

    jsonResponse([
        'success' => true,
        'message' => 'Link WhatsApp berhasil dibuat',
        'wa_url' => $waUrl
    ]);
}

function handleWABroadcast(): void
{
    $message = trim($_POST['message'] ?? '');
    $filterPaket = $_POST['filter_paket'] ?? '';
    $filterStatus = $_POST['filter_status'] ?? 'active';

    if (empty($message)) {
        jsonResponse(['success' => false, 'message' => 'Pesan tidak boleh kosong']);
    }

    $db = getDB();
    $query = "SELECT id, nama, no_wa FROM users WHERE role = 'siswa' AND no_wa IS NOT NULL AND no_wa != ''";
    $params = [];

    if ($filterStatus) {
        $query .= " AND status = ?";
        $params[] = $filterStatus;
    }
    if ($filterPaket) {
        $query .= " AND paket = ?";
        $params[] = $filterPaket;
    }

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    $links = [];
    foreach ($users as $user) {
        $personalMessage = str_replace('{nama}', $user['nama'], $message);
        $phone = formatPhoneNumber($user['no_wa']);
        $links[] = [
            'nama' => $user['nama'],
            'phone' => $user['no_wa'],
            'wa_url' => generateWAUrl($phone, $personalMessage)
        ];
    }

    jsonResponse([
        'success' => true,
        'message' => 'Broadcast links berhasil dibuat',
        'total' => count($links),
        'links' => $links
    ]);
}

/**
 * Format phone number for WhatsApp
 */
function formatPhoneNumber(string $phone): string
{
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (str_starts_with($phone, '0')) {
        $phone = '62' . substr($phone, 1);
    }
    if (!str_starts_with($phone, '62')) {
        $phone = '62' . $phone;
    }
    return $phone;
}

/**
 * Generate WhatsApp URL
 */
function generateWAUrl(string $phone, string $message): string
{
    return 'https://wa.me/' . $phone . '?text=' . rawurlencode($message);
}
