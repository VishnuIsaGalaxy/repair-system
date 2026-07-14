<?php
require_once 'db.php';
require_admin_login();

$conn = db_init();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $allowed = repair_statuses();

    if ($id > 0 && in_array($status, $allowed, true)) {
        $stmt = $conn->prepare("UPDATE repairs SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: view_case.php?id=$id&from=admin&success=1");
    exit();
}

header('Location: admin.php');
exit();
