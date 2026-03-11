<?php
/**
 * Transaction API - Edubook AI
 * Handles package purchases, payment proof uploads, and commission-based purchases
 */

require_once __DIR__ . '/../confiq.php';

header('Content-Type: application/json; charset=utf-8');

requireLogin();

$userId = getCurrentUserId();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        handleCreateTransaction($userId);
        break;
    case 'upload_proof':
        handleUploadProof($userId);
        break;
    case 'buy_with_komisi':
        handleBuyWithKomisi($userId);
        break;
    case 'history':
        handleTransactionHistory($userId);
        break;
    case 'detail':
        handleTransactionDetail($userId);
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Action not found'], 400);
}

/**
 * Create a new transaction
 */
function handleCreateTransaction(int $userId): void
{
    $paket = trim($_POST['paket'] ?? '');

    if (!in_array($paket, ['basic', 'premium', 'ultimate'])) {
        jsonResponse(['success' => false, 'message' => 'Paket tidak valid']);
    }

    // Get price from settings
    $harga = (float) getSetting('harga_' . $paket, '0');
    if ($harga <= 0) {
        jsonResponse(['success' => false, 'message' => 'Harga paket tidak ditemukan']);
    }

    // Check for active promo
    $db = getDB();
    $today = date('Y-m-d');
    $stmt = $db->prepare("SELECT * FROM promo WHERE is_active = 1 AND tanggal_mulai <= ? AND tanggal_akhir >= ? AND (paket = 'all' OR paket = ?) ORDER BY nilai_diskon DESC LIMIT 1");
    $stmt->execute([$today, $today, $paket]);
    $promo = $stmt->fetch();

    $hargaFinal = $harga;
    $promoInfo = null;

    if ($promo) {
        if ($promo['tipe_diskon'] === 'persen') {
            $diskon = $harga * ($promo['nilai_diskon'] / 100);
            $hargaFinal = $harga - $diskon;
        } elseif ($promo['tipe_diskon'] === 'nominal') {
            $hargaFinal = max(0, $harga - $promo['nilai_diskon']);
        }
        $promoInfo = [
            'nama' => $promo['nama_promo'],
            'tipe' => $promo['tipe_diskon'],
            'nilai' => $promo['nilai_diskon'],
            'bonus_kuota' => $promo['bonus_kuota']
        ];
    }

    // Check for existing pending transaction
    $stmt = $db->prepare("SELECT id FROM transactions WHERE user_id = ? AND status = 'pending' AND batas_waktu > NOW()");
    $stmt->execute([$userId]);
    if ($stmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Anda masih memiliki transaksi yang belum diselesaikan']);
    }

    // Create transaction
    $batasWaktu = date('Y-m-d H:i:s', strtotime('+' . PAYMENT_TIMEOUT_HOURS . ' hours'));

    $stmt = $db->prepare("INSERT INTO transactions (user_id, paket, harga, metode_pembayaran, status, batas_waktu) VALUES (?, ?, ?, 'transfer', 'pending', ?)");
    $stmt->execute([$userId, $paket, $hargaFinal, $batasWaktu]);
    $transactionId = $db->lastInsertId();

    jsonResponse([
        'success' => true,
        'message' => 'Transaksi berhasil dibuat',
        'transaction' => [
            'id' => (int) $transactionId,
            'paket' => $paket,
            'harga' => $hargaFinal,
            'harga_asli' => $harga,
            'batas_waktu' => $batasWaktu,
            'bank_name' => BANK_NAME,
            'bank_account' => BANK_ACCOUNT,
            'bank_holder' => BANK_HOLDER,
            'promo' => $promoInfo
        ]
    ]);
}

/**
 * Upload payment proof
 */
function handleUploadProof(int $userId): void
{
    $transactionId = (int) ($_POST['transaction_id'] ?? 0);

    if ($transactionId <= 0) {
        jsonResponse(['success' => false, 'message' => 'ID transaksi tidak valid']);
    }

    // Verify transaction belongs to user
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ? AND status = 'pending'");
    $stmt->execute([$transactionId, $userId]);
    $transaction = $stmt->fetch();

    if (!$transaction) {
        jsonResponse(['success' => false, 'message' => 'Transaksi tidak ditemukan atau sudah diproses']);
    }

    // Check file upload
    if (empty($_FILES['bukti_bayar']) || $_FILES['bukti_bayar']['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['success' => false, 'message' => 'File bukti bayar harus diupload']);
    }

    $file = $_FILES['bukti_bayar'];
    $mimeType = mime_content_type($file['tmp_name']);

    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        jsonResponse(['success' => false, 'message' => 'Format file harus JPG, PNG, atau GIF']);
    }

    if ($file['size'] > MAX_IMAGE_SIZE) {
        jsonResponse(['success' => false, 'message' => 'Ukuran file maksimal 5MB']);
    }

    // Save file
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'payment_' . $transactionId . '_' . time() . '.' . $ext;
    $uploadDir = __DIR__ . '/../assets/uploads/payments/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $targetPath = $uploadDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        jsonResponse(['success' => false, 'message' => 'Gagal mengupload file']);
    }

    // Update transaction
    $relativePath = 'assets/uploads/payments/' . $filename;
    $stmt = $db->prepare("UPDATE transactions SET bukti_bayar = ? WHERE id = ?");
    $stmt->execute([$relativePath, $transactionId]);

    jsonResponse([
        'success' => true,
        'message' => 'Bukti pembayaran berhasil diupload. Menunggu konfirmasi admin.',
        'bukti_bayar' => $relativePath
    ]);
}

/**
 * Buy package with commission balance
 */
function handleBuyWithKomisi(int $userId): void
{
    $paket = trim($_POST['paket'] ?? '');

    if (!in_array($paket, ['basic', 'premium', 'ultimate'])) {
        jsonResponse(['success' => false, 'message' => 'Paket tidak valid']);
    }

    $harga = (float) getSetting('harga_' . $paket, '0');
    if ($harga <= 0) {
        jsonResponse(['success' => false, 'message' => 'Harga paket tidak ditemukan']);
    }

    $db = getDB();

    // Check user's commission balance
    $stmt = $db->prepare("SELECT saldo_komisi FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if ((float) $user['saldo_komisi'] < $harga) {
        jsonResponse(['success' => false, 'message' => 'Saldo komisi tidak mencukupi. Saldo: ' . formatRupiah($user['saldo_komisi']) . ', Harga: ' . formatRupiah($harga)]);
    }

    // Get quota for the package
    $kuota = (int) getSetting('kuota_' . $paket, '0');

    // Begin transaction
    $db->beginTransaction();
    try {
        // Deduct commission balance
        $stmt = $db->prepare("UPDATE users SET saldo_komisi = saldo_komisi - ?, paket = ?, sisa_kuota = ?, kuota_total = ?, tanggal_reset = DATE_ADD(NOW(), INTERVAL 30 DAY), demo_active = 0 WHERE id = ?");
        $stmt->execute([$harga, $paket, $kuota, $kuota, $userId]);

        // Create transaction record
        $stmt = $db->prepare("INSERT INTO transactions (user_id, paket, harga, metode_pembayaran, status) VALUES (?, ?, ?, 'komisi', 'paid')");
        $stmt->execute([$userId, $paket, $harga]);

        $db->commit();

        jsonResponse([
            'success' => true,
            'message' => 'Paket berhasil dibeli dengan saldo komisi!',
            'paket' => $paket,
            'kuota' => $kuota
        ]);
    } catch (\Exception $e) {
        $db->rollBack();
        jsonResponse(['success' => false, 'message' => 'Terjadi kesalahan. Silakan coba lagi.']);
    }
}

/**
 * Get transaction history
 */
function handleTransactionHistory(int $userId): void
{
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY tgl_transaksi DESC");
    $stmt->execute([$userId]);
    $transactions = $stmt->fetchAll();

    jsonResponse(['success' => true, 'transactions' => $transactions]);
}

/**
 * Get transaction detail
 */
function handleTransactionDetail(int $userId): void
{
    $transactionId = (int) ($_GET['id'] ?? 0);

    $db = getDB();
    $stmt = $db->prepare("SELECT t.*, u.nama, u.email FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.id = ? AND t.user_id = ?");
    $stmt->execute([$transactionId, $userId]);
    $transaction = $stmt->fetch();

    if (!$transaction) {
        jsonResponse(['success' => false, 'message' => 'Transaksi tidak ditemukan'], 404);
    }

    jsonResponse(['success' => true, 'transaction' => $transaction]);
}
