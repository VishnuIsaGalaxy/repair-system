<?php
/**
 * ผู้แจ้งยืนยันรับงานคืน + ให้คะแนนความพึงพอใจ
 */
require_once 'db.php';

$conn = db_init();
$message = '';
$error = '';
$repair = null;

$id = (int) ($_GET['id'] ?? $_POST['repair_id'] ?? 0);
$token = trim($_GET['token'] ?? $_POST['token'] ?? '');

if ($id > 0) {
    $stmt = $conn->prepare('SELECT * FROM repairs WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $repair = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$repair) {
    $conn->close();
    die('ไม่พบรายการแจ้งซ่อม');
}

$tokenOk = !empty($repair['confirm_token']) && hash_equals($repair['confirm_token'], $token);
$canConfirm = $repair['status'] === 'ซ่อมเสร็จสิ้น' && (int) $repair['user_confirmed'] === 0 && $tokenOk;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canConfirm) {
    $rating = (int) ($_POST['rating'] ?? 0);
    $comment = trim($_POST['rating_comment'] ?? '');
    if ($rating < 1 || $rating > 5) {
        $error = 'กรุณาให้คะแนนความพึงพอใจ 1–5 ดาว';
    } else {
        $upd = $conn->prepare('UPDATE repairs SET user_confirmed = 1, confirmed_at = NOW(), rating = ?, rating_comment = ?, updated_at = NOW() WHERE id = ? AND user_confirmed = 0');
        $upd->bind_param('isi', $rating, $comment, $id);
        $upd->execute();
        $upd->close();
        supabase_sync_repair_by_id($conn, $id);
        $message = 'ยืนยันรับงานคืนเรียบร้อยแล้ว ขอบคุณสำหรับคะแนนและความคิดเห็น';
        $stmt = $conn->prepare('SELECT * FROM repairs WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $repair = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $canConfirm = false;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && !$canConfirm) {
    $error = 'ไม่สามารถยืนยันได้ (ลิงก์ไม่ถูกต้อง หรืองานยังไม่เสร็จ / ยืนยันไปแล้ว)';
}

$queue = repair_queue_number($conn, (int) $repair['id'], $repair['created_at']);
$conn->close();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ยืนยันรับงานซ่อมคืน</title>
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', Tahoma, sans-serif; margin: 0; padding: 28px; color: #333; }
        .card { max-width: 520px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 28px; box-shadow: 0 8px 24px rgba(0,0,0,0.08); }
        h1 { font-size: 1.35rem; margin: 0 0 12px; color: #111; }
        p { line-height: 1.6; color: #555; }
        .meta { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px; margin: 16px 0; font-size: 0.95rem; }
        .alert-ok { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; padding: 12px; border-radius: 8px; margin-bottom: 14px; }
        .alert-err { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; padding: 12px; border-radius: 8px; margin-bottom: 14px; }
        label { display: block; font-weight: 600; margin: 12px 0 6px; }
        select, textarea { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; box-sizing: border-box; }
        textarea { min-height: 90px; resize: vertical; }
        button { margin-top: 16px; width: 100%; background: #0f9d58; color: #fff; border: none; padding: 12px; border-radius: 8px; font-weight: 700; cursor: pointer; }
        button:hover { background: #0b7a43; }
        a.back { display: inline-block; margin-top: 16px; color: #0f9d58; font-weight: 600; text-decoration: none; }
        .stars { color: #f59e0b; font-size: 1.2rem; }
    </style>
</head>
<body>
<div class="card">
    <h1>✅ ยืนยันรับงานซ่อมคืน</h1>
    <div class="meta">
        <div><strong>หมายเลขคำขอ:</strong> <?php echo htmlspecialchars($queue); ?></div>
        <div><strong>ผู้แจ้ง:</strong> <?php echo htmlspecialchars($repair['fullname']); ?></div>
        <div><strong>สถานะ:</strong> <?php echo htmlspecialchars($repair['status']); ?></div>
        <?php if ((int) $repair['user_confirmed'] === 1): ?>
            <div><strong>ยืนยันแล้วเมื่อ:</strong> <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($repair['confirmed_at']))); ?> น.</div>
            <?php if (!empty($repair['rating'])): ?>
                <div class="stars">คะแนน: <?php echo str_repeat('★', (int) $repair['rating']) . str_repeat('☆', 5 - (int) $repair['rating']); ?> (<?php echo (int) $repair['rating']; ?>/5)</div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if ($message): ?><div class="alert-ok"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <?php if ($canConfirm): ?>
        <p>กรุณายืนยันว่าได้รับงาน/อุปกรณ์คืนครบแล้ว และให้คะแนนความพึงพอใจต่อการซ่อม</p>
        <form method="POST" action="confirm_repair.php">
            <input type="hidden" name="repair_id" value="<?php echo (int) $repair['id']; ?>">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            <label for="rating">คะแนนความพึงพอใจ *</label>
            <select name="rating" id="rating" required>
                <option value="">-- เลือกคะแนน --</option>
                <option value="5">5 ดาว - ดีเยี่ยม</option>
                <option value="4">4 ดาว - ดี</option>
                <option value="3">3 ดาว - พอใช้</option>
                <option value="2">2 ดาว - ควรปรับปรุง</option>
                <option value="1">1 ดาว - ไม่พอใจ</option>
            </select>
            <label for="rating_comment">ความคิดเห็นเพิ่มเติม (ถ้ามี)</label>
            <textarea name="rating_comment" id="rating_comment" placeholder="เช่น งานเรียบร้อย บริการดี..."></textarea>
            <button type="submit">ยืนยันว่าได้รับงานคืนแล้ว</button>
        </form>
    <?php elseif ((int) $repair['user_confirmed'] === 1): ?>
        <p>รายการนี้ได้รับการยืนยันจากผู้แจ้งแล้ว</p>
    <?php elseif ($repair['status'] !== 'ซ่อมเสร็จสิ้น'): ?>
        <p>ยังไม่สามารถยืนยันได้ เนื่องจากสถานะยังไม่ใช่ «ซ่อมเสร็จสิ้น»</p>
    <?php elseif (!$tokenOk): ?>
        <p>ลิงก์ยืนยันไม่ถูกต้อง กรุณาเปิดจากหน้ารายละเอียดเคสของท่าน</p>
    <?php endif; ?>

    <a class="back" href="view_case.php?id=<?php echo (int) $repair['id']; ?>">← กลับไปดูเคส</a>
</div>
</body>
</html>
