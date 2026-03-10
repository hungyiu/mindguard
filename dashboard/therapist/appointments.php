<?php
/**
 * Appointments Page - Therapist (Modern SaaS Layout)
 * Full CRUD: create, view, mark completed / cancelled.
 */
define('MINDGUARD_APP', true);
require_once '../../includes/config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';

SessionManager::start();
SessionManager::requireRole([ROLE_THERAPIST]);

$currentUser = SessionManager::getUser();
$pageTitle   = 'Appointments';
$csrfToken   = generateCsrfToken();
$errors = $success = '';
$showCreateModal = false; // 追蹤是否需要自動打開新增視窗

// Fetch patients assigned to this therapist
try {
    $stmtC = $pdo->prepare("
        SELECT c.id, c.child_name, c.medical_record_no
        FROM children c
        INNER JOIN child_supporters cs ON c.id = cs.child_id
        WHERE cs.supporter_id = ? AND cs.is_active = TRUE
        ORDER BY c.child_name
    ");
    $stmtC->execute([$currentUser['id']]);
    $children = $stmtC->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $children = [];
    error_log('Appt therapist children: ' . $e->getMessage());
}

// Helper: verify therapist owns the appointment
function therapistOwnsAppt($pdo, $apptId, $userId) {
    $s = $pdo->prepare("SELECT id FROM appointments WHERE id = ? AND created_by = ?");
    $s->execute([$apptId, $userId]);
    return $s->fetch() !== false;
}

// Handle status updates (mark completed / cancelled)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors = 'Invalid security token.';
    } else {
        $apptId = (int)($_POST['appt_id'] ?? 0);
        $action = $_POST['action'];
        if (in_array($action, ['completed','cancelled']) && therapistOwnsAppt($pdo, $apptId, $currentUser['id'])) {
            try {
                $upd = $pdo->prepare("UPDATE appointments SET status = ?, updated_at = NOW() WHERE id = ?");
                $upd->execute([$action, $apptId]);
                $success = 'Appointment marked as ' . $action . '.';
            } catch (PDOException $e) {
                $errors = 'Update failed.';
                error_log('Appt update: ' . $e->getMessage());
            }
        }
    }
}

// Handle new appointment creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_appt'])) {
    $showCreateModal = true; // 預設打開，如果成功再關閉
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors = 'Invalid security token.';
    } else {
        $childId     = (int)($_POST['child_id'] ?? 0);
        $apptDate    = trim($_POST['appt_date'] ?? '');
        $apptTime    = trim($_POST['appt_time'] ?? '');
        $durationMin = (int)($_POST['duration_min'] ?? 60);
        $mode        = in_array($_POST['mode'] ?? '', ['online','offline']) ? $_POST['mode'] : 'offline';
        $notes       = trim($_POST['notes'] ?? '');

        $validChild = false;
        foreach ($children as $c) { if ($c['id'] === $childId) { $validChild = true; break; } }

        if (!$validChild || !$apptDate || !$apptTime) {
            $errors = 'Please fill in all required fields.';
        } else {
            try {
                $ins = $pdo->prepare("
                    INSERT INTO appointments (child_id, created_by, appt_date, appt_time, duration_min, mode, notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([$childId, $currentUser['id'], $apptDate, $apptTime, $durationMin, $mode, $notes ?: null]);
                $success = 'Appointment created successfully!';
                $showCreateModal = false; // 成功建立，允許關閉 Modal
            } catch (PDOException $e) {
                $errors = 'Could not create appointment.';
                error_log('Appt create therapist: ' . $e->getMessage());
            }
        }
    }
}

// Fetch all appointments created by this therapist
try {
    $stmtA = $pdo->prepare("
        SELECT a.id, a.child_id, a.appt_date, a.appt_time, a.duration_min, a.mode, a.status,
               a.notes, c.child_name
        FROM appointments a
        INNER JOIN children c ON a.child_id = c.id
        WHERE a.created_by = ?
        ORDER BY a.appt_date DESC, a.appt_time DESC
    ");
    $stmtA->execute([$currentUser['id']]);
    $appointments = $stmtA->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $appointments = [];
    error_log('Appt list therapist: ' . $e->getMessage());
}

// Count scheduled appointments for the pill
$scheduledCount = count(array_filter($appointments, fn($a) => $a['status'] === 'scheduled'));

// Generate time slots
$timeSlots = [];
for ($h = 9; $h <= 17; $h++) {
    foreach ([0, 30] as $m) {
        if ($h === 17 && $m === 30) break;
        $timeSlots[] = sprintf('%02d:%02d', $h, $m);
    }
}

// Status colors mapping
$statusColors = [
    'scheduled' => ['bg' => '#eef2ff', 'color' => '#4f46e5', 'border' => '#e0e7ff'],
    'completed' => ['bg' => '#f0fdf4', 'color' => '#16a34a', 'border' => '#bbf7d0'],
    'cancelled' => ['bg' => '#fef2f2', 'color' => '#dc2626', 'border' => '#fecaca']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $pageTitle ?> • MindBuddy</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/common.css?v=<?= time() ?>" />
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/table.css?v=<?= time() ?>" />
  <style>
    /* Specific styles for Modern Appointments Page */
    .page-header-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 24px;
    }
    .timeslots {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 6px;
    }
    .timeslot {
      padding: 8px 4px;
      font-size: 12px;
      font-weight: 700;
      border: 1px solid #e5e7eb;
      border-radius: 8px;
      background: #fafafa;
      color: #374151;
      cursor: pointer;
      text-align: center;
      transition: all 0.2s;
    }
    .timeslot:hover { background: #f3f4f6; }
    .timeslot.is-selected {
      background: #eef2ff;
      border-color: #4f46e5;
      color: #4f46e5;
      box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.2);
    }
    .seg {
      display: flex;
      background: #f3f4f6;
      border-radius: 10px;
      padding: 4px;
    }
    .seg__btn {
      flex: 1;
      border: none;
      background: transparent;
      padding: 8px;
      font-size: 13px;
      font-weight: 700;
      color: #6b7280;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.2s;
    }
    .seg__btn.is-active {
      background: #fff;
      color: #111827;
      box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    .status-badge {
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 800;
      display: inline-block;
      border: 1px solid;
    }
  </style>
</head>
<body>
<div class="app">
  <?php include '../../components/sidebar.php'; ?>
  <div class="main">
    
    <header class="topbar">
      <button class="iconbtn" id="sidebarToggle" aria-label="Toggle sidebar">☰</button>
      <h1 class="topbar__title"><?= $pageTitle ?></h1>
      <div class="topbar__right dash-topright">
        <span class="pill" id="apptPill"><?= $scheduledCount ?> scheduled</span>
      </div>
    </header>

    <div class="content">
      
      <div class="page-header-actions">
        <div>
          <h1 style="margin:0; font-size:24px; font-weight:900;">Session Schedule</h1>
          <p class="text-muted" style="margin:4px 0 0 0; font-size:14px;">Manage and coordinate therapy sessions.</p>
        </div>
        <button class="btn btn--primary" onclick="document.getElementById('createApptModal').hidden = false;">
          + New Session
        </button>
      </div>

      <?php if ($success && !$showCreateModal): ?>
        <div class="messagebox messagebox--success" style="margin-bottom:16px;">✓ <?= sanitize($success) ?></div>
      <?php endif; ?>

      <div class="card">
        <div class="tablewrap">
          <table class="table">
            <thead>
              <tr>
                <th>Date & Time</th>
                <th>Patient</th>
                <th>Mode</th>
                <th>Status</th>
                <th style="text-align: right;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($appointments)): ?>
                <tr><td colspan="5" class="muted" style="text-align:center; padding:40px;">No appointments found. Click "+ New Session" to schedule one.</td></tr>
              <?php else: ?>
                <?php foreach ($appointments as $a): ?>
                  <?php $sColor = $statusColors[$a['status']] ?? $statusColors['scheduled']; ?>
                <tr>
                  <td>
                    <div style="font-weight:700; color:#111827;"><?= date('M d, Y', strtotime($a['appt_date'])) ?></div>
                    <div style="font-size:12px; color:#6b7280;"><?= date('H:i', strtotime($a['appt_time'])) ?> (<?= $a['duration_min'] ?>m)</div>
                  </td>
                  <td>
                    <div style="font-weight:700;"><?= sanitize($a['child_name']) ?></div>
                  </td>
                  <td>
                    <div style="display:flex; align-items:center; gap:6px; font-weight:600; color:#4b5563;">
                      <?= $a['mode'] === 'online' ? '🌐 <span style="color:#4f46e5;">Online</span>' : '🏥 Offline' ?>
                    </div>
                  </td>
                  <td>
                    <span class="status-badge" style="background:<?= $sColor['bg'] ?>; color:<?= $sColor['color'] ?>; border-color:<?= $sColor['border'] ?>;">
                      <?= ucfirst($a['status']) ?>
                    </span>
                  </td>
                  <td>
                    <form method="POST" style="display:flex; gap:8px; justify-content:flex-end; margin:0;">
                      <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>" />
                      <input type="hidden" name="appt_id" value="<?= $a['id'] ?>" />
                      
                      <button type="button" class="btn btn--sm btn--ghost" onclick="openApptModal('<?= date('M d, Y', strtotime($a['appt_date'])) ?>', '<?= date('H:i', strtotime($a['appt_time'])) ?>', '<?= htmlspecialchars(sanitize($a['child_name']), ENT_QUOTES) ?>', <?= $a['duration_min'] ?>, '<?= $a['mode'] ?>', '<?= $a['status'] ?>', '<?= htmlspecialchars(sanitize($a['notes'] ?? ''), ENT_QUOTES) ?>', <?= $a['child_id'] ?>)">👁️ View</button>

                      <?php if ($a['status'] === 'scheduled'): ?>
                        <button type="submit" name="action" value="completed" class="btn btn--sm" style="background:#f0fdf4; border:1px solid #bbf7d0; color:#16a34a;" onclick="return confirm('Mark as completed?')">✓ Done</button>
                        <button type="submit" name="action" value="cancelled" class="btn btn--sm" style="background:#fef2f2; border:1px solid #fecaca; color:#dc2626;" onclick="return confirm('Cancel appointment?')">✕</button>
                      <?php endif; ?>
                    </form>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>

<div class="modal" id="createApptModal" <?= $showCreateModal ? '' : 'hidden' ?>>
  <div class="modal__panel" style="max-width: 500px;">
    <div class="modal__head">
      <div class="modal__title">Schedule New Session</div>
      <button class="iconbtn" type="button" onclick="document.getElementById('createApptModal').hidden = true;">✕</button>
    </div>

    <div class="modal__body">
      <?php if ($errors && $showCreateModal): ?>
        <div class="messagebox messagebox--error" style="margin-bottom:16px;">
          <strong>Error:</strong> <?= sanitize($errors) ?>
        </div>
      <?php endif; ?>

      <?php if (empty($children)): ?>
        <p class="muted">No patients assigned yet. You cannot schedule sessions.</p>
      <?php else: ?>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>" />
        <input type="hidden" name="create_appt" value="1" />
        
        <div class="field">
          <label class="field__label">Select Patient *</label>
          <select name="child_id" class="field__input" required>
            <option value="">— Select a patient —</option>
            <?php foreach ($children as $c): ?>
              <option value="<?= $c['id'] ?>"><?= sanitize($c['child_name']) ?> (ID: <?= sanitize($c['medical_record_no']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="grid grid--2" style="margin-top:16px;">
          <div class="field">
            <label class="field__label">Date *</label>
            <input type="date" name="appt_date" class="field__input" min="<?= date('Y-m-d') ?>" required />
          </div>
          <div class="field">
            <label class="field__label">Duration</label>
            <select name="duration_min" class="field__input">
              <option value="30">30 mins</option>
              <option value="60" selected>60 mins</option>
              <option value="90">90 mins</option>
            </select>
          </div>
        </div>

        <div class="field" style="margin-top:16px;">
          <label class="field__label">Time Slot *</label>
          <div class="timeslots">
            <?php foreach ($timeSlots as $ts): ?>
              <button type="button" class="timeslot" onclick="document.getElementById('hiddenApptTime').value='<?= $ts ?>'; this.parentElement.querySelectorAll('.timeslot').forEach(b => b.classList.remove('is-selected')); this.classList.add('is-selected');">
                <?= $ts ?>
              </button>
            <?php endforeach; ?>
          </div>
          <input type="time" name="appt_time" id="hiddenApptTime" style="position:absolute; left:-9999px;" required />
        </div>

        <div class="field" style="margin-top:16px;">
          <label class="field__label">Mode</label>
          <div class="seg">
            <button type="button" class="seg__btn is-active" onclick="document.getElementById('hiddenMode').value='offline'; this.classList.add('is-active'); this.nextElementSibling.classList.remove('is-active');">Offline</button>
            <button type="button" class="seg__btn" onclick="document.getElementById('hiddenMode').value='online'; this.classList.add('is-active'); this.previousElementSibling.classList.remove('is-active');">Online</button>
          </div>
          <input type="hidden" name="mode" id="hiddenMode" value="offline" />
        </div>

        <div class="field" style="margin-top:16px;">
          <label class="field__label">Notes (Optional)</label>
          <textarea name="notes" class="field__input" rows="2" placeholder="Session goals, location details..."></textarea>
        </div>

        <div style="display:flex; gap:10px; margin-top:24px;">
          <button type="button" class="btn btn--ghost" style="flex:1;" onclick="document.getElementById('createApptModal').hidden = true;">Cancel</button>
          <button type="submit" class="btn btn--primary" style="flex:1;">Confirm Schedule</button>
        </div>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="modal" id="apptDetailModal" hidden>
  <div class="modal__panel">
    <div class="modal__head">
      <div>
        <div class="modal__title" id="detailTitle">Appointment</div>
        <div class="muted" style="font-size:12px;" id="detailSub">—</div>
      </div>
      <button class="iconbtn" id="closeDetailModalBtn" aria-label="Close" type="button">✕</button>
    </div>

    <div class="modal__body">
      <div class="kv">
        <div class="kv__row"><span class="kv__k">Duration</span><span class="kv__v" id="detailDuration">—</span></div>
        <div class="kv__row"><span class="kv__k">Mode</span><span class="kv__v" id="detailMode">—</span></div>
        <div class="kv__row"><span class="kv__k">Status</span><span class="kv__v" id="detailStatus">—</span></div>
      </div>

      <div id="onlinePanel" hidden style="margin-top:16px;">
        <h3 class="card__title">Online Session Details</h3>
        <div class="kv">
          <div class="kv__row">
            <span class="kv__k">Meeting Code</span>
            <span class="kv__v"><span class="kw" id="detailMeetingCode">—</span></span>
          </div>
          <div class="kv__row">
            <span class="kv__k">Meeting Link</span>
            <span class="kv__v" id="detailMeetingLink" style="word-break: break-all; font-size:13px; color:#4f46e5;">—</span>
          </div>
        </div>
        <div style="display:flex; gap:10px; margin-top:10px;">
          <button class="btn btn--ghost" type="button" onclick="alert('Link copied!')">Copy Link</button>
          <button class="btn btn--primary" type="button" onclick="alert('Joining session...')">Join Session</button>
        </div>
      </div>

      <div id="offlinePanel" hidden style="margin-top:16px;">
        <h3 class="card__title">Session Notes</h3>
        <div class="field" style="margin-top:10px;">
          <textarea class="field__input" id="locationNote" rows="3" readonly style="background:#fafafa;"></textarea>
        </div>
      </div>
    </div>

    <div class="modal__actions">
      <button class="btn btn--ghost" id="openChildFromDetailBtn" type="button" style="width:100%;">Open Patient Profile</button>
    </div>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/sidebar.js"></script>
<script>
function openApptModal(date, time, childName, duration, mode, status, notes, childId) {
  document.getElementById('detailTitle').textContent = 'Session with ' + childName;
  document.getElementById('detailSub').textContent = date + ' at ' + time;
  document.getElementById('detailDuration').textContent = duration + ' mins';
  document.getElementById('detailMode').textContent = mode === 'online' ? '🌐 Online' : '🏥 Offline';
  document.getElementById('detailStatus').textContent = status.toUpperCase();

  if (mode === 'online') {
    document.getElementById('onlinePanel').hidden = false;
    document.getElementById('offlinePanel').hidden = true;
    document.getElementById('detailMeetingCode').textContent = 'MIND-' + childId + '-' + time.replace(':', '');
    document.getElementById('detailMeetingLink').textContent = 'https://meet.mindbuddy.local/' + childId;
  } else {
    document.getElementById('onlinePanel').hidden = true;
    document.getElementById('offlinePanel').hidden = false;
    document.getElementById('locationNote').value = notes || 'No notes provided.';
  }

  document.getElementById('openChildFromDetailBtn').onclick = () => { window.location.href = 'patient-detail.php?id=' + childId; };
  document.getElementById('apptDetailModal').hidden = false;
}

document.getElementById('closeDetailModalBtn').addEventListener('click', () => {
  document.getElementById('apptDetailModal').hidden = true;
});
</script>
</body>
</html>