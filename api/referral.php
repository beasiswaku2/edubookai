<?php
/**
 * Referral API - Edubook AI
 * Handles referral listing and statistics
 */

require_once __DIR__ . '/../confiq.php';

header('Content-Type: application/json; charset=utf-8');

requireLogin();

$userId = getCurrentUserId();
$action = $_GET['action'] ?? 'list';

switch ($action) {
    case 'list':
        handleListReferrals($userId);
        break;
    case 'stats':
        handleReferralStats($userId);
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Action not found'], 400);
}

/**
 * List referrals with optional date filter
 */
function handleListReferrals(int $userId): void
{
    $db = getDB();
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;

    $query = "SELECT r.*, u.nama, u.email, u.paket, u.created_at as tgl_gabung, u.status as user_status FROM referral r JOIN users u ON r.referred_user_id = u.id WHERE r.user_id = ?";
    $params = [$userId];

    if ($startDate) {
        $query .= " AND r.created_at >= ?";
        $params[] = $startDate . ' 00:00:00';
    }
    if ($endDate) {
        $query .= " AND r.created_at <= ?";
        $params[] = $endDate . ' 23:59:59';
    }

    $query .= " ORDER BY r.created_at DESC";

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $referrals = $stmt->fetchAll();

    jsonResponse(['success' => true, 'referrals' => $referrals]);
}

/**
 * Get referral statistics
 */
function handleReferralStats(int $userId): void
{
    $db = getDB();

    // Total referrals
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM referral WHERE user_id = ?");
    $stmt->execute([$userId]);
    $totalReferral = (int) $stmt->fetch()['total'];

    // Total commission earned
    $stmt = $db->prepare("SELECT COALESCE(SUM(komisi), 0) as total FROM referral WHERE user_id = ?");
    $stmt->execute([$userId]);
    $totalKomisi = (float) $stmt->fetch()['total'];

    // Current commission balance
    $stmt = $db->prepare("SELECT saldo_komisi, referral_code FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    // Referrals this month
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM referral WHERE user_id = ? AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())");
    $stmt->execute([$userId]);
    $thisMonth = (int) $stmt->fetch()['total'];

    jsonResponse([
        'success' => true,
        'stats' => [
            'total_referral' => $totalReferral,
            'total_komisi' => $totalKomisi,
            'saldo_komisi' => (float) $user['saldo_komisi'],
            'referral_code' => $user['referral_code'],
            'referral_bulan_ini' => $thisMonth,
            'komisi_persen' => (int) getSetting('komisi_persen', '10')
        ]
    ]);
}
