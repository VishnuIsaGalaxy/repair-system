<?php
/**
 * ซิงก์ข้อมูลแจ้งซ่อมที่มีอยู่แล้วจาก MySQL → Supabase
 * (ใช้ครั้งเดียวหลังตั้งค่า config_supabase.php)
 */
require_once 'db.php';
require_admin_login();

$conn = db_init();
$enabled = supabase_enabled();
$done = 0;
$failed = 0;
$imagesUploaded = 0;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $enabled) {
    $result = $conn->query('SELECT * FROM repairs ORDER BY id ASC');
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // พยายามอัปโหลดรูปที่ยังเป็น path ท้องถิ่น
            $changed = false;
            foreach (['image', 'after_image'] as $field) {
                if (!empty($row[$field]) && !preg_match('#^https?://#i', $row[$field])) {
                    $public = supabase_upload_image($row[$field], basename($row[$field]));
                    if ($public) {
                        $row[$field] = $public;
                        $changed = true;
                        $imagesUploaded++;
                    }
                }
            }
            if ($changed) {
                $upd = $conn->prepare('UPDATE repairs SET image = ?, after_image = ? WHERE id = ?');
                $upd->bind_param('ssi', $row['image'], $row['after_image'], $row['id']);
                $upd->execute();
                $upd->close();
            }
            if (supabase_upsert_repair($row)) {
                $done++;
            } else {
                $failed++;
            }
        }
        $result->free();
    }
    $message = "ซิงก์เสร็จแล้ว: สำเร็จ {$done} รายการ, ล้มเหลว {$failed} รายการ, อัปโหลดรูป {$imagesUploaded} ไฟล์";
}

$config = supabase_config();
$totalLocal = 0;
$c = $conn->query('SELECT COUNT(*) AS c FROM repairs');
if ($c) {
    $totalLocal = (int) ($c->fetch_assoc()['c'] ?? 0);
    $c->free();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ซิงก์ไป Supabase</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #f4f6f9; margin: 0; padding: 28px; }
        .card { max-width: 640px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 24px; box-shadow: 0 8px 24px rgba(0,0,0,.08); }
        h1 { margin-top: 0; font-size: 1.3rem; }
        .ok { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px; }
        .warn { background: #fef3c7; color: #92400e; padding: 12px; border-radius: 8px; }
        .meta { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; margin: 14px 0; font-size: .92rem; }
        button { background: #0f9d58; color: #fff; border: none; padding: 12px 18px; border-radius: 8px; font-weight: 700; cursor: pointer; }
        button:disabled { background: #94a3b8; cursor: not-allowed; }
        a { color: #0f9d58; font-weight: 600; text-decoration: none; }
        code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; }
    </style>
</head>
<body>
<div class="card">
    <h1>☁️ ซิงก์ข้อมูลไป Supabase</h1>
    <p>ระบบหลักยังใช้ MySQL บนเครื่อง — เมื่อเปิด Supabase แล้ว ข้อมูลใหม่จะซิงก์อัตโนมัติ หน้านี้ใช้ดันข้อมูลเก่าทั้งหมดขึ้นคลาวด์</p>

    <div class="meta">
        <div>สถานะ: <?php echo $enabled ? '✅ เปิดใช้งานแล้ว' : '⚠️ ยังปิดอยู่ / ยังไม่ใส่คีย์'; ?></div>
        <div>จำนวนใน MySQL: <strong><?php echo $totalLocal; ?></strong> รายการ</div>
        <div>Project URL: <code><?php echo htmlspecialchars($config['url'] ?: '(ว่าง)'); ?></code></div>
        <div>ตาราง: <code><?php echo htmlspecialchars($config['table'] ?? 'repairs'); ?></code></div>
        <div>Bucket: <code><?php echo htmlspecialchars($config['bucket'] ?? 'repair-images'); ?></code></div>
    </div>

    <?php if ($message): ?>
        <div class="ok" style="margin-bottom:14px;"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if (!$enabled): ?>
        <div class="warn">
            ไปแก้ไฟล์ <code>config_supabase.php</code> ใส่ URL + service_role_key แล้วตั้ง <code>enabled = true</code>
            และรัน <code>supabase_schema.sql</code> ใน SQL Editor ของ Supabase ก่อน
        </div>
    <?php else: ?>
        <form method="POST" onsubmit="return confirm('ซิงก์ข้อมูลทั้งหมดไป Supabase ตอนนี้?');">
            <button type="submit">เริ่มซิงก์ทั้งหมด</button>
        </form>
    <?php endif; ?>

    <p style="margin-top:18px;"><a href="admin.php">← กลับแดชบอร์ด</a></p>
</div>
</body>
</html>
