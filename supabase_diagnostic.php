<?php
/**
 * Supabase Connection Diagnostic
 * Check all Supabase connectivity and compatibility
 */

define('MINDGUARD_APP', true);
require_once 'config/db_config.php';

echo "<h1>🔍 MindGuard Supabase 診斷</h1>";

echo "<h2>1️⃣ 連接字串驗證</h2>";
$db_url = 'postgresql://postgres.sbeeuynhhuowpzvouczz:fypproject@aws-1-ap-northeast-1.pooler.supabase.com:5432/postgres?sslmode=require';
$parsed = parse_url($db_url);

echo "<table border='1' cellpadding='8'>";
echo "<tr><td><strong>主機</strong></td><td><code>{$parsed['host']}</code></td></tr>";
echo "<tr><td><strong>連接埠</strong></td><td><code>{$parsed['port']}</code></td></tr>";
echo "<tr><td><strong>數據庫</strong></td><td><code>" . ltrim($parsed['path'], '/') . "</code></td></tr>";
echo "<tr><td><strong>用戶</strong></td><td><code>{$parsed['user']}</code></td></tr>";
echo "</table>";

echo "<h2>2️⃣ PDO 連接測試</h2>";

try {
    // Test basic connection
    $stmt = $pdo->query("SELECT version()");
    $version = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p style='color:green'>✅ <strong>PostgreSQL 連接成功</strong></p>";
    echo "<p><strong>版本:</strong> " . substr($version['version'], 0, 50) . "...</p>";
} catch (PDOException $e) {
    echo "<p style='color:red'>❌ <strong>連接失敗</strong></p>";
    echo "<p><strong>錯誤:</strong> {$e->getMessage()}</p>";
    exit;
}

echo "<h2>3️⃣ 表格驗證</h2>";

$tables = ['users', 'children', 'mood_records', 'sound_events', 'conversations', 'appointments'];

echo "<table border='1' cellpadding='8'>";
echo "<tr><th>表格名稱</th><th>狀態</th><th>行數</th></tr>";

foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM $table");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $count = $result['cnt'];
        echo "<tr>";
        echo "<td><code>$table</code></td>";
        echo "<td style='color:green'>✅ 存在</td>";
        echo "<td>$count 行</td>";
        echo "</tr>";
    } catch (PDOException $e) {
        echo "<tr>";
        echo "<td><code>$table</code></td>";
        echo "<td style='color:red'>❌ 不存在</td>";
        echo "<td>—</td>";
        echo "</tr>";
    }
}

echo "</table>";

echo "<h2>4️⃣ PostgreSQL 特定語法測試</h2>";

// Test RETURNING clause
echo "<h3>RETURNING 子句</h3>";
try {
    // Create test table
    $pdo->exec("CREATE TEMP TABLE test_returning (id SERIAL, name VARCHAR(50))");
    
    $stmt = $pdo->prepare("INSERT INTO test_returning (name) VALUES (?) RETURNING id");
    $stmt->execute(['Test']);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result && isset($result['id'])) {
        echo "<p style='color:green'>✅ <strong>RETURNING 子句正常工作</strong></p>";
        echo "<p>返回的 ID: <code>{$result['id']}</code></p>";
    } else {
        echo "<p style='color:orange'>⚠️ RETURNING 返回為空</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color:red'>❌ RETURNING 不支持</p>";
    echo "<p><strong>錯誤:</strong> {$e->getMessage()}</p>";
}

echo "<h2>5️⃣ 密碼雜湊驗證</h2>";

$password = 'password123';
$hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
$verified = password_verify($password, $hash);

echo "<p><strong>測試密碼:</strong> <code>password123</code></p>";
echo "<p><strong>SQL 中的 Hash:</strong> <code>" . substr($hash, 0, 20) . "...</code></p>";
echo "<p><strong>驗證結果:</strong> " . ($verified ? "✅ <span style='color:green'>匹配</span>" : "❌ <span style='color:red'>不匹配</span>") . "</p>";

if (!$verified) {
    echo "<h3>🔧 生成新 Hash</h3>";
    $new_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    echo "<p><strong>新 Hash:</strong> <code>$new_hash</code></p>";
    
    $new_verified = password_verify($password, $new_hash);
    echo "<p><strong>新驗證結果:</strong> " . ($new_verified ? "✅ <span style='color:green'>成功</span>" : "❌ <span style='color:red'>失敗</span>") . "</p>";
    
    echo "<h3>📝 更新 SQL</h3>";
    echo "<p>如果需要更新所有帳戶, 執行:</p>";
    echo "<pre><code>UPDATE users SET password_hash = '$new_hash' WHERE role IN ('parent', 'therapist', 'guardian', 'admin');</code></pre>";
}

echo "<h2>6️⃣ 現有帳戶</h2>";

try {
    $stmt = $pdo->prepare("SELECT email, full_name, role, password_hash FROM users ORDER BY email");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='8'>";
    echo "<tr><th>電郵</th><th>姓名</th><th>角色</th><th>密碼雜湊</th></tr>";
    
    foreach ($users as $user) {
        $hash_preview = substr($user['password_hash'], 0, 20) . '...';
        echo "<tr>";
        echo "<td>{$user['email']}</td>";
        echo "<td>{$user['full_name']}</td>";
        echo "<td>{$user['role']}</td>";
        echo "<td><code>$hash_preview</code></td>";
        echo "</tr>";
    }
    
    echo "</table>";
} catch (PDOException $e) {
    echo "<p style='color:red'>❌ 無法查詢用戶: {$e->getMessage()}</p>";
}

echo "<h2>7️⃣ 建議</h2>";

echo "<ol>";
echo "<li><strong>如果 RETURNING 正常:</strong> 所有 API 代碼應該工作正常 ✅</li>";
echo "<li><strong>如果密碼不匹配:</strong> 需要運行 fix_password.php ⚠️</li>";
echo "<li><strong>如果表格不存在:</strong> 需要在 Supabase SQL Editor 執行 FYPdb_V10.sql 📝</li>";
echo "<li><strong>準備就緒:</strong> 訪問 <a href='login.php'><strong>login.php</strong></a> 測試登入 🚀</li>";
echo "</ol>";

echo "<hr>";
echo "<p style='font-size:12px; color:gray;'>";
echo "此診斷頁面檢查了 Supabase PostgreSQL 的所有兼容性";
echo "</p>";
?>
