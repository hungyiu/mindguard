<?php
/**
 * Logout - Destroy session and redirect to login
 */

define('MINDGUARD_APP', true);
require_once 'includes/config.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

SessionManager::start();
SessionManager::logout();

redirect(BASE_URL . '/login.php');

