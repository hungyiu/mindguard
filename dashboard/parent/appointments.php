<?php
/**
 * Appointments Page - Parent / Guardian (Read-only view)
 * Allows parents to view upcoming/past sessions and get meeting links.
 */
define('MINDGUARD_APP', true);
require_once '../../includes/config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';

SessionManager::start();
SessionManager::requireRole([ROLE_PARENT, ROLE_GUARDIAN]);

$currentUser = SessionManager::getUser();
$pageTitle   = 'Appointments';

// Fetch all appointments for children linked to this parent
try {
    $stmtA = $pdo->prepare("
        SELECT a.id, a.child_id, a.appt_date, a.appt_time, a.duration_min, a.mode, a.status,
               a.notes, c.child_name, u.full_name AS therapist_name
        FROM appointments a
        INNER JOIN children c ON a.child_id = c.id
        INNER JOIN child_supporters cs ON c.id = cs.child_id
        LEFT JOIN users u ON a.created_by = u.id
        WHERE cs.supporter_id = ? AND cs.is_active = TRUE
        ORDER BY a.appt_date DESC, a.appt_time DESC
    ");
    $stmtA->execute([$currentUser['id']]);
    $appointments = $stmtA->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $appointments = [];
    error_log('Appt list parent: ' . $e->getMessage());
}

// Count upcoming scheduled appointments
$scheduledCount = count(array_filter($appointments, fn($a) => $a['status'] === 'scheduled'));

// Status colors mapping (consistent with therapist view)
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
    .page-header-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 24px;
    }
    @media (max-width: 600px) {
      .page-header-actions { flex-direction: column; align-items: flex-start; gap: 12px; }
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
        <span class="pill" id="apptPill"><?= $scheduledCount ?> upcoming</span>
      </div>
    </header>

    <div class="content">
      
      <div class="page-header-actions">
        <div>
          <h1 style="margin:0; font-size:24px; font-weight:900;">My Appointments</h1>
          <p class="text-muted" style="margin:4px 0 0 0; font-size:14px;">View upcoming therapy sessions for your children.</p>
        </div>
        <a href="support-chat.php" class="btn btn--primary" style="text-decoration:none;">
          💬 Request Session via Inbox
        </a>
      </div>

      <div class="card">
        <div class="tablewrap">
          <table class="table">
            <thead>
              <tr>
                <th>Date & Time</th>
                <th>Child</th>
                <th>Therapist</th>
                <th>Mode</th>
                <th>Status</th>
                <th style="text-align: right;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($appointments)): ?>
                <tr><td colspan="6" class="muted" style="text-align:center; padding:40px;">No appointments found. Click "Request Session" to contact your therapist.</td></tr>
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
                    <span class="text-muted" style="font-size:13px;"><?= sanitize($a['therapist_name'] ?? 'Assigned Therapist') ?></span>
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
                  <td style="text-align:right;">
                    <button type="button" class="btn btn--sm btn--ghost" onclick="openApptModal('<?= date('M d, Y', strtotime($a['appt_date'])) ?>', '<?= date('H:i', strtotime($a['appt_time'])) ?>', '<?= htmlspecialchars(sanitize($a['child_name']), ENT_QUOTES) ?>', '<?= htmlspecialchars(sanitize($a['therapist_name'] ?? 'Therapist'), ENT_QUOTES) ?>', <?= $a['duration_min'] ?>, '<?= $a['mode'] ?>', '<?= $a['status'] ?>', '<?= htmlspecialchars(sanitize($a['notes'] ?? ''), ENT_QUOTES) ?>', <?= $a['child_id'] ?>)">👁️ View Details</button>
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
        <div class="kv__row"><span class="kv__k">Therapist</span><span class="kv__v" id="detailTherapist" style="font-weight:700;">—</span></div>
        <div class="kv__row"><span class="kv__k">Duration</span><span class="kv__v" id="detailDuration">—</span></div>
        <div class="kv__row"><span class="kv__k">Mode</span><span class="kv__v" id="detailMode">—</span></div>
        <div class="kv__row"><span class="kv__k">Status</span><span class="kv__v" id="detailStatus">—</span></div>
      </div>

      <div id="onlinePanel" hidden style="margin-top:16px;">
        <h3 class="card__title">Online Session Link</h3>
        <div class="kv">
          <div class="kv__row">
            <span class="kv__k">Meeting Link</span>
            <span class="kv__v" id="detailMeetingLink" style="word-break: break-all; font-size:13px; color:#4f46e5;">—</span>
          </div>
        </div>
        <div style="display:flex; gap:10px; margin-top:10px;">
          <button class="btn btn--ghost" type="button" onclick="alert('Link copied to clipboard!')">Copy Link</button>
          <button class="btn btn--primary" type="button" onclick="alert('Opening video call...')">Join Session</button>
        </div>
      </div>

      <div id="offlinePanel" hidden style="margin-top:16px;">
        <h3 class="card__title">Location / Notes</h3>
        <div class="field" style="margin-top:10px;">
          <textarea class="field__input" id="locationNote" rows="3" readonly style="background:#fafafa;"></textarea>
        </div>
      </div>
    </div>

    <div class="modal__actions" style="justify-content:space-between;">
      <a href="support-chat.php" class="btn btn--ghost" style="flex:1; text-align:center;">💬 Contact Therapist</a>
    </div>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/sidebar.js"></script>
<script>
function openApptModal(date, time, childName, therapistName, duration, mode, status, notes, childId) {
  document.getElementById('detailTitle').textContent = 'Session for ' + childName;
  document.getElementById('detailSub').textContent = date + ' at ' + time;
  document.getElementById('detailTherapist').textContent = therapistName;
  document.getElementById('detailDuration').textContent = duration + ' mins';
  document.getElementById('detailMode').textContent = mode === 'online' ? '🌐 Online' : '🏥 Offline';
  document.getElementById('detailStatus').textContent = status.toUpperCase();

  if (mode === 'online') {
    document.getElementById('onlinePanel').hidden = false;
    document.getElementById('offlinePanel').hidden = true;
    document.getElementById('detailMeetingLink').textContent = 'https://meet.mindbuddy.local/' + childId;
  } else {
    document.getElementById('onlinePanel').hidden = true;
    document.getElementById('offlinePanel').hidden = false;
    document.getElementById('locationNote').value = notes || 'No specific location notes provided by the therapist.';
  }

  document.getElementById('apptDetailModal').hidden = false;
}

document.getElementById('closeDetailModalBtn').addEventListener('click', () => {
  document.getElementById('apptDetailModal').hidden = true;
});
</script>
</body>
</html>