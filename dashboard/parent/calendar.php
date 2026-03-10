<?php
/**
 * Calendar Page - Parent & Guardian
 * Renders a monthly/daily calendar of appointments using data from the DB.
 */
define('MINDGUARD_APP', true);
require_once '../../includes/config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';

SessionManager::start();
SessionManager::requireRole([ROLE_PARENT, ROLE_GUARDIAN]);

$currentUser = SessionManager::getUser();
$pageTitle   = 'Calendar';

// Fetch appointments for this user's children
try {
    $stmt = $pdo->prepare("
        SELECT a.id, a.appt_date, a.appt_time, a.duration_min,
               a.mode, a.status, a.notes, c.child_name, c.id AS child_id
        FROM appointments a
        INNER JOIN children c ON a.child_id = c.id
        INNER JOIN child_supporters cs ON c.id = cs.child_id
        WHERE cs.supporter_id = ? AND cs.is_active = TRUE
        ORDER BY a.appt_date ASC, a.appt_time ASC
    ");
    $stmt->execute([$currentUser['id']]);
    $rawAppts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $rawAppts = [];
    error_log('Calendar parent: ' . $e->getMessage());
}

// Format for JS consumption
$jsAppts = [];
foreach ($rawAppts as $a) {
    $jsAppts[] = [
        'id'        => $a['id'],
        'date'      => $a['appt_date'],                        // YYYY-MM-DD
        'time'      => substr($a['appt_time'], 0, 5),          // HH:MM
        'childName' => $a['child_name'],
        'childId'   => $a['child_id'],
        'duration'  => $a['duration_min'],
        'isOnline'  => $a['mode'] === 'online' ? 'Y' : 'N',
        'status'    => $a['status'],
        'notes'     => $a['notes'] ?? '',
    ];
}
$apptJson = json_encode($jsAppts, JSON_HEX_TAG | JSON_HEX_APOS);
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
    /* Calendar controls */
    .cal-controls { display:flex; align-items:center; gap:14px; flex-wrap:wrap; padding:14px 16px; }
    .seg { display:flex; border:1px solid #e5e7eb; border-radius:8px; overflow:hidden; }
    .seg__btn { padding:7px 18px; background:#fff; border:none; cursor:pointer; font-size:14px; font-weight:500; transition:.15s; }
    .seg__btn.is-active { background:#4f46e5; color:#fff; }
    .cal-nav { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
    .linkbtn { background:none; border:1px solid #d1d5db; border-radius:6px; padding:5px 12px;
               cursor:pointer; font-size:13px; color:#374151; }
    .linkbtn:hover { background:#f3f4f6; }
    /* Daily view */
    .cal-daily { display:flex; flex-direction:column; gap:2px; }
    .cal-row { display:flex; min-height:40px; border-bottom:1px solid #f3f4f6; }
    .cal-time { width:60px; flex-shrink:0; font-size:12px; color:#9ca3af; padding:8px 6px 0 0; text-align:right; }
    .cal-events { flex:1; padding:4px 6px; display:flex; flex-wrap:wrap; gap:6px; }
    .cal-event { border-radius:8px; padding:6px 10px; font-size:13px; cursor:pointer;
                 border-left:4px solid transparent; min-width:140px; }
    .cal-event--online  { background:#eff6ff; border-color:#3b82f6; }
    .cal-event--offline { background:#f0fdf4; border-color:#16a34a; }
    .cal-event--cancelled { opacity:.5; text-decoration:line-through; }
    .cal-event--completed { opacity:.7; }
    .cal-event__title { font-weight:600; color:#111827; }
    .cal-event__meta  { font-size:11px; color:#6b7280; margin-top:2px; }
    /* Monthly grid */
    .month-weekdays { display:grid; grid-template-columns:repeat(7,1fr); gap:1px;
                      background:#f3f4f6; border-radius:8px 8px 0 0; overflow:hidden; }
    .weekday { background:#f9fafb; text-align:center; font-size:12px; font-weight:600;
               color:#6b7280; padding:8px 0; }
    .month-grid { display:grid; grid-template-columns:repeat(7,1fr); gap:1px; background:#f3f4f6; }
    .daycell { background:#fff; min-height:80px; padding:6px; cursor:pointer; }
    .daycell:hover { background:#f9fafb; }
    .daycell--other .daycell__num { color:#d1d5db; }
    .daycell--today .daycell__num { background:#4f46e5; color:#fff; border-radius:50%;
                                    width:24px; height:24px; display:flex; align-items:center;
                                    justify-content:center; font-weight:700; }
    .daycell__top { display:flex; justify-content:space-between; align-items:center; margin-bottom:4px; }
    .daycell__num { font-size:13px; font-weight:500; color:#374151; }
    .daycell__markers { display:flex; flex-wrap:wrap; gap:3px; }
    .marker { width:10px; height:10px; border-radius:50%; }
    .marker--online  { background:#3b82f6; }
    .marker--offline { background:#16a34a; }
    .marker--more { background:#9ca3af; font-size:9px; color:#fff; width:auto; padding:0 3px;
                    border-radius:4px; height:10px; display:flex; align-items:center; }
    /* Modal */
    .modal { position:fixed; inset:0; background:rgba(0,0,0,.4); display:flex;
             align-items:center; justify-content:center; z-index:1000; }
    .modal[hidden] { display:none; }
    .modal__panel { background:#fff; border-radius:16px; padding:24px; width:380px; max-width:95vw; }
    .modal__head { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:16px; }
    .modal__title { font-size:17px; font-weight:700; color:#111827; }
    .modal__body .kv { display:flex; flex-direction:column; gap:10px; }
    .kv__row { display:flex; justify-content:space-between; font-size:14px; }
    .kv__k { color:#6b7280; }
    .kv__v { font-weight:500; color:#111827; }
    .modal__actions { display:flex; gap:8px; margin-top:18px; flex-wrap:wrap; }
    .pill { display:inline-block; padding:3px 10px; border-radius:999px; background:#ede9fe; color:#5b21b6; font-size:13px; }
  </style>
</head>
<body>
<div class="app">
  <?php include '../../components/sidebar.php'; ?>
  <div class="main">
    <?php include '../../components/header.php'; ?>
    <div class="content">
      <div class="page-header">
        <h1>📅 Calendar</h1>
        <p class="page-subtitle">View and navigate your children's appointments</p>
      </div>

      <!-- Controls -->
      <div class="card" style="margin-bottom:16px;">
        <div class="cal-controls">
          <div class="seg">
            <button class="seg__btn is-active" id="viewDailyBtn" type="button">Daily</button>
            <button class="seg__btn" id="viewMonthlyBtn" type="button">Monthly</button>
          </div>
          <div class="cal-nav" id="dailyNav">
            <button class="linkbtn" id="prevDayBtn">◀ Prev</button>
            <input class="linkbtn" id="datePicker" type="date" style="padding:5px 8px;" />
            <button class="linkbtn" id="nextDayBtn">Next ▶</button>
            <button class="linkbtn" id="todayBtn">Today</button>
          </div>
          <div class="cal-nav" id="monthNav" hidden>
            <button class="linkbtn" id="prevMonthBtn">◀ Prev</button>
            <span class="pill" id="monthLabel">—</span>
            <button class="linkbtn" id="nextMonthBtn">Next ▶</button>
            <button class="linkbtn" id="currentMonthBtn">This Month</button>
          </div>
          <span class="pill" id="calPill">—</span>
        </div>
      </div>

      <!-- Daily View -->
      <div class="card" id="dailyView">
        <div class="card__header">
          <h3>Appointments for <span id="dailyTitle">—</span></h3>
        </div>
        <div class="card__body">
          <div class="cal-daily" id="dailySlots"></div>
        </div>
      </div>

      <!-- Monthly View -->
      <div class="card" id="monthlyView" hidden>
        <div class="card__header"><h3>Monthly Overview</h3></div>
        <div class="card__body" style="padding:0;">
          <div class="month-weekdays">
            <div class="weekday">Sun</div><div class="weekday">Mon</div>
            <div class="weekday">Tue</div><div class="weekday">Wed</div>
            <div class="weekday">Thu</div><div class="weekday">Fri</div>
            <div class="weekday">Sat</div>
          </div>
          <div class="month-grid" id="monthGrid"></div>
        </div>
      </div>

    </div><!-- .content -->
  </div><!-- .main -->
</div><!-- .app -->

<!-- Appointment Detail Modal -->
<div class="modal" id="apptModal" hidden>
  <div class="modal__panel">
    <div class="modal__head">
      <div>
        <div class="modal__title" id="modalTitle">Appointment</div>
        <div style="font-size:12px; color:#6b7280; margin-top:2px;" id="modalSub">—</div>
      </div>
      <button class="linkbtn" id="closeModalBtn" aria-label="Close">✕</button>
    </div>
    <div class="modal__body" id="modalBody"></div>
    <div class="modal__actions">
      <a id="openApptLink" href="appointments.php" class="btn btn--ghost" style="font-size:13px;">View All Appointments</a>
      <button class="btn btn--ghost" id="closeModal2Btn">Close</button>
    </div>
  </div>
</div>

<script>
// ── PHP → JS data bridge ──────────────────────────────────────────────
const ALL_APPTS = <?= $apptJson ?>;

// ── Helpers ───────────────────────────────────────────────────────────
function esc(s) {
  return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function isoToday() {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
}
function addDays(iso, n) {
  const d = new Date(iso); d.setDate(d.getDate()+n);
  return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
}
function monthName(y,m) { return new Date(y,m,1).toLocaleString('en',{month:'long',year:'numeric'}); }
function statusLabel(s) { return s==='completed'?'Completed':s==='cancelled'?'Cancelled':'Scheduled'; }

// ── State ─────────────────────────────────────────────────────────────
let viewMode = 'daily';
let selectedDate = isoToday();
let selectedMonth = { y: new Date().getFullYear(), m: new Date().getMonth() };
let activeAppt = null;

// ── Elements ──────────────────────────────────────────────────────────
const calPill     = document.getElementById('calPill');
const dailyNav    = document.getElementById('dailyNav');
const monthNav    = document.getElementById('monthNav');
const dailyView   = document.getElementById('dailyView');
const monthlyView = document.getElementById('monthlyView');
const dailyTitle  = document.getElementById('dailyTitle');
const dailySlots  = document.getElementById('dailySlots');
const monthGrid   = document.getElementById('monthGrid');
const monthLabel  = document.getElementById('monthLabel');
const datePicker  = document.getElementById('datePicker');
const apptModal   = document.getElementById('apptModal');
const modalTitle  = document.getElementById('modalTitle');
const modalSub    = document.getElementById('modalSub');
const modalBody   = document.getElementById('modalBody');

// ── Slot generator (08:00–18:00, 30-min steps) ────────────────────────
function generateSlots() {
  const slots = [];
  for (let h = 8; h <= 18; h++) {
    slots.push(`${String(h).padStart(2,'0')}:00`);
    if (h < 18) slots.push(`${String(h).padStart(2,'0')}:30`);
  }
  return slots;
}

// ── Render Daily ──────────────────────────────────────────────────────
function renderDaily() {
  datePicker.value = selectedDate;
  dailyTitle.textContent = selectedDate;
  const appts = ALL_APPTS.filter(a => a.date === selectedDate);
  calPill.textContent = `${appts.length} appointment(s) on ${selectedDate}`;
  const byTime = {};
  appts.forEach(a => { if (!byTime[a.time]) byTime[a.time]=[]; byTime[a.time].push(a); });
  dailySlots.innerHTML = '';
  generateSlots().forEach(t => {
    const row = document.createElement('div'); row.className = 'cal-row';
    const tc  = document.createElement('div'); tc.className  = 'cal-time'; tc.textContent = t;
    const ec  = document.createElement('div'); ec.className  = 'cal-events';
    (byTime[t] || []).forEach(a => {
      const ev = document.createElement('div');
      ev.className = `cal-event cal-event--${a.isOnline==='Y'?'online':'offline'} cal-event--${a.status}`;
      ev.innerHTML = `<div class="cal-event__title">${esc(a.childName)}</div>
        <div class="cal-event__meta">${esc(a.isOnline==='Y'?'🌐 Online':'🏥 In-Person')} · ${esc(a.duration)} min · ${esc(statusLabel(a.status))}</div>`;
      ev.addEventListener('click', () => openModal(a));
      ec.appendChild(ev);
    });
    row.appendChild(tc); row.appendChild(ec);
    dailySlots.appendChild(row);
  });
}

// ── Render Monthly ────────────────────────────────────────────────────
function renderMonthly() {
  const {y, m} = selectedMonth;
  monthLabel.textContent = monthName(y, m);
  calPill.textContent = `Month: ${monthName(y, m)}`;
  const firstOfMonth = new Date(y, m, 1);
  const start = new Date(firstOfMonth);
  start.setDate(1 - start.getDay());
  monthGrid.innerHTML = '';
  for (let i = 0; i < 42; i++) {
    const d = new Date(start); d.setDate(start.getDate() + i);
    const iso = `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
    const isOther = d.getMonth() !== m;
    const isToday = iso === isoToday();
    const cell = document.createElement('div');
    cell.className = 'daycell' + (isOther?' daycell--other':'') + (isToday?' daycell--today':'');
    const top = document.createElement('div'); top.className = 'daycell__top';
    const num = document.createElement('div'); num.className = 'daycell__num'; num.textContent = d.getDate();
    top.appendChild(num);
    const markers = document.createElement('div'); markers.className = 'daycell__markers';
    const dayA = ALL_APPTS.filter(a => a.date === iso);
    dayA.slice(0,4).forEach(a => {
      const dot = document.createElement('div');
      dot.className = 'marker marker--' + (a.isOnline==='Y'?'online':'offline');
      dot.title = `${a.time} — ${a.childName}`;
      markers.appendChild(dot);
    });
    if (dayA.length > 4) {
      const more = document.createElement('div');
      more.className = 'marker marker--more'; more.textContent = '+' + (dayA.length - 4);
      markers.appendChild(more);
    }
    cell.appendChild(top); cell.appendChild(markers);
    cell.addEventListener('click', () => { selectedDate = iso; setView('daily'); renderAll(); });
    monthGrid.appendChild(cell);
  }
}

// ── Modal ─────────────────────────────────────────────────────────────
function openModal(a) {
  activeAppt = a;
  modalTitle.textContent = a.childName;
  modalSub.textContent   = `${a.date} · ${a.time} · ${a.isOnline==='Y'?'Online':'In-Person'} · ${statusLabel(a.status)}`;
  modalBody.innerHTML = `<div class="kv">
    <div class="kv__row"><span class="kv__k">Duration</span><span class="kv__v">${esc(a.duration)} min</span></div>
    <div class="kv__row"><span class="kv__k">Mode</span><span class="kv__v">${esc(a.isOnline==='Y'?'🌐 Online':'🏥 In-Person')}</span></div>
    <div class="kv__row"><span class="kv__k">Status</span><span class="kv__v">${esc(statusLabel(a.status))}</span></div>
    ${a.notes ? `<div class="kv__row"><span class="kv__k">Notes</span><span class="kv__v">${esc(a.notes)}</span></div>` : ''}
  </div>`;
  apptModal.hidden = false;
}
function closeModal() { apptModal.hidden = true; activeAppt = null; }

// ── View switching ────────────────────────────────────────────────────
function setView(mode) {
  viewMode = mode;
  document.getElementById('viewDailyBtn').classList.toggle('is-active', mode==='daily');
  document.getElementById('viewMonthlyBtn').classList.toggle('is-active', mode==='monthly');
  dailyNav.hidden    = mode !== 'daily';
  monthNav.hidden    = mode !== 'monthly';
  dailyView.hidden   = mode !== 'daily';
  monthlyView.hidden = mode !== 'monthly';
}
function renderAll() { viewMode==='daily' ? renderDaily() : renderMonthly(); }

// ── Event listeners ───────────────────────────────────────────────────
document.getElementById('viewDailyBtn').addEventListener('click',   () => { setView('daily');   renderAll(); });
document.getElementById('viewMonthlyBtn').addEventListener('click', () => { setView('monthly'); renderAll(); });
document.getElementById('prevDayBtn').addEventListener('click',     () => { selectedDate = addDays(selectedDate,-1); renderAll(); });
document.getElementById('nextDayBtn').addEventListener('click',     () => { selectedDate = addDays(selectedDate, 1); renderAll(); });
document.getElementById('todayBtn').addEventListener('click',       () => { selectedDate = isoToday(); renderAll(); });
datePicker.addEventListener('change', () => { selectedDate = datePicker.value || isoToday(); renderAll(); });
document.getElementById('prevMonthBtn').addEventListener('click', () => {
  const d = new Date(selectedMonth.y, selectedMonth.m-1, 1);
  selectedMonth = {y: d.getFullYear(), m: d.getMonth()}; renderAll();
});
document.getElementById('nextMonthBtn').addEventListener('click', () => {
  const d = new Date(selectedMonth.y, selectedMonth.m+1, 1);
  selectedMonth = {y: d.getFullYear(), m: d.getMonth()}; renderAll();
});
document.getElementById('currentMonthBtn').addEventListener('click', () => {
  const d = new Date(); selectedMonth = {y: d.getFullYear(), m: d.getMonth()}; renderAll();
});
document.getElementById('closeModalBtn').addEventListener('click',  closeModal);
document.getElementById('closeModal2Btn').addEventListener('click', closeModal);
apptModal.addEventListener('click', e => { if (e.target === apptModal) closeModal(); });

// ── Init ──────────────────────────────────────────────────────────────
setView('daily');
renderAll();
</script>
</body>
</html>

