<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>สมัครผู้ใช้งานเจ้าหน้าที่ IT</title>
    <style>
        body { background-color: #f4f6f9; font-family: sans-serif; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .register-card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 420px; }
        .register-card h3 { margin-bottom: 12px; color: #333; text-align: center; }
        .notice { margin-bottom: 18px; line-height: 1.5; color: #555; font-size: 0.95rem; }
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
    </style>
</head>
<body>
    <div class="register-card">
        <h3>สมัครผู้ใช้งานเจ้าหน้าที่ IT</h3>
        <p class="notice">สร้างบัญชีเจ้าหน้าที่ IT ใหม่สำหรับเข้าสู่ระบบแดชบอร์ด<br>หลังจากสมัครสำเร็จ ให้เข้าสู่ระบบด้วย Username/Password ที่ตั้งไว้</p>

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
            <form action="register.php" method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required placeholder="ชื่อผู้ใช้งาน">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="รหัสผ่าน">
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required placeholder="ยืนยันรหัสผ่าน">
                </div>
                <button type="submit" class="btn-submit">สมัครผู้ใช้งาน</button>
            </form>
        <?php endif; ?>

        <a href="login.php" class="btn-login">กลับไปหน้าเข้าสู่ระบบ</a>
    </div>
</body>
</html>
