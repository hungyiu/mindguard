# HTML 轉 PHP 轉換清單

## ✅ 已完成的核心文件

### 核心系統
- [x] `includes/config.php` - 全局配置
- [x] `includes/session.php` - Session 管理類
- [x] `includes/functions.php` - 通用輔助函數

### 組件
- [x] `components/header.php` - 頂部導航欄
- [x] `components/sidebar.php` - 側邊欄(自動根據角色顯示)

### 登入系統
- [x] `login_new.php` - 統一登入入口
- [x] `logout.php` - 登出

### Dashboard
- [x] `dashboard/index.php` - 自動路由
- [x] `dashboard/parent/index.php` - 家長/監護人 Dashboard
- [x] `dashboard/parent/children.php` - 孩子列表(範例)

---

## 📋 待轉換的 HTML 文件

### 家長/監護人面板 (dashboard/parent/)
- [ ] `child-detail.php` (從 child-detail.html)
- [ ] `alerts.php` (從 alerts.html)
- [ ] `appointments.php` (從 appointments.html)
- [ ] `calendar.php` (從 calendar.html)
- [ ] `support-chat.php` (從 support-chat.html)
- [ ] `account.php` (從 account.html)

### 治療師面板 (dashboard/therapist/)
- [ ] `index.php` (Dashboard)
- [ ] `patients.php` (病患列表,類似 children.php)
- [ ] `patient-detail.php` (病患詳情,類似 child-detail.php)
- [ ] `notes.php` (從 notes.html)
- [ ] `appointments.php` (預約管理)
- [ ] `calendar.php` (日曆)
- [ ] `support-chat.php` (訊息)
- [ ] `account.php` (帳號設定)

### 公開頁面
- [ ] `index.php` (從 index.html)
- [ ] `register.php` (從 register.html)

---

## 🔄 轉換步驟 (以 alerts.html 為例)

### 步驟 1: 複製並重命名
```bash
cp alerts.html dashboard/parent/alerts.php
```

### 步驟 2: 添加 PHP 頭部
```php
<?php
define('MINDGUARD_APP', true);
require_once '../../includes/config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';

SessionManager::start();
SessionManager::requireRole(PARENT_ROLES);

$currentUser = SessionManager::getUser();
$pageTitle = '警報通知';

// 查詢警報數據
try {
    $stmt = $pdo->prepare("
        SELECT se.*, c.full_name as child_name
        FROM sound_events se
        INNER JOIN children c ON se.child_id = c.id
        INNER JOIN child_supporters cs ON c.id = cs.child_id
        WHERE cs.supporter_id = ?
        ORDER BY se.detected_at DESC
        LIMIT 50
    ");
    $stmt->execute([$currentUser['id']]);
    $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $alerts = [];
    error_log('Error: ' . $e->getMessage());
}
?>
```

### 步驟 3: 修改 HTML 結構
```html
<!-- 原本 -->
<aside class="sidebar">...</aside>

<!-- 改為 -->
<?php include '../../components/sidebar.php'; ?>
```

### 步驟 4: 替換靜態數據
```html
<!-- 原本 -->
<h1>Alerts</h1>

<!-- 改為 -->
<h1><?= $pageTitle ?></h1>
```

### 步驟 5: 動態顯示數據
```php
<?php if (empty($alerts)): ?>
    <p>暫無警報</p>
<?php else: ?>
    <?php foreach ($alerts as $alert): ?>
        <div class="alert-item">
            <h4><?= sanitize($alert['child_name']) ?></h4>
            <p>音量: <?= number_format($alert['volume_db'], 1) ?> dB</p>
            <p>時間: <?= timeAgo($alert['detected_at']) ?></p>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
```

### 步驟 6: 更新 CSS/JS 路徑
```html
<!-- 原本 -->
<link rel="stylesheet" href="assets/css/common.css" />

<!-- 改為 -->
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/common.css" />
```

---

## 🎯 關鍵要點

### 1. 每個頁面都要有的內容
```php
<?php
define('MINDGUARD_APP', true);
require_once '../../includes/config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';

SessionManager::start();
SessionManager::requireRole(PARENT_ROLES); // 或其他角色
?>
```

### 2. 使用組件
```php
<?php include '../../components/sidebar.php'; ?>
<?php include '../../components/header.php'; ?>
```

### 3. 安全輸出
```php
<?= sanitize($data) ?>  // 防止 XSS
```

### 4. 資料庫查詢
```php
// ✅ 使用 prepared statements
$stmt = $pdo->prepare("SELECT * FROM table WHERE id = ?");
$stmt->execute([$id]);
```

### 5. 權限檢查
```php
// 檢查是否有權限查看某個孩子
if (!canViewChild($pdo, $currentUser['id'], $childId)) {
    die('無權限');
}
```

---

## 📝 常見模式

### 列表頁面
```php
// 1. 查詢數據
$stmt = $pdo->prepare("SELECT * FROM table WHERE user_id = ?");
$stmt->execute([$userId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. 顯示
<?php foreach ($items as $item): ?>
    <div><?= sanitize($item['name']) ?></div>
<?php endforeach; ?>
```

### 詳情頁面
```php
// 1. 獲取 ID
$id = intval($_GET['id'] ?? 0);

// 2. 查詢單條記錄
$stmt = $pdo->prepare("SELECT * FROM table WHERE id = ?");
$stmt->execute([$id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

// 3. 檢查權限
if (!$item || !canViewChild($pdo, $userId, $item['child_id'])) {
    die('無權限');
}
```

### 表單處理
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    
    // 驗證
    if (empty($name)) {
        $error = '請輸入姓名';
    } else {
        // 保存到資料庫
        $stmt = $pdo->prepare("INSERT INTO table (name) VALUES (?)");
        $stmt->execute([$name]);
        
        SessionManager::setFlash('success', '保存成功');
        redirect('list.php');
    }
}
```

---

## 🚀 下一步

1. **測試登入系統**
   - 訪問 `http://localhost/mindguard/login_new.php`
   - 使用資料庫中的帳號登入

2. **轉換一個簡單頁面**
   - 建議從 `alerts.php` 開始
   - 按照上面的步驟操作

3. **逐步轉換其他頁面**
   - 每轉換一個頁面就測試一次
   - 確保功能正常再繼續下一個

4. **添加新功能**
   - 使用現有頁面作為模板
   - 保持一致的結構和風格

