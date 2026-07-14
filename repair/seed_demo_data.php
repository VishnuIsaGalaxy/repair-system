<?php
require_once 'db.php';

$conn = db_init();

// ตรวจสอบว่ามีข้อมูลแล้วหรือไม่ เพื่อไม่ให้ใส่ซ้ำซ้อน
$countResult = $conn->query("SELECT COUNT(*) AS total FROM repairs");
$countRow = $countResult ? $countResult->fetch_assoc() : null;
$hasData = $countRow && isset($countRow['total']) && (int)$countRow['total'] > 0;

if ($hasData) {
    echo "ระบบพบข้อมูลเคสอยู่แล้ว จำนวนทั้งหมด: " . (int)$countRow['total'] . " เคส<br>";
    echo "หากต้องการเติมข้อมูลใหม่ ให้ลบข้อมูลจากตาราง repairs ก่อน หรือแก้สคริปต์นี้ตามต้องการ.";
    exit;
}

$demoCases = [
    [
        'fullname' => 'นายสมชาย ใจดี',
        'booking_time' => date('H:i:s', strtotime('+1 hour')),
        'building' => 'อาคารเรียนรวมครุศาสตร์',
        'floor' => 'ชั้น 3',
        'room' => 'ห้อง 302',
        'details' => 'ไฟสว่างไม่ติดที่ทางเข้า และปลั๊กไฟใช้งานไม่ได้',
        'status' => 'รอตรวจสอบ',
    ],
    [
        'fullname' => 'นางสาวปทุมมา แก้วใส',
        'booking_time' => date('H:i:s', strtotime('+2 hour')),
        'building' => 'อาคารสำนักงานคณบดี',
        'floor' => 'ชั้น 1',
        'room' => 'ห้องประชุม 101',
        'details' => 'แอร์เย็นมากไป และมีน้ำหยดลงจากฝ้าเพดาน',
        'status' => 'กำลังดำเนินการ',
    ],
    [
        'fullname' => 'นายธนพงศ์ สวัสดิ์',
        'booking_time' => date('H:i:s', strtotime('+3 hour')),
        'building' => 'อาคารเรียนรวมครุศาสตร์',
        'floor' => 'ชั้น 2',
        'room' => 'โถงกลาง',
        'details' => 'ประตูทางออกฉุกเฉินล็อกไม่แน่น และมือจับหลวม',
        'status' => 'ซ่อมเสร็จสิ้น',
    ],
];

$stmt = $conn->prepare("INSERT INTO repairs (fullname, booking_time, building, floor, room, details, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
if (!$stmt) {
    die('เตรียมคำสั่งไม่สำเร็จ: ' . $conn->error);
}

foreach ($demoCases as $case) {
    $stmt->bind_param(
        'sssssss',
        $case['fullname'],
        $case['booking_time'],
        $case['building'],
        $case['floor'],
        $case['room'],
        $case['details'],
        $case['status']
    );
    $stmt->execute();
}

$stmt->close();
$conn->close();

echo "เพิ่มข้อมูลตัวอย่างเรียบร้อยแล้ว 3 เคส\n";
echo "<br><a href=\"index.php\">กลับไปที่หน้าหลัก</a> | <a href=\"admin.php\">ไปยังแดชบอร์ดเจ้าหน้าที่</a>";
