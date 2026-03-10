<?php
/**
 * Dashboard Router
 */

define('MINDGUARD_APP', true);
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

SessionManager::start();
SessionManager::requireLogin();

$role = SessionManager::getRole();

// Redirect to role-specific dashboard
switch ($role) {
    case ROLE_PARENT:
        redirect(BASE_URL . '/dashboard/parent/');
        break;
    case ROLE_GUARDIAN:
        redirect(BASE_URL . '/dashboard/guardian/');
        break;
    case ROLE_THERAPIST:
        redirect(BASE_URL . '/dashboard/therapist/');
        break;
    case ROLE_ADMIN:
        redirect(BASE_URL . '/dashboard/admin/');
        break;
    default:
        SessionManager::logout();
        redirect(BASE_URL . '/login.php');
}

