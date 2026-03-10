# Dashboard 組件化架構指南

## 🎯 為什麼要組件化?

### 你的實際需求:
1. ✅ **功能未確定** - 以後可能會加東西
2. ✅ **資料庫未定** - 同學的 overview 還沒做好
3. ✅ **多角色共用** - Parent 和 Therapist 會用到相似的區塊
4. ✅ **易於維護** - 修改一個組件,所有地方都更新

---

## 📁 推薦的文件結構

```
mindguard/
├── dashboard/
│   ├── parent/
│   │   └── index.php              # 主頁面 (100行,只負責佈局)
│   └── therapist/
│       └── index.php              # 主頁面 (100行,只負責佈局)
│
├── components/
│   ├── header.php                 # ✅ 已有
│   ├── sidebar.php                # ✅ 已有
│   │
│   └── widgets/                   # 新建目錄
│       ├── alert_widget.php       # 警報區塊
│       ├── mood_widget.php        # 情緒區塊
│       ├── trend_widget.php       # 趨勢圖表
│       ├── overview_widget.php    # 總覽統計 (先做佔位符)
│       └── recent_activity.php    # 最近活動
```

---

## 📝 實現範例

### 1. 主頁面 (dashboard/parent/index.php)

```php
<?php
require_once '../../includes/session.php';
SessionManager::start();
SessionManager::requireRole([ROLE_PARENT, ROLE_GUARDIAN]);

$user = SessionManager::getUser();
?>
<!DOCTYPE html>
<html>
<head>
    <title>家長儀表板</title>
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
</head>
<body>
    <?php include '../../components/header.php'; ?>
    <?php include '../../components/sidebar.php'; ?>
    
    <main class="dashboard-content">
        <h1>歡迎, <?= htmlspecialchars($user['name']) ?></h1>
        
        <div class="dashboard-grid">
            <!-- 警報區塊 -->
            <div class="widget-container">
                <?php include '../../components/widgets/alert_widget.php'; ?>
            </div>
            
            <!-- 情緒區塊 -->
            <div class="widget-container">
                <?php include '../../components/widgets/mood_widget.php'; ?>
            </div>
            
            <!-- 趨勢圖表 -->
            <div class="widget-container">
                <?php include '../../components/widgets/trend_widget.php'; ?>
            </div>
            
            <!-- 總覽統計 (等同學完成) -->
            <div class="widget-container">
                <?php include '../../components/widgets/overview_widget.php'; ?>
            </div>
        </div>
    </main>
</body>
</html>
```

**優點**:
- ✅ 主頁面只有 ~60 行
- ✅ 清晰的結構
- ✅ 容易添加/移除區塊
- ✅ 容易調整佈局

---

### 2. 警報組件 (components/widgets/alert_widget.php)

```php
<?php
// 這個文件可以被多個頁面引用
// Parent Dashboard, Therapist Dashboard 都可以用

require_once __DIR__ . '/../../config/db_config.php';

// 獲取當前用戶的警報
$user_id = SessionManager::getUserId();
$role = SessionManager::getRole();

// 根據角色獲取不同的警報
if ($role === ROLE_PARENT || $role === ROLE_GUARDIAN) {
    // 家長看自己孩子的警報
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as child_name 
        FROM alerts a
        JOIN children c ON a.child_id = c.id
        WHERE c.parent_id = ?
        ORDER BY a.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
} else if ($role === ROLE_THERAPIST) {
    // 治療師看所有病患的警報
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as child_name 
        FROM alerts a
        JOIN children c ON a.child_id = c.id
        JOIN therapist_patients tp ON c.id = tp.child_id
        WHERE tp.therapist_id = ?
        ORDER BY a.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
}

$alerts = $stmt->fetchAll();
?>

<div class="widget alert-widget">
    <div class="widget-header">
        <h3>⚠️ 最近警報</h3>
        <a href="alerts.php" class="view-all">查看全部</a>
    </div>
    
    <div class="widget-body">
        <?php if (empty($alerts)): ?>
            <p class="no-data">暫無警報 ✅</p>
        <?php else: ?>
            <ul class="alert-list">
                <?php foreach ($alerts as $alert): ?>
                    <li class="alert-item severity-<?= $alert['severity'] ?>">
                        <span class="child-name"><?= htmlspecialchars($alert['child_name']) ?></span>
                        <span class="alert-type"><?= htmlspecialchars($alert['type']) ?></span>
                        <span class="alert-time"><?= date('m/d H:i', strtotime($alert['created_at'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
```

**優點**:
- ✅ 獨立的文件,易於維護
- ✅ 可以被多個頁面重用
- ✅ 修改一次,所有地方都更新
- ✅ 可以單獨測試

---

### 3. 總覽組件 (components/widgets/overview_widget.php) - 佔位符版本

```php
<?php
// 這個組件等同學完成 overview 功能後再實現
// 現在先做一個佔位符,不影響其他開發
?>

<div class="widget overview-widget">
    <div class="widget-header">
        <h3>📊 總覽統計</h3>
    </div>
    
    <div class="widget-body">
        <div class="placeholder">
            <p>⏳ 此功能開發中...</p>
            <p class="note">等待資料庫格式確認</p>
        </div>
    </div>
</div>

<style>
.placeholder {
    text-align: center;
    padding: 40px;
    background: #f5f5f5;
    border-radius: 8px;
    color: #999;
}
.placeholder .note {
    font-size: 12px;
    margin-top: 10px;
}
</style>
```

**優點**:
- ✅ 不阻塞其他開發
- ✅ 等同學完成後,只需修改這一個文件
- ✅ 其他頁面不需要改動
- ✅ 視覺上保持完整

---

## 🔄 如何重用組件?

### Parent Dashboard 使用:
```php
<?php include '../../components/widgets/alert_widget.php'; ?>
<?php include '../../components/widgets/mood_widget.php'; ?>
```

### Therapist Dashboard 使用:
```php
<?php include '../../components/widgets/alert_widget.php'; ?>  // 同一個組件!
<?php include '../../components/widgets/trend_widget.php'; ?>
```

**同一個組件,根據 SessionManager 的角色自動顯示不同內容!**

---

## ✅ 組件化的好處

### 1. 應對需求變化
```
需求變化: "我想在 Dashboard 加一個新的區塊"

方案A (全部寫在一起):
❌ 需要修改 dashboard/parent/index.php (1000行)
❌ 需要修改 dashboard/therapist/index.php (1000行)
❌ 容易出錯

方案B (組件化):
✅ 創建 components/widgets/new_widget.php
✅ 在主頁面加一行: <?php include 'widgets/new_widget.php'; ?>
✅ 完成!
```

### 2. 應對資料庫變化
```
資料庫變化: "overview 的格式確定了"

方案A (全部寫在一起):
❌ 需要在多個文件中找到 overview 相關代碼
❌ 容易漏改

方案B (組件化):
✅ 只需修改 components/widgets/overview_widget.php
✅ 所有使用的地方自動更新
```

### 3. 團隊協作
```
團隊協作: "你做 alert,我做 mood"

方案A (全部寫在一起):
❌ 兩個人修改同一個文件
❌ 容易衝突

方案B (組件化):
✅ 你改 alert_widget.php
✅ 我改 mood_widget.php
✅ 沒有衝突!
```

---

## 🚀 實施步驟

### 第1步: 創建 widgets 目錄
```bash
mkdir components/widgets
```

### 第2步: 創建佔位符組件
先創建簡單的佔位符,確保結構正確:
- alert_widget.php (簡單版本)
- mood_widget.php (簡單版本)
- overview_widget.php (佔位符)

### 第3步: 修改主頁面
把現有的 dashboard/parent/index.php 改成組件化結構

### 第4步: 逐步完善
等資料庫確定後,再完善各個組件

---

## 📚 參考: 專業項目的做法

### WordPress
```
wp-content/themes/your-theme/
├── index.php              # 主頁面
└── template-parts/        # 組件目錄
    ├── header.php
    ├── footer.php
    └── widgets/
        ├── recent-posts.php
        └── categories.php
```

### Laravel (Blade Components)
```
resources/views/
├── dashboard.blade.php    # 主頁面
└── components/            # 組件目錄
    ├── alert.blade.php
    └── stats.blade.php
```

### 你的項目 (推薦)
```
mindguard/
├── dashboard/parent/index.php
└── components/widgets/
    ├── alert_widget.php
    └── mood_widget.php
```

**結論: 組件化是業界標準做法!** ✅

---

## 💡 總結

### 你應該:
1. ✅ **使用組件化** - 創建 components/widgets/ 目錄
2. ✅ **保留 HTML 參考** - 邊做邊參考,完成後再刪除
3. ✅ **先做佔位符** - overview 等資料庫確定後再完善
4. ✅ **逐步實現** - 不要一次做完,先做核心功能

### 你不應該:
1. ❌ **全部寫在一個文件** - 難以維護
2. ❌ **過度設計** - 不需要用 Laravel 這種大框架
3. ❌ **等資料庫確定** - 可以先用佔位符

---

需要我幫你創建第一個組件範例嗎? 🚀

