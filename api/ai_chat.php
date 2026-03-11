<?php
/**
 * AI Chat API - Edubook AI
 * Handles AI chat with Groq API integration
 */

require_once __DIR__ . '/../confiq.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

requireLogin();

$user = getCurrentUser();
if (!$user) {
    jsonResponse(['success' => false, 'message' => 'User tidak ditemukan'], 404);
}

// Check user status
if ($user['status'] !== 'active') {
    jsonResponse(['success' => false, 'message' => 'Akun Anda tidak aktif']);
}

// Check quota
if ($user['sisa_kuota'] <= 0) {
    jsonResponse([
        'success' => false,
        'message' => 'Kuota pertanyaan Anda sudah habis. Silakan beli paket untuk melanjutkan.',
        'remaining_quota' => 0
    ]);
}

// Check demo expiry
if ($user['paket'] === 'free' && $user['demo_active'] && $user['demo_expired_at']) {
    if (strtotime($user['demo_expired_at']) < time()) {
        $db = getDB();
        $db->prepare("UPDATE users SET demo_active = 0, sisa_kuota = 0 WHERE id = ?")->execute([$user['id']]);
        jsonResponse([
            'success' => false,
            'message' => 'Masa demo Anda telah berakhir. Silakan beli paket untuk melanjutkan.',
            'remaining_quota' => 0
        ]);
    }
}

$question = trim($_POST['question'] ?? '');
$kelas = trim($_POST['kelas'] ?? $user['level_kelas'] ?? '1');
$mapel = trim($_POST['mapel'] ?? 'Umum');

if (empty($question) && empty($_FILES['attachment'])) {
    jsonResponse(['success' => false, 'message' => 'Pertanyaan tidak boleh kosong']);
}

// Process attachment if any
$imageBase64 = null;
$attachmentText = '';
$useVisionModel = false;

if (!empty($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['attachment'];
    $mimeType = mime_content_type($file['tmp_name']);
    $fileSize = $file['size'];

    if (in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        // Image file - use vision model
        if ($fileSize > MAX_IMAGE_SIZE) {
            jsonResponse(['success' => false, 'message' => 'Ukuran gambar maksimal 5MB']);
        }
        $imageData = file_get_contents($file['tmp_name']);
        $imageBase64 = base64_encode($imageData);
        $useVisionModel = true;
    } elseif (in_array($mimeType, ALLOWED_FILE_TYPES)) {
        // Document file - extract text
        if ($fileSize > MAX_FILE_SIZE) {
            jsonResponse(['success' => false, 'message' => 'Ukuran file maksimal 10MB']);
        }
        $attachmentText = extractTextFromFile($file['tmp_name'], $mimeType);
        if (!empty($attachmentText)) {
            $question .= "\n\n[Isi File]:\n" . $attachmentText;
        }
    } else {
        jsonResponse(['success' => false, 'message' => 'Format file tidak didukung']);
    }
}

// Build messages for Groq API
$systemPrompt = getSystemPrompt($user['nama'], $kelas, $mapel);
$messages = [
    ['role' => 'system', 'content' => $systemPrompt]
];

if ($useVisionModel && $imageBase64) {
    // Vision model with image
    $userContent = [
        [
            'type' => 'text',
            'text' => "Ini adalah soal/foto dari siswa SD Kelas {$kelas}.\n\nSoal: {$question}\n\nTolong:\n1. Perhatikan gambar dengan seksama\n2. Jelaskan apa yang diminta dalam soal\n3. Berikan jawaban dengan langkah-langkah yang detail\n4. Sesuaikan dengan level SD Kelas {$kelas}"
        ],
        [
            'type' => 'image_url',
            'image_url' => [
                'url' => 'data:image/jpeg;base64,' . $imageBase64
            ]
        ]
    ];
    $messages[] = ['role' => 'user', 'content' => $userContent];
} else {
    // Text only
    $messages[] = ['role' => 'user', 'content' => $question];
}

// Call Groq API
$model = $useVisionModel ? GROQ_MODEL_VISION : GROQ_MODEL;
$response = callGroqAPI($messages, $model);

if (!$response['success']) {
    jsonResponse(['success' => false, 'message' => 'Maaf, terjadi kesalahan saat memproses pertanyaan. Silakan coba lagi.']);
}

$answer = $response['answer'];
$tokensUsed = $response['tokens_used'] ?? 0;

// Reduce quota
$db = getDB();
$stmt = $db->prepare("UPDATE users SET sisa_kuota = sisa_kuota - 1 WHERE id = ? AND sisa_kuota > 0");
$stmt->execute([$user['id']]);

// Save to chat log
$stmt = $db->prepare("INSERT INTO chat_log (user_id, pertanyaan, jawaban, model_used, token_used) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$user['id'], $question, $answer, $model, $tokensUsed]);

// Update AI cost log
updateAICostLog($tokensUsed);

// Get updated quota
$stmt = $db->prepare("SELECT sisa_kuota FROM users WHERE id = ?");
$stmt->execute([$user['id']]);
$updatedUser = $stmt->fetch();

jsonResponse([
    'success' => true,
    'answer' => $answer,
    'remaining_quota' => (int) $updatedUser['sisa_kuota'],
    'kelas' => $kelas
]);

/**
 * Call Groq API
 * @param array $messages
 * @param string $model
 * @return array
 */
function callGroqAPI(array $messages, string $model): array
{
    $payload = [
        'model' => $model,
        'messages' => $messages,
        'max_tokens' => GROQ_MAX_TOKENS,
        'temperature' => GROQ_TEMPERATURE,
    ];

    $ch = curl_init(GROQ_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . GROQ_API_KEY
        ],
        CURLOPT_TIMEOUT => 60,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error || $httpCode !== 200) {
        error_log("Groq API Error: HTTP {$httpCode}, Error: {$error}, Response: {$response}");
        return ['success' => false, 'answer' => '', 'tokens_used' => 0];
    }

    $data = json_decode($response, true);
    if (!$data || !isset($data['choices'][0]['message']['content'])) {
        error_log("Groq API Invalid Response: " . $response);
        return ['success' => false, 'answer' => '', 'tokens_used' => 0];
    }

    return [
        'success' => true,
        'answer' => $data['choices'][0]['message']['content'],
        'tokens_used' => $data['usage']['total_tokens'] ?? 0
    ];
}

/**
 * Extract text from uploaded file
 * @param string $filePath
 * @param string $mimeType
 * @return string
 */
function extractTextFromFile(string $filePath, string $mimeType): string
{
    switch ($mimeType) {
        case 'text/plain':
            return file_get_contents($filePath);

        case 'application/pdf':
            // Basic PDF text extraction
            $content = file_get_contents($filePath);
            // Simple regex to extract text between stream markers
            $text = '';
            if (preg_match_all('/stream\s*(.*?)\s*endstream/s', $content, $matches)) {
                foreach ($matches[1] as $match) {
                    $decoded = @gzuncompress($match);
                    if ($decoded) {
                        // Extract text operators
                        if (preg_match_all('/\((.*?)\)/s', $decoded, $textMatches)) {
                            $text .= implode(' ', $textMatches[1]);
                        }
                    }
                }
            }
            return $text ?: 'Tidak dapat membaca isi PDF. Silakan ketik pertanyaan secara manual.';

        default:
            return 'Format file ini belum didukung untuk ekstraksi teks otomatis. Silakan ketik pertanyaan secara manual.';
    }
}

/**
 * Update AI cost log for the day
 * @param int $tokensUsed
 */
function updateAICostLog(int $tokensUsed): void
{
    $db = getDB();
    $today = date('Y-m-d');
    // Estimated cost per token (approximate for Groq)
    $costPerToken = 0.0000005;
    $estimatedCost = $tokensUsed * $costPerToken;

    $stmt = $db->prepare("INSERT INTO ai_cost_log (tanggal, total_queries, total_tokens, estimated_cost) VALUES (?, 1, ?, ?) ON DUPLICATE KEY UPDATE total_queries = total_queries + 1, total_tokens = total_tokens + ?, estimated_cost = estimated_cost + ?");
    $stmt->execute([$today, $tokensUsed, $estimatedCost, $tokensUsed, $estimatedCost]);
}
