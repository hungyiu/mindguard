<?php
/**
 * Sidebar Component
 * Displays navigation menu based on user role
 *
 * Usage: include 'components/sidebar.php';
 */

if (!defined('MINDGUARD_APP')) {
    die('Direct access not permitted');
}

$currentUser = SessionManager::getUser();
$role = $currentUser['role'];

// 確保精準取得當前頁面名稱，用來判斷 Active 高亮 (例如 'support-chat')
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// Define menu items for each role
$menuItems = [];

if ($role === ROLE_PARENT || $role === ROLE_GUARDIAN) {
    // Parent / Guardian menu
    $menuItems = [
        ['url' => 'index.php',        'label' => 'Dashboard',    'page' => 'index'],
        ['url' => 'children.php',     'label' => 'Children',     'page' => 'children'],
        ['url' => 'mood.php',         'label' => 'Mood Trends',  'page' => 'mood'],
        ['url' => 'conversations.php','label' => 'Conversations','page' => 'conversations'],
        ['url' => 'alerts.php',       'label' => 'Alerts',       'page' => 'alerts'],
        ['url' => 'appointments.php', 'label' => 'Appointments', 'page' => 'appointments'],
        ['url' => 'calendar.php',     'label' => 'Calendar',     'page' => 'calendar'],
        ['url' => 'support-chat.php', 'label' => 'Inbox',        'page' => 'support-chat'],
    ];
} elseif ($role === ROLE_THERAPIST) {
    // Therapist menu
    $menuItems = [
        ['url' => 'index.php',        'label' => 'Dashboard',    'page' => 'index'],
        ['url' => 'patients.php',     'label' => 'Patients',     'page' => 'patients'],
        ['url' => 'mood.php',         'label' => 'Mood Trends',  'page' => 'mood'],
        ['url' => 'conversations.php','label' => 'Conversations','page' => 'conversations'],
        ['url' => 'alerts.php',       'label' => 'Alerts',       'page' => 'alerts'],
        ['url' => 'appointments.php', 'label' => 'Appointments', 'page' => 'appointments'],
        ['url' => 'notes.php',        'label' => 'Notes',        'page' => 'notes'],
        ['url' => 'calendar.php',     'label' => 'Calendar',     'page' => 'calendar'],
        ['url' => 'support-chat.php', 'label' => 'Inbox',        'page' => 'support-chat'],
    ];
} elseif ($role === ROLE_ADMIN) {
    // Admin menu
    $menuItems = [
        ['url' => 'index.php',    'label' => 'Dashboard', 'page' => 'index'],
        ['url' => 'users.php',    'label' => 'Users',     'page' => 'users'],
        ['url' => 'children.php', 'label' => 'Children',  'page' => 'children'],
        ['url' => 'system.php',   'label' => 'System',    'page' => 'system'],
        ['url' => 'logs.php',     'label' => 'Logs',      'page' => 'logs'],
    ];
}
?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar__brand">
        <img src="<?= BASE_URL ?>/assets/images/icons/logo.png" alt="Logo" class="sidebar__logo" />
        <span class="sidebar__title">MindBuddy</span>
    </div>

    <nav class="sidebar__nav">
        <?php foreach ($menuItems as $item): ?>
            <a class="navlink <?= $currentPage === $item['page'] ? 'navlink--active is-active' : '' ?>" 
               href="<?= $item['url'] ?>">
                <?= $item['label'] ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar__footer">
        <div class="sidebar__footer-row">
            <a class="userchip" href="account.php" aria-label="Account Settings">
                <img src="<?= BASE_URL ?>/assets/images/icons/user.png" class="userchip__avatar" />
                <div class="userchip__meta">
                    <div class="userchip__name"><?= sanitize($currentUser['full_name']) ?></div>
                    <div class="userchip__role"><?= getRoleDisplayName($role) ?></div>
                </div>
            </a>
            <a href="<?= BASE_URL ?>/logout.php" class="sidebar__logout" title="Logout" aria-label="Logout">
                ↩
            </a>
        </div>
    </div>
</aside>