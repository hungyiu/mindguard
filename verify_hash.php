<?php
header('Content-Type: application/json');

$pin = 'password123';
$newHash = password_hash($pin, PASSWORD_BCRYPT);

// Test it immediately
$verify = password_verify($pin, $newHash);

echo json_encode([
    'pin' => $pin,
    'new_hash' => $newHash,
    'verify_test' => $verify ? 'OK ✅' : 'FAIL ❌',
    'copy_this_hash' => $newHash
]);
?>
