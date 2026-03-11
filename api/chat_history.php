<?php
/**
 * Chat History API - Edubook AI
 * Handles retrieving chat history for users
 */

require_once __DIR__ . '/../confiq.php';

header('Content-Type: application/json; charset=utf-8');

requireLogin();

$userId = getCurrentUserId();
$action = $_GET['action'] ?? 'list';

switch ($action) {
    case 'list':
        handleListHistory($userId);
        break;
    case 'detail':
        handleDetailHistory($userId);
        break;
    case 'delete':
        handleDeleteHistory($userId);
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Action not found'], 400);
}

/**
 * List chat history
 */
function handleListHistory(int $userId): void
{
    $db = getDB();
    $limit = min((int) ($_GET['limit'] ?? 100), 500);
    $offset = max((int) ($_GET['offset'] ?? 0), 0);

    $stmt = $db->prepare("SELECT id, pertanyaan, LEFT(jawaban, 200) as jawaban_ringkas, model_used, token_used, tgl FROM chat_log WHERE user_id = ? ORDER BY tgl DESC LIMIT ? OFFSET ?");
    $stmt->execute([$userId, $limit, $offset]);
    $history = $stmt->fetchAll();

    // Get total count
    $countStmt = $db->prepare("SELECT COUNT(*) as total FROM chat_log WHERE user_id = ?");
    $countStmt->execute([$userId]);
    $total = $countStmt->fetch()['total'];

    jsonResponse([
        'success' => true,
        'history' => $history,
        'total' => (int) $total,
        'limit' => $limit,
        'offset' => $offset
    ]);
}

/**
 * Get detail of a single chat
 */
function handleDetailHistory(int $userId): void
{
    $chatId = (int) ($_GET['id'] ?? 0);
    if ($chatId <= 0) {
        jsonResponse(['success' => false, 'message' => 'ID chat tidak valid']);
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM chat_log WHERE id = ? AND user_id = ?");
    $stmt->execute([$chatId, $userId]);
    $chat = $stmt->fetch();

    if (!$chat) {
        jsonResponse(['success' => false, 'message' => 'Chat tidak ditemukan'], 404);
    }

    jsonResponse(['success' => true, 'chat' => $chat]);
}

/**
 * Delete a chat entry
 */
function handleDeleteHistory(int $userId): void
{
    $chatId = (int) ($_POST['id'] ?? 0);
    if ($chatId <= 0) {
        jsonResponse(['success' => false, 'message' => 'ID chat tidak valid']);
    }

    $db = getDB();
    $stmt = $db->prepare("DELETE FROM chat_log WHERE id = ? AND user_id = ?");
    $stmt->execute([$chatId, $userId]);

    if ($stmt->rowCount() > 0) {
        jsonResponse(['success' => true, 'message' => 'Chat berhasil dihapus']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Chat tidak ditemukan']);
    }
}
