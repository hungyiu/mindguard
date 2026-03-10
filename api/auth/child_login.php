<?php
/**
 * Child Login API
 * Request: {"medical_id": "HB-2025-0002", "pin": "654321"}
 * Response: {"success": true, "token": "...", "child_id": 1, ...}
 */

// Use centralized paths
require_once dirname(__DIR__, 2) . '/config/paths.php';
require_once INCLUDES_DIR . '/auth_helper.php';
require_once INCLUDES_DIR . '/response_helper.php';
require_once CONFIG_DIR . '/db_config.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('METHOD_NOT_ALLOWED', 'Only POST requests are allowed', 405);
}

// Get and validate input
$data = getJsonInput();
$medicalId = trim($data['medical_id'] ?? '');
$pin = trim($data['pin'] ?? '');

if (empty($medicalId) || empty($pin)) {
    sendError('MISSING_FIELDS', 'medical_id and pin are required', 400);
}

if (!preg_match('/^\d{6}$/', $pin)) {
    sendError('INVALID_PIN', 'PIN must be 6 digits', 400);
}

try {
    // Rate limiting check
    $rateLimit = checkRateLimit($medicalId, $pdo);
    if (!$rateLimit['allowed']) {
        sendError(
            'TOO_MANY_ATTEMPTS',
            'Please wait ' . $rateLimit['wait_minutes'] . ' minutes',
            429
        );
    }

    // Get child record
    $stmt = $pdo->prepare("
        SELECT id, child_name, medical_record_no, temp_pin, pin_hash, must_change_pin
        FROM children
        WHERE medical_record_no = ?
    ");
    $stmt->execute([$medicalId]);
    $child = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$child) {
        recordLoginAttempt($medicalId, false, $pdo);
        sendError('INVALID_CREDENTIALS', 'Invalid Medical ID or PIN', 401);
    }

    // Check if first login (must change PIN)
    if ($child['must_change_pin']) {
        if (!password_verify($pin, $child['temp_pin'])) {
            recordLoginAttempt($medicalId, false, $pdo);
            sendError('INVALID_PIN', 'Invalid temporary PIN', 401);
        }

        recordLoginAttempt($medicalId, true, $pdo);
        
        // Return must_change_pin = true (no token yet)
        sendSuccess([
            'must_change_pin' => true,
            'child_id' => (int)$child['id'],
            'child_name' => $child['child_name'],
            'medical_id' => $child['medical_record_no']
        ], 'Please set your new PIN');
    }

    // Normal login
    if (!password_verify($pin, $child['pin_hash'])) {
        recordLoginAttempt($medicalId, false, $pdo);
        sendError('INVALID_PIN', 'Invalid PIN', 401);
    }

    // Generate token
    $token = generateToken();
    $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));

    $stmt = $pdo->prepare("
        INSERT INTO session_tokens (child_id, token, expires_at, last_used_at)
        VALUES (?, ?, ?, CURRENT_TIMESTAMP)
    ");
    $stmt->execute([$child['id'], $token, $expiresAt]);

    $stmt = $pdo->prepare("UPDATE children SET last_login_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$child['id']]);

    recordLoginAttempt($medicalId, true, $pdo);

    // Return success with token
    sendSuccess([
        'must_change_pin' => false,
        'token' => $token,
        'child_id' => (int)$child['id'],
        'child_name' => $child['child_name'],
        'medical_id' => $child['medical_record_no'],
        'expires_at' => $expiresAt
    ], 'Login successful');

} catch (PDOException $e) {
    error_log("Login error: " . $e->getMessage());
    sendError('DATABASE_ERROR', 'Database error occurred', 500);
}
?>
