<?php
// get_mood_history.php - Retrieve mood history for authenticated child
require_once '../../config/db_config.php';
require_once '../../includes/auth_helper.php';

header('Content-Type: application/json');

// Get Authorization header
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
    echo json_encode(['success' => false, 'message' => 'No Bearer token provided']);
    exit;
}

$token = substr($authHeader, 7); // Remove 'Bearer ' prefix

// Verify token and get child_id using the same function as save_mood.php
$child_id = validateToken($token, $pdo);
if (!$child_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired token']);
    exit;
}

// Get days parameter
$days = isset($_GET['days']) ? intval($_GET['days']) : 7;

// Get mood entries
try {
    // PostgreSQL syntax for date interval
    $stmt = $pdo->prepare("
        SELECT id, mood_value, recorded_date, notes 
        FROM mood_records 
        WHERE child_id = ? 
        AND recorded_date >= CURRENT_DATE - INTERVAL '1 day' * ?
        ORDER BY recorded_date DESC
    ");
    
    $stmt->execute([$child_id, $days]);
    
    $moods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert to expected format (Android expects mood_level and note)
    $result = [];
    foreach ($moods as $mood) {
        $result[] = [
            'id' => (int)$mood['id'],
            'mood_level' => (int)$mood['mood_value'],  // mood_value -> mood_level
            'recorded_date' => $mood['recorded_date'],
            'note' => $mood['notes'] ?? ''  // notes -> note
        ];
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Mood history retrieved',
        'moods' => $result
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database query failed: ' . $e->getMessage()]);
}
?>
