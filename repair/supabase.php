<?php
/**
 * Supabase REST + Storage helper (curl) — ไม่ต้องติดตั้ง Composer
 */

function supabase_config() {
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $path = __DIR__ . '/config_supabase.php';
    $config = is_file($path) ? include $path : [];
    if (!is_array($config)) {
        $config = [];
    }
    return $config;
}

function supabase_enabled() {
    $c = supabase_config();
    return !empty($c['enabled'])
        && !empty($c['url'])
        && !empty($c['service_role_key']);
}

function supabase_request($method, $path, $body = null, $extraHeaders = []) {
    if (!supabase_enabled()) {
        return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'disabled'];
    }
    $c = supabase_config();
    $url = rtrim($c['url'], '/') . $path;
    $headers = array_merge([
        'apikey: ' . $c['service_role_key'],
        'Authorization: Bearer ' . $c['service_role_key'],
        'Content-Type: application/json',
        'Prefer: return=representation',
    ], $extraHeaders);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body, JSON_UNESCAPED_UNICODE));
    }
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    $data = null;
    if ($raw !== false && $raw !== '') {
        $decoded = json_decode($raw, true);
        $data = $decoded !== null ? $decoded : $raw;
    }

    return [
        'ok' => $status >= 200 && $status < 300,
        'status' => $status,
        'data' => $data,
        'error' => $err ?: null,
    ];
}

/** แปลงแถว MySQL ให้เข้ากับ schema Supabase */
function supabase_repair_payload(array $row) {
    return [
        'id' => (int) ($row['id'] ?? 0),
        'fullname' => $row['fullname'] ?? '',
        'booking_date' => !empty($row['booking_date']) ? $row['booking_date'] : null,
        'booking_time' => $row['booking_time'] ?? null,
        'building' => $row['building'] ?? '',
        'floor' => $row['floor'] ?? '',
        'room' => $row['room'] ?? '',
        'details' => $row['details'] ?? '',
        'image' => $row['image'] ?? null,
        'after_image' => $row['after_image'] ?? null,
        'status' => $row['status'] ?? 'รอตรวจสอบ',
        'reject_reason' => $row['reject_reason'] ?? null,
        'user_confirmed' => (bool) ((int) ($row['user_confirmed'] ?? 0)),
        'confirmed_at' => !empty($row['confirmed_at']) ? $row['confirmed_at'] : null,
        'rating' => isset($row['rating']) && $row['rating'] !== null && $row['rating'] !== '' ? (int) $row['rating'] : null,
        'rating_comment' => $row['rating_comment'] ?? null,
        'confirm_token' => $row['confirm_token'] ?? null,
        'created_at' => $row['created_at'] ?? date('c'),
        'updated_at' => $row['updated_at'] ?? date('c'),
    ];
}

function supabase_upsert_repair(array $row) {
    if (!supabase_enabled() || empty($row['id'])) {
        return false;
    }
    $c = supabase_config();
    $table = rawurlencode($c['table'] ?? 'repairs');
    $payload = supabase_repair_payload($row);
    $res = supabase_request('POST', '/rest/v1/' . $table . '?on_conflict=id', [$payload], [
        'Prefer: resolution=merge-duplicates,return=minimal',
    ]);
    return !empty($res['ok']);
}

function supabase_delete_repairs(array $ids) {
    if (!supabase_enabled() || empty($ids)) {
        return false;
    }
    $c = supabase_config();
    $table = rawurlencode($c['table'] ?? 'repairs');
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (empty($ids)) {
        return false;
    }
    $in = 'in.(' . implode(',', $ids) . ')';
    $res = supabase_request('DELETE', '/rest/v1/' . $table . '?id=' . $in, null, [
        'Prefer: return=minimal',
    ]);
    return !empty($res['ok']);
}

function supabase_sync_repair_by_id($conn, $repairId) {
    $repairId = (int) $repairId;
    if ($repairId <= 0 || !supabase_enabled()) {
        return false;
    }
    $stmt = $conn->prepare('SELECT * FROM repairs WHERE id = ?');
    $stmt->bind_param('i', $repairId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        return false;
    }
    return supabase_upsert_repair($row);
}

/**
 * อัปโหลดไฟล์ขึ้น Supabase Storage แล้วคืน public URL
 * $localPath เช่น uploads/12-before-123.jpg หรือ absolute path
 */
function supabase_upload_image($localPath, $objectName = null) {
    if (!supabase_enabled()) {
        return null;
    }
    $c = supabase_config();
    if (empty($c['upload_images'])) {
        return null;
    }

    $abs = $localPath;
    if ($abs !== '' && !preg_match('#^([A-Za-z]:[\\\\/]|/)#', $abs) && strpos($abs, 'uploads/') === 0) {
        $abs = __DIR__ . '/' . ltrim($localPath, '/');
    }
    if (!is_file($abs)) {
        return null;
    }

    $bucket = $c['bucket'] ?? 'repair-images';
    $objectName = $objectName ?: basename($abs);
    $objectName = ltrim(str_replace('\\', '/', $objectName), '/');
    $mime = function_exists('mime_content_type') ? (mime_content_type($abs) ?: 'application/octet-stream') : 'application/octet-stream';
    $bytes = file_get_contents($abs);
    if ($bytes === false) {
        return null;
    }

    $url = rtrim($c['url'], '/') . '/storage/v1/object/' . rawurlencode($bucket) . '/' . implode('/', array_map('rawurlencode', explode('/', $objectName)));
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . $c['service_role_key'],
            'Authorization: Bearer ' . $c['service_role_key'],
            'Content-Type: ' . $mime,
            'x-upsert: true',
        ],
        CURLOPT_POSTFIELDS => $bytes,
        CURLOPT_TIMEOUT => 30,
    ]);
    curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status < 200 || $status >= 300) {
        return null;
    }

    return rtrim($c['url'], '/') . '/storage/v1/object/public/' . rawurlencode($bucket) . '/' . implode('/', array_map('rawurlencode', explode('/', $objectName)));
}

/**
 * ถ้าเปิด Supabase ไว้: อัปโหลดรูปแล้วคืน URL สาธารณะ (fallback เป็น path เดิม)
 */
function supabase_prefer_public_url($localDbPath) {
    if (empty($localDbPath) || !supabase_enabled()) {
        return $localDbPath;
    }
    $public = supabase_upload_image($localDbPath, basename($localDbPath));
    return $public ?: $localDbPath;
}
