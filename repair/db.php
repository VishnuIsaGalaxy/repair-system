<?php
function db_connect() {
    $servername = "localhost";
    $username_db = "root";
    $password_db = "";
    $dbname = "test";

    $conn = new mysqli($servername, $username_db, $password_db, $dbname);
    if ($conn->connect_error) {
        die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}

/** สถานะ workflow ทั้งหมดของระบบแจ้งซ่อม */
function repair_statuses() {
    return [
        'รอตรวจสอบ',
        'กำลังดำเนินการ',
        'รออะไหล่',
        'ไม่อนุมัติ/ตีกลับ',
        'ซ่อมเสร็จสิ้น',
        'ยกเลิกการแจ้ง',
    ];
}

function db_column_exists($conn, $table, $column) {
    $table = $conn->real_escape_string($table);
    $column = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    $exists = $result && $result->num_rows > 0;
    if ($result) {
        $result->free();
    }
    return $exists;
}

function db_init() {
    $conn = db_connect();

    $conn->query("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $statusEnum = "'" . implode("','", repair_statuses()) . "'";
    $conn->query("CREATE TABLE IF NOT EXISTS repairs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fullname VARCHAR(255) NOT NULL,
        booking_date DATE DEFAULT NULL,
        booking_time TIME NOT NULL,
        building VARCHAR(255) NOT NULL,
        floor VARCHAR(100) NOT NULL,
        room VARCHAR(255) NOT NULL,
        details TEXT NOT NULL,
        image VARCHAR(255) DEFAULT NULL,
        after_image VARCHAR(255) DEFAULT NULL,
        status ENUM({$statusEnum}) NOT NULL DEFAULT 'รอตรวจสอบ',
        reject_reason TEXT DEFAULT NULL,
        user_confirmed TINYINT(1) NOT NULL DEFAULT 0,
        confirmed_at DATETIME DEFAULT NULL,
        rating TINYINT DEFAULT NULL,
        rating_comment TEXT DEFAULT NULL,
        confirm_token VARCHAR(64) DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // อัปเกรดตารางเดิมที่สร้างก่อนหน้านี้
    $conn->query("ALTER TABLE repairs MODIFY COLUMN status ENUM({$statusEnum}) NOT NULL DEFAULT 'รอตรวจสอบ'");
    if (!db_column_exists($conn, 'repairs', 'booking_date')) {
        $conn->query("ALTER TABLE repairs ADD COLUMN booking_date DATE DEFAULT NULL AFTER fullname");
    }
    if (!db_column_exists($conn, 'repairs', 'reject_reason')) {
        $conn->query("ALTER TABLE repairs ADD COLUMN reject_reason TEXT DEFAULT NULL AFTER status");
    }
    if (!db_column_exists($conn, 'repairs', 'user_confirmed')) {
        $conn->query("ALTER TABLE repairs ADD COLUMN user_confirmed TINYINT(1) NOT NULL DEFAULT 0 AFTER reject_reason");
    }
    if (!db_column_exists($conn, 'repairs', 'confirmed_at')) {
        $conn->query("ALTER TABLE repairs ADD COLUMN confirmed_at DATETIME DEFAULT NULL AFTER user_confirmed");
    }
    if (!db_column_exists($conn, 'repairs', 'rating')) {
        $conn->query("ALTER TABLE repairs ADD COLUMN rating TINYINT DEFAULT NULL AFTER confirmed_at");
    }
    if (!db_column_exists($conn, 'repairs', 'rating_comment')) {
        $conn->query("ALTER TABLE repairs ADD COLUMN rating_comment TEXT DEFAULT NULL AFTER rating");
    }
    if (!db_column_exists($conn, 'repairs', 'confirm_token')) {
        $conn->query("ALTER TABLE repairs ADD COLUMN confirm_token VARCHAR(64) DEFAULT NULL AFTER rating_comment");
    }

    $conn->query("CREATE TABLE IF NOT EXISTS repair_replies (
        id INT AUTO_INCREMENT PRIMARY KEY,
        repair_id INT NOT NULL,
        author_name VARCHAR(255) NOT NULL,
        author_type ENUM('admin','staff') NOT NULL DEFAULT 'admin',
        message TEXT NOT NULL,
        image VARCHAR(255) DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_repair_id (repair_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $defaultUser = 'tnsu.mkm.admin';
    $defaultPass = md5('123456');
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param('s', $defaultUser);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows === 0) {
        $stmt->close();
        $insert = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
        $insert->bind_param('ss', $defaultUser, $defaultPass);
        $insert->execute();
        $insert->close();
    } else {
        $stmt->close();
    }

    return $conn;
}

function require_admin_login() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $hasUserId = isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
    $hasLegacy = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    if (!$hasUserId && !$hasLegacy) {
        header('Location: login.php');
        exit();
    }
}

function repair_image_url($path)
{
    if (empty($path)) {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    if (strpos($path, 'uploads/') === 0) {
        return $path;
    }
    return 'uploads/' . ltrim($path, '/');
}

function repair_badge_class($status)
{
    switch ($status) {
        case 'ซ่อมเสร็จสิ้น':
            return 'badge-success';
        case 'กำลังดำเนินการ':
            return 'badge-process';
        case 'รออะไหล่':
            return 'badge-parts';
        case 'ไม่อนุมัติ/ตีกลับ':
            return 'badge-reject';
        case 'ยกเลิกการแจ้ง':
            return 'badge-cancel';
        case 'รอตรวจสอบ':
        default:
            return 'badge-waiting';
    }
}

/**
 * บันทึกรูปแบบ {id}-{type}-{timestamp}.{ext} เพื่อไม่ให้ชื่อซ้ำ
 * $type เช่น before, after, reply
 */
function repair_save_upload($fileField, $type, $repairId = 0) {
    if (empty($_FILES[$fileField]['name']) || $_FILES[$fileField]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $uploadDir = __DIR__ . '/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $fileInfo = pathinfo($_FILES[$fileField]['name']);
    $extension = strtolower($fileInfo['extension'] ?? '');
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($extension, $allowed, true)) {
        return null;
    }
    $idPart = $repairId > 0 ? (string) $repairId : 'tmp';
    $newName = $idPart . '-' . $type . '-' . time() . '.' . $extension;
    $target = $uploadDir . $newName;
    if (!move_uploaded_file($_FILES[$fileField]['tmp_name'], $target)) {
        return null;
    }
    $localPath = 'uploads/' . $newName;
    // ถ้าเปิด Supabase + upload_images จะอัปขึ้น Storage แล้วเก็บ URL สาธารณะ
    if (function_exists('supabase_prefer_public_url')) {
        return supabase_prefer_public_url($localPath);
    }
    return $localPath;
}

/** สร้างเลขคิวดูจาก repair id + วันสร้าง */
function repair_queue_number($conn, $repairId, $createdAt = null) {
    if ($createdAt === null) {
        $stmt = $conn->prepare('SELECT created_at FROM repairs WHERE id = ?');
        $stmt->bind_param('i', $repairId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $createdAt = $row['created_at'] ?? date('Y-m-d H:i:s');
    }
    $targetDate = date('Y-m-d', strtotime($createdAt));
    $stmt = $conn->prepare('SELECT COUNT(*) AS daily_queue FROM repairs WHERE DATE(created_at) = ? AND id <= ?');
    $stmt->bind_param('si', $targetDate, $repairId);
    $stmt->execute();
    $queue = (int) ($stmt->get_result()->fetch_assoc()['daily_queue'] ?? 1);
    $stmt->close();
    return 'RQ' . date('dmy', strtotime($targetDate)) . '-' . str_pad((string) $queue, 3, '0', STR_PAD_LEFT);
}

/**
 * ส่งข้อความแจ้งเตือนไปยังกลุ่ม LINE (Messaging API)
 * คืนค่า true ถ้าส่งสำเร็จ หรือข้ามเพราะยังไม่ตั้งค่า
 */
function line_send_notify($message) {
    $configPath = __DIR__ . '/config_line.php';
    if (!is_file($configPath)) {
        return false;
    }
    $config = include $configPath;
    $token = trim($config['channel_access_token'] ?? '');
    $groupId = trim($config['group_id'] ?? '');
    if ($token === '' || $groupId === '') {
        return false;
    }

    $payload = json_encode([
        'to' => $groupId,
        'messages' => [
            [
                'type' => 'text',
                'text' => $message,
            ],
        ],
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init('https://api.line.me/v2/bot/message/push');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
        ],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_TIMEOUT => 8,
    ]);
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return $httpCode >= 200 && $httpCode < 300;
}

function line_notify_new_repair($conn, $repairId) {
    $stmt = $conn->prepare('SELECT * FROM repairs WHERE id = ?');
    $stmt->bind_param('i', $repairId);
    $stmt->execute();
    $repair = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$repair) {
        return false;
    }

    $queue = repair_queue_number($conn, $repairId, $repair['created_at']);
    $dateLabel = !empty($repair['booking_date'])
        ? date('d/m/Y', strtotime($repair['booking_date']))
        : '-';
    $timeLabel = substr((string) $repair['booking_time'], 0, 5);
    $details = mb_strimwidth(preg_replace("/\s+/u", ' ', (string) $repair['details']), 0, 120, '…', 'UTF-8');

    $message = "🔧 แจ้งซ่อมใหม่!\n"
        . "หมายเลข: {$queue}\n"
        . "ผู้แจ้ง: {$repair['fullname']}\n"
        . "สถานที่: {$repair['building']} / {$repair['floor']} / {$repair['room']}\n"
        . "นัด: {$dateLabel} {$timeLabel} น.\n"
        . "รายละเอียด: {$details}\n"
        . "สถานะ: {$repair['status']}";

    return line_send_notify($message);
}

require_once __DIR__ . '/supabase.php';
