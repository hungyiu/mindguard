<?php
// File: api/mood/save_mood.php
// Purpose: Save mood entry for a child
// Method: POST
// Auth: Required (Bearer token)

// Disable all error output
error_reporting(0);
ini_set('display_errors', 0);

// Set JSON header FIRST
header('Content-Type: application/json');

try {
    // Include config files
    require_once '../../config/db_config.php';
    require_once '../../includes/auth_helper.php';

    // Only allow POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        exit;
    }

    // Get Authorization header
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    $token = '';

    if (preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
        $token = $matches[1];
    }

    // Get JSON body
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid JSON']);
        exit;
    }

    // Fallback: token from body
    if (empty($token)) {
        $token = $data['token'] ?? '';
    }

    if (empty($token)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Token required']);
        exit;
    }

    // universal validateToken function
    $childId = validateToken($token, $pdo);
    if (!$childId) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Invalid token']);
        exit;
    }

    // Get mood data
    $moodLevel = $data['mood_level'] ?? null;
    $recordedDate = $data['recorded_date'] ?? null;
    $notes = $data['note'] ?? null;
    $context = $data['context'] ?? null;  // ✅ Added: morning/afternoon/evening/night

    // ✅ DEBUG: Log received data
    error_log("save_mood.php - Received: mood_level=$moodLevel, context=$context, date=$recordedDate");

    // Normalize recorded_date: if empty or invalid, use today
    if (empty($recordedDate)) {
        $recordedDate = date('Y-m-d');
    }

    if ($moodLevel === null || $moodLevel < 0 || $moodLevel > 4) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid mood level']);
        exit;
    }

    // Map mood level to enum
    $moodLevels = ['angry', 'sad', 'average', 'happy', 'very_happy'];
    $moodEnum = $moodLevels[$moodLevel];

    // Check if record exists for today
    $stmt = $pdo->prepare("SELECT id FROM mood_records WHERE child_id = ? AND recorded_date = ?");
    $stmt->execute([$childId, $recordedDate]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // Update existing record - ✅ NOW UPDATES recorded_at AND context
        error_log("save_mood.php - UPDATING record id=$existing[id] with context=$context");
        $stmt = $pdo->prepare("UPDATE mood_records SET mood_level = ?, mood_value = ?, notes = ?, context = ?, recorded_at = NOW(), synced_at = NOW() WHERE id = ?");
        $stmt->execute([$moodEnum, $moodLevel, $notes, $context, $existing['id']]);

        echo json_encode([
            'success' => true,
            'message' => 'Mood updated',
            'mood_id' => (int)$existing['id']
        ]);
    } else {
        // Insert new record
        error_log("save_mood.php - INSERTING new record with context=$context");
        $stmt = $pdo->prepare("INSERT INTO mood_records (child_id, mood_level, mood_value, recorded_date, notes, context) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$childId, $moodEnum, $moodLevel, $recordedDate, $notes, $context]);

        echo json_encode([
            'success' => true,
            'message' => 'Mood saved',
            'mood_id' => (int)$pdo->lastInsertId()
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error',
        'details' => $e->getMessage()
    ]);
    error_log($e->getMessage());
}
?>
