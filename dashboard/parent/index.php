<?php
/**
 * Parent & Guardian Dashboard
 * Ultimate SaaS Layout: Main-Side Structure
 */

define('MINDGUARD_APP', true);
require_once '../../includes/config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';

SessionManager::start();
SessionManager::requireRole([ROLE_PARENT, ROLE_GUARDIAN]);

$currentUser = SessionManager::getUser();
$pageTitle = 'Dashboard';

// --- Data Fetching ---
try {
    $stmtCount = $pdo->prepare("
        SELECT COUNT(DISTINCT c.id) AS total FROM children c
        INNER JOIN child_supporters cs ON c.id = cs.child_id
        WHERE cs.supporter_id = ? AND cs.is_active = TRUE
    ");
    $stmtCount->execute([$currentUser['id']]);
    $totalChildren = (int)$stmtCount->fetchColumn();
} catch (PDOException $e) { $totalChildren = 0; }

try {
    $stmtAlertCount = $pdo->prepare("
        SELECT COUNT(*) AS cnt FROM risk_keywords rk
        INNER JOIN child_supporters cs ON rk.child_id = cs.child_id
        WHERE cs.supporter_id = ? AND cs.is_active = TRUE AND rk.detected_at >= CURRENT_DATE
    ");
    $stmtAlertCount->execute([$currentUser['id']]);
    $alertsToday = (int)$stmtAlertCount->fetchColumn();
} catch (PDOException $e) { $alertsToday = 0; }

try {
    $stmtMood = $pdo->prepare("
        SELECT AVG(mr.mood_value) AS avg_mood FROM mood_records mr
        INNER JOIN child_supporters cs ON mr.child_id = cs.child_id
        WHERE cs.supporter_id = ? AND cs.is_active = TRUE AND mr.recorded_date >= CURRENT_DATE - INTERVAL '7 days'
    ");
    $stmtMood->execute([$currentUser['id']]);
    $avgMoodRaw = $stmtMood->fetchColumn();
    $avgMood = $avgMoodRaw !== null ? number_format((float)$avgMoodRaw, 1) : '—';
} catch (PDOException $e) { $avgMood = '—'; }

try {
    $stmtUpcoming = $pdo->prepare("
        SELECT COUNT(*) AS cnt FROM appointments a
        INNER JOIN child_supporters cs ON a.child_id = cs.child_id
        WHERE cs.supporter_id = ? AND cs.is_active = TRUE AND a.status = 'scheduled' AND a.appt_date >= CURRENT_DATE
    ");
    $stmtUpcoming->execute([$currentUser['id']]);
    $upcomingCount = (int)$stmtUpcoming->fetchColumn();
} catch (PDOException $e) { $upcomingCount = 0; }

try {
    $stmtRecentAlerts = $pdo->prepare("
        SELECT rk.keyword, rk.risk_level, rk.detected_at, c.child_name FROM risk_keywords rk
        INNER JOIN children c ON rk.child_id = c.id
        INNER JOIN child_supporters cs ON c.id = cs.child_id
        WHERE cs.supporter_id = ? AND cs.is_active = TRUE
        ORDER BY rk.detected_at DESC LIMIT 5
    ");
    $stmtRecentAlerts->execute([$currentUser['id']]);
    $recentAlerts = $stmtRecentAlerts->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $recentAlerts = []; }

try {
    $stmtAppts = $pdo->prepare("
        SELECT a.appt_date, a.appt_time, a.mode, a.duration_min, c.child_name FROM appointments a
        INNER JOIN children c ON a.child_id = c.id
        INNER JOIN child_supporters cs ON c.id = cs.child_id
        WHERE cs.supporter_id = ? AND cs.is_active = TRUE AND a.status = 'scheduled' AND a.appt_date >= CURRENT_DATE
        ORDER BY a.appt_date ASC, a.appt_time ASC LIMIT 5
    ");
    $stmtAppts->execute([$currentUser['id']]);
    $upcomingAppts = $stmtAppts->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $upcomingAppts = []; }

$calYear  = (int)date('Y');
$calMonth = (int)date('n');
$calDaysInMonth = cal_days_in_month(CAL_GREGORIAN, $calMonth, $calYear);
$calFirstDow = (int)date('N', mktime(0,0,0,$calMonth,1,$calYear)) % 7; 
$apptDaysOnline   = [];
$apptDaysInPerson = [];
try {
    $stmtCal = $pdo->prepare("
        SELECT a.appt_date, a.mode FROM appointments a
        INNER JOIN child_supporters cs ON a.child_id = cs.child_id
        WHERE cs.supporter_id = ? AND cs.is_active = TRUE AND a.status = 'scheduled' 
          AND EXTRACT(YEAR FROM a.appt_date) = ? AND EXTRACT(MONTH FROM a.appt_date) = ?
    ");
    $stmtCal->execute([$currentUser['id'], $calYear, $calMonth]);
    foreach ($stmtCal->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $d = (int)date('j', strtotime($row['appt_date']));
        if ($row['mode'] === 'online') $apptDaysOnline[$d] = true;
        else $apptDaysInPerson[$d] = true;
    }
} catch (PDOException $e) {}
$calMonthLabel = date('F Y', mktime(0,0,0,$calMonth,1,$calYear));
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
    /* 核心佈局重構 */
    .page-header { margin-bottom: 24px; }
    .page-title { font-size: 24px; font-weight: 900; margin: 0 0 4px 0; color: #111827; }
    .page-subtitle { font-size: 14px; color: #6b7280; margin: 0; }

    .dash-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 24px; align-items: start; }
    @media (max-width: 1024px) { .dash-layout { grid-template-columns: 1fr; } }

    .dash-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 24px; }
    .kpi { padding: 20px; display: flex; align-items: center; gap: 16px; }
    .kpi__icon { width: 44px; height: 44px; border-radius: 12px; background: #f9fafb; display: grid; place-items: center; flex-shrink: 0; }
    .kpi__icon img { width: 22px; height: 22px; opacity: 0.8; }
    .kpi__label { font-size: 12px; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; }
    .kpi__value { font-size: 22px; font-weight: 900; color: #111827; line-height: 1.2; }

    /* 迷你日曆優化 */
    .mini-cal { margin-top: 12px; }
    .mini-cal__grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 6px; }
    .mini-cal__dow { font-size: 11px; color: #6b7280; font-weight: 800; text-align: center; margin-bottom: 4px; }
    .mini-cal__day { height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 12px; position: relative; background: #fafafa; color: #374151; }
    .mini-cal__day.is-muted { color: transparent; background: transparent; }
    .mini-cal__day.is-today { background: #4f46e5; color: #fff; box-shadow: 0 2px 4px rgba(79, 70, 229, 0.3); }
    .mini-cal__dot { position: absolute; bottom: 4px; left: 50%; transform: translateX(-50%); width: 4px; height: 4px; border-radius: 50%; background: #f59e0b; }
    .mini-cal__dot.is-online { background: #10b981; }

    /* 狀態藥丸 */
    .status-pill { padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; display: inline-block; border: 1px solid; }
    .status-pill--low { background: #f0fdf4; color: #166534; border-color: #bbf7d0; }
    .status-pill--medium { background: #fff7ed; color: #9a3412; border-color: #fed7aa; }
    .status-pill--high { background: #fef2f2; color: #991b1b; border-color: #fecaca; }

    /* 右側清單優化 */
    .side-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 10px; }
    .side-list li { display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #f9fafb; border-radius: 12px; border: 1px solid #e5e7eb; }
  </style>
</head>
<body>
  <div class="app">
    <?php include '../../components/sidebar.php'; ?>
    <div class="main">
      <?php $showSearch = true; include '../../components/header.php'; ?>

      <main class="content">
        <div class="page-header">
          <h1 class="page-title">Welcome back, <?= sanitize(explode(' ', $currentUser['full_name'])[0]) ?> 👋</h1>
          <p class="page-subtitle">Here is an overview of your children's well-being today.</p>
        </div>

        <section class="dash-layout">
          <div class="dash-left">
            <div class="dash-kpis">
              <div class="card kpi">
                <div class="kpi__icon"><img src="<?= BASE_URL ?>/assets/images/icons/folder.png" alt="" /></div>
                <div><div class="kpi__label">Children</div><div class="kpi__value"><?= $totalChildren ?></div></div>
              </div>
              <div class="card kpi" style="<?= $alertsToday > 0 ? 'border-color:#fecaca; background:#fef2f2;' : '' ?>">
                <div class="kpi__icon" style="<?= $alertsToday > 0 ? 'background:#fee2e2;' : '' ?>"><img src="<?= BASE_URL ?>/assets/images/icons/warning.png" alt="" /></div>
                <div><div class="kpi__label">Alerts Today</div><div class="kpi__value" style="<?= $alertsToday > 0 ? 'color:#dc2626;' : '' ?>"><?= $alertsToday ?></div></div>
              </div>
              <div class="card kpi">
                <div class="kpi__icon"><img src="<?= BASE_URL ?>/assets/images/icons/happy.png" alt="" /></div>
                <div><div class="kpi__label">Avg Mood</div><div class="kpi__value"><?= $avgMood ?></div></div>
              </div>
              <div class="card kpi">
                <div class="kpi__icon"><img src="<?= BASE_URL ?>/assets/images/icons/pie-chart.png" alt="" /></div>
                <div><div class="kpi__label">Upcoming</div><div class="kpi__value"><?= $upcomingCount ?></div></div>
              </div>
            </div>

            <div style="margin-bottom: 24px;">
              <?php include '../../dashboard/partials/widget-children.php'; ?>
            </div>

            <div class="card">
              <div class="card__header">
                <h2 class="card__title">Recent Risk Alerts</h2>
                <a href="alerts.php" class="btn btn--sm btn--ghost">View All</a>
              </div>
              <div class="tablewrap" style="border:none; margin-top:8px;">
                <table class="table">
                  <thead>
                    <tr>
                      <th>Time</th>
                      <th>Child</th>
                      <th>Keyword</th>
                      <th>Severity</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($recentAlerts)): ?>
                      <tr><td colspan="4" class="text-center muted" style="padding:40px;">No alerts today. All good!</td></tr>
                    <?php else: ?>
                      <?php foreach ($recentAlerts as $alert): ?>
                      <tr>
                        <td style="color:#6b7280; font-size:13px;"><?= date('M d, H:i', strtotime($alert['detected_at'])) ?></td>
                        <td style="font-weight:700; color:#111827;"><?= sanitize($alert['child_name']) ?></td>
                        <td style="color:#4b5563;">"<?= sanitize($alert['keyword']) ?>"</td>
                        <td>
                          <?php $rk = strtolower($alert['risk_level']); ?>
                          <span class="status-pill status-pill--<?= ($rk === 'high' || $rk === 'critical') ? 'high' : (($rk === 'medium') ? 'medium' : 'low') ?>">
                            <?= strtoupper($rk) ?>
                          </span>
                        </td>
                      </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="dash-right">
            <div class="card" style="margin-bottom: 24px;">
              <div class="card__header">
                <h2 class="card__title">Calendar</h2>
                <span class="pill" style="font-weight:700;"><?= $calMonthLabel ?></span>
              </div>
              <div class="mini-cal">
                <div class="mini-cal__grid">
                  <?php foreach (['Su','Mo','Tu','We','Th','Fr','Sa'] as $dow): ?>
                    <div class="mini-cal__dow"><?= $dow ?></div>
                  <?php endforeach; ?>
                  <?php for ($i = 0; $i < $calFirstDow; $i++): ?>
                    <div class="mini-cal__day is-muted"></div>
                  <?php endfor; ?>
                  <?php for ($d = 1; $d <= $calDaysInMonth; $d++): ?>
                    <?php
                      $isToday = ($d === (int)date('j') && $calMonth === (int)date('n') && $calYear === (int)date('Y'));
                      $hasOnline = isset($apptDaysOnline[$d]);
                      $hasInPerson = isset($apptDaysInPerson[$d]);
                    ?>
                    <div class="mini-cal__day <?= $isToday ? 'is-today' : '' ?>">
                      <?= $d ?>
                      <?php if ($hasOnline): ?><span class="mini-cal__dot is-online"></span><?php endif; ?>
                      <?php if ($hasInPerson && !$hasOnline): ?><span class="mini-cal__dot"></span><?php endif; ?>
                    </div>
                  <?php endfor; ?>
                </div>
              </div>
              <div style="margin-top:16px; display:flex; justify-content:center; gap:16px; font-size:11px; font-weight:700; color:#6b7280;">
                <span style="display:flex; align-items:center; gap:6px;"><span class="mini-cal__dot" style="position:static; width:6px; height:6px;"></span> In-Person</span>
                <span style="display:flex; align-items:center; gap:6px;"><span class="mini-cal__dot is-online" style="position:static; width:6px; height:6px;"></span> Online</span>
              </div>
            </div>

            <div class="card">
              <div class="card__header" style="margin-bottom: 16px;">
                <h2 class="card__title">Next Sessions</h2>
              </div>
              <?php if (empty($upcomingAppts)): ?>
                <div class="text-center muted" style="padding:20px 0; font-size:13px;">No upcoming sessions.</div>
              <?php else: ?>
                <ul class="side-list">
                  <?php foreach ($upcomingAppts as $a): ?>
                  <li>
                    <div>
                      <div style="font-weight:800; font-size:14px; color:#111827;"><?= sanitize($a['child_name']) ?></div>
                      <div style="font-size:12px; color:#6b7280; margin-top:2px;">
                        <?= date('D, M d • H:i', strtotime($a['appt_date'].' '.$a['appt_time'])) ?>
                      </div>
                    </div>
                    <div style="font-size:11px; font-weight:800; color:<?= $a['mode'] === 'online' ? '#10b981' : '#f59e0b' ?>; background:<?= $a['mode'] === 'online' ? '#ecfdf5' : '#fffbeb' ?>; padding:4px 8px; border-radius:6px; border:1px solid <?= $a['mode'] === 'online' ? '#a7f3d0' : '#fde68a' ?>;">
                      <?= $a['mode'] === 'online' ? 'Online' : 'Offline' ?>
                    </div>
                  </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
              <a href="appointments.php" class="btn btn--ghost" style="width:100%; margin-top:16px;">View All</a>
            </div>
          </div>
        </section>

      </main>
    </div>
  </div>
  <script src="<?= BASE_URL ?>/assets/js/sidebar.js"></script>
</body>
</html>