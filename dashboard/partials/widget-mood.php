<?php
/**
 * Dashboard Widget: Mood Summary
 *
 * Shows the latest mood record for each child accessible by the current user,
 * plus a simple trend indicator (improving / declining / stable).
 *
 * Usage: $currentUser must be set before including this file.
 */

try {
    $stmtMood = $pdo->prepare("
        SELECT
            c.id         AS child_id,
            c.child_name,
            mr.mood_value,
            mr.mood_level,
            mr.recorded_date,
            -- compare with the previous day's entry
            (
                SELECT prev.mood_value
                FROM mood_records prev
                WHERE prev.child_id = c.id
                ORDER BY prev.recorded_date DESC
                LIMIT 1 OFFSET 1
            ) AS prev_mood_value
        FROM children c
        INNER JOIN child_supporters cs ON c.id = cs.child_id
        LEFT JOIN LATERAL (
            SELECT mood_value, mood_level, recorded_date
            FROM mood_records
            WHERE child_id = c.id
            ORDER BY recorded_date DESC
            LIMIT 1
        ) mr ON TRUE
        WHERE cs.supporter_id = :uid AND cs.is_active = TRUE
        ORDER BY c.child_name
    ");
    $stmtMood->execute([':uid' => $currentUser['id']]);
    $widgetMoods = $stmtMood->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $widgetMoods = [];
    error_log('widget-mood: ' . $e->getMessage());
}
?>

<section class="card widget-mood">
  <div class="card__header">
    <h3 class="card__title">😊 Mood Overview</h3>
  </div>

  <?php if (empty($widgetMoods)): ?>
    <p class="text-muted text-center" style="padding: 1rem;">No children linked yet.</p>
  <?php else: ?>
    <ul class="mood-list">
      <?php foreach ($widgetMoods as $row): ?>
        <?php
          $trend = '';
          if ($row['prev_mood_value'] !== null && $row['mood_value'] !== null) {
              $diff = (int)$row['mood_value'] - (int)$row['prev_mood_value'];
              if ($diff > 0)      $trend = '<span class="trend trend--up">▲ Improving</span>';
              elseif ($diff < 0)  $trend = '<span class="trend trend--down">▼ Declining</span>';
              else                $trend = '<span class="trend trend--flat">→ Stable</span>';
          }
        ?>
        <li class="mood-list__item">
          <span class="mood-emoji"><?= getMoodEmoji($row['mood_value'] ?? 2) ?></span>
          <div class="mood-list__info">
            <strong><?= sanitize($row['child_name']) ?></strong>
            <span class="text-muted text-sm">
              <?= $row['mood_value'] !== null
                  ? getMoodLabel($row['mood_value']) . ' — ' . sanitize($row['recorded_date'])
                  : 'No records yet' ?>
            </span>
          </div>
          <?= $trend ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

