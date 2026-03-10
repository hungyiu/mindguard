<?php
/**
 * Dashboard Widget: Children / Patients Summary
 */

$detailPage = $detailPage ?? 'child-detail.php';

try {
    $stmtChildren = $pdo->prepare("
        SELECT
            c.id,
            c.child_name,
            c.medical_record_no,
            c.birth_date,
            c.gender,
            (
                SELECT mood_value FROM mood_records
                WHERE child_id = c.id
                ORDER BY recorded_date DESC LIMIT 1
            ) AS latest_mood,
            (
                SELECT emotion_type FROM emotion_analysis
                WHERE child_id = c.id
                ORDER BY analyzed_at DESC LIMIT 1
            ) AS latest_ai_emotion,
            (
                SELECT COUNT(*) FROM risk_keywords
                WHERE child_id = c.id
                AND detected_at >= NOW() - INTERVAL '7 days'
            ) AS weekly_keyword_alerts,
            cs.relationship_type,
            cs.access_level
        FROM children c
        INNER JOIN child_supporters cs ON c.id = cs.child_id
        WHERE cs.supporter_id = :uid AND cs.is_active = TRUE
        ORDER BY c.child_name
    ");
    $stmtChildren->execute([':uid' => $currentUser['id']]);
    $widgetChildren = $stmtChildren->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $widgetChildren = [];
    error_log('widget-children: ' . $e->getMessage());
}
?>

<section class="card widget-children">
  <div class="card__header">
    <h3 class="card__title">👶 My Children
      <span class="badge badge--neutral"><?= count($widgetChildren) ?></span>
    </h3>
    <a href="children.php" class="btn btn--sm btn--ghost">View All</a>
  </div>

  <?php if (empty($widgetChildren)): ?>
    <p class="text-muted text-center" style="padding: 1rem;">
      No children linked yet. Use a share code to add a child.
    </p>
  <?php else: ?>
    <div class="children-mini-grid">
      <?php foreach ($widgetChildren as $child): ?>
        <div class="child-mini-card">
          <div class="child-mini-card__avatar">
            <?= strtoupper(substr($child['child_name'], 0, 1)) ?>
          </div>
          <div class="child-mini-card__info">
            <div><strong><?= sanitize($child['child_name']) ?></strong></div>
            <div class="text-muted text-sm">ID: <?= sanitize($child['medical_record_no']) ?></div>
            
            <div style="display:flex; flex-direction:column; gap:4px; margin-top:8px;">
              <div style="display:flex; align-items:center; gap:6px;">
                <span class="text-sm text-muted">App:</span>
                <?php if ($child['latest_mood'] !== null): ?>
                  <span style="font-size:16px; line-height:1;"><?= getMoodEmoji($child['latest_mood']) ?></span>
                  <span class="text-sm"><?= getMoodLabel($child['latest_mood']) ?></span>
                <?php else: ?>
                  <span class="text-muted text-sm">-</span>
                <?php endif; ?>
              </div>
              
              <div style="display:flex; align-items:center; gap:6px;">
                <span class="text-sm text-muted">AI:</span>
                <?php if ($child['latest_ai_emotion'] !== null): ?>
                  <span class="badge badge--neutral text-sm"><?= ucfirst(sanitize($child['latest_ai_emotion'])) ?></span>
                <?php else: ?>
                  <span class="text-muted text-sm">-</span>
                <?php endif; ?>
              </div>
            </div>

            <?php if ($child['weekly_keyword_alerts'] > 0): ?>
              <div style="margin-top:8px;">
                <span class="badge badge--warning text-sm">
                  <?= (int)$child['weekly_keyword_alerts'] ?> Risk Alert<?= $child['weekly_keyword_alerts'] > 1 ? 's' : '' ?>
                </span>
              </div>
            <?php endif; ?>
          </div>
          <a href="<?= $detailPage ?>?id=<?= (int)$child['id'] ?>" class="btn btn--sm btn--primary">Details</a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>