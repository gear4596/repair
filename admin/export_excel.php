<?php
require_once '../assets/config/db.php';

// Prepare Variables
$month = isset($_GET['month']) ? $_GET['month'] : date('n');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$thai_months = [
    1 => 'มกราคม',
    2 => 'กุมภาพันธ์',
    3 => 'มีนาคม',
    4 => 'เมษายน',
    5 => 'พฤษภาคม',
    6 => 'มิถุนายน',
    7 => 'กรกฎาคม',
    8 => 'สิงหาคม',
    9 => 'กันยายน',
    10 => 'ตุลาคม',
    11 => 'พฤศจิกายน',
    12 => 'ธันวาคม'
];

// Check if exporting for a specific mechanic
$mechanic_id = isset($_GET['id']) ? $_GET['id'] : null;
$mechanic = null;
$jobs = [];
$report_title = "";

if ($mechanic_id) {
    // ----------------------------------------------------------------------
    // MECHANIC EXPORT MODE
    // ----------------------------------------------------------------------

    // Fetch Mechanic Info
    $stmt = $pdo->prepare("SELECT * FROM mechanics WHERE id = ?");
    $stmt->execute([$mechanic_id]);
    $mechanic = $stmt->fetch();

    if (!$mechanic) {
        die("Invalid Mechanic ID");
    }

    $report_title = "รายงานประวัติงานซ่อม - ช่าง " . $mechanic['name'];

    // Build Query Filters
    $status_filter = isset($_GET['status']) ? $_GET['status'] : '';
    $date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
    $date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

    $where_clauses = ["jml.mechanic_id = ?"];
    $params = [$mechanic_id];

    if (!empty($status_filter)) {
        $where_clauses[] = "j.status = ?";
        $params[] = $status_filter;
    }
    if (!empty($date_from)) {
        $where_clauses[] = "DATE(j.received_at) >= ?";
        $params[] = $date_from;
    }
    if (!empty($date_to)) {
        $where_clauses[] = "DATE(j.received_at) <= ?";
        $params[] = $date_to;
    }

    $where_sql = "WHERE " . implode(" AND ", $where_clauses);

    // Join with vehicles to get full car/customer info
    // Removed: brand, model, color (Not in DB)
    // Kept: vin, model_year, license_plate
// Join with vehicles to get full car/customer info
    // Removed: brand, model, color (Not in DB)
    // Kept: vin, model_year, license_plate

    // Updated Logic: Use subquery for correct work duration (Shared Time Logic)
    $sql = "
        SELECT j.*, v.license_plate, v.owner_name, v.phone, v.model_year, v.vin,
               (
                   SELECT SUM(session_seconds)
                   FROM (
                       SELECT DISTINCT started_at, COALESCE(ended_at, NOW()) as end_at,
                              TIMESTAMPDIFF(SECOND, started_at, COALESCE(ended_at, NOW())) as session_seconds,
                              job_id
                       FROM job_mechanic_logs
                       WHERE YEAR(started_at) >= 2000
                   ) as sessions
                   WHERE sessions.job_id = j.id
               ) AS full_job_seconds
        FROM job_mechanic_logs jml
        JOIN jobs j ON jml.job_id = j.id
        JOIN vehicles v ON j.vehicle_id = v.id
        $where_sql
        GROUP BY j.id
        ORDER BY j.received_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $filename = "Mechanic_Report_" . $mechanic['id'] . "_" . date('Ymd');

} else {
    // ----------------------------------------------------------------------
    // GENERAL / FILTERED REPORT MODE (All Jobs)
    // ----------------------------------------------------------------------

    // Build Filter Conditions
    $where_clauses = [];
    $params = [];
    $subtitle_parts = [];

    // 1. Date Filter
    if (!empty($_GET['filter_date'])) {
        $where_clauses[] = "DATE(j.received_at) = ?";
        $params[] = $_GET['filter_date'];
        $subtitle_parts[] = "วันที่ " . date('d/m/Y', strtotime($_GET['filter_date']));
    }
    // 2. Month/Year Filter
    elseif (!empty($_GET['filter_month']) || !empty($_GET['filter_year'])) {
        if (!empty($_GET['filter_month'])) {
            $where_clauses[] = "MONTH(j.received_at) = ?";
            $params[] = $_GET['filter_month'];
            $subtitle_parts[] = "เดือน " . $thai_months[$_GET['filter_month']];
        }
        if (!empty($_GET['filter_year'])) {
            $where_clauses[] = "YEAR(j.received_at) = ?";
            $params[] = $_GET['filter_year'];
            $subtitle_parts[] = "ปี " . ($_GET['filter_year'] + 543);
        }
    }

    // 3. Search Filter
    if (!empty($_GET['search'])) {
        $search = trim($_GET['search']);
        $where_clauses[] = "(v.license_plate LIKE ? OR v.owner_name LIKE ? OR j.id LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $subtitle_parts[] = "คำค้นหา: $search";
    }

    $where_sql = "";
    if (count($where_clauses) > 0) {
        $where_sql = "WHERE " . implode(" AND ", $where_clauses);
    }

    $report_title = "รายงานสรุปงานซ่อม";
    if (!empty($subtitle_parts)) {
        $report_title .= " (" . implode(" / ", $subtitle_parts) . ")";
    } else {
        $report_title .= " (ทั้งหมด)"; // Default if no filter
    }

    // Fetch Data with Mechanics List Subquery
    // Logic aligned with all_jobs.php
    $sql = "
    SELECT j.*, 
           v.license_plate, 
           v.owner_name, 
           v.phone, 
           v.model_year,
           (
               SELECT GROUP_CONCAT(DISTINCT m2.name SEPARATOR ', ')
               FROM job_mechanic_logs jml2
               JOIN mechanics m2 ON jml2.mechanic_id = m2.id
               WHERE jml2.job_id = j.id
               AND (
                   (j.status = 'Done' AND jml2.ended_at IS NOT NULL AND YEAR(jml2.started_at) >= 2000 AND ABS(TIMESTAMPDIFF(SECOND, jml2.ended_at, j.finished_at)) <= 2) OR
                   (j.status != 'Done' AND jml2.ended_at IS NULL)
               )
           ) AS mechanics_list,
            (
                SELECT SUM(session_seconds)
                FROM (
                    SELECT DISTINCT started_at, COALESCE(ended_at, NOW()) as end_at,
                           TIMESTAMPDIFF(SECOND, started_at, COALESCE(ended_at, NOW())) as session_seconds,
                           job_id
                    FROM job_mechanic_logs
                    WHERE YEAR(started_at) >= 2000
                ) as sessions
                WHERE sessions.job_id = j.id
            ) AS total_seconds,
           (
               SELECT MIN(started_at)
               FROM job_mechanic_logs
               WHERE job_id = j.id AND YEAR(started_at) >= 2000
           ) AS actual_start_time
    FROM jobs j
    LEFT JOIN vehicles v ON j.vehicle_id = v.id
    $where_sql
    GROUP BY j.id
    ORDER BY j.received_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no specific filename was determined by logic, stick to something clear
    $filename = "All_Jobs_Report_" . date('Ymd_Hi');
}

// Headers for Excel Download
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename={$filename}.xls");
header("Pragma: no-cache");
header("Expires: 0");
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel"
    xmlns="http://www.w3.org/TR/REC-html40">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 5px;
            vertical-align: top;
        }

        th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: center;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .header-title {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <div class="header-title"><?= $report_title ?></div>
    <div style="text-align: center; margin-bottom: 15px;">ข้อมูล ณ วันที่ <?= date('d/m/Y H:i') ?></div>

    <table>
        <thead>
            <?php if ($mechanic_id): ?>
                <!-- Full Columns for Mechanic Report -->
                <tr>
                    <th>ลำดับ</th>
                    <th>ใบงาน (RO)</th>
                    <th>วันที่รับรถ</th>
                    <th>ประเภทงาน</th>
                    <th>ทะเบียนรถ</th>
                    <th>VIN</th>
                    <th>รุ่นรถ/ปี</th>
                    <th>ชื่อลูกค้า</th>
                    <th>เบอร์โทร</th>
                    <th>อาการ/รายละเอียด</th>
                    <th>เวลามาตรฐาน</th>
                    <th>เวลางาน</th>
                    <th>เวลาเฉลี่ย</th>
                    <th>สถานะ</th>
                </tr>
            <?php else: ?>
                <!-- General / Filtered Report Columns -->
                <tr>
                    <th>ลำดับ</th>
                    <th>Job ID</th>
                    <th>วันที่รับรถ</th>
                    <th>ประเภทงาน</th>
                    <th>ทะเบียนรถ</th>
                    <th>ชื่อลูกค้า</th>
                    <th>เบอร์โทร</th>
                    <th>รายละเอียด/อาการ</th>
                    <th>ช่างผู้รับผิดชอบ</th>
                    <th>สถานะ</th>
                    <th>เวลามาตรฐาน</th>
                    <th>เวลาที่ใช้</th>
                    <th>เริ่มงาน</th>
                    <th>ปิดงาน</th>
                </tr>
            <?php endif; ?>
        </thead>
        <tbody>
            <?php if (count($jobs) > 0): ?>
                <?php
                $i = 1;
                $status_map = [
                    'Waiting' => 'รอคิว',
                    'Pending' => 'รอคิว',
                    'Fixing' => 'กำลังซ่อม',
                    'Doing' => 'กำลังซ่อม',
                    'Paused' => 'พักงาน',
                    'Done' => 'เสร็จสิ้น',
                    'Canceled' => 'ยกเลิก'
                ];

                foreach ($jobs as $job):
                    $status_th = $status_map[$job['status']] ?? $job['status'];
                    ?>

                    <?php if ($mechanic_id): ?>
                        <!-- Mechanic Report Row -->
                        <tr>
                            <td class="text-center"><?= $i++ ?></td>
                            <td class="text-center"><?= htmlspecialchars($job['repair_code'] ?? '-') ?></td>
                            <td class="text-center"><?= date('d/m/Y H:i', strtotime($job['received_at'])) ?></td>
                            <td class="text-center"><?= htmlspecialchars($job['job_type'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($job['license_plate']) ?></td>
                            <td><?= htmlspecialchars($job['vin'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($job['model_year']) ?></td>
                            <td><?= htmlspecialchars($job['owner_name']) ?></td>
                            <td class="text-center"><?= htmlspecialchars($job['phone']) ?></td>
                            <td><?= htmlspecialchars($job['symptoms']) ?></td>
                            <td class="text-center">
                                <?php
                                $est_mins = isset($job['estimate_time']) ? (int) $job['estimate_time'] : 0;
                                if ($est_mins > 0) {
                                    $ed = floor($est_mins / 1440);
                                    $eh = floor(($est_mins % 1440) / 60);
                                    $em = $est_mins % 60;
                                    $estr = "";
                                    if ($ed > 0)
                                        $estr .= "{$ed}ว. ";
                                    if ($eh > 0)
                                        $estr .= "{$eh}ชม. ";
                                    if ($em > 0 || ($ed == 0 && $eh == 0))
                                        $estr .= "{$em}น.";
                                    echo $estr;
                                } else {
                                    echo "-";
                                }
                                ?>
                            </td>
                            <td class="text-center">
                                <?php
                                $full_sec_display = isset($job['full_job_seconds']) ? (int) $job['full_job_seconds'] : 0;
                                if ($job['status'] == 'Waiting' || $job['status'] == 'Pending') {
                                    $full_sec_display = 0;
                                }

                                if ($full_sec_display > 0) {
                                    $fd = floor($full_sec_display / 86400);
                                    $fh = floor(($full_sec_display % 86400) / 3600);
                                    $fm = floor(($full_sec_display % 3600) / 60);

                                    $f_str = "";
                                    if ($fd > 0)
                                        $f_str .= "{$fd}ว. ";
                                    if ($fh > 0)
                                        $f_str .= "{$fh}ชม. ";
                                    $f_str .= "{$fm}น.";
                                    echo $f_str;
                                } else {
                                    echo "-";
                                }
                                ?>
                            </td>
                            <td class="text-center">
                                <?php
                                $full_seconds = isset($job['full_job_seconds']) ? (int) $job['full_job_seconds'] : 0;

                                // 1. Floor to minute
                                if ($full_seconds >= 60) {
                                    $full_seconds = floor($full_seconds / 60) * 60;
                                }

                                // 2. Count Mechanics
                                $j_id = $job['id'];
                                if ($job['status'] == 'Done') {
                                    $mc_stmt = $pdo->prepare("SELECT COUNT(DISTINCT mechanic_id) FROM job_mechanic_logs WHERE job_id = ? AND YEAR(started_at) >= 2000 AND ended_at IS NOT NULL AND ABS(TIMESTAMPDIFF(SECOND, ended_at, ?)) <= 2");
                                    $mc_stmt->execute([$j_id, $job['finished_at']]);
                                } else {
                                    $mc_stmt = $pdo->prepare("SELECT COUNT(DISTINCT mechanic_id) FROM job_mechanic_logs WHERE job_id = ? AND ended_at IS NULL");
                                    $mc_stmt->execute([$j_id]);
                                }
                                $m_count = $mc_stmt->fetchColumn();

                                // 3. Calculate Share
                                $shared_seconds = ($m_count > 0) ? ($full_seconds / $m_count) : 0;

                                if ($job['status'] == 'Waiting' || $job['status'] == 'Pending') {
                                    $shared_seconds = 0;
                                }

                                if ($shared_seconds > 0) {
                                    $h = floor($shared_seconds / 3600);

                                    if ($h > 0) {
                                        // > 1 Hour
                                        $m = floor(($shared_seconds % 3600) / 60);
                                        echo "{$h} ชม. ";
                                        if ($m > 0)
                                            echo "{$m} น.";
                                    } else {
                                        // < 1 Hour: Decimal
                                        $m = $shared_seconds / 60;
                                        echo floatval(number_format($m, 1)) . " น.";
                                    }
                                } else {
                                    echo "-";
                                }
                                ?>
                            </td>
                            <td class="text-center"><?= $status_th ?></td>
                        </tr>
                    <?php else: ?>
                        <!-- General Report Row -->
                        <tr>
                            <td class="text-center"><?= $i++ ?></td>
                            <td class="text-center">#<?= $job['id'] ?></td>
                            <td class="text-center"><?= date('d/m/Y H:i', strtotime($job['received_at'])) ?></td>
                            <td class="text-center"><?= htmlspecialchars($job['job_type'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($job['license_plate']) ?></td>
                            <td><?= htmlspecialchars($job['owner_name']) ?></td>
                            <td class="text-center"><?= htmlspecialchars($job['phone']) ?></td>
                            <td><?= htmlspecialchars($job['symptoms']) ?></td>
                            <!-- Using mechanics_list logic here -->
                            <td><?= htmlspecialchars($job['mechanics_list'] ?? '-') ?></td>
                            <td class="text-center"><?= $status_th ?></td>
                            <td class="text-right">
                                <?php
                                $est_mins = isset($job['estimate_time']) ? (int) $job['estimate_time'] : 0;
                                if ($est_mins > 0) {
                                    $ed = floor($est_mins / 1440);
                                    $eh = floor(($est_mins % 1440) / 60);
                                    $em = $est_mins % 60;
                                    $estr = "";
                                    if ($ed > 0)
                                        $estr .= "{$ed}ว. ";
                                    if ($eh > 0)
                                        $estr .= "{$eh}ชม. ";
                                    if ($em > 0 || ($ed == 0 && $eh == 0))
                                        $estr .= "{$em}น.";
                                    echo $estr;
                                } else {
                                    echo "-";
                                }
                                ?>
                            </td>
                            <td class="text-right">
                                <?php
                                $seconds = isset($job['total_seconds']) ? (int) $job['total_seconds'] : 0;
                                if ($job['status'] == 'Waiting' || $job['status'] == 'Pending') {
                                    $seconds = 0;
                                }
                                if ($seconds > 0) {
                                    $days = floor($seconds / 86400);
                                    $hours = floor(($seconds % 86400) / 3600);
                                    $mins = floor(($seconds % 3600) / 60);

                                    $time_str = "";
                                    if ($days > 0)
                                        $time_str .= "{$days}ว. ";
                                    if ($hours > 0)
                                        $time_str .= "{$hours}ชม. ";
                                    $time_str .= "{$mins}น.";
                                    echo $time_str;
                                } else {
                                    echo "-";
                                }
                                ?>
                            </td>
                            <td class="text-center">
                                <?php
                                if (!empty($job['actual_start_time'])) {
                                    echo date('d/m/Y H:i', strtotime($job['actual_start_time']));
                                } else {
                                    echo "-";
                                }
                                ?>
                            </td>
                            <td class="text-center">
                                <?php
                                if ($job['status'] == 'Done' && !empty($job['finished_at'])) {
                                    echo date('d/m/Y H:i', strtotime($job['finished_at']));
                                } else {
                                    echo "-";
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endif; ?>

                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="<?= $mechanic_id ? 11 : 11 ?>" class="text-center">ไม่พบข้อมูล</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>

</html>