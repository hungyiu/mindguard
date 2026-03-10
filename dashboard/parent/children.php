<?php
/**
 * Children List Page - Parent & Guardian
 * Shared functionality for both parent and guardian roles
 */

define('MINDGUARD_APP', true);
require_once '../../includes/config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';

SessionManager::start();
SessionManager::requireRole([ROLE_PARENT, ROLE_GUARDIAN]);

$currentUser = SessionManager::getUser();
$pageTitle = 'My Children';

// Fetch user's children with latest mood and alert count
try {
    $stmt = $pdo->prepare("
        SELECT
            c.*,
            (SELECT mood_value FROM mood_records
             WHERE child_id = c.id
             ORDER BY recorded_date DESC LIMIT 1) as latest_mood,
            (SELECT COUNT(*) FROM sound_events
             WHERE child_id = c.id
             AND detected_at >= NOW() - INTERVAL '7 days') as alert_count
        FROM children c
        INNER JOIN child_supporters cs ON c.id = cs.child_id
        WHERE cs.supporter_id = ? AND cs.is_active = TRUE
        ORDER BY c.child_name
    ");
    $stmt->execute([$currentUser['id']]);
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $children = [];
    error_log('Error fetching children: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $pageTitle ?> • MindBuddy</title>

  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/common.css?v=<?= time() ?>" />
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/table.css?v=<?= time() ?>" />
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css?v=<?= time() ?>" />
</head>
<body>
  <div class="app">
    <!-- Navigation Sidebar -->
    <?php include '../../components/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main">
      <!-- Page Header -->
      <?php include '../../components/header.php'; ?>

      <main class="content">
        <!-- Search & Filter Controls -->
        <section class="card">
          <div class="children-controls">
            <div class="field">
              <label class="field__label" for="searchInput">Search</label>
              <input class="field__input" id="searchInput" type="text" 
                     placeholder="Search by name or medical ID..." />
            </div>

            <div class="field">
              <label class="field__label" for="moodFilter">Mood Status</label>
              <select class="field__input" id="moodFilter">
                <option value="all">All</option>
                <option value="0">Very Angry 😡</option>
                <option value="1">Sad 😢</option>
                <option value="2">Neutral 😐</option>
                <option value="3">Happy 🙂</option>
                <option value="4">Very Happy 😍</option>
              </select>
            </div>

            <div class="field">
              <span class="pill" id="childCountPill">
                Total: <?= count($children) ?> children
              </span>
            </div>
          </div>
        </section>

        <!-- Children Data Table -->
        <section class="card">
          <div class="table-responsive">
            <table class="table">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Medical ID</th>
                  <th>Gender</th>
                  <th>Age</th>
                  <th>Latest Mood</th>
                  <th>Weekly Alerts</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody id="childrenTableBody">
                <?php if (empty($children)): ?>
                  <tr>
                    <td colspan="7" style="text-align: center;">
                      No children added yet
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($children as $child): ?>
                    <tr data-mood="<?= $child['latest_mood'] ?? 'none' ?>">
                      <td>
                        <strong><?= sanitize($child['child_name']) ?></strong>
                      </td>
                      <td><?= sanitize($child['medical_record_no']) ?></td>
                      <td>
                        <?php
                        $genderMap = ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];
                        echo $genderMap[$child['gender']] ?? '-';
                        ?>
                      </td>
                      <td>
                        <?php
                        if ($child['birth_date']) {
                            $age = date_diff(
                                date_create($child['birth_date']),
                                date_create('today')
                            )->y;
                            echo $age . ' years';
                        } else {
                            echo '-';
                        }
                        ?>
                      </td>
                      <td>
                        <?php if ($child['latest_mood'] !== null): ?>
                          <span class="mood-badge">
                            <?= getMoodEmoji($child['latest_mood']) ?>
                            <?= getMoodLabel($child['latest_mood']) ?>
                          </span>
                        <?php else: ?>
                          <span class="text-muted">No records</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if ($child['alert_count'] > 0): ?>
                          <span class="badge badge--warning">
                            <?= $child['alert_count'] ?>
                          </span>
                        <?php else: ?>
                          <span class="text-muted">0</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <a href="child-detail.php?id=<?= $child['id'] ?>" 
                           class="btn btn--sm btn--primary">
                          View Details
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>
  </div>

  <script>
  // Search functionality
  document.getElementById('searchInput')?.addEventListener('input', function(e) {
      const searchTerm = e.target.value.toLowerCase();
      const rows = document.querySelectorAll('#childrenTableBody tr');
      
      rows.forEach(row => {
          const text = row.textContent.toLowerCase();
          row.style.display = text.includes(searchTerm) ? '' : 'none';
      });
  });

  // Mood filter
  document.getElementById('moodFilter')?.addEventListener('change', function(e) {
      const filterValue = e.target.value;
      const rows = document.querySelectorAll('#childrenTableBody tr');
      
      rows.forEach(row => {
          if (filterValue === 'all') {
              row.style.display = '';
          } else {
              const mood = row.getAttribute('data-mood');
              row.style.display = mood === filterValue ? '' : 'none';
          }
      });
  });
  </script>
</body>
</html>

