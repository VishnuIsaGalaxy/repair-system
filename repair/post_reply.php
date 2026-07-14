<?php
require_once 'db.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php');
    exit();
}

$repairId = (int) ($_POST['repair_id'] ?? 0);
$message = trim($_POST['message'] ?? '');
$adminUser = trim($_SESSION['admin_user'] ?? 'เจ้าหน้าที่ IT');

if ($repairId <= 0 || $message === '') {
    header('Location: admin.php');
    exit();
}

$conn = db_init();

$check = $conn->prepare('SELECT id FROM repairs WHERE id = ?');
$check->bind_param('i', $repairId);
$check->execute();
$check->store_result();
if ($check->num_rows === 0) {
    $check->close();
    $conn->close();
    header('Location: admin.php');
    exit();
}
$check->close();

$imagePath = repair_save_upload('reply_image', 'reply', $repairId);

$stmt = $conn->prepare('INSERT INTO repair_replies (repair_id, author_name, author_type, message, image) VALUES (?, ?, ?, ?, ?)');
$authorType = 'admin';
$stmt->bind_param('issss', $repairId, $adminUser, $authorType, $message, $imagePath);
$stmt->execute();
$stmt->close();
$conn->close();

header('Location: view_case.php?id=' . $repairId . '&from=admin&replied=1');
exit();
