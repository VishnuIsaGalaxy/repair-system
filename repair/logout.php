<?php
session_start();
// 1. เคลียร์ค่าตัวแปร Session ทั้งหมด
$_SESSION = array();

// 2. ทำลาย Session ล้างข้อมูลการ Login
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// สั่งให้ระบบวิ่งกลับมาที่โฟลเดอร์โปรเจกต์โดยตรง โดยใช้พาร์ทของ Apache 
header("Location: /repair/");
exit();
?>
