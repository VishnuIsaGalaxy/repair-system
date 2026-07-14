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
        .form-update { display: grid; gap: 10px; }
        .form-update select, .form-update input[type="file"] { width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 4px; }
        .form-update button { background: #00a65a; color: white; border: none; border-radius: 4px; padding: 10px 12px; cursor: pointer; font-weight: bold; }
        .form-update button:hover { background: #008d4c; }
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
            </form>
            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>ยังต้องการซ่อม</h3>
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
                        <h3>ซ่อมเสร็จแล้ว</h3>
                        <p><?php echo $statusCounts['ซ่อมเสร็จสิ้น']; ?></p>
                    </div>
                    <div class="stat-circle green">จบ</div>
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
                        <div class="legend-item"><span class="legend-dot red"></span>ยังต้องการซ่อม <?php echo $selectedStatusCounts['รอตรวจสอบ']; ?></div>
                        <div class="legend-item"><span class="legend-dot yellow"></span>กำลังซ่อม <?php echo $selectedStatusCounts['กำลังดำเนินการ']; ?></div>
                        <div class="legend-item"><span class="legend-dot green"></span>ซ่อมเสร็จแล้ว <?php echo $selectedStatusCounts['ซ่อมเสร็จสิ้น']; ?></div>
                    </div>
                </div>
            </div>
        </div>
        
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
                <form id="bulk-delete-form" action="delete_repairs.php" method="POST">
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
                                        <input type="checkbox" name="repair_ids[]" value="<?php echo (int)$repair['id']; ?>" class="case-checkbox" style="transform: scale(1.2); cursor: pointer;">
                                    </td>
                                    <td><?php echo $index + 1; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($repair['fullname']); ?></strong>
                                        <span class="small-text"><?php echo htmlspecialchars($repair['building'] . ' / ' . $repair['floor'] . ' / ' . $repair['room']); ?></span>
                                        <span class="small-text"><strong>สถานะ:</strong> <span class="badge <?php echo repair_badge_class($repair['status']); ?>"><?php echo htmlspecialchars($repair['status']); ?></span></span>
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
                                            <?php if (!empty($repair['image'])): ?>
                                                <img src="<?php echo htmlspecialchars($repair['image']); ?>" alt="ภาพแจ้งซ่อม">
                                            <?php endif; ?>
                                            <?php if (!empty($repair['after_image'])): ?>
                                                <img src="<?php echo htmlspecialchars($repair['after_image']); ?>" alt="ภาพหลังซ่อม">
                                            <?php endif; ?>
                                            <?php if (empty($repair['image']) && empty($repair['after_image'])): ?>
                                                <span class="small-text">ไม่มีรูปภาพแนบ</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="form-update">
                                            <form action="update_status.php" method="POST" enctype="multipart/form-data">
                                                <input type="hidden" name="repair_id" value="<?php echo (int)$repair['id']; ?>">
                                                <select name="status" required>
                                                    <option value="รอตรวจสอบ" <?php echo $repair['status'] === 'รอตรวจสอบ' ? 'selected' : ''; ?>>รอตรวจสอบ</option>
                                                    <option value="กำลังดำเนินการ" <?php echo $repair['status'] === 'กำลังดำเนินการ' ? 'selected' : ''; ?>>กำลังดำเนินการ</option>
                                                    <option value="ซ่อมเสร็จสิ้น" <?php echo $repair['status'] === 'ซ่อมเสร็จสิ้น' ? 'selected' : ''; ?>>ซ่อมเสร็จสิ้น</option>
                                                </select>
                                                <input type="file" name="after_image" accept="image/*">
                                                <button type="submit">บันทึก</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </form>
            <?php endif; ?>
        </div>
    </div> 
    <script>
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
