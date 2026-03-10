<?php
/**
 * Header Component - Dynamic Notification Bell (Clean Version)
 */

if (!defined('MINDGUARD_APP')) {
    die('Direct access not permitted');
}

$currentUser = SessionManager::getUser();
$role = $currentUser['role'];
$notificationCount = 0;

try {
    // 1. 計算未讀訊息數
    if ($role === ROLE_THERAPIST) {
        $stmtMsg = $pdo->prepare("SELECT SUM(unread_therapist) FROM support_threads WHERE therapist_id = ?");
    } else {
        $stmtMsg = $pdo->prepare("SELECT SUM(unread_supporter) FROM support_threads WHERE supporter_id = ?");
    }
    $stmtMsg->execute([$currentUser['id']]);
    $notificationCount += (int)$stmtMsg->fetchColumn();

    // 2. 計算今日風險警報
    $stmtAlert = $pdo->prepare("
        SELECT COUNT(*) 
        FROM risk_keywords rk
        JOIN child_supporters cs ON rk.child_id = cs.child_id
        WHERE cs.supporter_id = ? AND rk.detected_at >= CURRENT_DATE
    ");
    $stmtAlert->execute([$currentUser['id']]);
    $notificationCount += (int)$stmtAlert->fetchColumn();

} catch (PDOException $e) {
    error_log('Header notification error: ' . $e->getMessage());
}
?>

<header class="topbar">
    <button class="iconbtn" id="sidebarToggle" aria-label="Toggle sidebar">☰</button>
    <h1 class="topbar__title"><?= $pageTitle ?? 'Dashboard' ?></h1>

    <div class="topbar__right dash-topright">
        
        <div class="dash-search">
            <input type="text" placeholder="search..." class="dash-search__input" />
        </div>

        <button class="iconbtn" aria-label="Notifications" onclick="window.location.href='<?= ($role === ROLE_THERAPIST) ? 'alerts.php' : 'support-chat.php' ?>'">
            <?php if ($notificationCount > 0): ?>
                <span class="badge" style="background:#ef4444; color:#fff; border:none; padding:2px 6px; font-size:11px; border-radius:999px;"><?= $notificationCount ?></span>
            <?php endif; ?>
            🔔
        </button>
        
        </div>
</header>

<script>
// Sidebar toggle (手機版側邊欄開關)
document.getElementById('sidebarToggle')?.addEventListener('click', function() {
    document.getElementById('sidebar')?.classList.toggle('is-open');
});
</script>