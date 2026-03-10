<?php
/**
 * Form Handling Example
 * 表單處理範例 - 展示如何安全地處理表單提交
 * 
 * 這個文件展示了:
 * 1. CSRF 保護
 * 2. 輸入驗證
 * 3. 錯誤處理
 * 4. 成功訊息
 * 5. 資料庫操作
 */

define('MINDGUARD_APP', true);
require_once 'includes/config.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

SessionManager::start();
SessionManager::requireLogin();

$currentUser = SessionManager::getUser();
$pageTitle = '表單範例';

$errors = [];
$success = '';

// 處理表單提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. CSRF 保護
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = '無效的請求';
    } else {
        
        // 2. 獲取並清理輸入
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $age = intval($_POST['age'] ?? 0);
        $notes = sanitize($_POST['notes'] ?? '');
        
        // 3. 驗證輸入
        if (empty($name)) {
            $errors[] = '請輸入姓名';
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = '請輸入有效的電子郵件';
        }
        
        if ($age < 1 || $age > 18) {
            $errors[] = '年齡必須在 1-18 歲之間';
        }
        
        // 4. 如果沒有錯誤,保存到資料庫
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO children (full_name, email, age, notes, created_by)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $email, $age, $notes, $currentUser['id']]);
                
                // 5. 設置成功訊息並重定向
                SessionManager::setFlash('success', '孩子資料已成功添加');
                redirect(BASE_URL . '/dashboard/parent/children.php');
                
            } catch (PDOException $e) {
                $errors[] = '保存失敗,請稍後再試';
                error_log('Database error: ' . $e->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $pageTitle ?> • MindBuddy</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/common.css" />
</head>
<body>
  <div class="app">
    <?php include 'components/sidebar.php'; ?>

    <div class="main">
      <?php include 'components/header.php'; ?>

      <div class="content">
        <div class="card">
          <h2><?= $pageTitle ?></h2>

          <!-- 顯示錯誤訊息 -->
          <?php if (!empty($errors)): ?>
            <div class="alert alert--error">
              <ul>
                <?php foreach ($errors as $error): ?>
                  <li><?= sanitize($error) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <!-- 顯示成功訊息 -->
          <?php if ($success): ?>
            <div class="alert alert--success">
              <?= sanitize($success) ?>
            </div>
          <?php endif; ?>

          <!-- 表單 -->
          <form method="POST" action="">
            <!-- CSRF Token -->
            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

            <!-- 姓名 -->
            <div class="form-group">
              <label for="name">姓名 <span class="required">*</span></label>
              <input type="text" 
                     id="name" 
                     name="name" 
                     required
                     value="<?= sanitize($_POST['name'] ?? '') ?>"
                     placeholder="請輸入姓名" />
            </div>

            <!-- 電子郵件 -->
            <div class="form-group">
              <label for="email">電子郵件 <span class="required">*</span></label>
              <input type="email" 
                     id="email" 
                     name="email" 
                     required
                     value="<?= sanitize($_POST['email'] ?? '') ?>"
                     placeholder="example@email.com" />
            </div>

            <!-- 年齡 -->
            <div class="form-group">
              <label for="age">年齡 <span class="required">*</span></label>
              <input type="number" 
                     id="age" 
                     name="age" 
                     required
                     min="1"
                     max="18"
                     value="<?= intval($_POST['age'] ?? '') ?>"
                     placeholder="1-18" />
            </div>

            <!-- 備註 -->
            <div class="form-group">
              <label for="notes">備註</label>
              <textarea id="notes" 
                        name="notes" 
                        rows="4"
                        placeholder="選填"><?= sanitize($_POST['notes'] ?? '') ?></textarea>
            </div>

            <!-- 提交按鈕 -->
            <div class="form-actions">
              <button type="submit" class="btn btn--primary">
                提交
              </button>
              <a href="<?= BASE_URL ?>/dashboard/parent/children.php" class="btn btn--secondary">
                取消
              </a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</body>
</html>

