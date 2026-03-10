<?php
/**
 * Mood Trends Page - Parent & Guardian
 */
define('MINDGUARD_APP', true);
require_once '../../includes/config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';

SessionManager::start();
SessionManager::requireRole([ROLE_PARENT, ROLE_GUARDIAN]);

$currentUser = SessionManager::getUser();
$pageTitle   = 'Mood Trends';

// Fetch accessible children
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
    error_log('Mood children fetch: ' . $e->getMessage());
}

// Resolve selected child
$selectedId = isset($_GET['child_id']) ? (int)$_GET['child_id'] : 0;
$selectedChild = null;
if ($children) {
    foreach ($children as $c) {
        if ($c['id'] === $selectedId) { $selectedChild = $c; break; }
    }
    if (!$selectedChild) { $selectedChild = $children[0]; $selectedId = $selectedChild['id']; }
}

$weeklyData = $monthlyData = $yearlyData = [];
if ($selectedChild) {
    try {
        // Weekly: each day in the last 7 days
        $s = $pdo->prepare("
            SELECT recorded_date,
                   TO_CHAR(recorded_date, 'Dy DD') AS label,
                   ROUND(AVG(mood_value)::numeric, 1) AS avg_mood,
                   COUNT(*) AS cnt
            FROM mood_records
            WHERE child_id = ? AND recorded_date >= CURRENT_DATE - INTERVAL '6 days'
            GROUP BY recorded_date ORDER BY recorded_date
        ");
        $s->execute([$selectedId]);
        $weeklyData = $s->fetchAll(PDO::FETCH_ASSOC);

        // Monthly: each week in the last 30 days
        $s = $pdo->prepare("
            SELECT DATE_TRUNC('week', recorded_date) AS wk,
                   'Wk of ' || TO_CHAR(DATE_TRUNC('week', recorded_date), 'Mon DD') AS label,
                   ROUND(AVG(mood_value)::numeric, 1) AS avg_mood,
                   COUNT(*) AS cnt
            FROM mood_records
            WHERE child_id = ? AND recorded_date >= CURRENT_DATE - INTERVAL '29 days'
            GROUP BY wk ORDER BY wk
        ");
        $s->execute([$selectedId]);
        $monthlyData = $s->fetchAll(PDO::FETCH_ASSOC);

        // Yearly: each month in the last 12 months
        $s = $pdo->prepare("
            SELECT DATE_TRUNC('month', recorded_date) AS mo,
                   TO_CHAR(DATE_TRUNC('month', recorded_date), 'Mon ''YY') AS label,
                   ROUND(AVG(mood_value)::numeric, 1) AS avg_mood,
                   COUNT(*) AS cnt
            FROM mood_records
            WHERE child_id = ? AND recorded_date >= CURRENT_DATE - INTERVAL '11 months'
            GROUP BY mo ORDER BY mo
        ");
        $s->execute([$selectedId]);
        $yearlyData = $s->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Mood data fetch: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $pageTitle ?> • MindBuddy</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/common.css?v=<?= time() ?>" />
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css?v=<?= time() ?>" />
  <style>
    .mood-tabs { display:flex; gap:8px; margin-bottom:20px; flex-wrap:wrap; }
    .mood-tab  { padding:8px 22px; border-radius:8px; border:1px solid #e5e7eb; background:#fff;
                 cursor:pointer; font-weight:500; font-size:14px; transition:.15s; }
    .mood-tab.active { background:#4f46e5; color:#fff; border-color:#4f46e5; }
    .chart-panel { display:none; }
    .chart-panel.active { display:block; }
    .chart-area { height:240px; background:#f9fafb; border-radius:12px; padding:12px 16px;
                  display:flex; align-items:flex-end; gap:6px; overflow-x:auto; }
    .chart-bar-wrap { flex:1; min-width:32px; display:flex; flex-direction:column;
                      align-items:center; height:100%; }
    .chart-bar-val  { font-size:11px; font-weight:600; color:#374151; margin-bottom:2px; }
    .chart-bar      { width:100%; border-radius:6px 6px 0 0; transition:height .4s; min-height:4px; }
    .chart-bar-lbl  { font-size:10px; color:#6b7280; margin-top:4px; text-align:center;
                      white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:100%; }
    .mood-legend    { display:flex; gap:14px; flex-wrap:wrap; margin-top:10px; font-size:12px; color:#374151; }
    .legend-dot     { width:10px; height:10px; border-radius:50%; display:inline-block; margin-right:4px; vertical-align:middle; }
    .child-selector { display:flex; align-items:center; gap:10px; margin-bottom:22px; }
    .child-selector select { padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px; }
    .avg-badge { margin-left:10px; padding:3px 12px; background:#ede9fe; color:#5b21b6;
                 border-radius:999px; font-size:13px; font-weight:600; }
    .no-data { display:flex; align-items:center; justify-content:center; height:100%;
               color:#9ca3af; font-size:14px; }
  </style>
</head>
<body>
<div class="app">
  <?php include '../../components/sidebar.php'; ?>
  <div class="main">
    <?php include '../../components/header.php'; ?>
    <div class="content">

      <div class="page-header">
        <h1>📈 Mood Trends</h1>
        <p class="page-subtitle">Track emotional patterns over time for each child</p>
      </div>

      <?php if (empty($children)): ?>
        <div class="empty-state"><p>No children linked to your account yet.</p></div>
      <?php else: ?>

      <!-- Child selector -->
      <form method="GET" class="child-selector">
        <label for="child_id"><strong>Child:</strong></label>
        <select name="child_id" id="child_id" onchange="this.form.submit()">
          <?php foreach ($children as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $c['id'] === $selectedId ? 'selected' : '' ?>>
              <?= sanitize($c['child_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>

      <!-- Tab buttons -->
      <div class="mood-tabs">
        <button class="mood-tab active" onclick="switchTab('weekly',this)">Weekly</button>
        <button class="mood-tab" onclick="switchTab('monthly',this)">Monthly</button>
        <button class="mood-tab" onclick="switchTab('yearly',this)">Yearly</button>
      </div>

      <?php
        $panels = [
          'weekly'  => ['label' => 'Last 7 Days',    'data' => $weeklyData],
          'monthly' => ['label' => 'Last 4 Weeks',   'data' => $monthlyData],
          'yearly'  => ['label' => 'Last 12 Months', 'data' => $yearlyData],
        ];
        $first = true;
        foreach ($panels as $key => $panel):
          $avg = $panel['data'] ? number_format(
            array_sum(array_column($panel['data'], 'avg_mood')) / count($panel['data']), 1
          ) : null;
      ?>
      <div class="chart-panel <?= $first ? 'active' : '' ?>" id="panel-<?= $key ?>">
        <div class="card">
          <div class="card__header">
            <h3><?= $panel['label'] ?>
              <?php if ($avg !== null): ?>
                <span class="avg-badge">Avg <?= $avg ?> / 4</span>
              <?php endif; ?>
            </h3>
          </div>
          <div class="card__body">
            <div class="chart-area" id="chart-<?= $key ?>">
              <div class="no-data">No mood data recorded for this period</div>
            </div>
            <div class="mood-legend" id="legend-<?= $key ?>"></div>
          </div>
        </div>
      </div>
      <?php $first = false; endforeach; ?>

      <?php endif; ?>
    </div><!-- .content -->
  </div><!-- .main -->
</div><!-- .app -->

<script>
const MOOD_COLORS = ['#ef4444','#f97316','#eab308','#22c55e','#3b82f6'];
const MOOD_LABELS = ['Angry (0)','Sad (1)','Neutral (2)','Happy (3)','Very Happy (4)'];

function moodColor(val) {
  return MOOD_COLORS[Math.round(Math.min(Math.max(val, 0), 4))];
}

function renderChart(containerId, data) {
  const el = document.getElementById(containerId);
  if (!el) return;
  if (!data || data.length === 0) return; // keep "No data" message
  el.innerHTML = '';
  data.forEach(row => {
    const val  = parseFloat(row.avg_mood) || 0;
    const pct  = Math.round((val / 4) * 100);
    const wrap = document.createElement('div');
    wrap.className = 'chart-bar-wrap';
    const valEl = document.createElement('div');
    valEl.className = 'chart-bar-val';
    valEl.textContent = val;
    const spacer = document.createElement('div');
    spacer.style.cssText = 'flex:1;display:flex;align-items:flex-end;width:100%';
    const bar = document.createElement('div');
    bar.className = 'chart-bar';
    bar.style.height = pct + '%';
    bar.style.background = moodColor(val);
    bar.title = row.label + ': ' + val + ' — ' + MOOD_LABELS[Math.round(val)];
    spacer.appendChild(bar);
    const lbl = document.createElement('div');
    lbl.className = 'chart-bar-lbl';
    lbl.textContent = row.label;
    wrap.appendChild(valEl);
    wrap.appendChild(spacer);
    wrap.appendChild(lbl);
    el.appendChild(wrap);
  });
}

function renderLegend(legendId) {
  const el = document.getElementById(legendId);
  if (!el) return;
  MOOD_LABELS.forEach((lbl, i) => {
    const span = document.createElement('span');
    span.innerHTML = '<span class="legend-dot" style="background:' + MOOD_COLORS[i] + '"></span>' + lbl;
    el.appendChild(span);
  });
}

function switchTab(tab, btn) {
  document.querySelectorAll('.mood-tab').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.chart-panel').forEach(p => p.classList.remove('active'));
  btn.classList.add('active');
  document.getElementById('panel-' + tab).classList.add('active');
}

// PHP data → JS
const weeklyData  = <?= json_encode($weeklyData)  ?>;
const monthlyData = <?= json_encode($monthlyData) ?>;
const yearlyData  = <?= json_encode($yearlyData)  ?>;

renderChart('chart-weekly',  weeklyData);
renderChart('chart-monthly', monthlyData);
renderChart('chart-yearly',  yearlyData);
renderLegend('legend-weekly');
renderLegend('legend-monthly');
renderLegend('legend-yearly');
</script>
</body>
</html>

