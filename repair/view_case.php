<?php
session_start();
require_once 'db.php';

$conn = db_init();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$fromAdmin = isset($_GET['from']) && $_GET['from'] === 'admin';
$replied = isset($_GET['replied']) && $_GET['replied'] === '1';

$stmt = $conn->prepare('SELECT * FROM repairs WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$request = $result->fetch_assoc();
$stmt->close();

if (!$request) {
    $conn->close();
    die('ไม่พบข้อมูลเคสนี้');
}

$displayQueue = repair_queue_number($conn, (int) $request['id'], $request['created_at']);

$isAdmin = (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0)
    || (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
$adminUser = htmlspecialchars($_SESSION['admin_user'] ?? 'เจ้าหน้าที่ IT');

$replies = [];
$replyStmt = $conn->prepare('SELECT * FROM repair_replies WHERE repair_id = ? ORDER BY created_at ASC');
$replyStmt->bind_param('i', $id);
$replyStmt->execute();
$replyResult = $replyStmt->get_result();
while ($row = $replyResult->fetch_assoc()) {
    $replies[] = $row;
}
$replyStmt->close();
$conn->close();

$beforeImage = repair_image_url($request['image'] ?? '');
$afterImage = repair_image_url($request['after_image'] ?? '');
$statusClass = repair_badge_class($request['status']);
$backUrl = ($isAdmin || $fromAdmin) ? 'admin.php' : 'index.php';
$backLabel = ($isAdmin || $fromAdmin) ? '← กลับแดชบอร์ดแอดมิน' : '← กลับสู่หน้าหลัก';
$initial = mb_substr($request['fullname'], 0, 1, 'UTF-8');
$confirmUrl = '';
if ($request['status'] === 'ซ่อมเสร็จสิ้น' && (int) ($request['user_confirmed'] ?? 0) === 0 && !empty($request['confirm_token'])) {
    $confirmUrl = 'confirm_repair.php?id=' . (int) $request['id'] . '&token=' . urlencode($request['confirm_token']);
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เคส #<?php echo (int) $request['id']; ?> - รายละเอียดการแจ้งซ่อม</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #f0f2f5; font-family: 'Segoe UI', Tahoma, sans-serif; color: #1c1e21; padding: 20px; }
        .page-wrap { max-width: 680px; margin: 0 auto; }
        .top-nav { margin-bottom: 16px; }
        .top-nav a { color: #0f9d58; text-decoration: none; font-weight: 600; }
        .top-nav a:hover { text-decoration: underline; }
        .post-card, .comments-card, .feedback-card {
            background: #fff; border-radius: 12px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1); margin-bottom: 16px;
        }
        .post-header { padding: 16px 16px 0; display: flex; gap: 12px; align-items: center; }
        .avatar {
            width: 48px; height: 48px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 1.2rem; color: #fff; flex-shrink: 0;
        }
        .avatar.user { background: linear-gradient(135deg, #0f9d58, #0b7541); }
        .avatar.admin { background: linear-gradient(135deg, #1877f2, #0d5bb5); }
        .post-meta h2 { font-size: 1rem; font-weight: 700; margin-bottom: 2px; }
        .post-meta small { color: #65676b; font-size: 0.85rem; }
        .post-body { padding: 12px 16px 16px; }
        .post-text { font-size: 1rem; line-height: 1.5; margin-bottom: 12px; white-space: pre-wrap; }
        .post-location { color: #65676b; font-size: 0.9rem; margin-bottom: 12px; }
        .post-image { width: 100%; border-radius: 8px; border: 1px solid #e4e6eb; margin-top: 8px; }
        .badge {
            display: inline-block; padding: 4px 10px; border-radius: 999px;
            font-size: 0.8rem; font-weight: 700; margin-top: 6px;
        }
        .badge-waiting { background: #fef3c7; color: #92400e; }
        .badge-process { background: #dbeafe; color: #1e40af; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-parts { background: #ede9fe; color: #5b21b6; }
        .badge-reject { background: #ffedd5; color: #9a3412; }
        .badge-cancel { background: #e2e8f0; color: #475569; }
        .section-title {
            padding: 12px 16px; border-bottom: 1px solid #e4e6eb;
            font-weight: 700; color: #050505;
        }
        .comment-list { padding: 8px 12px; }
        .comment { display: flex; gap: 10px; padding: 8px 4px; }
        .comment .avatar { width: 36px; height: 36px; font-size: 0.95rem; }
        .comment-bubble {
            background: #f0f2f5; border-radius: 18px;
            padding: 10px 14px; max-width: calc(100% - 50px);
        }
        .comment-bubble.admin { background: #e7f3ff; }
        .comment-author { font-weight: 700; font-size: 0.88rem; margin-bottom: 2px; }
        .comment-author.admin { color: #1877f2; }
        .comment-text { font-size: 0.95rem; line-height: 1.45; white-space: pre-wrap; }
        .comment-time { font-size: 0.75rem; color: #65676b; margin-top: 4px; }
        .comment-img { max-width: 100%; border-radius: 8px; margin-top: 8px; border: 1px solid #ddd; }
        .no-comments { color: #65676b; padding: 16px; text-align: center; font-size: 0.92rem; }
        .reply-box { padding: 12px 16px 16px; border-top: 1px solid #e4e6eb; }
        .reply-box h3 { font-size: 0.95rem; margin-bottom: 10px; color: #050505; }
        .reply-form textarea {
            width: 100%; min-height: 90px; border: 1px solid #ccd0d5;
            border-radius: 12px; padding: 12px; font-size: 0.95rem;
            resize: vertical; font-family: inherit;
        }
        .reply-form textarea:focus { outline: none; border-color: #1877f2; }
        .reply-actions { display: flex; gap: 10px; align-items: center; margin-top: 10px; flex-wrap: wrap; }
        .reply-actions input[type="file"] { font-size: 0.85rem; }
        .btn-reply {
            background: #1877f2; color: #fff; border: none;
            padding: 10px 18px; border-radius: 8px; font-weight: 700;
            cursor: pointer; margin-left: auto;
        }
        .btn-reply:hover { background: #166fe5; }
        .alert-success {
            background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0;
            padding: 12px 16px; border-radius: 10px; margin-bottom: 14px; font-size: 0.92rem;
        }
        .admin-hint {
            background: #fff8e1; border: 1px solid #ffe082; color: #795548;
            padding: 10px 14px; border-radius: 10px; margin-bottom: 14px; font-size: 0.88rem;
        }
        .compare-grid {
            display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 12px;
        }
        .compare-grid .label { color: #65676b; font-size: 0.85rem; margin-bottom: 6px; font-weight: 600; }
        .reject-note {
            background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412;
            padding: 12px 14px; border-radius: 10px; margin: 12px 0; font-size: 0.92rem;
        }
        .feedback-card { padding: 16px; }
        .btn-confirm {
            display: inline-block; margin-top: 10px; background: #0f9d58; color: #fff;
            text-decoration: none; padding: 12px 18px; border-radius: 8px; font-weight: 700;
        }
        .btn-confirm:hover { background: #0b7a43; }
        .stars { color: #f59e0b; font-size: 1.1rem; }
        @media (max-width: 600px) { .compare-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="page-wrap">
    <div class="top-nav">
        <a href="<?php echo htmlspecialchars($backUrl); ?>"><?php echo $backLabel; ?></a>
    </div>

    <?php if ($replied): ?>
        <div class="alert-success">✅ ตอบกลับผู้แจ้งเรียบร้อยแล้ว</div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
        <div class="admin-hint">🛠️ โหมดเจ้าหน้าที่ — ตอบกลับผู้แจ้งได้ด้านล่าง เหมือนคอมเมนต์ในโพสต์</div>
    <?php endif; ?>

    <div class="post-card">
        <div class="post-header">
            <div class="avatar user"><?php echo htmlspecialchars($initial); ?></div>
            <div class="post-meta">
                <h2><?php echo htmlspecialchars($request['fullname']); ?></h2>
                <small>
                    แจ้งเมื่อ <?php echo date('d/m/Y H:i', strtotime($request['created_at'])); ?> น.
                    · หมายเลขคำขอ: <?php echo $displayQueue; ?>
                </small>
                <div><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($request['status']); ?></span></div>
            </div>
        </div>
        <div class="post-body">
            <div class="post-text"><?php echo nl2br(htmlspecialchars($request['details'])); ?></div>
            <div class="post-location">
               📍 <?php echo htmlspecialchars($request['building'] . ' / ' . $request['floor'] . ' / ' . $request['room']); ?>
                <br>
                📅 วันที่นัดหมาย: <?php echo !empty($request['booking_date']) ? date('d/m/Y', strtotime($request['booking_date'])) : 'ไม่ได้ระบุ'; ?>
                · เวลาสะดวก: <?php echo htmlspecialchars(substr($request['booking_time'], 0, 5)); ?> น.
            </div>

            <?php if ($request['status'] === 'ไม่อนุมัติ/ตีกลับ' && !empty($request['reject_reason'])): ?>
                <div class="reject-note">
                    <strong>เหตุผลตีกลับ:</strong>
                    <?php echo nl2br(htmlspecialchars($request['reject_reason'])); ?>
                </div>
            <?php endif; ?>

            <div class="compare-grid">
                <div>
                    <div class="label">ก่อนซ่อม (Before)</div>
                    <?php if ($beforeImage): ?>
                        <img src="<?php echo htmlspecialchars($beforeImage); ?>" class="post-image" alt="ก่อนซ่อม">
                    <?php else: ?>
                        <p style="color:#999;font-size:0.9rem;">ไม่มีรูปภาพแนบจากผู้แจ้ง</p>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="label">หลังซ่อม (After)</div>
                    <?php if ($afterImage): ?>
                        <img src="<?php echo htmlspecialchars($afterImage); ?>" class="post-image" alt="หลังซ่อม">
                    <?php else: ?>
                        <p style="color:#999;font-size:0.9rem;">ยังไม่ได้อัปโหลดรูปผลการซ่อม</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($request['status'] === 'ซ่อมเสร็จสิ้น'): ?>
        <div class="feedback-card">
            <?php if ((int) ($request['user_confirmed'] ?? 0) === 1): ?>
                <strong>✅ ผู้แจ้งยืนยันรับงานคืนแล้ว</strong>
                <div style="margin-top:8px;color:#555;font-size:0.92rem;">
                    เมื่อ <?php echo !empty($request['confirmed_at']) ? date('d/m/Y H:i', strtotime($request['confirmed_at'])) . ' น.' : '-'; ?>
                    <?php if (!empty($request['rating'])): ?>
                        <div class="stars" style="margin-top:6px;"><?php echo str_repeat('★', (int) $request['rating']) . str_repeat('☆', 5 - (int) $request['rating']); ?> (<?php echo (int) $request['rating']; ?>/5)</div>
                    <?php endif; ?>
                    <?php if (!empty($request['rating_comment'])): ?>
                        <div style="margin-top:6px;"><?php echo nl2br(htmlspecialchars($request['rating_comment'])); ?></div>
                    <?php endif; ?>
                </div>
            <?php elseif ($confirmUrl && !$isAdmin): ?>
                <strong>งานซ่อมเสร็จแล้ว — กรุณายืนยันว่ารับงานคืนแล้ว</strong>
                <p style="margin-top:8px;color:#555;font-size:0.92rem;">เพื่อปิดงานอย่างถูกต้อง และช่วยให้คะแนนความพึงพอใจ</p>
                <a class="btn-confirm" href="<?php echo htmlspecialchars($confirmUrl); ?>">ยืนยันรับงานคืน / ให้คะแนน</a>
            <?php elseif ($confirmUrl && $isAdmin): ?>
                <strong>⏳ รอผู้แจ้งยืนยันรับงานคืน</strong>
                <p style="margin-top:8px;color:#555;font-size:0.92rem;">ลิงก์ยืนยันสำหรับผู้แจ้ง:</p>
                <code style="font-size:0.8rem;word-break:break-all;"><?php echo htmlspecialchars($confirmUrl); ?></code>
            <?php else: ?>
                <strong>⏳ รอผู้แจ้งยืนยันรับงานคืน</strong>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="comments-card">
        <div class="section-title">💬 การตอบกลับจากเจ้าหน้าที่ (<?php echo count($replies); ?>)</div>
        <div class="comment-list">
            <?php if (empty($replies)): ?>
                <div class="no-comments">ยังไม่มีการตอบกลับ — เจ้าหน้าที่จะแจ้งความคืบหน้าที่นี่</div>
            <?php else: ?>
                <?php foreach ($replies as $reply): ?>
                    <?php
                    $replyInitial = mb_substr($reply['author_name'], 0, 1, 'UTF-8');
                    $replyImg = repair_image_url($reply['image'] ?? '');
                    ?>
                    <div class="comment">
                        <div class="avatar admin"><?php echo htmlspecialchars($replyInitial); ?></div>
                        <div class="comment-bubble admin">
                            <div class="comment-author admin"><?php echo htmlspecialchars($reply['author_name']); ?> · เจ้าหน้าที่ IT</div>
                            <div class="comment-text"><?php echo nl2br(htmlspecialchars($reply['message'])); ?></div>
                            <?php if ($replyImg): ?>
                                <img src="<?php echo htmlspecialchars($replyImg); ?>" class="comment-img" alt="รูปแนบ">
                            <?php endif; ?>
                            <div class="comment-time"><?php echo date('d/m/Y H:i', strtotime($reply['created_at'])); ?> น.</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($isAdmin): ?>
            <div class="reply-box">
                <h3>✍️ เขียนตอบกลับผู้แจ้ง</h3>
                <form class="reply-form" action="post_reply.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="repair_id" value="<?php echo (int) $request['id']; ?>">
                    <textarea name="message" placeholder="พิมพ์ข้อความตอบกลับ เช่น รับเรื่องแล้ว กำลังดำเนินการ..." required></textarea>
                    <div class="reply-actions">
                        <input type="file" name="reply_image" accept="image/*">
                        <button type="submit" class="btn-reply">ส่งคำตอบ</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
