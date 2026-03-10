<?php
/**
 * Unified API Response Helper
 * Ensures all API responses have consistent format
 */

/**
 * Send success response
 */
function sendSuccess($data = [], $message = 'Success', $httpCode = 200) {
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    
    $response = [
        'success' => true,
        'message' => $message
    ];
    
    // Merge additional data
    $response = array_merge($response, $data);
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Send error response
 */
function sendError($error, $message = '', $httpCode = 400) {
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    
    echo json_encode([
        'success' => false,
        'error' => $error,
        'message' => $message ?: $error
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Get JSON input from request body
 */
function getJsonInput() {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        sendError('INVALID_JSON', 'Request body is not valid JSON', 400);
    }
    
    return $data ?: [];
}
?>
