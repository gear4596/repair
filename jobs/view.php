<?php
require_once '../assets/config/db.php';

if (!isset($_GET['id'])) {
    header("Location: ../index.php");
    exit;
}

$job_id = $_GET['id'];
$stmt = $pdo->prepare("
    SELECT j.*, v.license_plate, v.model_year, v.owner_name, v.phone, v.mileage, m.name as mechanic_name, m.avatar as mechanic_avatar 
    FROM jobs j 
    JOIN vehicles v ON j.vehicle_id = v.id 
    LEFT JOIN mechanics m ON j.mechanic_id = m.id
    WHERE j.id = ?
");
$stmt->execute([$job_id]);
$job = $stmt->fetch();

// Fetch all involved mechanics
$mech_stmt = $pdo->prepare("
    SELECT DISTINCT m.name, m.avatar 
    FROM job_mechanic_logs jml
    JOIN mechanics m ON jml.mechanic_id = m.id
    WHERE jml.job_id = ?
");
$mech_stmt->execute([$job_id]);
$job_mechanics = $mech_stmt->fetchAll();

// Fallback for legacy jobs
if (empty($job_mechanics) && !empty($job['mechanic_id'])) {
    $job_mechanics[] = [
        'name' => $job['mechanic_name'],
        'avatar' => $job['mechanic_avatar']
    ];
}

if (!$job)
    die("ไม่พบข้อมูลงานซ่อมนี้");

// กำหนดธีมสถานะ
$status_map = [
    'Waiting' => ['label' => 'รอดำเนินการ', 'color' => '#f59e0b'],
    'Fixing' => ['label' => 'กำลังดำเนินการ', 'color' => '#3b82f6'],
    'Paused' => ['label' => 'พักงานชั่วคราว', 'color' => '#ef4444'],
    'Done' => ['label' => 'เสร็จสมบูรณ์', 'color' => '#10b981']
];
$current_status = $status_map[$job['status']] ?? ['label' => $job['status'], 'color' => '#64748b'];
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ใบส่งมอบงาน #<?= str_pad($job['id'], 5, '0', STR_PAD_LEFT) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1e293b;
            --border-color: #e2e8f0;
        }

        body {
            font-family: 'Sarabun', sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }

        /* สไตล์สำหรับหน้าจอ */
        .no-print-nav {
            background: #fff;
            padding: 15px 40px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid var(--border-color);
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .btn-print {
            background: var(--primary-color);
            color: white;
            border: none;
        }

        .btn-back {
            background: white;
            color: #64748b;
        }

        /* สไตล์เอกสาร (Receipt Area) */
        .receipt-container {
            max-width: 850px;
            margin: 40px auto;
            background: white;
            padding: 50px;
            border-radius: 2px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-color);
        }

        .receipt-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 20px;
        }

        .company-info h2 {
            margin: 0;
            color: var(--primary-color);
            font-size: 24px;
            text-transform: uppercase;
        }

        .company-info p {
            margin: 5px 0;
            color: #64748b;
            font-size: 13px;
        }

        .document-title {
            text-align: right;
        }

        .document-title h1 {
            margin: 0;
            font-size: 20px;
            color: var(--primary-color);
        }

        .document-title p {
            margin: 5px 0;
            font-weight: bold;
            font-size: 14px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 40px;
        }

        .info-block h4 {
            margin: 0 0 10px 0;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 5px;
            font-size: 14px;
            color: #64748b;
        }

        .info-row {
            display: flex;
            margin-bottom: 6px;
            font-size: 14px;
        }

        .info-row .label {
            width: 100px;
            color: #94a3b8;
        }

        .info-row .value {
            font-weight: 600;
            flex: 1;
        }

        /* ตารางรายการซ่อม */
        .service-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 40px;
        }

        .service-table th {
            background: #f8fafc;
            border: 1px solid var(--border-color);
            padding: 12px;
            text-align: left;
            font-size: 13px;
        }

        .service-table td {
            border: 1px solid var(--border-color);
            padding: 15px;
            font-size: 14px;
            vertical-align: top;
        }

        .summary-box {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 50px;
        }

        .summary-table {
            width: 250px;
        }

        .summary-table tr td {
            padding: 8px 0;
            font-size: 14px;
        }

        .summary-table .total-row {
            font-weight: bold;
            font-size: 16px;
            border-top: 2px solid var(--primary-color);
        }

        .signature-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 100px;
            margin-top: 60px;
            text-align: center;
        }

        .sig-box {
            border-top: 1px solid #cbd5e1;
            padding-top: 10px;
            font-size: 13px;
            color: #64748b;
        }

        /* การตั้งค่าพิมพ์ */
        @media print {
            body {
                background: white;
            }

            .no-print-nav {
                display: none;
            }

            .receipt-container {
                border: none;
                box-shadow: none;
                margin: 0;
                width: 100%;
                max-width: 100%;
                padding: 20px;
            }

            @page {
                size: A4;
                margin: 1cm;
            }
        }
    </style>
</head>

<body>

    <div class="no-print-nav">
        <a href="../index.php" class="btn btn-back"><i class="fas fa-arrow-left"></i> กลับหน้าหลัก</a>
        <div style="gap: 10px; display: flex;">
            <button onclick="window.print()" class="btn btn-print"><i class="fas fa-print"></i> พิมพ์เอกสาร</button>
            <?php if ($job['status'] != 'Done'): ?>
                <a href="update.php?id=<?= $job['id'] ?>" class="btn"
                    style="background:#f59e0b; color:white; border:none;"><i class="fas fa-edit"></i> แก้ไขงาน</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="receipt-container">
        <header class="receipt-header">
            <div class="company-info">
                <h2>BYD Pride Auto มหาสารคาม</h2>
                <p>387 หมู่ 1 ต.แก่งเลิงจาน อ.เมืองมหาสารคาม</p>
                <p>จ.มหาสารคาม 44000 | โทร: 065-955-4666</p>
                <p>เลขประจำตัวผู้เสียภาษี: 0123456789012</p>
            </div>
            <div class="document-title">
                <h1>ใบส่งมอบงานซ่อม</h1>
                <p style="color: <?= $current_status['color'] ?>;">[ <?= $current_status['label'] ?> ]</p>
                <div style="margin-top: 15px; font-size: 13px; text-align: right;">
                    <?php if (!empty($job['repair_code'])): ?>
                        <div style="font-size: 14px; margin-bottom: 5px; color: var(--primary-color);">เลขที่ใบสั่งซ่อม:
                            <strong><?= htmlspecialchars($job['repair_code']) ?></strong>
                        </div>
                    <?php endif; ?>
                    <div>เลขที่: <strong>#<?= str_pad($job['id'], 5, '0', STR_PAD_LEFT) ?></strong></div>
                    <div>วันที่: <?= date('d/m/Y', strtotime($job['received_at'])) ?></div>
                </div>
            </div>
        </header>

        <div class="info-grid">
            <div class="info-block">
                <h4><i class="fas fa-user"></i> ข้อมูลลูกค้า</h4>
                <div class="info-row"><span class="label">ชื่อลูกค้า:</span> <span
                        class="value"><?= htmlspecialchars($job['owner_name']) ?></span></div>
                <div class="info-row"><span class="label">เบอร์โทรศัพท์:</span> <span
                        class="value"><?= htmlspecialchars($job['phone']) ?></span></div>
            </div>
            <div class="info-block">
                <h4><i class="fas fa-car"></i> ข้อมูลรถยนต์</h4>
                <div class="info-row"><span class="label">ทะเบียน:</span> <span class="value"
                        style="font-size: 16px;"><?= htmlspecialchars($job['license_plate']) ?></span></div>
                <div class="info-row"><span class="label">รุ่น/ปี:</span> <span
                        class="value"><?= htmlspecialchars($job['model_year']) ?></span></div>
                <div class="info-row"><span class="label">เลขไมล์:</span> <span
                        class="value"><?= $job['mileage'] ? number_format($job['mileage']) . ' กม.' : '-' ?></span>
                </div>
            </div>
        </div>

        <table class="service-table">
            <thead>
                <tr>
                    <th width="10%">ลำดับ</th>
                    <th width="70%">รายละเอียดการซ่อมบำรุง / รายการอาการ</th>
                    <th width="20%" style="text-align: center;">หมายเหตุ</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="text-align: center;">1</td>
                    <td>
                        <strong style="display: block; margin-bottom: 10px;">อาการที่แจ้ง:</strong>
                        <p style="margin: 0; line-height: 1.6;"><?= nl2br(htmlspecialchars($job['symptoms'])) ?></p>
                    </td>
                    <td style="text-align: center; color: #64748b; font-size: 12px;">
                        ดูแลโดยช่าง: <br>
                        <div
                            style="display: flex; align-items: center; gap: 8px; margin-top: 5px; flex-wrap: wrap; justify-content: center;">
                            <?php if (!empty($job_mechanics)): ?>
                                <?php foreach ($job_mechanics as $mech): ?>
                                    <span style="background: #f1f5f9; padding: 2px 8px; border-radius: 4px; font-size: 11px;">
                                        <?= htmlspecialchars($mech['name']) ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="summary-box">
            <table class="summary-table">
                <tr>
                    <td>ระยะเวลาปฏิบัติงาน:</td>
                    <td style="text-align: right;">
                        <?php
                        // Calculate using Merge Intervals logic (same as Dashboard)
                        $log_stmt = $pdo->prepare("SELECT started_at, ended_at FROM job_mechanic_logs WHERE job_id = ?");
                        $log_stmt->execute([$job_id]);
                        $logs = $log_stmt->fetchAll();

                        $disp_seconds = 0;

                        if (!empty($logs)) {
                            // Collect all time ranges
                            $ranges = [];
                            foreach ($logs as $log) {
                                if (empty($log['started_at']) || intval(substr($log['started_at'], 0, 4)) < 2000)
                                    continue;

                                $start = strtotime($log['started_at']);
                                $end = $log['ended_at'] ? strtotime($log['ended_at']) : time();
                                $ranges[] = ['start' => $start, 'end' => $end];
                            }

                            // Sort by start time
                            usort($ranges, function ($a, $b) {
                                return $a['start'] - $b['start'];
                            });

                            // Merge overlapping ranges
                            $merged = [];
                            foreach ($ranges as $range) {
                                if (empty($merged)) {
                                    $merged[] = $range;
                                } else {
                                    $last = &$merged[count($merged) - 1];
                                    if ($range['start'] <= $last['end']) {
                                        $last['end'] = max($last['end'], $range['end']);
                                    } else {
                                        $merged[] = $range;
                                    }
                                }
                            }

                            // Sum the merged ranges
                            foreach ($merged as $m) {
                                $disp_seconds += ($m['end'] - $m['start']);
                            }
                        }

                        // Sync with Dashboard: Floor to minute if > 1 min
                        if ($disp_seconds >= 60) {
                            $disp_seconds = floor($disp_seconds / 60) * 60;
                        }

                        // Force zero for Waiting status
                        if ($job['status'] == 'Waiting') {
                            $disp_seconds = 0;
                        }

                        $h = floor($disp_seconds / 3600);
                        $m = floor(($disp_seconds % 3600) / 60);

                        if ($h > 0) {
                            echo "{$h} ชม. {$m} นาที";
                        } else {
                            echo "{$m} นาที";
                        }
                        ?>
                    </td>
                </tr>
                <tr>
                    <td>วันที่แล้วเสร็จ:</td>
                    <td style="text-align: right;">
                        <?= $job['finished_at'] ? date('d/m/Y', strtotime($job['finished_at'])) : '-' ?>
                    </td>
                </tr>
                <tr class="total-row">
                    <td>สถานะปัจจุบัน:</td>
                    <td style="text-align: right; color: <?= $current_status['color'] ?>;">
                        <?= $current_status['label'] ?>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>

        <!-- Detailed Mechanic Time Breakdown -->
        <div class="info-block" style="margin-top: 30px;">
            <h4>สรุปเวลาปฏิบัติงานทีมช่าง (Man-Hours)</h4>
            <?php
            // Calculate aggregated time per mechanic
            $mechanic_times = [];
            $total_job_seconds = 0;

            // Fetch logs if not already fetched or re-query for details
            $logs_stmt = $pdo->prepare("SELECT jml.*, m.name, m.avatar 
                                           FROM job_mechanic_logs jml 
                                           JOIN mechanics m ON jml.mechanic_id = m.id 
                                           WHERE jml.job_id = ? AND jml.ended_at IS NOT NULL");
            $logs_stmt->execute([$job_id]);
            $all_logs = $logs_stmt->fetchAll();

            foreach ($all_logs as $log) {
                $duration = strtotime($log['ended_at']) - strtotime($log['started_at']);
                if (!isset($mechanic_times[$log['mechanic_id']])) {
                    $mechanic_times[$log['mechanic_id']] = [
                        'name' => $log['name'],
                        'avatar' => $log['avatar'],
                        'seconds' => 0
                    ];
                }
                $mechanic_times[$log['mechanic_id']]['seconds'] += $duration;
                $total_job_seconds += $duration;
            }

            // Sort by seconds DESC
            uasort($mechanic_times, function ($a, $b) {
                return $b['seconds'] <=> $a['seconds'];
            });
            ?>

            <table class="service-table" style="margin-top: 15px;">
                <thead>
                    <tr>
                        <th align="left">ชื่อช่าง</th>
                        <th align="right">เวลาที่ทำจริง</th>
                        <th align="right">สัดส่วนงาน</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mechanic_times) && !empty($job['mechanic_name'])): ?>
                        <!-- Legacy Support -->
                        <tr>
                            <td><?= htmlspecialchars($job['mechanic_name']) ?></td>
                            <td align="right">-</td>
                            <td align="right">100% (Primary)</td>
                        </tr>
                    <?php elseif (empty($mechanic_times)): ?>
                        <tr>
                            <td colspan="3" align="center">ยังไม่มีข้อมูลเวลาบันทึก</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($mechanic_times as $mid => $data): ?>
                            <?php
                            $hrs = floor($data['seconds'] / 3600);
                            $mins = floor(($data['seconds'] % 3600) / 60);
                            $time_str = ($hrs > 0 ? "{$hrs} ชม. " : "") . "{$mins} นาที";
                            $percent = $total_job_seconds > 0 ? round(($data['seconds'] / $total_job_seconds) * 100, 1) : 0;
                            ?>
                            <tr>
                                <td>
                                    <div style="display:flex; align-items:center; gap:10px;">
                                        <img src="<?= $data['avatar'] ? '../uploads/mechanics/' . $data['avatar'] : 'https://ui-avatars.com/api/?name=' . urlencode($data['name']) . '&background=random' ?>"
                                            style="width:24px; height:24px; border-radius:50%;">
                                        <?= htmlspecialchars($data['name']) ?>
                                    </div>
                                </td>
                                <td align="right" style="font-weight:bold;"><?= $time_str ?></td>
                                <td align="right"><?= $percent ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="background-color: #f8fafc; font-weight: bold;">
                            <td align="right">รวมเวลาทั้งหมด (Total Man-Hours)</td>
                            <td align="right" style="color: #6366f1;">
                                <?php
                                $t_hrs = floor($total_job_seconds / 3600);
                                $t_mins = floor(($total_job_seconds % 3600) / 60);
                                echo ($t_hrs > 0 ? "{$t_hrs} ชม. " : "") . "{$t_mins} นาที";
                                ?>
                            </td>
                            <td></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="signature-section">
        <div class="sig-group">
            <div style="height: 60px;"></div>
            <div class="sig-box">( ลงชื่อ ) .................................................<br>พนักงานผู้ส่งมอบ
            </div>
        </div>
        <div class="sig-group">
            <div style="height: 60px;"></div>
            <div class="sig-box">( ลงชื่อ ) .................................................<br>ลูกค้าผู้รับมอบรถ
            </div>
        </div>
    </div>

    <footer
        style="margin-top: 50px; text-align: center; font-size: 11px; color: #94a3b8; border-top: 1px dashed var(--border-color); padding-top: 20px;">
        ขอบคุณที่ใช้บริการของเรา เอกสารฉบับนี้พิมพ์จากระบบจัดการงานซ่อมออนไลน์
    </footer>
    </div>

</body>

</html>