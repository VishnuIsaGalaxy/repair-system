<?php
require_once 'db.php';
require_admin_login();

// 1. ตรวจสอบสิทธิ์ว่าใช่ Admin หรือไม่ (ผ่าน require_admin_login แล้ว)

// 2. ตรวจสอบว่ามีการส่งข้อมูล ID ที่จะลบมาในรูปแบบ Array หรือไม่
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['repair_ids']) && is_array($_POST['repair_ids'])) {
    
    $conn = db_init();
    
    // แปลงข้อมูลทุกตัวใน Array ให้เป็น Integer เพื่อความปลอดภัยสูงสุด (ป้องกัน SQL Injection)
    $repairIds = array_map('intval', $_POST['repair_ids']);
    
    if (!empty($repairIds)) {
        // สร้างเครื่องหมายคำถาม (?,?,?) ตามจำนวน ID ที่ส่งมาลบ
        $placeholders = implode(',', array_fill(0, count($repairIds), '?'));
        
        // ลบข้อมูลจากฐานข้อมูลด้วย Prepared Statement
        $stmt = $conn->prepare("DELETE FROM repairs WHERE id IN ($placeholders)");
        
        if ($stmt) {
            // สร้างประเภทของตัวแปร เช่น 'iii' ตามจำนวน ID
            $types = str_repeat('i', count($repairIds));
            
            // ผูกตัวแปร Array เข้ากับ Statement
            $stmt->bind_param($types, ...$repairIds);
            $stmt->execute();
            $stmt->close();
        }

        // ลบข้อมูลคู่ใน Supabase ด้วย
        supabase_delete_repairs($repairIds);
    }
    
    $conn->close();
}

// 3. หลังจากลบเสร็จ (หรือถ้าไม่มีอะไรส่งมา) ให้ดีดกลับไปหน้า admin.php ทันที หน้าจอจะไม่ขาวแล้วครับ
header("Location: admin.php");
exit();
?>