<?php
/**
 * Centralized Path Configuration
 * Define PROJECT_ROOT to avoid relative path issues
 */

// Define project root directory (one level up from config/)
define('PROJECT_ROOT', dirname(__DIR__));

// Define common paths
define('CONFIG_DIR', PROJECT_ROOT . '/config');
define('INCLUDES_DIR', PROJECT_ROOT . '/includes');
define('UPLOADS_DIR', PROJECT_ROOT . '/uploads');
define('AUDIO_DIR', UPLOADS_DIR . '/audio');

// Helper function to get absolute path
function get_project_path($relative_path) {
    return PROJECT_ROOT . '/' . ltrim($relative_path, '/');
}
?>
