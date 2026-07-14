<?php
session_start();
require_once 'db.php';

$conn = db_init();
$errors = [];
$success = false;
$username = trim($_POST['username'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = $username;
    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($user === '' || $pass === '' || $confirm === '') {
        $errors[] = 'กรุณากรอก username และ password ให้ครบถ้วน';
    }

    if ($pass !== $confirm) {
        $errors[] = 'รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน';
    }

    if (strlen($pass) < 6) {
        $errors[] = 'รหัสผ่านต้องมีความยาวอย่างน้อย 6 ตัวอักษร';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->bind_param('s', $user);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = 'ชื่อผู้ใช้งานนี้มีอยู่แล้ว กรุณาเลือกชื่ออื่น';
            $stmt->close();
        } else {
            $stmt->close();
            $secure_pass = md5($pass);
            $insert = $conn->prepare('INSERT INTO users (username, password) VALUES (?, ?)');
            $insert->bind_param('ss', $user, $secure_pass);
            if ($insert->execute()) {
                $insert->close();
                $success = true;
            } else {
                $errors[] = 'ไม่สามารถสร้างผู้ใช้งานใหม่ได้ กรุณาลองใหม่อีกครั้ง';
                $insert->close();
            }
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>สมัครผู้ใช้งานเจ้าหน้าที่ IT</title>
    <style>
        body { background-color: #f4f6f9; font-family: sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
        .register-card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 420px; }
        .register-card h3 { margin-bottom: 12px; color: #333; text-align: center; }
        .notice { margin-bottom: 18px; line-height: 1.5; color: #555; font-size: 0.95rem; text-align: center; }
        .alert { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; padding: 14px; border-radius: 6px; margin-bottom: 16px; }
        .success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; padding: 14px; border-radius: 6px; margin-bottom: 16px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
        .form-group label { font-size: 0.92rem; font-weight: bold; color: #4b5563; }
        input[type="text"], input[type="password"] { padding: 10px; border: 1px solid #ccc; border-radius: 4px; outline: none; width: 100%; }
        input:focus { border-color: #0a74e4; }
        .btn-submit { background: #0a74e4; color: white; border: none; padding: 12px; border-radius: 4px; font-weight: bold; width: 100%; cursor: pointer; }
        .btn-submit:hover { background: #075cb5; }
        .btn-login { display: inline-block; margin-top: 14px; width: 100%; text-align: center; padding: 12px 0; color: #0a74e4; border: 1px solid #0a74e4; border-radius: 4px; text-decoration: none; font-weight: 600; }
        .btn-login:hover { background: #eff6ff; }
        .btn-home { display: inline-block; margin-top: 8px; width: 100%; text-align: center; padding: 12px 0; color: #0a74e4; border: 1px solid #0a74e4; border-radius: 4px; text-decoration: none; font-weight: 600; }
        .btn-home:hover { background: #eff6ff; }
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
    <div class="register-card">
        <h3>👤 สมัครเจ้าหน้าที่ IT ใหม่</h3>
        <p class="notice">สำหรับเจ้าหน้าที่ IT ที่ยังไม่มีบัญชีในระบบ<br>สมัครเสร็จแล้วสามารถเข้าสู่ระบบได้ทันที</p>

        <?php if (!empty($errors)): ?>
            <div class="alert">
                <ul style="margin:0; padding-left:18px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success">สมัครสมาชิกสำเร็จแล้ว! <a href="login.php">กลับไปหน้าเข้าสู่ระบบ</a></div>
        <?php else: ?>
            <form id="register-form" action="register.php" method="POST" novalidate>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" id="username" name="username" required placeholder="ชื่อผู้ใช้งาน" value="<?php echo htmlspecialchars($username); ?>">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" id="password" name="password" required placeholder="อย่างน้อย 6 ตัวอักษร" minlength="6">
                    <span class="field-error" id="length-error">รหัสผ่านต้องมีความยาวอย่างน้อย 6 ตัวอักษร</span>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="ยืนยันรหัสผ่าน" minlength="6">
                    <span class="field-error" id="match-error">รหัสผ่านและยืนยันรหัสผ่านต้องตรงกัน</span>
                    <span class="match-hint" id="match-hint"></span>
                </div>
                <button type="submit" id="submit-btn" class="btn-submit" disabled>สมัครผู้ใช้งาน</button>
            </form>
            <script>
            (function () {
                const form = document.getElementById('register-form');
                const pass = document.getElementById('password');
                const confirmPass = document.getElementById('confirm_password');
                const username = document.getElementById('username');
                const submitBtn = document.getElementById('submit-btn');
                const matchError = document.getElementById('match-error');
                const lengthError = document.getElementById('length-error');
                const matchHint = document.getElementById('match-hint');

                function validate() {
                    const userOk = username.value.trim() !== '';
                    const passLen = pass.value.length;
                    const lenOk = passLen >= 6;
                    const confirmLen = confirmPass.value.length;
                    const matchOk = pass.value === confirmPass.value && confirmLen > 0;

                    lengthError.classList.toggle('show', passLen > 0 && !lenOk);
                    pass.classList.toggle('input-error', passLen > 0 && !lenOk);
                    pass.classList.toggle('input-ok', lenOk);

                    const showMismatch = confirmLen > 0 && !matchOk;
                    matchError.classList.toggle('show', showMismatch);
                    confirmPass.classList.toggle('input-error', showMismatch);
                    confirmPass.classList.toggle('input-ok', matchOk);

                    if (confirmLen === 0) {
                        matchHint.textContent = '';
                    } else if (matchOk) {
                        matchHint.textContent = '✓ รหัสผ่านตรงกัน';
                        matchHint.className = 'match-hint ok';
                    } else {
                        matchHint.textContent = '✗ รหัสผ่านไม่ตรงกัน';
                        matchHint.className = 'match-hint bad';
                    }

                    submitBtn.disabled = !(userOk && lenOk && matchOk);
                }

                [username, pass, confirmPass].forEach(function (el) {
                    el.addEventListener('input', validate);
                });

                form.addEventListener('submit', function (e) {
                    validate();
                    if (pass.value !== confirmPass.value) {
                        e.preventDefault();
                        alert('รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน กรุณาตรวจสอบอีกครั้ง');
                    }
                });

                validate();
            })();
            </script>
        <?php endif; ?>

        <a href="login.php" class="btn-login">กลับไปหน้าเข้าสู่ระบบ</a>
        <a href="/repair/" class="btn-home">กลับไปหน้าแรก</a>
    </div>
</body>
</html>
