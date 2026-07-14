<?php
require_once 'db.php';
require_admin_login();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: admin.php");
    exit();
}

$repair_id = (int) ($_POST['repair_id'] ?? 0);
$status = $_POST['status'] ?? '';
$reject_reason = trim($_POST['reject_reason'] ?? '');
$allowedStatuses = repair_statuses();

if ($repair_id <= 0 || !in_array($status, $allowedStatuses, true)) {
    header("Location: admin.php");
    exit();
}

$conn = db_init();
$afterImagePath = repair_save_upload('after_image', 'after', $repair_id);

if ($status !== 'ไม่อนุมัติ/ตีกลับ') {
    $reject_reason = null;
}

if ($afterImagePath) {
    $stmt = $conn->prepare("UPDATE repairs SET status = ?, after_image = ?, reject_reason = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param('sssi', $status, $afterImagePath, $reject_reason, $repair_id);
} else {
    $stmt = $conn->prepare("UPDATE repairs SET status = ?, reject_reason = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param('ssi', $status, $reject_reason, $repair_id);
}
$stmt->execute();
$stmt->close();

// เมื่อซ่อมเสร็จ ถ้ายังไม่มี confirm_token ให้สร้างใหม่
if ($status === 'ซ่อมเสร็จสิ้น') {
    $tok = $conn->prepare("SELECT confirm_token FROM repairs WHERE id = ?");
    $tok->bind_param('i', $repair_id);
    $tok->execute();
    $row = $tok->get_result()->fetch_assoc();
    $tok->close();
    if (empty($row['confirm_token'])) {
        $token = bin2hex(random_bytes(16));
        $upd = $conn->prepare("UPDATE repairs SET confirm_token = ? WHERE id = ?");
        $upd->bind_param('si', $token, $repair_id);
        $upd->execute();
        $upd->close();
    }
}

supabase_sync_repair_by_id($conn, $repair_id);

$conn->close();

header('Location: admin.php?updated=1');
exit();
