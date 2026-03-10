<?php
/**
 * Global Configuration
 */

// Prevent direct access
if (!defined('MINDGUARD_APP')) {
    die('Direct access not permitted');
}

// Environment
define('ENVIRONMENT', 'development'); // 'development' or 'production'

// Base paths
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', 'http://localhost/mindguard');

// Session configuration
define('SESSION_LIFETIME', 3600 * 24); // 24 hours
define('SESSION_NAME', 'MINDGUARD_SESSION');

// Security
define('CSRF_TOKEN_NAME', 'csrf_token');
define('PASSWORD_MIN_LENGTH', 8);

// Pagination
define('ITEMS_PER_PAGE', 10);

// File upload
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif']);

// User roles
define('ROLE_PARENT', 'parent');
define('ROLE_GUARDIAN', 'guardian');
define('ROLE_THERAPIST', 'therapist');
define('ROLE_ADMIN', 'admin');

// Roles with same permissions (parent and guardian)
define('PARENT_ROLES', [ROLE_PARENT, ROLE_GUARDIAN]);

// Error reporting
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', BASE_PATH . '/logs/php_errors.log');
}

// Timezone
date_default_timezone_set('Asia/Taipei');

// Include database config
require_once BASE_PATH . '/config/db_config.php';

