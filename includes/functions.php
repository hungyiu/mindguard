<?php
/**
 * Common Helper Functions
 */

// Prevent direct access
if (!defined('MINDGUARD_APP')) {
    die('Direct access not permitted');
}

/**
 * Sanitize input data
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to URL
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/**
 * Get current page name
 */
function getCurrentPage() {
    return basename($_SERVER['PHP_SELF'], '.php');
}

/**
 * Check if current page matches
 */
function isCurrentPage($page) {
    return getCurrentPage() === $page;
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'Y-m-d H:i') {
    if (empty($date)) return '-';
    return date($format, strtotime($date));
}

/**
 * Time ago format (e.g., "2 hours ago")
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return $diff . ' seconds ago';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' minutes ago';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' hours ago';
    } elseif ($diff < 604800) {
        return floor($diff / 86400) . ' days ago';
    } else {
        return date('Y-m-d', $timestamp);
    }
}

/**
 * Generate CSRF token
 */
function generateCsrfToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Get user role display name
 */
function getRoleDisplayName($role) {
    $roles = [
        'parent' => 'Parent',
        'guardian' => 'Guardian',
        'therapist' => 'Therapist',
        'admin' => 'Administrator'
    ];
    return $roles[$role] ?? $role;
}

/**
 * Get mood emoji
 */
function getMoodEmoji($moodLevel) {
    $emojis = [
        0 => '😡',  // angry
        1 => '😢',  // sad
        2 => '😐',  // average
        3 => '🙂',  // happy
        4 => '😍'   // very happy
    ];
    return $emojis[$moodLevel] ?? '😐';
}

/**
 * Get mood label
 */
function getMoodLabel($moodLevel) {
    $labels = [
        0 => 'Very Angry',
        1 => 'Sad',
        2 => 'Neutral',
        3 => 'Happy',
        4 => 'Very Happy'
    ];
    return $labels[$moodLevel] ?? 'Unknown';
}

/**
 * Format file size
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

/**
 * Check if user has permission to view child
 */
function canViewChild($pdo, $userId, $childId) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM child_supporters 
        WHERE child_id = ? AND supporter_id = ?
    ");
    $stmt->execute([$childId, $userId]);
    return $stmt->fetchColumn() > 0;
}

