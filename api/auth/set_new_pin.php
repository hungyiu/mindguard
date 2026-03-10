<?php
/**
 * Set New PIN API
 * Allows child to set their own PIN on first login
 * Requires verification of temporary PIN
 */

require_once '../../config/db_config.php';
require_once '../../includes/auth_helper.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

// Get JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    jsonResponse(['error' => 'Invalid JSON'], 400);
}

// Validate required fields
$medicalId = $data['medical_id'] ?? '';
$tempPin = $data['temp_pin'] ?? '';
$newPin = $data['new_pin'] ?? '';

if (empty($medicalId) || empty($tempPin) || empty($newPin)) {
    jsonResponse(['error' => 'All fields are required'], 400);
}

// Validate new PIN format (6 digits)
if (!preg_match('/^\d{6}$/', $newPin)) {
    jsonResponse(['error' => 'New PIN must be 6 digits'], 400);
}

// Prevent using same PIN as temporary PIN
if ($tempPin === $newPin) {
    jsonResponse(['error' => 'New PIN must be different from temporary PIN'], 400);
}

try {
    // Get child record
    $stmt = $pdo->prepare("
        SELECT 
            id,
            child_name,
            temp_pin,
            must_change_pin
        FROM children 
        WHERE medical_record_no = ?
    ");
    $stmt->execute([$medicalId]);
    $child = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$child) {
        jsonResponse(['error' => 'Invalid Medical ID'], 404);
    }
    
    // Verify must_change_pin is TRUE
    if (!$child['must_change_pin']) {
        jsonResponse(['error' => 'PIN already set. Use normal login.'], 400);
    }
    
    // Verify temporary PIN
    if (!password_verify($tempPin, $child['temp_pin'])) {
        jsonResponse(['error' => 'Invalid temporary PIN'], 401);
    }
    
    // Hash new PIN
    $newPinHash = password_hash($newPin, PASSWORD_BCRYPT);
    
    // Update database
    $stmt = $pdo->prepare("
        UPDATE children 
        SET 
            pin_hash = ?,
            temp_pin = NULL,
            must_change_pin = FALSE,
            last_login_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$newPinHash, $child['id']]);
    
    // Generate token for automatic login
    $token = generateToken();
    $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));
    
    $stmt = $pdo->prepare("
        INSERT INTO session_tokens 
        (child_id, token, expires_at, last_used_at) 
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([$child['id'], $token, $expiresAt]);
    
    jsonResponse([
        'success' => true,
        'message' => 'PIN set successfully',
        'token' => $token,
        'child_id' => $child['id'],
        'child_name' => $child['child_name'],
        'expires_at' => $expiresAt
    ]);
    
} catch (PDOException $e) {
    error_log("Set PIN error: " . $e->getMessage());
    jsonResponse(['error' => 'Database error occurred'], 500);
}
?>
