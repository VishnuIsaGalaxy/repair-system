<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="UTF-8">
    <title>เข้าสู่ระบบเจ้าหน้าที่ IT</title>
    <style>
        body { background-color: #f4f6f9; font-family: sans-serif; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .login-card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 380px; }
        .login-card h3 { margin-bottom: 12px; color: #333; text-align: center; }
        .login-note { color: #555; font-size: 0.92rem; margin-bottom: 18px; text-align: center; line-height: 1.5; }
        .form-group { display: flex; flex-direction: column; gap: 5px; margin-bottom: 15px; }
        .form-group label { font-size: 0.9rem; font-weight: bold; color: #555; }
        input[type="text"], input[type="password"] { padding: 10px; border: 1px solid #ccc; border-radius: 4px; outline: none; }
        input:focus { border-color: #00a65a; }
        .btn-login { background: #00a65a; color: white; border: none; padding: 12px; border-radius: 4px; font-weight: bold; cursor: pointer; width: 100%; margin-top: 10px; }
        .btn-login:hover { background: #008d4c; }
        .btn-register { display: inline-block; margin-top: 14px; width: 100%; text-align: center; padding: 12px 0; color: white; background-color: #0a74e4; border: 1px solid #0a74e4; border-radius: 4px; text-decoration: none; font-weight: 600; }
        .btn-register:hover { background-color: #075cb5; }
        .btn-reset { display: inline-block; margin-top: 14px; width: 100%; text-align: center; padding: 12px 0; color: #00a65a; background-color: #e8f8f2; border: 1px solid #b8e7ce; border-radius: 4px; text-decoration: none; font-weight: 600; }
        .btn-reset:hover { background-color: #d0f0de; }
    </style>
</head>
<body>

    <div class="login-card">
        <h3>🔐 Staff Login (เจ้าหน้าที่ IT)</h3>
        <p class="login-note">กรุณาเข้าสู่ระบบด้วยชื่อผู้ใช้งานของเจ้าหน้าที่ IT<br>หากยังไม่มีบัญชี ให้กดสมัครผู้ใช้งานใหม่ด้านล่าง</p>
        <form action="login.php" method="POST">
            <div class="form-group">
                <label>Username:</label>
                <input type="text" name="username" required placeholder="ชื่อผู้ใช้งาน" value="tnsu.mkm.admin">
            </div>
            <div class="form-group">
                <label>Password:</label>
                <input type="password" name="password" required placeholder="รหัสผ่าน">
            </div>
            <button type="submit" class="btn-login">เข้าสู่ระบบ</button>
        </form>
        <a href="register.php" class="btn-register">สมัครผู้ใช้งานใหม่</a>
        <a href="reset_admin_password.php" class="btn-reset">รีเซ็ตรหัสผ่านที่มีในระบบ</a>
        
        <a href="/repair/" class="btn-reset" style="margin-top: 6px; background-color: #ffffff; color: #0a74e4; border-color: #0a74e4;">กลับไปหน้าแรก</a>
    </div>

</body>
</html>
