<?php
require_once 'db.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit();
}

$conn = db_init();

$fullname = trim($_POST['fullname'] ?? '');
$booking_date = $_POST['booking_date'] ?? null;
$booking_time = $_POST['booking_time'] ?? '';
$building = $_POST['building'] ?? '';
$floor = $_POST['floor'] ?? '';
$room = trim($_POST['room'] ?? '');
$details = trim($_POST['details'] ?? '');
$confirmToken = bin2hex(random_bytes(16));

if ($booking_date === '') {
    $booking_date = null;
}

$stmt = $conn->prepare("INSERT INTO repairs (fullname, booking_date, booking_time, building, floor, room, details, confirm_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssssss", $fullname, $booking_date, $booking_time, $building, $floor, $room, $details, $confirmToken);
$stmt->execute();
$repairId = (int) $stmt->insert_id;
$stmt->close();

// อัปโหลดรูปหลังได้ id แล้ว ตั้งชื่อเป็น {id}-before-{time}.ext
$imagePath = repair_save_upload('repair_image', 'before', $repairId);
if ($imagePath) {
    $upd = $conn->prepare("UPDATE repairs SET image = ? WHERE id = ?");
    $upd->bind_param('si', $imagePath, $repairId);
    $upd->execute();
    $upd->close();
}

$queueNumber = repair_queue_number($conn, $repairId);

// ซิงก์ไป Supabase (ถ้าเปิดไว้)
supabase_sync_repair_by_id($conn, $repairId);

// แจ้งเตือน LINE กลุ่มช่างทันที
line_notify_new_repair($conn, $repairId);

$conn->close();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta http-equiv="refresh" content="3;url=index.php">
    <meta charset="UTF-8">
    <title>แจ้งซ่อมสำเร็จ</title>
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 40px; }
        .success-card { max-width: 520px; margin: 0 auto; background: white; border-radius: 12px; padding: 28px; box-shadow: 0 8px 24px rgba(0,0,0,0.08); }
        .success-card h2 { color: #218838; margin-bottom: 12px; }
        .success-card p { color: #444; line-height: 1.6; }
        .queue-num { font-size: 36px; color: #218838; font-weight: bold; margin: 18px 0; }
        .success-card a { display: inline-block; margin-top: 20px; background: #00a65a; color: white; text-decoration: none; padding: 12px 18px; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="success-card">
        <h2>🎉 ส่งคำขอเรียบร้อยแล้ว!</h2>
        <p>ขอบคุณสำหรับการแจ้งซ่อม ระบบได้บันทึกคำขอของคุณเรียบร้อยแล้ว และแจ้งเตือนกลุ่มช่างแล้ว</p>
        <div class="queue-num">หมายเลขคำขอ: <?php echo htmlspecialchars($queueNumber); ?></div>
        <p><strong>ชื่อผู้แจ้ง:</strong> <?php echo htmlspecialchars($fullname); ?></p>
        <p><strong>สถานะเบื้องต้น:</strong> รอตรวจสอบ</p>
        <a href="javascript:void(0);" onclick="window.location.href='index.php';">กลับหน้าหลัก</a>
    </div>
</body>
</html>
