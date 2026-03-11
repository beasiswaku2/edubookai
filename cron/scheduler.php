<?php
/**
 * Edubook AI - Cron Scheduler
 * Run this script periodically (e.g., every hour) via cron job:
 * 0 * * * * php /path/to/edubookai/cron/scheduler.php
 *
 * Tasks:
 * 1. Expire demo accounts that have passed demo_expired_at
 * 2. Reset monthly quotas for paid users on tanggal_reset
 * 3. Cancel expired pending transactions (past batas_waktu)
 */

require_once __DIR__ . '/../confiq.php';

$db = getDB();
$now = date('Y-m-d H:i:s');
$today = date('Y-m-d');
$log = [];

// =========================================
// 1. Expire Demo Accounts
// =========================================
try {
    $stmt = $db->prepare("
        UPDATE users 
        SET demo_active = 0, sisa_kuota = 0 
        WHERE demo_active = 1 
          AND paket = 'free' 
          AND demo_expired_at IS NOT NULL 
          AND demo_expired_at <= ?
    ");
    $stmt->execute([$now]);
    $count = $stmt->rowCount();
    $log[] = "[Demo Expiry] Expired {$count} demo accounts.";
} catch (Exception $e) {
    $log[] = "[Demo Expiry] ERROR: " . $e->getMessage();
}

// =========================================
// 2. Reset Monthly Quotas
// =========================================
try {
    // Get quota amounts from settings
    $quotas = [
        'basic' => (int) getSetting('kuota_basic', 1000),
        'premium' => (int) getSetting('kuota_premium', 2000),
        'ultimate' => (int) getSetting('kuota_ultimate', 3000),
    ];

    foreach ($quotas as $paket => $kuota) {
        $stmt = $db->prepare("
            UPDATE users 
            SET sisa_kuota = ?, kuota_total = ?, tanggal_reset = DATE_ADD(tanggal_reset, INTERVAL 1 MONTH) 
            WHERE paket = ? 
              AND tanggal_reset IS NOT NULL 
              AND tanggal_reset <= ? 
              AND status = 'active'
        ");
        $stmt->execute([$kuota, $kuota, $paket, $today]);
        $count = $stmt->rowCount();
        if ($count > 0) {
            $log[] = "[Quota Reset] Reset {$count} {$paket} users to {$kuota} quota.";
        }
    }
} catch (Exception $e) {
    $log[] = "[Quota Reset] ERROR: " . $e->getMessage();
}

// =========================================
// 3. Cancel Expired Pending Transactions
// =========================================
try {
    $stmt = $db->prepare("
        UPDATE transactions 
        SET status = 'failed', alasan_tolak = 'Batas waktu pembayaran telah berakhir' 
        WHERE status = 'pending' 
          AND batas_waktu IS NOT NULL 
          AND batas_waktu <= ?
    ");
    $stmt->execute([$now]);
    $count = $stmt->rowCount();
    $log[] = "[Transaction Cleanup] Cancelled {$count} expired transactions.";
} catch (Exception $e) {
    $log[] = "[Transaction Cleanup] ERROR: " . $e->getMessage();
}

// =========================================
// Output Log
// =========================================
$logEntry = "[" . $now . "] Scheduler Run:\n" . implode("\n", $log) . "\n\n";

// Write to log file
$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}
file_put_contents($logDir . '/scheduler.log', $logEntry, FILE_APPEND);

// Output to console (for cron monitoring)
echo $logEntry;
