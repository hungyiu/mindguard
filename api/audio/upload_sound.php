<?php
/**
 * Audio Upload API
 * Multipart: audio_file, volume_db, detected_at, duration_ms
 * Header: Authorization: Bearer {token}
 */

require_once dirname(__DIR__, 2) . '/config/paths.php';
require_once INCLUDES_DIR . '/auth_helper.php';
require_once INCLUDES_DIR . '/response_helper.php';
require_once CONFIG_DIR . '/db_config.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('METHOD_NOT_ALLOWED', 'Only POST allowed', 405);
}

// Get and validate token
$token = getBearerToken();
if (!$token) {
    sendError('NO_TOKEN', 'Authorization token required', 401);
}

$childId = validateToken($token, $pdo);
if (!$childId) {
    sendError('INVALID_TOKEN', 'Invalid or expired token', 401);
}

// Validate POST data
$volumeDb = $_POST['volume_db'] ?? null;
$detectedAt = $_POST['detected_at'] ?? null;
$durationMs = $_POST['duration_ms'] ?? 3000;

if (empty($volumeDb) || empty($detectedAt)) {
    sendError('MISSING_FIELDS', 'volume_db and detected_at required', 400);
}

// Validate file upload
if (!isset($_FILES['audio_file']) || $_FILES['audio_file']['error'] !== UPLOAD_ERR_OK) {
    $errorMsg = isset($_FILES['audio_file']) 
        ? 'Upload error code: ' . $_FILES['audio_file']['error']
        : 'No audio file uploaded';
    sendError('FILE_UPLOAD_ERROR', $errorMsg, 400);
}

$file = $_FILES['audio_file'];

// Validate file type
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if ($ext !== 'wav') {
    sendError('INVALID_FILE_TYPE', 'Only .wav files allowed', 400);
}

// Validate file size (5MB)
if ($file['size'] > 5 * 1024 * 1024) {
    sendError('FILE_TOO_LARGE', 'Max file size is 5MB', 400);
}

try {
    // Create upload directory: uploads/audio/YYYY/MM/
    $year = date('Y');
    $month = date('m');
    $uploadDir = AUDIO_DIR . "/$year/$month";

    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            sendError('DIR_CREATE_FAILED', 'Failed to create upload directory', 500);
        }
    }

    // Keep original filename from Android
    $originalName = basename($file['name']);
    $filepath = "$uploadDir/$originalName";

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        sendError('FILE_MOVE_FAILED', 'Failed to save file', 500);
    }

    // Store relative path in DB
    $dbPath = "audio/$year/$month/$originalName";

    // Insert into database
    $stmt = $pdo->prepare("
        INSERT INTO sound_events (child_id, detected_at, volume_db, audio_file, duration_ms)
        VALUES (?, ?, ?, ?, ?)
        RETURNING id
    ");
    $stmt->execute([$childId, $detectedAt, $volumeDb, $dbPath, $durationMs]);
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $eventId = $result['id'];

    // Success response
    sendSuccess([
        'event_id' => (int)$eventId,
        'filename' => $originalName,
        'file_size' => $file['size']
    ], 'Audio uploaded successfully');

} catch (PDOException $e) {
    error_log("Upload error: " . $e->getMessage());
    
    // Clean up file if DB insert failed
    if (isset($filepath) && file_exists($filepath)) {
        unlink($filepath);
    }
    
    sendError('DATABASE_ERROR', 'Failed to save event', 500);
}
?>
