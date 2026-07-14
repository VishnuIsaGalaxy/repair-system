<?php
/**
 * Helper Functions
 */

/**
 * Format date to Thai format
 */
function formatDateThai($date, $format = 'long')
{
    if (!$date) return '';

    $datetime = new DateTime($date);
    $day = $datetime->format('d');
    $month = $datetime->format('m');
    $year = $datetime->format('Y') + 543; // Buddhist year

    $months = [
        '01' => 'มกราคม',
        '02' => 'กุมภาพันธ์',
        '03' => 'มีนาคม',
        '04' => 'เมษายน',
        '05' => 'พฤษภาคม',
        '06' => 'มิถุนายน',
        '07' => 'กรกฎาคม',
        '08' => 'สิงหาคม',
        '09' => 'กันยายน',
        '10' => 'ตุลาคม',
        '11' => 'พฤศจิกายน',
        '12' => 'ธันวาคม',
    ];

    if ($format === 'short') {
        return "$day/{$month}/$year";
    }

    return "{$day} {$months[$month]} {$year}";
}

/**
 * Format time
 */
function formatTime($time)
{
    if (!$time) return '';
    return date('H:i', strtotime($time));
}

/**
 * Format datetime
 */
function formatDateTime($datetime, $format = 'long')
{
    if (!$datetime) return '';
    return formatDateThai(date('Y-m-d', strtotime($datetime)), $format) . ' ' . formatTime($datetime);
}

/**
 * Hash password
 */
function hashPassword($password)
{
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash)
{
    return password_verify($password, $hash);
}

/**
 * Generate random token
 */
function generateToken($length = 32)
{
    return bin2hex(random_bytes($length / 2));
}

/**
 * Get file extension
 */
function getFileExtension($filename)
{
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

/**
 * Upload file
 */
function uploadFile($file, $uploadDir, $allowedTypes = [])
{
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'No file uploaded'];
    }

    $ext = getFileExtension($file['name']);

    if (!in_array($ext, $allowedTypes)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }

    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return ['success' => false, 'message' => 'File size exceeds limit'];
    }

    $filename = uniqid() . '_' . time() . '.' . $ext;
    $filepath = $uploadDir . $filename;

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename, 'path' => $filepath];
    }

    return ['success' => false, 'message' => 'Failed to upload file'];
}

/**
 * Delete file
 */
function deleteFile($filepath)
{
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return false;
}

/**
 * Get file size formatted
 */
function getFileSizeFormatted($bytes)
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));

    return round($bytes, 2) . ' ' . $units[$pow];
}

/**
 * Sanitize string
 */
function sanitizeString($string)
{
    return htmlspecialchars(trim($string), ENT_QUOTES, 'UTF-8');
}

/**
 * Escape SQL string
 */
function escapeSql($string)
{
    return addslashes($string);
}

/**
 * Convert array to query string
 */
function arrayToQueryString($array)
{
    return http_build_query($array);
}

/**
 * Parse query string to array
 */
function queryStringToArray($queryString)
{
    parse_str($queryString, $output);
    return $output;
}

/**
 * Get page title
 */
function getPageTitle()
{
    return APP_TITLE;
}

/**
 * Generate pagination HTML
 */
function generatePagination($currentPage, $totalPages, $baseUrl)
{
    $html = '<nav aria-label="Page navigation"><ul class="pagination">';

    // Previous
    if ($currentPage > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=1">First</a></li>';
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($currentPage - 1) . '">Previous</a></li>';
    }

    // Numbers
    for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++) {
        $active = ($i === $currentPage) ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '"><a class="page-link" href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a></li>';
    }

    // Next
    if ($currentPage < $totalPages) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($currentPage + 1) . '">Next</a></li>';
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $totalPages . '">Last</a></li>';
    }

    $html .= '</ul></nav>';
    return $html;
}

/**
 * Get user role display name
 */
function getRoleDisplayName($role)
{
    $roles = [
        'Admin' => 'ผู้ดูแลระบบ',
        'Director' => 'ผู้บริหาร',
        'Manager' => 'ผู้จัดการ',
        'Officer' => 'เจ้าหน้าที่',
        'Staff' => 'พนักงาน',
        'Guest' => 'ผู้เยี่ยมชม',
    ];

    return $roles[$role] ?? $role;
}

/**
 * Get status badge HTML
 */
function getStatusBadge($status)
{
    $badges = [
        'active' => '<span class="badge bg-success">Active</span>',
        'inactive' => '<span class="badge bg-danger">Inactive</span>',
        'pending' => '<span class="badge bg-warning">Pending</span>',
        'draft' => '<span class="badge bg-info">Draft</span>',
        'completed' => '<span class="badge bg-success">Completed</span>',
    ];

    return $badges[$status] ?? '<span class="badge bg-secondary">' . $status . '</span>';
}

/**
 * Send email using PHPMailer
 */
function sendEmail($to, $subject, $body, $isHtml = true)
{
    require_once __DIR__ . '/../libraries/PHPMailer/src/Exception.php';
    require_once __DIR__ . '/../libraries/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/../libraries/PHPMailer/src/SMTP.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer();

    try {
        $mail->SMTPDebug = SMTP_DEBUG;
        $mail->isSMTP();
        $mail->Host = MAIL_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = MAIL_USERNAME;
        $mail->Password = MAIL_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port = MAIL_PORT;

        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($to);

        $mail->isHTML($isHtml);
        $mail->Subject = $subject;
        $mail->Body = $body;

        return $mail->send();
    } catch (Exception $e) {
        if (APP_DEBUG) {
            error_log('Mail Error: ' . $mail->ErrorInfo);
        }
        return false;
    }
}

/**
 * Log error
 */
function logError($message, $severity = 'ERROR')
{
    $logFile = __DIR__ . '/../logs/error.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] [$severity] $message" . PHP_EOL;

    error_log($logMessage, 3, $logFile);
}

/**
 * Check if request is AJAX
 */
function isAjaxRequest()
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Get client IP address
 */
function getClientIp()
{
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }

    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/**
 * Convert bytes to human readable format
 */
function bytesToHuman($bytes)
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));

    return round($bytes, 2) . ' ' . $units[$pow];
}

/**
 * Redirect with message
 */
function redirectWithMessage($url, $message, $type = 'success')
{
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
    header('Location: ' . $url);
    exit;
}

/**
 * Get and clear message
 */
function getMessage()
{
    $message = $_SESSION['message'] ?? null;
    $type = $_SESSION['message_type'] ?? 'info';

    unset($_SESSION['message']);
    unset($_SESSION['message_type']);

    return ['message' => $message, 'type' => $type];
}
?>
