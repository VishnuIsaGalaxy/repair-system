<?php
require_once 'db.php';
$conn = db_init();

$requests = [];
$statusCounts = array_fill_keys(repair_statuses(), 0);
$result = $conn->query("SELECT * FROM repairs ORDER BY created_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
        if (isset($statusCounts[$row['status']])) {
            $statusCounts[$row['status']]++;
        }
    }
    $result->free();
}
$conn->close();

function badgeClass($status) {
    return repair_badge_class($status);
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบบริหารจัดการบริการไอที (IT Service Management)</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f9; color: #333; }

        /* แบนเนอร์ด้านบนสุด */
        .header-banner {
            background: linear-gradient(135deg, #0f9d58 0%, #0b7541 100%);
            color: white;
            padding: 18px 35px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .banner-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .faculty-logo {
            height: 125px;
            width: autopx;
            object-fit: contain;
            background-color: rgba(255, 255, 255, 0.9);
            padding: 4px;
            border-radius: 8px;
        }

        .banner-title-group h1 {
            font-size: 2.5rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        
        .banner-title-group p {
            font-size: 1.5rem;
            opacity: 0.9;
            margin-top: 2px;
        }

        .banner-right {
            text-align: right;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
        }

       
        
        .btn-login-link:hover {
            background-color: #ffffff;
            color: #0f9d58;
            box-shadow: 0 2px 6px rgba(0,0,0,0.15);
        }

        /* ส่วนเนื้อหาหลัก */
        .main-container {
            max-width: 1140px;
            margin: 30px auto;
            background: white;
            padding: 28px;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.06);
        }

        .title-section {
            margin-bottom: 24px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eef2f7;
        }
        .title-section h2 { color: #222; font-size: 1.5rem; margin-bottom: 4px; }

        .overview-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 18px; margin-bottom: 28px; }
        .overview-card { background: #fbfcfd; border: 1px solid #edf2f7; padding: 18px 22px; border-radius: 14px; box-shadow: 0 4px 20px rgba(33,37,41,0.02); }
        .overview-card small { display: block; color: #5f6c7b; font-size: 0.9rem; margin-bottom: 6px; }
        .overview-card strong { display: block; font-size: 1.8rem; color: #111827; }

        .booking-form {
            background-color: #ffffff;
            padding: 24px;
            border-radius: 16px;
            border: 1px solid #edf2f7;
            margin-bottom: 32px;
            box-shadow: 0 8px 24px rgba(15,23,42,0.04);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 18px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .form-group label { font-weight: 600; color: #344054; font-size: 0.95rem; }
        
        input[type="text"], input[type="time"], input[type="file"], select, textarea {
            padding: 14px 16px;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            outline: none;
            font-size: 0.95rem;
            background-color: #f8fafc;
            width: 100%;
        }
        input:focus, select:focus, textarea:focus { border-color: #0f9d58; box-shadow: 0 0 0 4px rgba(15,157,88,0.08); }
        textarea { resize: vertical; min-height: 130px; }
        input[type="file"] { padding: 12px 14px; background: #fff; cursor: pointer; }
        .btn-submit {
            background-color: #f59e0b;
            color: white;
            border: none;
            padding: 14px 28px;
            font-weight: 700;
            border-radius: 12px;
            cursor: pointer;
            transition: background 0.2s ease;
            font-size: 1rem;
            margin-top: 10px;
        }
        .btn-submit:hover { background-color: #d97706; }

        .queue-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .queue-table th {
            background-color: #f8fafc; color: #334155; text-align: left;
            padding: 16px 18px; font-size: 0.92rem; border-bottom: 1px solid #e2e8f0;
        }
        .queue-table td { padding: 16px 18px; border-bottom: 1px solid #e2e8f0; font-size: 0.95rem; vertical-align: middle; color: #475569; }
        .queue-table tr:hover { background-color: #f1f5f9; }
        .text-center { text-align: center; }

        .badge { padding: 7px 12px; border-radius: 999px; font-size: 0.82rem; font-weight: 700; display: inline-flex; align-items: center; }
        .badge-waiting { background-color: #fef3c7; color: #92400e; }
        .badge-process { background-color: #dbeafe; color: #1e40af; }
        .badge-success { background-color: #dcfce7; color: #166534; }
        .badge-parts { background-color: #ede9fe; color: #5b21b6; }
        .badge-reject { background-color: #ffedd5; color: #9a3412; }
        .badge-cancel { background-color: #e2e8f0; color: #475569; }
        .no-data { text-align: center; color: #64748b; padding: 24px 0; }

        /* ปรับแต่งให้รองรับการแสดงผลบนมือถือสวยงามขึ้น */
        @media (max-width: 768px) {
            .header-banner { flex-direction: column; text-align: center; gap: 15px; padding: 15px; }
            .banner-left { flex-direction: column; gap: 10px; }
            .banner-right { align-items: center; text-align: center; }
            .form-row { grid-template-columns: 1fr; gap: 15px; }
            .overview-cards { grid-template-columns: 1fr; gap: 10px; }
            .main-container { margin: 15px; padding: 15px; }
        }
    </style>
</head>
<body>
   
    <header class="header-banner">
        <div class="banner-left">
            <img src="logo2.png" alt="โลโก้คณะ" class="faculty-logo">
            <div class="banner-title-group">
                <h1>ระบบบริหารจัดการบริการไอที (IT Service Management)</h1>
                <p>มหาวิทยาลัยการกีฬาแห่งชาติ วิทยาเขตมหาสารคาม</p>
            </div>
    </header>

    <div class="main-container">
        
        <div class="title-section">
            <h2>ลงทะเบียนแจ้งปัญหาและขอรับบริการซ่อมบำรุง</h2>
        </div>

        <div class="overview-cards">
            <div class="overview-card">
                <small>🔴 รอตรวจสอบ</small>
                <strong><?php echo $statusCounts['รอตรวจสอบ']; ?> รายการ</strong>
            </div>
            <div class="overview-card">
                <small>🔵 กำลังดำเนินการ / รออะไหล่</small>
                <strong><?php echo $statusCounts['กำลังดำเนินการ'] + $statusCounts['รออะไหล่']; ?> รายการ</strong>
            </div>
            <div class="overview-card">
                <small>🟢 ซ่อมเสร็จสิ้น</small>
                <strong><?php echo $statusCounts['ซ่อมเสร็จสิ้น']; ?> รายการ</strong>
            </div>
            <div class="overview-card">
                <small>🟠 ตีกลับแก้ไข</small>
                <strong><?php echo $statusCounts['ไม่อนุมัติ/ตีกลับ']; ?> รายการ</strong>
            </div>
            <div class="overview-card">
                <small>⚪ ยกเลิกการแจ้ง</small>
                <strong><?php echo $statusCounts['ยกเลิกการแจ้ง']; ?> รายการ</strong>
            </div>
        </div>

        <form class="booking-form" action="process.php" method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label for="fullname">ชื่อ-นามสกุล ผู้แจ้ง:</label>
                    <input type="text" id="fullname" name="fullname" placeholder="กรอกชื่อและนามสกุล..." required>
                </div>
                <div class="form-group">
    <label for="booking_date">วันที่สะดวกให้เข้าซ่อม:</label>
    <input type="date" id="booking_date" name="booking_date" required min="<?php echo date('Y-m-d'); ?>">
</div>
                <div class="form-group">
                    <label for="booking_time">เวลาที่สะดวกให้เข้าซ่อม:</label>
                    <input type="time" id="booking_time" name="booking_time" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="building">เลือกอาคาร/ตึก:</label>
<select id="building" name="building" required>
    <option value="">-- เลือกรหัสและชื่ออาคาร --</option>
    
    <optgroup label="อาคารเรียน">
        <option value="B1 อาคารเรียน 1">B1 - อาคารเรียน 1</option>
        <option value="B2 อาคารเรียน 2">B2 - อาคารเรียน 2</option>
        <option value="B3 อาคารเรียน 3">B3 - อาคารเรียน 3</option>
    </optgroup>

    <optgroup label="อาคารส่วนกลาง (BC/BD)">
        <option value="BC1 อาคารวิทยบริการ">BC1 - อาคารวิทยบริการ</option>
        <option value="BC2 อาคารโรงอาหาร-หอประชุม">BC2 - อาคารโรงอาหาร-หอประชุม</option>
        <option value="BC3 อาคารพัสดุ">BC3 - อาคารพัสดุ</option>
        <option value="BC4 อาคารสโมสรนักศึกษา">BC4 - อาคารสโมสรนักศึกษา</option>
        <option value="BC5 อาคารปฏิบัติการวิทยาศาสตร์">BC5 - อาคารปฏิบัติการวิทยาศาสตร์</option>
        <option value="BC6 อาคารศูนย์ศิลปวัฒนธรรม">BC6 - อาคารศูนย์ศิลปวัฒนธรรม</option>
        <option value="BC7 อาคารปฏิบัติการศึกษาศาสตร์">BC7 - อาคารปฏิบัติการศึกษาศาสตร์</option>
        <option value="BC8 อาคารศูนย์วิทยาศาสตร์การกีฬา">BC8 - อาคารศูนย์วิทยาศาสตร์การกีฬา</option>
        <option value="BC9 อาคารชั่วคราว">BC9 - อาคารชั่วคราว</option>
        <option value="BD1 อาคารหอพักนักศึกษา">BD1 - อาคารหอพักนักศึกษา</option>
    </optgroup>

    <optgroup label="อาคารฝึกซ้อมกีฬา (G)">
        <option value="G1 อาคารโรงยิม 1 มวยสากล">G1 - อาคารโรงยิม 1 มวยสากล</option>
        <option value="G2 อาคารโรงยิม 2 กรีฑา">G2 - อาคารโรงยิม 2 กรีฑา</option>
        <option value="G3 อาคารโรงยิม 2 ฝึกซ้อมเทนนิส">G3 - อาคารโรงยิม 2 ฝึกซ้อมเทนนิส</option>
        <option value="G4 อาคารสนามฟุตซอล">G4 - อาคารสนามฟุตซอล</option>
        <option value="G5 อาคารสนามเทนนิส">G5 - อาคารสนามเทนนิส</option>
        <option value="G6 อาคารสนามวอลเลย์">G6 - อาคารสนามวอลเลย์</option>
        <option value="G7 อาคารสนามซ้อม">G7 - อาคารสนามซ้อม</option>
        <option value="G8 อาคารสระว่ายน้ำ 50 เมตร">G8 - อาคารสระว่ายน้ำ 50 เมตร</option>
        <option value="G9 อาคารฝึกซ้อมอเนกประสงค์">G9 - อาคารฝึกซ้อมอเนกประสงค์</option>
        <option value="G10 อาคารฝึกซ้อมกรีฑา">G10 - อาคารฝึกซ้อมกรีฑา</option>
        <option value="G11 อาคารฝึกซ้อมยิงปืน">G11 - อาคารฝึกซ้อมยิงปืน</option>
    </optgroup>
</select>
                </div>
                <div class="form-group">
                    <label for="floor">ชั้น:</label>
                    <select id="floor" name="floor" required>
                        <option value="">-- เลือกชั้น --</option>
                        <option value="ชั้น 1">ชั้น 1</option>
                        <option value="ชั้น 2">ชั้น 2</option>
                        <option value="ชั้น 3">ชั้น 3</option>
                        <option value="ชั้น 4">ชั้น 4</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="room">ห้อง/สถานที่เจาะจง:</label>
                    <input type="text" id="room" name="room" placeholder="เช่น ห้อง 302, โถงทางเดิน" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label for="details">รายละเอียดความเสียหาย / สิ่งที่อยากให้ซ่อม:</label>
                    <textarea id="details" name="details" placeholder="ระบุอาการเสียเพิ่มเติม..." required></textarea>
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="repair_image">แนบรูปภาพความเสียหาย (ถ้ามี):</label>
                    <input type="file" id="repair_image" name="repair_image" accept="image/*">
                    <span style="color: #888; font-size: 0.8rem; margin-top: 2px;">* รองรับไฟล์ภาพ .jpg, .png</span>
                </div>
            </div>

            <button type="submit" class="btn-submit">🚀 ส่งข้อมูลแจ้งซ่อม</button>
        </form>

        <table class="queue-table">
            <thead>
                <tr>
                    <th style="width: 8%;" class="text-center">คิวที่</th>
                    <th style="width: 35%;">ผู้แจ้ง / อาคารสถานที่</th>
                    <th style="width: 17%;" class="text-center">เวลาเข้าซ่อม</th>
                    <th style="width: 20%;" class="text-center">สถานะปัจจุบัน</th>
                    <th style="width: 20%;" class="text-center">วันที่แจ้ง</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="5" class="no-data">ยังไม่มีรายการแจ้งซ่อมในขณะนี้</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $index => $request): ?>
                        <tr>
                            <td class="text-center"><?php echo $index + 1; ?></td>
                            <td>
                                <a href="view_case.php?id=<?php echo $request['id']; ?>" style="text-decoration: none; color: #333;">
                                    <strong><?php echo htmlspecialchars($request['fullname']); ?></strong>
                                </a>
                                <br>
                                <span style="color: #555; font-size: 0.85rem;">📍 <?php echo htmlspecialchars($request['building'] . ' ' . $request['floor'] . ' (' . $request['room'] . ')'); ?></span>
                            </td>
                            <td class="text-center"><?php echo htmlspecialchars(substr($request['booking_time'], 0, 5)); ?> น.</td>
                            <td class="text-center">
                                <span class="badge <?php echo badgeClass($request['status']); ?>">
                                    <?php echo htmlspecialchars($request['status']); ?>
                                </span>
                            </td>
                            <td class="text-center"><?php echo htmlspecialchars(date('d/m/Y', strtotime($request['created_at']))); ?></td>
                        </tr>
                    <?php endforeach; ?> <?php endif; ?> </tbody>
        </table>
    </div>
</body>
</html>
