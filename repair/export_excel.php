<?php
require_once 'db.php';
require_admin_login();
$conn = db_init();

$filter_month = isset($_GET['month']) ? $_GET['month'] : 'all';
$filter_year  = isset($_GET['year']) ? $_GET['year'] : date('Y');
$filter_year = (int) $filter_year;
$filter_month = ($filter_month === 'all') ? 'all' : sprintf('%02d', (int) $filter_month);

$filename_suffix = (string) $filter_year;
if ($filter_month !== 'all') {
    $filename_suffix .= '_' . $filter_month;
}

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename=รายงานและแดชบอร์ดแจ้งซ่อม_' . $filename_suffix . '.xls');
echo "\xEF\xBB\xBF";

if ($filter_month === 'all') {
    $where_clause = "WHERE YEAR(created_at) = " . (int) $filter_year;
    $report_title = "ประจำปี ค.ศ. " . $filter_year;
} else {
    $where_clause = "WHERE YEAR(created_at) = " . (int) $filter_year . " AND MONTH(created_at) = " . (int) $filter_month;
    $months_th = [
        "01"=>"มกราคม","02"=>"กุมภาพันธ์","03"=>"มีนาคม","04"=>"เมษายน","05"=>"พฤษภาคม","06"=>"มิถุนายน",
        "07"=>"กรกฎาคม","08"=>"สิงหาคม","09"=>"กันยายน","10"=>"ตุลาคม","11"=>"พฤศจิกายน","12"=>"ธันวาคม"
    ];
    $report_title = "ประจำเดือน " . $months_th[$filter_month] . " ปี ค.ศ. " . $filter_year;
}

function excel_image_hyperlink($path) {
    if (empty($path)) {
        return 'ไม่มีรูปภาพ';
    }
    if (preg_match('#^https?://#i', $path)) {
        $url = $path;
    } else {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $baseUrl = $protocol . $host . '/repair/';
        $url = $baseUrl . ltrim($path, '/');
    }
    return '=HYPERLINK("' . str_replace('"', '""', $url) . '", "คลิกเปิดดูรูป")';
}

echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
echo '<head><meta charset="utf-8">';
echo '<style>
    body { font-family: Tahoma, sans-serif; }
    .title { font-size: 16pt; font-weight: bold; color: #1e4620; padding: 10px 0; }
    .section-title { font-size: 12pt; font-weight: bold; background-color: #e2efda; color: #375623; padding: 6px; border: 1px solid #a6a6a6; }
    th { background-color: #2e75b6; color: white; font-weight: bold; text-align: center; border: 1px solid #a6a6a6; padding: 5px; }
    td { border: 1px solid #d9d9d9; padding: 5px; }
    .total-row { background-color: #f2f2f2; font-weight: bold; }
</style></head><body>';

echo '<div class="title">📊 แดชบอร์ดสรุปสถิติการแจ้งซ่อม (' . htmlspecialchars($report_title) . ')</div>';
echo '<p>ข้อมูล ณ วันที่ดาวน์โหลด: ' . date('d/m/Y H:i') . ' น.';
if (supabase_enabled()) {
    echo ' · ☁ มีการซิงก์ไป Supabase';
}
echo '</p>';

echo '<table border="1" cellpadding="5" cellspacing="0" style="margin-bottom: 20px;">';
echo '<tr><td colspan="2" class="section-title">🏢 อันดับตึก/อาคาร ที่มีการแจ้งซ่อมสูงสุด</td></tr>';
echo '<tr><th>ชื่ออาคาร/ตึก</th><th>จำนวนครั้งที่แจ้งซ่อม</th></tr>';

$q_building = "SELECT building, COUNT(*) as total FROM repairs $where_clause GROUP BY building ORDER BY total DESC";
$r_building = $conn->query($q_building);
$total_all = 0;
if ($r_building) {
    while ($b_row = $r_building->fetch_assoc()) {
        echo '<tr><td>' . htmlspecialchars($b_row['building']) . '</td><td align="right">' . $b_row['total'] . ' รายการ</td></tr>';
        $total_all += $b_row['total'];
    }
}
echo '<tr class="total-row"><td>รวมทั้งสิ้นในช่วงที่เลือก</td><td align="right">' . $total_all . ' รายการ</td></tr>';
echo '</table><br>';

echo '<table border="1" cellpadding="5" cellspacing="0" style="margin-bottom: 20px;">';
echo '<tr><td colspan="2" class="section-title">📶 อันดับชั้น ที่มีการแจ้งซ่อมบ่อยที่สุด</td></tr>';
echo '<tr><th>ระดับชั้น</th><th>จำนวนครั้งที่แจ้งซ่อม</th></tr>';
$q_floor = "SELECT floor, COUNT(*) as total FROM repairs $where_clause GROUP BY floor ORDER BY total DESC";
$r_floor = $conn->query($q_floor);
if ($r_floor) {
    while ($f_row = $r_floor->fetch_assoc()) {
        echo '<tr><td align="center">' . htmlspecialchars($f_row['floor']) . '</td><td align="right">' . $f_row['total'] . ' รายการ</td></tr>';
    }
}
echo '</table><br>';

echo '<table border="1" cellpadding="5" cellspacing="0" style="margin-bottom: 20px;">';
echo '<tr><td colspan="2" class="section-title">📌 สรุปสถานะปัจจุบัน</td></tr>';
echo '<tr><th>สถานะระบบ</th><th>จำนวนเคส</th></tr>';
$q_status = "SELECT status, COUNT(*) as total FROM repairs $where_clause GROUP BY status ORDER BY total DESC";
$r_status = $conn->query($q_status);
if ($r_status) {
    while ($s_row = $r_status->fetch_assoc()) {
        echo '<tr><td align="center">' . htmlspecialchars($s_row['status']) . '</td><td align="right">' . $s_row['total'] . ' รายการ</td></tr>';
    }
}
echo '</table>';

// คะแนนความพึงพอใจ
echo '<br><table border="1" cellpadding="5" cellspacing="0" style="margin-bottom: 20px;">';
echo '<tr><td colspan="2" class="section-title">⭐ สรุปคะแนนความพึงพอใจ</td></tr>';
echo '<tr><th>รายการ</th><th>ค่า</th></tr>';
$q_rate = "SELECT COUNT(*) AS rated, AVG(rating) AS avg_rating, SUM(user_confirmed=1) AS confirmed
           FROM repairs $where_clause AND rating IS NOT NULL";
// Fix: AND after WHERE might break - better rewrite
$q_rate = "SELECT
    SUM(CASE WHEN user_confirmed = 1 THEN 1 ELSE 0 END) AS confirmed,
    SUM(CASE WHEN rating IS NOT NULL THEN 1 ELSE 0 END) AS rated,
    AVG(rating) AS avg_rating
    FROM repairs $where_clause";
$r_rate = $conn->query($q_rate);
if ($r_rate && ($rate = $r_rate->fetch_assoc())) {
    echo '<tr><td>จำนวนที่ยืนยันรับงานคืน</td><td align="right">' . (int) $rate['confirmed'] . '</td></tr>';
    echo '<tr><td>จำนวนที่มีคะแนน</td><td align="right">' . (int) $rate['rated'] . '</td></tr>';
    echo '<tr><td>คะแนนเฉลี่ย</td><td align="right">' . ($rate['avg_rating'] !== null ? number_format((float) $rate['avg_rating'], 2) : '-') . '</td></tr>';
}
echo '</table>';

echo '<br clear="all" style="page-break-before:always">';

echo '<div class="title">📋 รายละเอียดข้อมูลตารางแจ้งซ่อมทั้งหมด (' . htmlspecialchars($report_title) . ')</div>';
echo '<table border="1" cellpadding="5" cellspacing="0">';
echo '<tr>
    <th>คิวที่</th>
    <th>ชื่อ-นามสกุล ผู้แจ้ง</th>
    <th>อาคาร/ตึก</th>
    <th>ชั้น</th>
    <th>ห้อง/สถานที่</th>
    <th>รายละเอียดความเสียหาย</th>
    <th>สถานะปัจจุบัน</th>
    <th>วันที่แจ้ง</th>
    <th>ยืนยันรับคืน</th>
    <th>คะแนน</th>
    <th>ความคิดเห็น</th>
    <th>รูปภาพความเสียหาย</th>
    <th>หลังจากซ่อมเสร็จแล้ว</th>
</tr>';

$query = "SELECT * FROM repairs $where_clause ORDER BY created_at DESC";
$result = $conn->query($query);

if ($result) {
    $index = 1;
    while ($row = $result->fetch_assoc()) {
        $confirmed = ((int) ($row['user_confirmed'] ?? 0) === 1) ? 'ยืนยันแล้ว' : 'ยังไม่ยืนยัน';
        $rating = $row['rating'] !== null && $row['rating'] !== '' ? (int) $row['rating'] : '-';

        echo '<tr>';
        echo '<td align="center">' . $index . '</td>';
        echo '<td>' . htmlspecialchars($row['fullname']) . '</td>';
        echo '<td>' . htmlspecialchars($row['building']) . '</td>';
        echo '<td align="center">' . htmlspecialchars($row['floor']) . '</td>';
        echo '<td>' . htmlspecialchars($row['room']) . '</td>';
        echo '<td>' . htmlspecialchars($row['details']) . '</td>';
        echo '<td align="center">' . htmlspecialchars($row['status']) . '</td>';
        echo '<td align="center">' . date('d/m/Y', strtotime($row['created_at'])) . '</td>';
        echo '<td align="center">' . $confirmed . '</td>';
        echo '<td align="center">' . $rating . '</td>';
        echo '<td>' . htmlspecialchars($row['rating_comment'] ?? '') . '</td>';
        echo '<td>' . excel_image_hyperlink($row['image'] ?? '') . '</td>';
        echo '<td>' . excel_image_hyperlink($row['after_image'] ?? '') . '</td>';
        echo '</tr>';
        $index++;
    }
    $result->free();
}

echo '</table></body></html>';
$conn->close();
exit();
