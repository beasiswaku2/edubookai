<?php
/**
 * Upload Profile Photo API - Edubook AI
 */

require_once __DIR__ . '/../confiq.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

requireLogin();

$userId = getCurrentUserId();

if (empty($_FILES['foto_profil']) || $_FILES['foto_profil']['error'] !== UPLOAD_ERR_OK) {
    jsonResponse(['success' => false, 'message' => 'File foto harus diupload']);
}

$file = $_FILES['foto_profil'];
$mimeType = mime_content_type($file['tmp_name']);

if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
    jsonResponse(['success' => false, 'message' => 'Format file harus JPG, PNG, atau GIF']);
}

if ($file['size'] > MAX_IMAGE_SIZE) {
    jsonResponse(['success' => false, 'message' => 'Ukuran file maksimal 5MB']);
}

// Save file
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'profile_' . $userId . '_' . time() . '.' . $ext;
$uploadDir = __DIR__ . '/../assets/uploads/profiles/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$targetPath = $uploadDir . $filename;
if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    jsonResponse(['success' => false, 'message' => 'Gagal mengupload file']);
}

// Delete old photo
$db = getDB();
$stmt = $db->prepare("SELECT foto_profil FROM users WHERE id = ?");
$stmt->execute([$userId]);
$oldPhoto = $stmt->fetch()['foto_profil'];
if ($oldPhoto) {
    $oldPath = __DIR__ . '/../' . $oldPhoto;
    if (file_exists($oldPath)) {
        unlink($oldPath);
    }
}

// Update database
$relativePath = 'assets/uploads/profiles/' . $filename;
$stmt = $db->prepare("UPDATE users SET foto_profil = ? WHERE id = ?");
$stmt->execute([$relativePath, $userId]);

jsonResponse([
    'success' => true,
    'message' => 'Foto profil berhasil diperbarui',
    'foto_profil' => $relativePath
]);
