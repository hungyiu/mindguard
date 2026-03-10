<?php
/**
 * Dashboard Widget: Recent Alerts
 *
 * Displays the 5 most recent risk-keyword and sound-event alerts
 * for all children accessible by the current user.
 *
 * Usage: $currentUser must be set before including this file.
 * The $pdo connection is available via config.php (already loaded).
 */

// Fetch latest risk-keyword alerts
try {
    $stmtRisk = $pdo->prepare("
        SELECT
            rk.id,
            rk.keyword,
            rk.risk_level,
            rk.context_snippet,
            rk.detected_at,
            c.child_name
        FROM risk_keywords rk
        INNER JOIN children c ON rk.child_id = c.id
        INNER JOIN child_supporters cs ON c.id = cs.child_id
        WHERE cs.supporter_id = :uid AND cs.is_active = TRUE
        ORDER BY rk.detected_at DESC
        LIMIT 5
    ");
    $stmtRisk->execute([':uid' => $currentUser['id']]);
    $widgetAlerts = $stmtRisk->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $widgetAlerts = [];
    error_log('widget-alerts: ' . $e->getMessage());
}

$riskBadgeClass = [
    'low'      => 'badge--info',
    'medium'   => 'badge--warning',
    'high'     => 'badge--danger',
    'critical' => 'badge--critical',
];
?>

<section class="card widget-alerts">
  <div class="card__header">
    <h3 class="card__title">🔔 Recent Alerts</h3>
    <a href="alerts.php" class="btn btn--sm btn--ghost">View All</a>
  </div>

  <?php if (empty($widgetAlerts)): ?>
    <p class="text-muted text-center" style="padding: 1rem;">No alerts in the last 7 days.</p>
  <?php else: ?>
    <ul class="alert-list">
      <?php foreach ($widgetAlerts as $alert): ?>
        <li class="alert-list__item">
          <div class="alert-list__meta">
            <strong><?= sanitize($alert['child_name']) ?></strong>
            <span class="badge <?= $riskBadgeClass[$alert['risk_level']] ?? 'badge--info' ?>">
              <?= strtoupper(sanitize($alert['risk_level'])) ?>
            </span>
          </div>
          <p class="alert-list__keyword">Keyword: <em><?= sanitize($alert['keyword']) ?></em></p>
          <p class="alert-list__snippet text-muted"><?= sanitize($alert['context_snippet']) ?></p>
          <time class="alert-list__time text-muted text-sm">
            <?= timeAgo($alert['detected_at']) ?>
          </time>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

