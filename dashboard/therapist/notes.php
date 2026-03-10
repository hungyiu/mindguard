<?php
/**
 * Notes Page - Therapist
 * Write and browse clinical notes for each patient.
 * Uses supporter_notes table (V10).
 */
define('MINDGUARD_APP', true);
require_once '../../includes/config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';

SessionManager::start();
SessionManager::requireRole([ROLE_THERAPIST]);

$currentUser = SessionManager::getUser();
$pageTitle   = 'Notes';
$csrfToken   = generateCsrfToken();
$errors = $success = '';

// Fetch patients
try {
    $stmtC = $pdo->prepare("
        SELECT c.id, c.child_name
        FROM children c
        INNER JOIN child_supporters cs ON c.id = cs.child_id
        WHERE cs.supporter_id = ? AND cs.is_active = TRUE
        ORDER BY c.child_name
    ");
    $stmtC->execute([$currentUser['id']]);
    $children = $stmtC->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $children = [];
    error_log('Notes children: ' . $e->getMessage());
}

// Handle new note submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors = 'Invalid security token.';
    } else {
        $childId  = (int)($_POST['child_id'] ?? 0);
        $category = in_array($_POST['category'] ?? '', ['observation','action','followup'])
                    ? $_POST['category'] : 'observation';
        $content  = trim($_POST['content'] ?? '');

        $validChild = false;
        foreach ($children as $c) { if ($c['id'] === $childId) { $validChild = true; break; } }

        if (!$validChild || strlen($content) < 5) {
            $errors = 'Please select a patient and enter a note (at least 5 characters).';
        } else {
            try {
                $ins = $pdo->prepare("
                    INSERT INTO supporter_notes (child_id, author_id, category, content)
                    VALUES (?, ?, ?, ?)
                ");
                $ins->execute([$childId, $currentUser['id'], $category, $content]);
                $success = 'Note saved successfully!';
            } catch (PDOException $e) {
                $errors = 'Could not save note.';
                error_log('Notes insert: ' . $e->getMessage());
            }
        }
    }
}

// Filter parameters
$filterChild    = isset($_GET['child_id'])  ? (int)$_GET['child_id']         : 0;
$filterCategory = isset($_GET['category'])  ? trim($_GET['category'])         : '';
$searchText     = isset($_GET['search'])    ? trim($_GET['search'])            : '';

// Fetch notes (with filters)
try {
    $where  = ['cs.supporter_id = ?', 'cs.is_active = TRUE'];
    $params = [$currentUser['id']];

    if ($filterChild > 0)        { $where[] = 'sn.child_id = ?';    $params[] = $filterChild; }
    if ($filterCategory !== '')  { $where[] = 'sn.category = ?';    $params[] = $filterCategory; }
    if ($searchText !== '')      { $where[] = 'sn.content ILIKE ?'; $params[] = '%' . $searchText . '%'; }

    $sql = "
        SELECT sn.id, sn.category, sn.content, sn.created_at, c.child_name
        FROM supporter_notes sn
        INNER JOIN children c ON sn.child_id = c.id
        INNER JOIN child_supporters cs ON c.id = cs.child_id
        WHERE sn.author_id = ? AND " . implode(' AND ', $where) . "
        ORDER BY sn.created_at DESC
    ";
    // author_id is always the current user, no need to pass it twice for the inner where
    // Rebuild: keep it clean
    $where2  = ['sn.author_id = ?'];
    $params2 = [$currentUser['id']];
    if ($filterChild > 0)       { $where2[] = 'sn.child_id = ?';    $params2[] = $filterChild; }
    if ($filterCategory !== '') { $where2[] = 'sn.category = ?';    $params2[] = $filterCategory; }
    if ($searchText !== '')     { $where2[] = 'sn.content ILIKE ?'; $params2[] = '%' . $searchText . '%'; }

    $sql2 = "
        SELECT sn.id, sn.category, sn.content, sn.created_at, c.child_name
        FROM supporter_notes sn
        INNER JOIN children c ON sn.child_id = c.id
        INNER JOIN child_supporters cs ON c.id = cs.child_id AND cs.supporter_id = ? AND cs.is_active = TRUE
        WHERE " . implode(' AND ', $where2) . "
        ORDER BY sn.created_at DESC
    ";
    $allParams = array_merge([$currentUser['id']], $params2);
    $stmtN = $pdo->prepare($sql2);
    $stmtN->execute($allParams);
    $notes = $stmtN->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $notes = [];
    error_log('Notes fetch: ' . $e->getMessage());
}

$categoryLabels = ['observation' => 'Observation', 'action' => 'Action Plan', 'followup' => 'Follow-up'];
$categoryColors = ['observation' => '#4f46e5', 'action' => '#d97706', 'followup' => '#0ea5e9'];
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
  <style>
    .note-card { border:1px solid #e5e7eb; border-radius:10px; padding:14px 16px; margin-bottom:12px; }
    .note-card__meta { display:flex; gap:10px; align-items:center; margin-bottom:6px; flex-wrap:wrap; }
    .note-card__content { color:#374151; font-size:14px; line-height:1.6; white-space:pre-wrap; }
    .note-card__footer { font-size:12px; color:#9ca3af; margin-top:8px; }
    .cat-badge { padding:2px 10px; border-radius:999px; font-size:12px; font-weight:600; }
  </style>
</head>
<body>
<div class="app">
  <?php include '../../components/sidebar.php'; ?>
  <div class="main">
    <?php include '../../components/header.php'; ?>
    <div class="content">
      <div class="page-header">
        <h1>📝 Notes</h1>
        <p class="page-subtitle">Write and review clinical observations for your patients</p>
      </div>

      <?php if ($errors): ?><div class="alert alert--error" style="margin-bottom:16px;"><?= sanitize($errors) ?></div><?php endif; ?>
      <?php if ($success): ?><div class="alert alert--success" style="margin-bottom:16px;"><?= sanitize($success) ?></div><?php endif; ?>

      <div style="display:grid; grid-template-columns:1fr 1.5fr; gap:20px; align-items:start;">

        <!-- Write note -->
        <div class="card">
          <div class="card__header"><h3>Write a Note</h3></div>
          <div class="card__body">
            <?php if (empty($children)): ?>
              <p class="muted">No patients assigned yet.</p>
            <?php else: ?>
            <form method="POST">
              <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>" />
              <div class="form-group">
                <label class="form-label">Patient *</label>
                <select name="child_id" class="form-control" required>
                  <option value="">— Select patient —</option>
                  <?php foreach ($children as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $filterChild === $c['id'] ? 'selected' : '' ?>>
                      <?= sanitize($c['child_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group" style="margin-top:12px;">
                <label class="form-label">Category</label>
                <select name="category" class="form-control">
                  <option value="observation">Observation</option>
                  <option value="action">Action Plan</option>
                  <option value="followup">Follow-up</option>
                </select>
              </div>
              <div class="form-group" style="margin-top:12px;">
                <label class="form-label">Note *</label>
                <textarea name="content" class="form-control" rows="7" required
                          placeholder="Write an observation, concern, or follow-up plan..."></textarea>
              </div>
              <button type="submit" class="btn btn--primary" style="margin-top:14px; width:100%;">
                Save Note
              </button>
            </form>
            <?php endif; ?>
          </div>
        </div>

        <!-- Filter + Notes list -->
        <div>
          <!-- Filter bar -->
          <div class="card" style="margin-bottom:16px;">
            <div class="card__header"><h3>Filter Notes</h3></div>
            <div class="card__body">
              <form method="GET" style="display:grid; grid-template-columns:1fr 1fr 1fr auto; gap:10px; align-items:flex-end;">
                <div class="form-group">
                  <label class="form-label">Search</label>
                  <input type="text" name="search" class="form-control"
                         value="<?= sanitize($searchText) ?>" placeholder="Keyword..." />
                </div>
                <div class="form-group">
                  <label class="form-label">Patient</label>
                  <select name="child_id" class="form-control">
                    <option value="0">All Patients</option>
                    <?php foreach ($children as $c): ?>
                      <option value="<?= $c['id'] ?>" <?= $filterChild === $c['id'] ? 'selected' : '' ?>>
                        <?= sanitize($c['child_name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group">
                  <label class="form-label">Category</label>
                  <select name="category" class="form-control">
                    <option value="">All</option>
                    <option value="observation" <?= $filterCategory === 'observation' ? 'selected' : '' ?>>Observation</option>
                    <option value="action"      <?= $filterCategory === 'action'      ? 'selected' : '' ?>>Action Plan</option>
                    <option value="followup"    <?= $filterCategory === 'followup'    ? 'selected' : '' ?>>Follow-up</option>
                  </select>
                </div>
                <div style="display:flex; gap:6px;">
                  <button type="submit" class="btn btn--primary">Filter</button>
                  <a href="notes.php" class="btn btn--ghost">Reset</a>
                </div>
              </form>
            </div>
          </div>

          <!-- Notes list -->
          <div class="card">
            <div class="card__header">
              <h3>Saved Notes</h3>
              <span class="badge"><?= count($notes) ?> found</span>
            </div>
            <div class="card__body">
              <?php if (empty($notes)): ?>
                <div class="empty-state">No notes found.</div>
              <?php else: ?>
                <?php foreach ($notes as $n): ?>
                <div class="note-card">
                  <div class="note-card__meta">
                    <span class="cat-badge" style="background:<?= $categoryColors[$n['category']] ?>20;
                          color:<?= $categoryColors[$n['category']] ?>">
                      <?= $categoryLabels[$n['category']] ?? $n['category'] ?>
                    </span>
                    <strong><?= sanitize($n['child_name']) ?></strong>
                  </div>
                  <div class="note-card__content"><?= sanitize($n['content']) ?></div>
                  <div class="note-card__footer">
                    <?= date('D, d M Y H:i', strtotime($n['created_at'])) ?>
                  </div>
                </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
</body>
</html>

