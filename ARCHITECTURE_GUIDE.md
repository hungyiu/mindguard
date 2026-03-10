# MindGuard 網站架構指南

## 📁 目錄結構

```
mindguard/
├── index.php                    # 公開首頁
├── login_new.php                # 統一登入入口 ⭐
├── register.php                 # 註冊頁面
├── logout.php                   # 登出
│
├── dashboard/                   # 用戶面板(需登入)
│   ├── index.php               # 自動路由到對應角色
│   ├── parent/                 # 家長/監護人面板 ⭐
│   │   ├── index.php          # Dashboard
│   │   ├── children.php       # 孩子列表
│   │   ├── child-detail.php   # 孩子詳情
│   │   ├── alerts.php         # 警報
│   │   └── account.php        # 帳號設定
│   │
│   ├── therapist/              # 治療師面板 ⭐
│   │   ├── index.php          # Dashboard
│   │   ├── patients.php       # 病患列表
│   │   ├── notes.php          # 治療筆記
│   │   └── account.php        # 帳號設定
│   │
│   └── admin/                  # 管理員面板
│       └── index.php
│
├── components/                  # 可重用組件 ⭐
│   ├── header.php              # 頂部導航
│   ├── sidebar.php             # 側邊欄(自動根據角色顯示)
│   └── footer.php              # 頁腳
│
├── includes/                    # 核心功能 ⭐
│   ├── config.php              # 全局配置
│   ├── session.php             # Session 管理
│   ├── functions.php           # 通用函數
│   ├── auth.php                # 認證邏輯(舊)
│   └── auth_helper.php         # 認證輔助(API用)
│
├── api/                         # REST API(Android用)
│   ├── auth/
│   ├── mood/
│   └── audio/
│
├── assets/                      # 靜態資源
│   ├── css/
│   ├── js/
│   └── images/
│
└── config/                      # 配置文件
    ├── db_config.php
    └── paths.php
```

---

## 🎯 核心設計原則

### 1. 統一登入入口 (Single Entry Point)

✅ **使用 `login_new.php` 作為所有角色的登入入口**

```php
// login_new.php
if (登入成功) {
    switch ($user['role']) {
        case 'parent':
        case 'guardian':  // 家長和監護人功能相同
            redirect('dashboard/parent/');
            break;
        case 'therapist':
            redirect('dashboard/therapist/');
            break;
        case 'admin':
            redirect('dashboard/admin/');
            break;
    }
}
```

**優點**:
- ✅ 單一入口,易於維護
- ✅ 統一的安全檢查
- ✅ 易於添加新角色
- ✅ 用戶體驗一致

---

### 2. 組件化設計 (Component-Based)

✅ **將重複的 HTML 提取為組件**

每個頁面的基本結構:

```php
<?php
define('MINDGUARD_APP', true);
require_once '../../includes/config.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';

SessionManager::start();
SessionManager::requireRole(PARENT_ROLES);

$pageTitle = 'Dashboard';
?>
<!DOCTYPE html>
<html>
<head>
  <title><?= $pageTitle ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/common.css" />
</head>
<body>
  <div class="app">
    <?php include '../../components/sidebar.php'; ?>
    
    <div class="main">
      <?php include '../../components/header.php'; ?>
      
      <div class="content">
        <!-- 頁面內容 -->
      </div>
    </div>
  </div>
</body>
</html>
```

**優點**:
- ✅ 避免代碼重複
- ✅ 修改一次,全站生效
- ✅ 易於維護
- ✅ 一致的用戶體驗

---

### 3. 角色權限管理

✅ **使用 SessionManager 統一管理權限**

```php
// 要求登入
SessionManager::requireLogin();

// 要求特定角色
SessionManager::requireRole(ROLE_THERAPIST);

// 家長和監護人共用(功能相同)
SessionManager::requireRole(PARENT_ROLES);

// 檢查是否有權限查看某個孩子
if (!canViewChild($pdo, $userId, $childId)) {
    die('無權限');
}
```

---

## 📝 開發流程

### 步驟 1: 將 HTML 轉換為 PHP

1. **複製 HTML 文件**
   ```bash
   cp dashboard.html dashboard/parent/index.php
   ```

2. **添加 PHP 頭部**
   ```php
   <?php
   define('MINDGUARD_APP', true);
   require_once '../../includes/config.php';
   require_once '../../includes/session.php';
   require_once '../../includes/functions.php';
   
   SessionManager::start();
   SessionManager::requireRole(PARENT_ROLES);
   ?>
   ```

3. **替換靜態內容為動態數據**
   ```html
   <!-- 靜態 -->
   <h1>Welcome, John Doe</h1>
   
   <!-- 動態 -->
   <h1>Welcome, <?= sanitize($currentUser['full_name']) ?></h1>
   ```

4. **提取組件**
   ```html
   <!-- 原本的 sidebar HTML -->
   <aside class="sidebar">...</aside>
   
   <!-- 改為 -->
   <?php include '../../components/sidebar.php'; ?>
   ```

---

### 步驟 2: 添加資料庫查詢

```php
// 查詢孩子列表
$stmt = $pdo->prepare("
    SELECT c.* 
    FROM children c
    INNER JOIN child_supporters cs ON c.id = cs.child_id
    WHERE cs.supporter_id = ?
");
$stmt->execute([$currentUser['id']]);
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);
```

---

### 步驟 3: 顯示數據

```php
<?php if (empty($children)): ?>
    <p>尚未添加孩子</p>
<?php else: ?>
    <?php foreach ($children as $child): ?>
        <div class="child-card">
            <h4><?= sanitize($child['full_name']) ?></h4>
            <p>醫療編號: <?= sanitize($child['medical_id']) ?></p>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
```

---

## 🔒 安全最佳實踐

### 1. 防止直接訪問
```php
if (!defined('MINDGUARD_APP')) {
    die('Direct access not permitted');
}
```

### 2. 輸入清理
```php
$name = sanitize($_POST['name']);  // 防止 XSS
```

### 3. SQL 注入防護
```php
// ✅ 使用 prepared statements
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);

// ❌ 不要這樣做
$query = "SELECT * FROM users WHERE id = $userId";
```

### 4. CSRF 保護
```php
// 生成 token
<input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

// 驗證 token
if (!verifyCsrfToken($_POST['csrf_token'])) {
    die('Invalid request');
}
```

---

## 🚀 快速開始

### 1. 測試登入系統
訪問: `http://localhost/mindguard/login_new.php`

### 2. 測試 Dashboard
登入後會自動跳轉到對應角色的 dashboard

### 3. 開發新頁面
1. 複製 `dashboard/parent/index.php`
2. 修改內容
3. 添加到 `components/sidebar.php` 的選單

---

## 📚 常用函數

```php
// Session
SessionManager::isLoggedIn()
SessionManager::getUser()
SessionManager::requireRole(ROLE_THERAPIST)

// 輸出
sanitize($data)              // 清理輸出
formatDate($date)            // 格式化日期
timeAgo($datetime)           // "2小時前"
getMoodEmoji($level)         // 😡😢😐🙂😍

// 權限
canViewChild($pdo, $userId, $childId)

// 導航
redirect($url)
isCurrentPage('children')
```

---

## ❓ 常見問題

### Q: 家長和監護人功能相同,要分開嗎?
**A**: 不用!使用 `PARENT_ROLES` 常量,兩者共用同一個 dashboard。

### Q: 每個角色要獨立的登入頁面嗎?
**A**: 不用!使用統一的 `login_new.php`,登入後自動路由。

### Q: 如何添加新頁面?
**A**: 複製現有頁面,修改內容,添加到 sidebar 選單即可。

### Q: 如何確保安全?
**A**: 
1. 每個頁面都要 `SessionManager::requireRole()`
2. 所有輸出都要 `sanitize()`
3. 資料庫查詢都要用 prepared statements

