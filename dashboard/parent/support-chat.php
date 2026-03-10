<?php
/**
 * Support Chat (Inbox) - Parent / Guardian View
 * Real-time messaging with Therapists using the support_threads database.
 */
define('MINDGUARD_APP', true);
require_once '../../includes/config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';

SessionManager::start();
// 權限設定為家長或監護人
SessionManager::requireRole([ROLE_PARENT, ROLE_GUARDIAN]);

$currentUser = SessionManager::getUser();
$pageTitle   = 'Inbox';
$csrfToken   = generateCsrfToken();

$activeThreadId = isset($_GET['t']) ? (int)$_GET['t'] : null;
$error = '';

// ==========================================
// 1. Handle New Message Submission (POST)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'], $_POST['thread_id'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $threadId = (int)$_POST['thread_id'];
        $message  = trim($_POST['message']);
        
        if ($message !== '') {
            try {
                $pdo->beginTransaction();
                
                // 寫入新訊息
                $ins = $pdo->prepare("INSERT INTO support_messages (thread_id, sender_id, content) VALUES (?, ?, ?)");
                $ins->execute([$threadId, $currentUser['id'], $message]);
                
                // 🚨 鏡像邏輯：更新 Thread，並增加「治療師端」的未讀數量
                $upd = $pdo->prepare("
                    UPDATE support_threads 
                    SET last_message_at = NOW(), 
                        unread_therapist = unread_therapist + 1 
                    WHERE id = ? AND supporter_id = ?
                ");
                $upd->execute([$threadId, $currentUser['id']]);
                
                $pdo->commit();
                
                // 重定向以避免表單重複提交
                header("Location: support-chat.php?t=" . $threadId);
                exit;
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = 'Failed to send message.';
                error_log('Chat send error: ' . $e->getMessage());
            }
        }
    }
}

// ==========================================
// 2. Fetch All Inbox Threads for this Parent
// ==========================================
try {
    // 🚨 鏡像邏輯：只抓取屬於這個家長的對話
    $stmt = $pdo->prepare("SELECT * FROM inbox_threads WHERE supporter_id = ? ORDER BY last_message_at DESC NULLS LAST");
    $stmt->execute([$currentUser['id']]);
    $threads = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $threads = [];
    error_log('Fetch threads error: ' . $e->getMessage());
}

// 🚨 鏡像邏輯：計算「家長端」的總未讀數量
$totalUnread = array_sum(array_column($threads, 'unread_supporter'));

// ==========================================
// 3. Fetch Data for Active Thread
// ==========================================
$activeThread = null;
$messages = [];
$contextInfo = null;

if ($activeThreadId) {
    // 找出當前選中的 thread
    $activeThread = array_filter($threads, fn($t) => $t['thread_id'] == $activeThreadId);
    $activeThread = !empty($activeThread) ? array_values($activeThread)[0] : null;

    if ($activeThread) {
        try {
            // 🚨 鏡像邏輯：將此對話標記為「家長已讀」 (unread_supporter = 0)
            if ($activeThread['unread_supporter'] > 0) {
                $updRead = $pdo->prepare("UPDATE support_threads SET unread_supporter = 0 WHERE id = ?");
                $updRead->execute([$activeThreadId]);
                $activeThread['unread_supporter'] = 0; // 更新本地變數
                $totalUnread = array_sum(array_column($threads, 'unread_supporter')); // 重新計算
            }

            // 抓取所有歷史訊息
            $msgStmt = $pdo->prepare("
                SELECT sm.*, u.full_name AS sender_name, u.role AS sender_role 
                FROM support_messages sm 
                JOIN users u ON sm.sender_id = u.id 
                WHERE sm.thread_id = ? 
                ORDER BY sm.sent_at ASC
            ");
            $msgStmt->execute([$activeThreadId]);
            $messages = $msgStmt->fetchAll(PDO::FETCH_ASSOC);

            // 抓取右側面板 Context (下一場預約)
            $ctxStmt = $pdo->prepare("
                SELECT c.medical_record_no,
                       (SELECT appt_date || ' ' || appt_time FROM appointments 
                        WHERE child_id = c.id AND status = 'scheduled' AND appt_date >= CURRENT_DATE 
                        ORDER BY appt_date ASC, appt_time ASC LIMIT 1) AS next_appt
                FROM children c WHERE c.id = ?
            ");
            $ctxStmt->execute([$activeThread['child_id']]);
            $contextInfo = $ctxStmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log('Fetch thread details error: ' . $e->getMessage());
        }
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
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/table.css?v=<?= time() ?>" />
  <style>
    .inbox { height: calc(100vh - 120px); display: grid; grid-template-columns: 340px 1fr 320px; gap: 16px; }
    @media (max-width: 1100px) { .inbox { grid-template-columns: 320px 1fr; } .inbox__right { display: none; } }
    @media (max-width: 860px) { .inbox { grid-template-columns: 1fr; } .inbox__left { order: 1; height: 300px; } .inbox__center { order: 2; height: 500px; } }
    
    .inbox__left, .inbox__center, .inbox__right { display: flex; flex-direction: column; height: 100%; }
    .threadlist { flex: 1; overflow-y: auto; }
    .chatbody { flex: 1; overflow-y: auto; background: #faf9ff; padding: 20px; border: none; border-radius: 0; }
    .composer { padding: 16px; background: #fff; border-top: 1px solid #e5e7eb; border-radius: 0 0 16px 16px; margin: 0; }
    
    .thread { border: 1px solid #ececf6; border-radius: 14px; padding: 12px; cursor: pointer; background: #fff; transition: transform .12s ease, box-shadow .12s ease; margin-bottom: 10px; }
    .thread:hover { transform: translateY(-1px); box-shadow: 0 8px 18px rgba(18, 18, 40, 0.06); }
    .thread.is-active { border-color: #d8d2ff; background: #faf9ff; }
    
    .msg { max-width: 75%; padding: 12px 16px; border-radius: 16px; margin-bottom: 12px; font-size: 14px; line-height: 1.5; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
    .msg--them { background: #ffffff; border: 1px solid #e5e7eb; border-bottom-left-radius: 4px; }
    .msg--me { background: #4f46e5; color: #ffffff; border: none; border-bottom-right-radius: 4px; }
    .msg--me .msg__meta { color: #c7d2fe; }
    .msg--them .msg__meta { color: #6b7280; }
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
          <span class="pill" style="<?= $totalUnread > 0 ? 'background:#fee2e2; color:#dc2626; border-color:#fecaca;' : '' ?>">
            <?= $totalUnread ?> unread messages
          </span>
        </div>
      </header>

      <main class="content" style="padding-bottom:0;">
        <?php if ($error): ?>
            <div class="messagebox messagebox--error"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <section class="inbox">
          <div class="card inbox__left" style="padding: 16px 0;">
            <div style="padding: 0 16px 12px 16px; border-bottom: 1px solid #e5e7eb;">
              <h2 class="card__title" style="margin-bottom: 4px;">Therapists</h2>
              <div class="text-muted text-sm">Your care team</div>
            </div>

            <div class="threadlist" id="threadList" style="padding: 12px 16px;">
              <?php if (empty($threads)): ?>
                <div class="empty muted text-center" style="padding: 20px;">No therapists assigned yet.</div>
              <?php else: ?>
                <?php foreach ($threads as $t): ?>
                  <a href="?t=<?= $t['thread_id'] ?>" style="text-decoration:none; color:inherit;">
                    <div class="thread <?= $t['thread_id'] == $activeThreadId ? 'is-active' : '' ?>">
                      <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                          <div style="font-weight:900;"><?= sanitize($t['therapist_name']) ?> <span class="muted text-sm">(Therapist)</span></div>
                          <div style="margin-top:2px; font-size:12px; color:#6f6f86;">Child: <strong><?= sanitize($t['child_name']) ?></strong></div>
                        </div>
                        <div style="text-align:right;">
                          <div style="font-size:12px; color:#8a8aa3;"><?= $t['last_message_at'] ? date('M d', strtotime($t['last_message_at'])) : '' ?></div>
                          <?php if ($t['unread_supporter'] > 0): ?>
                            <div style="margin-top:4px;"><span class="badge" style="background:#ef4444; color:#fff; border:none; padding: 2px 6px; font-size:11px; border-radius:999px;"><?= $t['unread_supporter'] ?></span></div>
                          <?php endif; ?>
                        </div>
                      </div>
                      <div style="margin-top:8px; color:#8a8aa3; font-size:12px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                        <?= sanitize($t['last_message_preview'] ?? 'No messages yet.') ?>
                      </div>
                    </div>
                  </a>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>

          <div class="card inbox__center" style="padding:0; overflow:hidden;">
            <?php if (!$activeThread): ?>
                <div style="display:grid; place-items:center; height:100%; color:#9ca3af; text-align:center;">
                    <div>
                        <div style="font-size:48px; margin-bottom:16px;">💬</div>
                        <h3>Select a conversation</h3>
                        <p>Choose a therapist from the left to start messaging.</p>
                    </div>
                </div>
            <?php else: ?>
                <div style="padding:16px; border-bottom:1px solid #e5e7eb; background:#fff; z-index:10;">
                  <div style="font-weight:900; font-size:18px; color:#111827;"><?= sanitize($activeThread['therapist_name']) ?></div>
                  <div class="text-muted text-sm" style="margin-top:2px;">
                    Discussing: <strong><?= sanitize($activeThread['child_name']) ?></strong>
                  </div>
                </div>

                <div class="chatbody" id="chatBody">
                  <?php if (empty($messages)): ?>
                    <div class="empty text-center muted" style="margin-top:40px;">No messages in this conversation yet. Say hello!</div>
                  <?php else: ?>
                    <div style="text-align:center; margin-bottom:20px;">
                        <span style="font-size:12px; background:#e5e7eb; padding:4px 12px; border-radius:999px; color:#6b7280;">End of history</span>
                    </div>
                    <?php foreach ($messages as $m): ?>
                      <?php $isMe = ($m['sender_id'] == $currentUser['id']); ?>
                      <div class="msg <?= $isMe ? 'msg--me' : 'msg--them' ?>">
                        <div class="msg__meta">
                          <?= $isMe ? 'You' : sanitize($m['sender_name']) ?> • <?= date('H:i', strtotime($m['sent_at'])) ?>
                        </div>
                        <div class="msg__text"><?= nl2br(sanitize($m['content'])) ?></div>
                      </div>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>

                <form method="POST" class="composer">
                  <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>" />
                  <input type="hidden" name="thread_id" value="<?= $activeThreadId ?>" />
                  
                  <textarea name="message" id="msgInput" class="field__input" rows="2" 
                            placeholder="Type your message... (Press Enter to send)" 
                            style="resize:none; border-radius:12px; background:#f9fafb;" required autofocus></textarea>
                  
                  <div style="display:flex; justify-content:space-between; align-items:center; margin-top:12px;">
                    <div class="text-muted text-sm">🔒 Secure encrypted channel</div>
                    <button type="submit" class="btn btn--primary" style="padding:8px 20px;">Send ✈</button>
                  </div>
                </form>
            <?php endif; ?>
          </div>

          <div class="card inbox__right" style="padding:16px;">
            <div class="card__header" style="border-bottom:1px solid #e5e7eb; padding-bottom:12px; margin-bottom:16px;">
              <h2 class="card__title">Context Info</h2>
            </div>

            <?php if (!$activeThread): ?>
                <div class="muted text-center text-sm" style="margin-top:20px;">No active thread.</div>
            <?php else: ?>
                <div class="kv" style="display:grid; gap:12px;">
                  <div style="display:flex; justify-content:space-between;">
                    <span class="text-muted text-sm">Child</span>
                    <span style="font-weight:700;"><?= sanitize($activeThread['child_name']) ?></span>
                  </div>
                  <div style="display:flex; justify-content:space-between;">
                    <span class="text-muted text-sm">Child ID</span>
                    <span style="font-weight:700;"><?= sanitize($contextInfo['medical_record_no'] ?? '—') ?></span>
                  </div>
                  <div style="display:flex; justify-content:space-between;">
                    <span class="text-muted text-sm">Therapist</span>
                    <span style="font-weight:700;"><?= sanitize($activeThread['therapist_name']) ?></span>
                  </div>
                  <div style="display:flex; justify-content:space-between;">
                    <span class="text-muted text-sm">Next Session</span>
                    <span style="font-weight:700; color:#4f46e5;">
                      <?= !empty($contextInfo['next_appt']) ? date('M d, H:i', strtotime($contextInfo['next_appt'])) : 'None scheduled' ?>
                    </span>
                  </div>
                </div>

                <div style="display:grid; gap:10px; margin-top:30px;">
                  <a href="children.php" class="btn btn--ghost" style="text-align:center;">👤 Open Profile</a>
                  <a href="appointments.php" class="btn btn--ghost" style="text-align:center;">📅 View Appointments</a>
                </div>
            <?php endif; ?>
          </div>
        </section>

      </main>
    </div>
  </div>

  <script src="<?= BASE_URL ?>/assets/js/sidebar.js"></script>
  <script>
    // 讓聊天室自動滾動到最底部的最新訊息
    const chatBody = document.getElementById('chatBody');
    if (chatBody) {
        chatBody.scrollTop = chatBody.scrollHeight;
    }

    // 支援「按 Enter 鍵發送」
    const msgInput = document.getElementById('msgInput');
    if (msgInput) {
        msgInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (this.value.trim() !== '') {
                    this.closest('form').submit();
                }
            }
        });
    }
  </script>
</body>
</html>