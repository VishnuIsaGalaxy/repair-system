<?php
require_once 'db.php';
$conn = db_init();
$user = 'tnsu.mkm.admin';
$pass = '123456';
$secure_pass = md5($pass);
$stmt = $conn->prepare('SELECT id FROM users WHERE username = ? AND password = ?');
if (!$stmt) {
    echo 'PREPARE_FAILED: ' . $conn->error . "\n";
    exit;
}
$stmt->bind_param('ss', $user, $secure_pass);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo "LOGIN_OK\n";
} else {
    echo "LOGIN_FAILED\n";
}
$stmt->close();
$conn->close();
