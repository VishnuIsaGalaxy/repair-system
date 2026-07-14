<?php
session_start();
require_once 'db.php';

$conn = db_init();

if ((isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0)
    || (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true)) {
    header("Location: admin.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';

    $secure_pass = md5($pass);
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE username = ? AND password = ?");
    $stmt->bind_param("ss", $user, $secure_pass);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;

    if ($row) {
        $_SESSION['user_id'] = (int) $row['id'];
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $row['username'];

        $stmt->close();
        $conn->close();

        header("Location: admin.php");
        exit();
    } else {
        $stmt->close();
        $conn->close();

        // 🛠️ แก้จุดนี้: เปลี่ยนจาก login.php เป็น /repair/login.php เพื่อล็อกพาร์ทจำลองของ Apache ไม่ให้หลุด
        echo "<script>
                alert('Username หรือ Password ไม่ถูกต้อง! หากลืมรหัสผ่าน ให้กดรีเซ็ตรหัสผ่าน');
                window.location.href='/repair/login.php';
              </script>";
        exit();
    }
}
?>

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
        .btn-reset { display: inline-block; margin-top: 8px; width: 100%; text-align: center; padding: 12px 0; color: white; background-color: #f59e0b; border: 1px solid #f59e0b; border-radius: 4px; text-decoration: none; font-weight: 600; }
        .btn-reset:hover { background-color: #d97706; }
        .btn-home { display: inline-block; margin-top: 8px; width: 100%; text-align: center; padding: 12px 0; color: #0a74e4; background-color: #ffffff; border: 1px solid #0a74e4; border-radius: 4px; text-decoration: none; font-weight: 600; }
        .btn-home:hover { background-color: #eff6ff; }
    </style>
</head>
<body>

    <div class="login-card">
        <h3>🔐 Staff Login (เจ้าหน้าที่ IT)</h3>
        <p class="login-note">กรุณาเข้าสู่ระบบด้วยชื่อผู้ใช้งานของเจ้าหน้าที่ IT<br>เจ้าหน้าที่ใหม่สามารถสมัครบัญชีได้ · ลืมรหัสผ่านให้กดรีเซ็ต</p>
        <form action="login.php" method="POST">
            <div class="form-group">
                <label>Username:</label>
                <input type="text" name="username" required placeholder="ชื่อผู้ใช้งาน">
            </div>
            <div class="form-group">
                <label>Password:</label>
                <input type="password" name="password" required placeholder="รหัสผ่าน">
            </div>
            <button type="submit" class="btn-login">เข้าสู่ระบบ</button>
        </form>
        <a href="register.php" class="btn-register">👤 สมัครเจ้าหน้าที่ IT ใหม่</a>
        <a href="reset_admin_password.php" class="btn-reset">🔑 รีเซ็ตรหัสผ่านเจ้าหน้าที่</a>
        <a href="/repair/" class="btn-home">กลับไปหน้าแรก</a>
    </div>
</body>
</html>
