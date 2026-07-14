<?php
require_once 'db.php';
require_admin_login();

$adminUser = htmlspecialchars($_SESSION['admin_user'] ?? 'Admin');
$conn = db_init();
$repairs = [];
$statusCounts = array_fill_keys(repair_statuses(), 0);

$thaiMonths = ['มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];

// Check for seeded feedback
$seeded = isset($_GET['seeded']) && $_GET['seeded'] === '1';
$seededCount = isset($_GET['added']) ? intval($_GET['added']) : 0;

$result = $conn->query("SELECT * FROM repairs ORDER BY created_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $repairs[] = $row;
        if (isset($statusCounts[$row['status']])) {
            $statusCounts[$row['status']]++;
        }
    }
    $result->free();
}

// ดึงปี-เดือนทั้งหมดที่มีในฐานข้อมูล
$availableMonths = [];
$monthsResult = $conn->query("SELECT DISTINCT YEAR(created_at) AS year_val, MONTH(created_at) AS month_val FROM repairs ORDER BY year_val DESC, month_val DESC");

if ($monthsResult && $monthsResult->num_rows > 0) {
    while ($row = $monthsResult->fetch_assoc()) {
        $availableMonths[] = [
            'year' => (int) $row['year_val'],
            'month' => (int) $row['month_val'],
            'label' => $thaiMonths[(int) $row['month_val'] - 1] . ' ' . ($row['year_val'] + 543) // แสดงเป็น พ.ศ.
        ];
    }
} else {
    // ถ้าไม่มีข้อมูลเลย ให้แสดงเป็นเดือนปัจจุบันของปีปัจจุบัน
    $availableMonths[] = [
        'year' => (int)date('Y'),
        'month' => (int)date('n'),
        'label' => $thaiMonths[date('n')-1] . ' ' . (date('Y') + 543)
    ];
}


$selectedYear = $availableMonths[0]['year'];
$selectedMonth = $availableMonths[0]['month'];
if (isset($_GET['period'])) {
    $periodParts = explode('-', $_GET['period']);
    if (count($periodParts) === 2) {
        $selectedYear = intval($periodParts[0]);
        $selectedMonth = intval($periodParts[1]);
    }
} else {
    if (isset($_GET['year'])) {
        $selectedYear = intval($_GET['year']);
    }
    if (isset($_GET['month'])) {
        $selectedMonth = intval($_GET['month']);
    }
}
$selectedMonth = max(1, min(12, $selectedMonth));
$selectedKey = sprintf('%04d-%02d', $selectedYear, $selectedMonth);
$availableKeys = array_map(function ($item) {
    return sprintf('%04d-%02d', $item['year'], $item['month']);
}, $availableMonths);

if (!in_array($selectedKey, $availableKeys, true)) {
    $selectedYear = $availableMonths[0]['year'];
    $selectedMonth = $availableMonths[0]['month'];
    $selectedKey = sprintf('%04d-%02d', $selectedYear, $selectedMonth);
}

$selectedDate = DateTime::createFromFormat('!Y-n', "{$selectedYear}-{$selectedMonth}");
if (!$selectedDate) {
    $selectedYear = $availableMonths[0]['year'];
    $selectedMonth = $availableMonths[0]['month'];
    $selectedDate = DateTime::createFromFormat('!Y-n', "{$selectedYear}-{$selectedMonth}");
}
$selectedMonthLabel = $thaiMonths[$selectedMonth - 1] . ' ' . $selectedYear;

function getMonthCount($conn, $year, $month) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM repairs WHERE YEAR(created_at) = ? AND MONTH(created_at) = ?");
    $stmt->bind_param('ii', $year, $month);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = 0;
    if ($result) {
        $row = $result->fetch_assoc();
        $count = (int) ($row['total'] ?? 0);
    }
    $stmt->close();
    return $count;
}

function getMonthStatusCounts($conn, $year, $month) {
    $counts = array_fill_keys(repair_statuses(), 0);
    $stmt = $conn->prepare("SELECT status, COUNT(*) AS total FROM repairs WHERE YEAR(created_at) = ? AND MONTH(created_at) = ? GROUP BY status");
    $stmt->bind_param('ii', $year, $month);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $status = $row['status'];
            if (isset($counts[$status])) {
                $counts[$status] = (int) $row['total'];
            }
        }
    }
    $stmt->close();
    return $counts;
}

$selected_cases = getMonthCount($conn, $selectedYear, $selectedMonth);
$selectedStatusCounts = getMonthStatusCounts($conn, $selectedYear, $selectedMonth);
$total_cases = count($repairs);
$chartColors = [
    'รอตรวจสอบ' => '#ef4444',
    'กำลังดำเนินการ' => '#f59e0b',
    'รออะไหล่' => '#8b5cf6',
    'ไม่อนุมัติ/ตีกลับ' => '#f97316',
    'ซ่อมเสร็จสิ้น' => '#22c55e',
    'ยกเลิกการแจ้ง' => '#94a3b8',
];
$chartGradient = '#e5e7eb';
if ($selected_cases > 0) {
    $segments = [];
    $start = 0;
    foreach ($chartColors as $st => $color) {
        $count = (int) ($selectedStatusCounts[$st] ?? 0);
        if ($count <= 0) {
            continue;
        }
        $pct = round($count * 100 / $selected_cases);
        if ($pct <= 0) {
            continue;
        }
        $end = min(100, $start + $pct);
        $segments[] = sprintf('%s %d%% %d%%', $color, $start, $end);
        $start = $end;
    }
    if (!empty($segments)) {
        $chartGradient = 'conic-gradient(' . implode(', ', $segments) . ')';
    }
}
$awaitingConfirm = 0;
foreach ($repairs as $r) {
    if ($r['status'] === 'ซ่อมเสร็จสิ้น' && (int) ($r['user_confirmed'] ?? 0) === 0) {
        $awaitingConfirm++;
    }
}

$conn->close();

function badgeClass($status) {
    return repair_badge_class($status);
}

// นับจำนวนคำตอบกลับต่อเคส
$replyCounts = [];
$conn2 = db_connect();
$rc = $conn2->query('SELECT repair_id, COUNT(*) AS total FROM repair_replies GROUP BY repair_id');
if ($rc) {
    while ($row = $rc->fetch_assoc()) {
        $replyCounts[(int) $row['repair_id']] = (int) $row['total'];
    }
    $rc->free();
}
$conn2->close();

function statusLabel($status) {
    $map = [
        'รอตรวจสอบ' => 'รอตรวจสอบ',
        'กำลังดำเนินการ' => 'กำลังซ่อม',
        'รออะไหล่' => 'รออะไหล่',
        'ไม่อนุมัติ/ตีกลับ' => 'ตีกลับ',
        'ซ่อมเสร็จสิ้น' => 'ซ่อมเสร็จ',
        'ยกเลิกการแจ้ง' => 'ยกเลิก',
    ];
    return $map[$status] ?? $status;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แดชบอร์ดเจ้าหน้าที่ IT</title>
    <style>
        body { margin: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; color: #333; }
        .header-bar { background-color: #222d32; color: white; padding: 18px 30px; display: flex; justify-content: space-between; align-items: center; }
        .header-bar a { color: white; text-decoration: none; background-color: #d9534f; padding: 10px 16px; border-radius: 4px; font-size: 0.95rem; font-weight: bold; }
        .header-bar a:hover { background-color: #c9302c; }
        .main-container { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
        .dashboard-card { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 4px 18px rgba(0,0,0,0.08); margin-bottom: 24px; }
        .dashboard-card h2 { margin-top: 0; color: #222; }
        .dashboard-card p { color: #555; line-height: 1.7; }
        .dashboard-stats { display: flex; gap: 20px; margin-bottom: 25px; flex-wrap: wrap; }
        .stat-card { flex: 1; min-width: 260px; background: #fafafa; border: 1px solid #ececec; padding: 18px 20px; border-radius: 10px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 2px 8px rgba(0,0,0,0.04); }
        .stat-info { display: flex; flex-direction: column; gap: 6px; }
        .stat-info h3 { font-size: 0.95rem; color: #666; text-transform: uppercase; margin: 0; font-weight: 600; letter-spacing: 0.02em; }
        .stat-info p { font-size: 2.2rem; margin: 0; color: #222; font-weight: bold; }
        .stat-circle { width: 66px; height: 66px; border-radius: 50%; color: white; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; font-weight: bold; box-shadow: 0 4px 10px rgba(0,0,0,0.12); }
        .stat-circle.red { background-color: #ef4444; box-shadow: 0 4px 10px rgba(239,68,68,0.18); }
        .stat-circle.yellow { background-color: #f59e0b; box-shadow: 0 4px 10px rgba(245,158,11,0.18); }
        .stat-circle.green { background-color: #22c55e; box-shadow: 0 4px 10px rgba(34,197,94,0.18); }
        .status-chart-row { display: flex; gap: 16px; flex-wrap: wrap; margin-top: 18px; }
        .month-selector { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 20px; }
        .month-selector label { font-size: 0.95rem; color: #475569; font-weight: 600; }
        .month-selector select, .month-selector button { padding: 10px 14px; border-radius: 10px; border: 1px solid #d1d5db; font-size: 0.95rem; }
        .month-selector button { background-color: #0f9d58; color: white; border-color: transparent; cursor: pointer; }
        .month-selector button:hover { background-color: #0b7a43; }
        .btn-seed { display: inline-block; margin-left: 12px; padding: 10px 14px; background: #6366f1; color: white; border-radius: 8px; text-decoration: none; font-weight: 600; }
        .btn-seed:hover { background: #4f46e5; }
        .summary-card { flex: 1; min-width: 220px; background: #fafafa; border: 1px solid #ececec; padding: 18px 20px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); }
        .summary-card small { display: block; color: #555; font-size: 0.92rem; margin-bottom: 8px; }
        .summary-card strong { display: block; font-size: 2rem; color: #111; }
        .chart-card { flex: 1; min-width: 240px; background: #fafafa; border: 1px solid #ececec; padding: 18px 20px; border-radius: 10px; display: flex; flex-direction: column; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(0,0,0,0.04); text-align: center; }
        .chart-card small { display: block; color: #555; font-size: 0.92rem; margin-bottom: 8px; }
        .chart-card strong { display: block; font-size: 1.2rem; color: #111; margin-bottom: 14px; }
        .circle-chart { width: 136px; height: 136px; border-radius: 50%; display: flex; align-items: center; justify-content: center; position: relative; }
        .circle-chart::after { content: ''; position: absolute; width: 84px; height: 84px; border-radius: 50%; background: white; }
        .circle-chart-inner { position: relative; text-align: center; }
        .circle-chart-inner span { display: block; font-size: 1.8rem; font-weight: 700; color: #111; }
        .chart-footer { margin-top: 16px; color: #4b5563; font-size: 0.95rem; }
        .status-legend { display: flex; gap: 10px; flex-wrap: wrap; justify-content: center; margin-top: 12px; }
        .legend-item { display: flex; align-items: center; gap: 8px; font-size: 0.92rem; color: #475569; }
        .legend-dot { width: 12px; height: 12px; border-radius: 50%; display: inline-block; }
        .legend-dot.red { background: #ef4444; }
        .legend-dot.yellow { background: #f59e0b; }
        .legend-dot.green { background: #22c55e; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .data-table th, .data-table td { padding: 14px 12px; border-bottom: 1px solid #e9ecef; vertical-align: top; }
        .data-table th { background: #f7f8fa; color: #555; text-align: left; }
        .badge { padding: 6px 12px; border-radius: 999px; font-weight: bold; display: inline-block; font-size: 0.85rem; }
        .badge-process { background: #cce5ff; color: #004085; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-waiting { background: #fff3cd; color: #856404; }
        .badge-parts { background: #ede9fe; color: #5b21b6; }
        .badge-reject { background: #ffedd5; color: #9a3412; }
        .badge-cancel { background: #e2e8f0; color: #475569; }
        .stat-circle.purple { background-color: #8b5cf6; }
        .stat-circle.orange { background-color: #f97316; }
        .stat-circle.gray { background-color: #94a3b8; }
        .legend-dot.purple { background: #8b5cf6; }
        .legend-dot.orange { background: #f97316; }
        .legend-dot.gray { background: #94a3b8; }
        .compare-box { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; min-width: 220px; }
        .compare-item { text-align: center; }
        .compare-item span { display: block; font-size: 0.78rem; color: #64748b; margin-bottom: 4px; font-weight: 600; }
        .compare-item img { width: 100%; height: 90px; object-fit: cover; border-radius: 6px; border: 1px solid #ddd; cursor: pointer; }
        .feedback-ok { color: #166534; font-size: 0.82rem; font-weight: 600; }
        .feedback-wait { color: #b45309; font-size: 0.82rem; font-weight: 600; }
        .stars { color: #f59e0b; letter-spacing: 1px; }
        .reject-box { display: none; }
        .reject-box.show { display: block; }
        .modal-compare {
            display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.75);
            z-index: 9999; align-items: center; justify-content: center; padding: 20px;
        }
        .modal-compare.open { display: flex; }
        .modal-compare-inner {
            background: #fff; border-radius: 12px; padding: 18px; max-width: 900px; width: 100%;
            display: grid; grid-template-columns: 1fr 1fr; gap: 16px;
        }
        .modal-compare-inner img { width: 100%; border-radius: 8px; max-height: 70vh; object-fit: contain; background: #f1f5f9; }
        .modal-compare-inner h4 { margin: 0 0 8px; font-size: 0.95rem; color: #334155; text-align: center; }
        .modal-close { grid-column: 1 / -1; background: #334155; color: #fff; border: none; padding: 10px; border-radius: 8px; cursor: pointer; font-weight: 700; }
        @media (max-width: 700px) {
            .compare-box, .modal-compare-inner { grid-template-columns: 1fr; }
        }
        .form-update { display: grid; gap: 10px; }
        .form-update select, .form-update input[type="file"] { width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 4px; }
        .form-update button { background: #00a65a; color: white; border: none; border-radius: 4px; padding: 10px 12px; cursor: pointer; font-weight: bold; }
        .form-update button:hover { background: #008d4c; }
        .btn-view-case {
            display: inline-block; margin-top: 8px; padding: 8px 12px;
            background: #1877f2; color: #fff; border-radius: 6px;
            text-decoration: none; font-size: 0.85rem; font-weight: 600; text-align: center;
        }
        .btn-view-case:hover { background: #166fe5; }
        .reply-count { display: inline-block; margin-left: 6px; background: #e7f3ff; color: #1877f2; padding: 2px 8px; border-radius: 999px; font-size: 0.78rem; font-weight: 700; }
        .no-data { color: #777; padding: 14px 0; }
        .request-details { color: #555; font-size: 0.95rem; line-height: 1.5; }
        .request-images { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 10px; }
        .request-images img { width: 160px; height: 110px; object-fit: cover; border-radius: 6px; border: 1px solid #ddd; }
        .small-text { display: block; color: #777; font-size: 0.9rem; margin-top: 6px; }
        
        /* สไตล์กล่องดาวน์โหลดรายงาน Excel */
        .excel-filter-box { display: flex; gap: 12px; align-items: center; background-color: #f8fafc; padding: 12px 18px; border-radius: 8px; border: 1px solid #e2e8f0; }
        .excel-filter-box select { padding: 8px 12px; border-radius: 6px; border: 1px solid #cbd5e1; background-color: white; font-size: 0.9rem; cursor: pointer; }
        .btn-excel { display: inline-flex; align-items: center; gap: 6px; background-color: #107c41; color: white; border: none; padding: 9px 16px; border-radius: 6px; cursor: pointer; font-weight: bold; text-decoration: none; font-size: 0.92rem; transition: background 0.2s; }
        .btn-excel:hover { background-color: #0b592e; }
    </style>
</head>
<body>
    <div class="header-bar">
        <span>🛠️ Dashboard - จัดการระบบแจ้งซ่อม (สำหรับเจ้าหน้าที่)</span>
        <a href="logout.php">🚪 ออกจากระบบ</a>
    </div>
    <div class="main-container">
        <?php if ($seeded): ?>
            <div style="background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; text-align: center;">
                เพิ่มเคสตัวอย่างสำเร็จ จำนวน <?php echo $seededCount; ?> รายการ
            </div>
        <?php endif; ?>
        <div class="dashboard-card">
            <h2>สวัสดีคุณ <?php echo $adminUser; ?></h2>
            <p>คุณเข้าสู่ระบบเจ้าหน้าที่ IT แล้ว สามารถตรวจสอบคำขอแจ้งซ่อม ดูสถานะ และอัปเดตงานได้จากหน้านี้</p>
        </div>

        <div class="dashboard-card">
            <h2>ภาพรวมสถานะงาน</h2>
            <form class="month-selector" method="GET" action="admin.php">
                <label for="period">เลือกเดือน:</label>
                <select id="period" name="period">
                    <?php foreach ($availableMonths as $item): ?>
                        <?php $optionKey = sprintf('%04d-%02d', $item['year'], $item['month']); ?>
                        <option value="<?php echo $optionKey; ?>" <?php echo $optionKey === $selectedKey ? 'selected' : ''; ?>><?php echo $item['label']; ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">แสดงผล</button>
                <a class="btn-seed" href="sync_supabase.php" style="background:#0ea5e9;">☁ ซิงก์ Supabase</a>
            </form>
            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>รอตรวจสอบ</h3>
                        <p><?php echo $statusCounts['รอตรวจสอบ']; ?></p>
                    </div>
                    <div class="stat-circle red">รอ</div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>กำลังซ่อม</h3>
                        <p><?php echo $statusCounts['กำลังดำเนินการ']; ?></p>
                    </div>
                    <div class="stat-circle yellow">ซ่อม</div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>รออะไหล่</h3>
                        <p><?php echo $statusCounts['รออะไหล่']; ?></p>
                    </div>
                    <div class="stat-circle purple">อะไหล่</div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>ตีกลับ</h3>
                        <p><?php echo $statusCounts['ไม่อนุมัติ/ตีกลับ']; ?></p>
                    </div>
                    <div class="stat-circle orange">คืน</div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>ซ่อมเสร็จแล้ว</h3>
                        <p><?php echo $statusCounts['ซ่อมเสร็จสิ้น']; ?></p>
                    </div>
                    <div class="stat-circle green">จบ</div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>ยกเลิก / รอผู้ยืนยัน</h3>
                        <p><?php echo $statusCounts['ยกเลิกการแจ้ง']; ?> / <?php echo $awaitingConfirm; ?></p>
                    </div>
                    <div class="stat-circle gray">อื่น</div>
                </div>
            </div>
            <div class="status-chart-row">
                <div class="summary-card">
                    <small>เคสเดือนนี้</small>
                    <strong><?php echo $selected_cases; ?></strong>
                </div>
                <div class="summary-card">
                    <small>เคสรวมทั้งหมด</small>
                    <strong><?php echo $total_cases; ?></strong>
                </div>
                <div class="chart-card">
                    <small>เดือนที่เลือก</small>
                    <strong><?php echo $selectedMonthLabel; ?></strong>
                    <div class="circle-chart" style="background: <?php echo htmlspecialchars($chartGradient); ?>;">
                        <div class="circle-chart-inner">
                            <span><?php echo $selected_cases; ?></span>
                        </div>
                    </div>
                    <div class="chart-footer">สัดส่วนสถานะเคสเดือนนี้</div>
                    <div class="status-legend">
                        <?php foreach ($chartColors as $st => $color): ?>
                            <div class="legend-item">
                                <span class="legend-dot" style="background:<?php echo $color; ?>;"></span>
                                <?php echo htmlspecialchars(statusLabel($st)); ?>
                                <?php echo (int) ($selectedStatusCounts[$st] ?? 0); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if (isset($_GET['updated']) && $_GET['updated'] === '1'): ?>
            <div style="background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; text-align: center;">
                อัปเดตสถานะเรียบร้อยแล้ว
            </div>
        <?php endif; ?>

        <div class="dashboard-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 14px;">
                <h2>รายการแจ้งซ่อมทั้งหมด</h2>
                
                <form action="export_excel.php" method="GET" class="excel-filter-box">
                    <select name="month" id="excel_month">
                        <option value="all">-- รวมทั้งปี (ทุกเดือน) --</option>
                        <option value="01" <?php echo sprintf('%02d', $selectedMonth) === '01' ? 'selected' : ''; ?>>มกราคม</option>
                        <option value="02" <?php echo sprintf('%02d', $selectedMonth) === '02' ? 'selected' : ''; ?>>กุมภาพันธ์</option>
                        <option value="03" <?php echo sprintf('%02d', $selectedMonth) === '03' ? 'selected' : ''; ?>>มีนาคม</option>
                        <option value="04" <?php echo sprintf('%02d', $selectedMonth) === '04' ? 'selected' : ''; ?>>เมษายน</option>
                        <option value="05" <?php echo sprintf('%02d', $selectedMonth) === '05' ? 'selected' : ''; ?>>พฤษภาคม</option>
                        <option value="06" <?php echo sprintf('%02d', $selectedMonth) === '06' ? 'selected' : ''; ?>>มิถุนายน</option>
                        <option value="07" <?php echo sprintf('%02d', $selectedMonth) === '07' ? 'selected' : ''; ?>>กรกฎาคม</option>
                        <option value="08" <?php echo sprintf('%02d', $selectedMonth) === '08' ? 'selected' : ''; ?>>สิงหาคม</option>
                        <option value="09" <?php echo sprintf('%02d', $selectedMonth) === '09' ? 'selected' : ''; ?>>กันยายน</option>
                        <option value="10" <?php echo sprintf('%02d', $selectedMonth) === '10' ? 'selected' : ''; ?>>ตุลาคม</option>
                        <option value="11" <?php echo sprintf('%02d', $selectedMonth) === '11' ? 'selected' : ''; ?>>พฤศจิกายน</option>
                        <option value="12" <?php echo sprintf('%02d', $selectedMonth) === '12' ? 'selected' : ''; ?>>ธันวาคม</option>
                    </select>
                    
                    <select name="year" id="excel_year">
                        <?php 
                        $currYear = (int)date('Y');
                        for($y = $currYear; $y >= $currYear - 5; $y--) {
                            $selectedAttr = ($y === $selectedYear) ? 'selected' : '';
                            echo "<option value='$y' $selectedAttr>$y</option>";
                        }
                        ?>
                    </select>

                    <button type="submit" class="btn-excel">📊 ดาวน์โหลด Excel</button>
                    
                    <button type="button" id="btn-delete-selected" style="background-color: #ef4444; color: white; border: none; padding: 10px 16px; border-radius: 6px; cursor: pointer; font-weight: bold; display: none;">
                        🗑️ ลบรายการที่เลือก (<span id="select-count">0</span>)
                    </button>
                </form>
            </div>

            <?php if (empty($repairs)): ?>
                <p class="no-data">ยังไม่มีรายการแจ้งซ่อมในระบบ</p>
            <?php else: ?>
                <form id="bulk-delete-form" action="delete_repairs.php" method="POST" style="display:none;" aria-hidden="true"></form>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 5%; text-align: center;">
                                    <input type="checkbox" id="check-all" style="transform: scale(1.2); cursor: pointer;">
                                </th>
                                <th style="width: 6%;">คิว</th>
                                <th style="width: 23%;">ผู้แจ้ง / สถานที่</th>
                                <th style="width: 18%;">เวลา / วันที่</th>
                                <th style="width: 18%;">รายละเอียด</th>
                                <th style="width: 14%;">ภาพประกอบ</th>
                                <th style="width: 16%;">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($repairs as $index => $repair): ?>
                                <tr>
                                    <td style="text-align: center; vertical-align: middle;">
                                        <input type="checkbox" form="bulk-delete-form" name="repair_ids[]" value="<?php echo (int)$repair['id']; ?>" class="case-checkbox" style="transform: scale(1.2); cursor: pointer;">
                                    </td>
                                    <td><?php echo $index + 1; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($repair['fullname']); ?></strong>
                                        <span class="small-text"><?php echo htmlspecialchars($repair['building'] . ' / ' . $repair['floor'] . ' / ' . $repair['room']); ?></span>
                                        <span class="small-text"><strong>สถานะ:</strong> <span class="badge <?php echo badgeClass($repair['status']); ?>"><?php echo htmlspecialchars($repair['status']); ?></span></span>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars(substr($repair['booking_time'], 0, 5)); ?> น.<br>
                                        <span class="small-text"><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($repair['created_at']))); ?></span>
                                    </td>
                                    <td class="request-details">
                                        <?php echo nl2br(htmlspecialchars($repair['details'])); ?>
                                    </td>
                                    <td>
                                        <div class="request-images">
                                            <?php
                                            $beforeUrl = repair_image_url($repair['image'] ?? '');
                                            $afterUrl = repair_image_url($repair['after_image'] ?? '');
                                            ?>
                                            <?php if ($beforeUrl || $afterUrl): ?>
                                                <div class="compare-box">
                                                    <div class="compare-item">
                                                        <span>ก่อนซ่อม</span>
                                                        <?php if ($beforeUrl): ?>
                                                            <img src="<?php echo htmlspecialchars($beforeUrl); ?>" alt="ก่อนซ่อม"
                                                                 onclick="openCompare('<?php echo htmlspecialchars($beforeUrl, ENT_QUOTES); ?>','<?php echo htmlspecialchars($afterUrl, ENT_QUOTES); ?>')">
                                                        <?php else: ?>
                                                            <span class="small-text">ไม่มีรูป</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="compare-item">
                                                        <span>หลังซ่อม</span>
                                                        <?php if ($afterUrl): ?>
                                                            <img src="<?php echo htmlspecialchars($afterUrl); ?>" alt="หลังซ่อม"
                                                                 onclick="openCompare('<?php echo htmlspecialchars($beforeUrl, ENT_QUOTES); ?>','<?php echo htmlspecialchars($afterUrl, ENT_QUOTES); ?>')">
                                                        <?php else: ?>
                                                            <span class="small-text">ยังไม่มี</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <?php if ($beforeUrl && $afterUrl): ?>
                                                    <button type="button" class="btn-view-case" style="background:#64748b;margin-top:6px;width:100%;border:none;cursor:pointer;"
                                                        onclick="openCompare('<?php echo htmlspecialchars($beforeUrl, ENT_QUOTES); ?>','<?php echo htmlspecialchars($afterUrl, ENT_QUOTES); ?>')">🔎 เปรียบเทียบภาพ</button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="small-text">ไม่มีรูปภาพแนบ</span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($repair['status'] === 'ซ่อมเสร็จสิ้น'): ?>
                                            <?php if ((int) ($repair['user_confirmed'] ?? 0) === 1): ?>
                                                <div class="feedback-ok" style="margin-top:8px;">
                                                    ✅ ผู้แจ้งยืนยันแล้ว
                                                    <?php if (!empty($repair['rating'])): ?>
                                                        <span class="stars"><?php echo str_repeat('★', (int) $repair['rating']); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="feedback-wait" style="margin-top:8px;">⏳ รอผู้แจ้งยืนยันรับงานคืน</div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if ($repair['status'] === 'ไม่อนุมัติ/ตีกลับ' && !empty($repair['reject_reason'])): ?>
                                            <span class="small-text" style="color:#9a3412;">เหตุผลตีกลับ: <?php echo htmlspecialchars($repair['reject_reason']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="form-update">
                                            <a href="view_case.php?id=<?php echo (int) $repair['id']; ?>&from=admin" class="btn-view-case">💬 ดูเคส / ตอบกลับ<?php if (!empty($replyCounts[$repair['id']])): ?><span class="reply-count"><?php echo $replyCounts[$repair['id']]; ?></span><?php endif; ?></a>
                                            <form action="update_status.php" method="POST" enctype="multipart/form-data" style="margin-top:8px;" class="status-form">
                                                <input type="hidden" name="repair_id" value="<?php echo (int)$repair['id']; ?>">
                                                <select name="status" required class="status-select" onchange="toggleReject(this)">
                                                    <?php foreach (repair_statuses() as $st): ?>
                                                        <option value="<?php echo htmlspecialchars($st); ?>" <?php echo $repair['status'] === $st ? 'selected' : ''; ?>><?php echo htmlspecialchars($st); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <div class="reject-box <?php echo $repair['status'] === 'ไม่อนุมัติ/ตีกลับ' ? 'show' : ''; ?>">
                                                    <textarea name="reject_reason" rows="2" placeholder="เหตุผลที่ตีกลับ / ข้อมูลที่ไม่ครบ..." style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;"><?php echo htmlspecialchars($repair['reject_reason'] ?? ''); ?></textarea>
                                                </div>
                                                <input type="file" name="after_image" accept="image/*">
                                                <button type="submit">บันทึก</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal-compare" id="compareModal" onclick="if(event.target===this)closeCompare()">
        <div class="modal-compare-inner">
            <div>
                <h4>ก่อนซ่อม (Before)</h4>
                <img id="compareBefore" src="" alt="ก่อนซ่อม">
            </div>
            <div>
                <h4>หลังซ่อม (After)</h4>
                <img id="compareAfter" src="" alt="หลังซ่อม">
            </div>
            <button type="button" class="modal-close" onclick="closeCompare()">ปิด</button>
        </div>
    </div>

    <script>
    function openCompare(beforeSrc, afterSrc) {
        const modal = document.getElementById('compareModal');
        document.getElementById('compareBefore').src = beforeSrc || '';
        document.getElementById('compareAfter').src = afterSrc || '';
        document.getElementById('compareBefore').style.display = beforeSrc ? 'block' : 'none';
        document.getElementById('compareAfter').style.display = afterSrc ? 'block' : 'none';
        modal.classList.add('open');
    }
    function closeCompare() {
        document.getElementById('compareModal').classList.remove('open');
    }
    function toggleReject(selectEl) {
        const box = selectEl.closest('form').querySelector('.reject-box');
        if (!box) return;
        if (selectEl.value === 'ไม่อนุมัติ/ตีกลับ') {
            box.classList.add('show');
        } else {
            box.classList.remove('show');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const checkAll = document.getElementById('check-all');
        const checkboxes = document.querySelectorAll('.case-checkbox');
        const btnDelete = document.getElementById('btn-delete-selected');
        const selectCount = document.getElementById('select-count');
        const form = document.getElementById('bulk-delete-form');

        function updateDeleteButton() {
            const checkedCount = document.querySelectorAll('.case-checkbox:checked').length;
            selectCount.textContent = checkedCount;
            if (checkedCount > 0) {
                btnDelete.style.display = 'block';
            } else {
                btnDelete.style.display = 'none';
            }
        }

        if (checkAll) {
            checkAll.addEventListener('change', function () {
                checkboxes.forEach(cb => cb.checked = this.checked);
                updateDeleteButton();
            });
        }

        checkboxes.forEach(cb => {
            cb.addEventListener('change', function () {
                if (!this.checked) {
                    checkAll.checked = false;
                } else if (document.querySelectorAll('.case-checkbox:checked').length === checkboxes.length) {
                    checkAll.checked = true;
                }
                updateDeleteButton();
            });
        });

        if (btnDelete) {
            btnDelete.addEventListener('click', function () {
                if (confirm('คุณแน่ใจหรือไม่ว่าต้องการลบรายการที่เลือกทั้งหมด? การกระทำนี้ไม่สามารถย้อนคืนได้')) {
                    form.submit();
                }
            });
        }
    });
    </script>

</body>
</html>
