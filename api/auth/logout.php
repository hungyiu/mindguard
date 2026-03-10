<?php
/**
 * Logout API
 * Invalidates the current session token
 */

require_once '../../config/db_config.php';
require_once '../../includes/auth_helper.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

// Get token from Authorization header
$token = getBearerToken();

if (!$token) {
    jsonResponse(['error' => 'No token provided'], 401);
}

try {
    // Delete token from database
    $stmt = $pdo->prepare("
        DELETE FROM session_tokens 
        WHERE token = ?
    ");
    $stmt->execute([$token]);
    
    // Check if any rows were affected
    if ($stmt->rowCount() > 0) {
        jsonResponse([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
    } else {
        jsonResponse([
            'success' => false,
            'message' => 'Token not found or already expired'
        ], 404);
    }
    
} catch (PDOException $e) {
    error_log("Logout error: " . $e->getMessage());
    jsonResponse(['error' => 'Database error occurred'], 500);
}
?>
