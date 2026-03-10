<?php
/**
 * Fix Password Hashes
 * Generates correct bcrypt hashes and updates the database
 */

define('MINDGUARD_APP', true);
require_once 'config/db_config.php';

echo "<h2>🔧 MindGuard Password Reset</h2>";

// Password to set for all test accounts
$new_password = 'password123';

// Generate correct bcrypt hash for this password
$new_hash = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 10]);

echo "<h3>📋 生成的 Bcrypt Hash</h3>";
echo "<p><strong>密碼:</strong> <code>{$new_password}</code></p>";
echo "<p><strong>Hash:</strong> <code>{$new_hash}</code></p>";

// Verify it works
$verified = password_verify($new_password, $new_hash);
echo "<p><strong>驗證結果:</strong> " . ($verified ? "✅ <span style='color:green'>成功！</span>" : "❌ <span style='color:red'>失敗</span>") . "</p>";

echo "<hr>";
echo "<h3>🔄 更新所有用戶密碼...</h3>";

try {
    // Update all users with the correct hash
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE role IN ('parent', 'therapist', 'guardian', 'admin')");
    $result = $stmt->execute([$new_hash]);
    
    if ($result) {
        echo "<p style='color:green'>✅ <strong>所有用戶密碼已更新！</strong></p>";
        
        // Verify update
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE password_hash = ?");
        $stmt->execute([$new_hash]);
        $updated = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<p>已更新 <strong>{$updated['count']}</strong> 個帳戶</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color:red'>❌ 更新失敗: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>✅ 現在可以使用這些帳戶登入</h3>";
echo "<table border='1' cellpadding='10' style='margin-top:15px;'>";
echo "<tr><th>推薦</th><th>電郵</th><th>密碼</th><th>角色</th></tr>";

$accounts = [
    ['🟢', 'parent1@test.com', 'password123', 'parent'],
    ['🟢', 'parent2@test.com', 'password123', 'parent'],
    ['🔵', 'therapist@mindbuddy.com', 'password123', 'therapist'],
    ['🟡', 'guardian@test.com', 'password123', 'guardian'],
    ['🔴', 'admin@mindbuddy.com', 'password123', 'admin'],
    ['🟢', 'father@test.com', 'password123', 'parent'],
];

foreach ($accounts as $acc) {
    echo "<tr>";
    echo "<td>{$acc[0]}</td>";
    echo "<td><code>{$acc[1]}</code></td>";
    echo "<td><code>{$acc[2]}</code></td>";
    echo "<td><strong>{$acc[3]}</strong></td>";
    echo "</tr>";
}

echo "</table>";

echo "<hr>";
echo "<h3>🚀 下一步</h3>";
echo "<ol>";
echo "<li>訪問 <a href='login.php' target='_blank'><strong>login.php</strong></a></li>";
echo "<li>用上面任何帳戶登入</li>";
echo "<li>查看儀表板</li>";
echo "</ol>";

echo "<hr>";
echo "<p style='font-size:12px; color:gray;'>";
echo "✅ 此頁面已自動更新數據庫<br>";
echo "⚠️ 生產環境中不應有此頁面，測試完後請刪除 test_login.php 和 fix_password.php";
echo "</p>";
?>
