<?php
session_start();
require_once 'db.php';

$conn = db_init();
$errors = [];
$success = false;
$username = trim($_POST['username'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPass = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($username === '' || $newPass === '' || $confirm === '') {
        $errors[] = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    }
    if ($newPass !== $confirm) {
        $errors[] = 'รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน';
    }
    if (strlen($newPass) < 6) {
        $errors[] = 'รหัสผ่านต้องมีความยาวอย่างน้อย 6 ตัวอักษร';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 0) {
            $errors[] = 'ไม่พบชื่อผู้ใช้งานนี้ในระบบ กรุณาตรวจสอบอีกครั้ง';
            $stmt->close();
        } else {
            $stmt->close();
            $securePass = md5($newPass);
            $update = $conn->prepare('UPDATE users SET password = ? WHERE username = ?');
            $update->bind_param('ss', $securePass, $username);
            if ($update->execute()) {
                $success = true;
            } else {
                $errors[] = 'ไม่สามารถอัปเดตรหัสผ่านได้ กรุณาลองใหม่อีกครั้ง';
            }
            $update->close();
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รีเซ็ตรหัสผ่านเจ้าหน้าที่ IT</title>
    <style>
        body { background-color: #f4f6f9; font-family: sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
        .reset-card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 420px; }
        .reset-card h3 { margin-bottom: 12px; color: #333; text-align: center; }
        .reset-note { color: #555; font-size: 0.92rem; margin-bottom: 18px; text-align: center; line-height: 1.5; }
        .form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
        .form-group label { font-size: 0.92rem; font-weight: bold; color: #4b5563; }
        input[type="text"], input[type="password"] { padding: 10px; border: 1px solid #ccc; border-radius: 4px; outline: none; width: 100%; }
        input:focus { border-color: #f59e0b; }
        .btn-submit { background: #f59e0b; color: white; border: none; padding: 12px; border-radius: 4px; font-weight: bold; width: 100%; cursor: pointer; margin-top: 6px; }
        .btn-submit:hover { background: #d97706; }
        .btn-login { display: inline-block; margin-top: 14px; width: 100%; text-align: center; padding: 12px 0; color: #00a65a; border: 1px solid #00a65a; border-radius: 4px; text-decoration: none; font-weight: 600; }
        .btn-login:hover { background: #e8f8f2; }
        .btn-home { display: inline-block; margin-top: 8px; width: 100%; text-align: center; padding: 12px 0; color: #0a74e4; border: 1px solid #0a74e4; border-radius: 4px; text-decoration: none; font-weight: 600; }
        .btn-home:hover { background: #eff6ff; }
        .alert { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; padding: 14px; border-radius: 6px; margin-bottom: 16px; }
        .alert ul { margin: 0; padding-left: 18px; }
        .success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; padding: 14px; border-radius: 6px; margin-bottom: 16px; line-height: 1.6; }
        .field-error { color: #dc2626; font-size: 0.82rem; margin-top: 2px; display: none; }
        .field-error.show { display: block; }
        input.input-error { border-color: #dc2626; background: #fef2f2; }
        input.input-ok { border-color: #16a34a; }
        .btn-submit:disabled { background: #d1d5db; cursor: not-allowed; }
        .match-hint { font-size: 0.82rem; margin-top: 4px; }
        .match-hint.ok { color: #16a34a; }
        .match-hint.bad { color: #dc2626; }
    </style>
</head>
<body>
    <div class="reset-card">
        <h3>🔑 รีเซ็ตรหัสผ่านเจ้าหน้าที่</h3>
        <p class="reset-note">สำหรับเจ้าหน้าที่ IT ที่มีบัญชีในระบบแล้ว<br>กรอกชื่อผู้ใช้งานและตั้งรหัสผ่านใหม่</p>

        <?php if (!empty($errors)): ?>
            <div class="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success">
                รีเซ็ตรหัสผ่านสำหรับ <strong><?php echo htmlspecialchars($username); ?></strong> เรียบร้อยแล้ว<br>
                กรุณาเข้าสู่ระบบด้วยรหัสผ่านใหม่
            </div>
            <a href="login.php" class="btn-login">ไปหน้าเข้าสู่ระบบ</a>
        <?php else: ?>
            <form id="reset-form" action="reset_admin_password.php" method="POST" novalidate>
                <div class="form-group">
                    <label>Username (ที่มีในระบบ)</label>
                    <input type="text" id="username" name="username" required placeholder="ชื่อผู้ใช้งาน" value="<?php echo htmlspecialchars($username); ?>">
                </div>
                <div class="form-group">
                    <label>รหัสผ่านใหม่</label>
                    <input type="password" id="new_password" name="new_password" required placeholder="อย่างน้อย 6 ตัวอักษร" minlength="6">
                    <span class="field-error" id="length-error">รหัสผ่านต้องมีความยาวอย่างน้อย 6 ตัวอักษร</span>
                </div>
                <div class="form-group">
                    <label>ยืนยันรหัสผ่านใหม่</label>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="พิมพ์รหัสผ่านอีกครั้ง" minlength="6">
                    <span class="field-error show" id="match-error">รหัสผ่านและยืนยันรหัสผ่านต้องตรงกัน</span>
                    <span class="match-hint" id="match-hint"></span>
                </div>
                <button type="submit" id="submit-btn" class="btn-submit" disabled>บันทึกรหัสผ่านใหม่</button>
            </form>
            <script>
            (function () {
                const form = document.getElementById('reset-form');
                const newPass = document.getElementById('new_password');
                const confirmPass = document.getElementById('confirm_password');
                const username = document.getElementById('username');
                const submitBtn = document.getElementById('submit-btn');
                const matchError = document.getElementById('match-error');
                const lengthError = document.getElementById('length-error');
                const matchHint = document.getElementById('match-hint');

                function validate() {
                    const userOk = username.value.trim() !== '';
                    const passLen = newPass.value.length;
                    const lenOk = passLen >= 6;
                    const confirmLen = confirmPass.value.length;
                    const matchOk = newPass.value === confirmPass.value && confirmLen > 0;

                    lengthError.classList.toggle('show', passLen > 0 && !lenOk);
                    newPass.classList.toggle('input-error', passLen > 0 && !lenOk);
                    newPass.classList.toggle('input-ok', lenOk);

                    const showMismatch = confirmLen > 0 && !matchOk;
                    matchError.classList.toggle('show', showMismatch);
                    confirmPass.classList.toggle('input-error', showMismatch);
                    confirmPass.classList.toggle('input-ok', matchOk);

                    if (confirmLen === 0) {
                        matchHint.textContent = '';
                        matchHint.className = 'match-hint';
                    } else if (matchOk) {
                        matchHint.textContent = '✓ รหัสผ่านตรงกัน';
                        matchHint.className = 'match-hint ok';
                    } else {
                        matchHint.textContent = '✗ รหัสผ่านไม่ตรงกัน';
                        matchHint.className = 'match-hint bad';
                    }

                    submitBtn.disabled = !(userOk && lenOk && matchOk);
                }

                [username, newPass, confirmPass].forEach(function (el) {
                    el.addEventListener('input', validate);
                });

                form.addEventListener('submit', function (e) {
                    validate();
                    if (newPass.value !== confirmPass.value) {
                        e.preventDefault();
                        matchError.classList.add('show');
                        confirmPass.classList.add('input-error');
                        confirmPass.focus();
                        alert('รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน กรุณาตรวจสอบอีกครั้ง');
                    } else if (newPass.value.length < 6) {
                        e.preventDefault();
                        lengthError.classList.add('show');
                        newPass.focus();
                        alert('รหัสผ่านต้องมีความยาวอย่างน้อย 6 ตัวอักษร');
                    }
                });

                validate();
            })();
            </script>
            <a href="login.php" class="btn-login">กลับไปหน้าเข้าสู่ระบบ</a>
        <?php endif; ?>

        <a href="/repair/" class="btn-home">กลับไปหน้าแรก</a>
    </div>
</body>
</html>
