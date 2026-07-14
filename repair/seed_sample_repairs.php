<?php
require_once 'db.php';

$conn = db_init();

$buildings = [
    'อาคารเรียนรวมคณะครุศาสตร์',
    'อาคารเรียนรวมวิทยาศาสตร์',
    'อาคารอำนวยการ',
    'อาคารกีฬา',
    'อาคารวิจัย'
];

$floors = ['ชั้น 1', 'ชั้น 2', 'ชั้น 3', 'ชั้น 4'];
$rooms = ['ห้อง 101', 'ห้อง 102', 'ห้อง 203', 'ห้อง 304', 'ห้อง 415'];
$names = ['นายสมชาย ใจดี', 'นางสาวสมหญิง แสนสุข', 'นายอนันต์ อ่อนโยน', 'นางสาวพิมพ์ใจ ภักดี', 'นายวรยุทธ บุญมา'];
$details = [
    'คอมพิวเตอร์ไม่ติดไฟเปิดเครื่องไม่ได้',
    'โปรเจคเตอร์ภาพเบลอและเสียงไม่มี',
    'อินเทอร์เน็ตช้าไม่สามารถเชื่อมต่อได้',
    'เครื่องปรับอากาศไม่เย็น มีเสียงดัง',
    'ลำโพงในห้องเรียนไม่มีเสียง'
];
$times = ['09:00:00', '10:30:00', '13:00:00', '14:30:00', '16:00:00'];
$statusOptions = ['รอตรวจสอบ', 'กำลังดำเนินการ', 'ซ่อมเสร็จสิ้น'];

$year = date('Y');
$casesToAdd = rand(20, 40);

$insert = $conn->prepare("INSERT INTO repairs (fullname, booking_time, building, floor, room, details, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

for ($i = 0; $i < $casesToAdd; $i++) {
    $fullname = $names[array_rand($names)];
    $booking_time = $times[array_rand($times)];
    $building = $buildings[array_rand($buildings)];
    $floor = $floors[array_rand($floors)];
    $room = $rooms[array_rand($rooms)];
    $detailsText = $details[array_rand($details)];
    $status = $statusOptions[array_rand($statusOptions)];

    $month = rand(1, 12);
    $day = rand(1, 28);
    $hour = rand(8, 17);
    $minute = rand(0, 59);
    $second = rand(0, 59);
    $created_at = sprintf('%04d-%02d-%02d %02d:%02d:%02d', $year, $month, $day, $hour, $minute, $second);

    $insert->bind_param('ssssssss', $fullname, $booking_time, $building, $floor, $room, $detailsText, $status, $created_at);
    $insert->execute();
}

$insert->close();
$conn->close();
if (isset($_GET['redirect']) && $_GET['redirect'] === 'admin') {
    // Redirect back to admin with seeded flag and count
    header('Location: admin.php?seeded=1&added=' . intval($casesToAdd));
    exit();
} else {
    echo "เพิ่มเคสตัวอย่าง $casesToAdd รายการเรียบร้อย\n";
}
