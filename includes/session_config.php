<?php

if (session_status() === PHP_SESSION_NONE) {
    
    // Cookie
    ini_set('session.cookie_httponly', 1);// prevent javascript access
    ini_set('session.use_only_cookies', 1);// only use cookies to store session id
    ini_set('session.cookie_samesite', 'Lax');// prevent csrf
    ini_set('session.cookie_secure', 1);  // HTTPS only
    
    // Session 
    ini_set('session.gc_maxlifetime', 86400);
    ini_set('session.cookie_lifetime', 604800);
    
    //  Start Session
    session_start();
    
    // Session Timeout
    $timeout_duration = 1800; //30 min
    if (isset($_SESSION['last_activity'])) {
        $elapsed_time = time() - $_SESSION['last_activity'];
        if ($elapsed_time > $timeout_duration) {
            // 
            session_unset();
            session_destroy();
            session_start(); // restart session
            $_SESSION['timeout_message'] = 'Session Timeout';
        }
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
    
    // Regenerate session ID every 10 minutes
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (time() - $_SESSION['created'] > 600) { // 600sec = 10 minutes
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}
?>
