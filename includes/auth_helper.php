<?php
/**
 * Authentication Helper Functions
 */

function generateToken() {
    return bin2hex(random_bytes(32));
}

function getBearerToken() {
    $headers = getallheaders();
    
    if (isset($headers['Authorization'])) {
        $matches = array();
        if (preg_match('/Bearer\s+(.+)/', $headers['Authorization'], $matches)) {
            return $matches[1];
        }
    }
    
    return null;
}

function validateToken($token, $pdo) {
    if (empty($token)) {
        return false;
    }
    
    $stmt = $pdo->prepare("
        SELECT child_id 
        FROM session_tokens 
        WHERE token = ? 
        AND expires_at > CURRENT_TIMESTAMP
    ");
    $stmt->execute([$token]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        $updateStmt = $pdo->prepare("
            UPDATE session_tokens 
            SET last_used_at = CURRENT_TIMESTAMP 
            WHERE token = ?
        ");
        $updateStmt->execute([$token]);
        
        return (int)$result['child_id'];
    }
    
    return false;
}

function checkRateLimit($medicalId, $pdo) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as attempts 
        FROM login_attempts 
        WHERE medical_record_no = ? 
        AND attempted_at > CURRENT_TIMESTAMP - INTERVAL '15 minutes'
        AND success = false
    ");
    $stmt->execute([$medicalId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $attempts = (int)$result['attempts'];
    
    return [
        'allowed' => $attempts < 3,
        'attempts' => $attempts,
        'wait_minutes' => 15
    ];
}

function recordLoginAttempt($medicalId, $success, $pdo) {
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    // Force boolean conversion
    $success = (bool)$success;
    
    $stmt = $pdo->prepare("
        INSERT INTO login_attempts 
        (medical_record_no, attempted_at, success, ip_address) 
        VALUES (?, CURRENT_TIMESTAMP, ?, ?)
    ");
    
    // Pass as PostgreSQL boolean
    $stmt->execute([
        $medicalId, 
        $success ? 'true' : 'false',
        $ipAddress
    ]);
}

function jsonResponse($data, $httpCode = 200) {
    http_response_code($httpCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
?>
