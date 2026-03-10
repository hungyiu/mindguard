<?php
/**
 * Authentication Functions
 * Core authentication and authorization logic
 */

/**
 * Authenticate user credentials
 * @param string $email User's email
 * @param string $password User's password (plain text)
 * @param PDO $pdo Database connection
 * @return array|false User data array on success, false on failure
 */
function authenticateUser($email, $password, $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_verified = true");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password_hash'])) {
        return $user;
    }
    
    return false;
}

/**
 * Check if user is logged in
 * @return bool True if logged in, false otherwise
 */
function isLoggedIn() {
    return isset($_SESSION['userid']);
}

/**
 * Require login - redirect to login page if not authenticated
 * @param string $redirect_url URL to redirect if not logged in
 */
function requireLogin($redirect_url = 'login.php') {
    if (!isLoggedIn()) {
        header("Location: $redirect_url");
        exit;
    }
}

/**
 * Check if user has specific role
 * @param string $role Role to check (e.g., 'parent', 'doctor', 'admin')
 * @return bool True if user has the role, false otherwise
 */
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Require specific role - redirect if user doesn't have permission
 * @param string $role Required role
 * @param string $redirect_url URL to redirect if unauthorized
 */
function requireRole($role, $redirect_url = 'dashboard.php') {
    requireLogin();
    
    if (!hasRole($role)) {
        header("Location: $redirect_url");
        exit;
    }
}

/**
 * Logout user - destroy session and redirect
 * @param string $redirect_url URL to redirect after logout
 */
function logout($redirect_url = 'login.php') {
    session_unset();
    session_destroy();
    header("Location: $redirect_url");
    exit;
}
?>
