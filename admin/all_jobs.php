<?php
session_start();
require_once '../assets/config/db.php';
require_once '../assets/lib/auth.php';
checkAdmin();

// Handle job deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $job_id = $_GET['delete'];
    try {
        $pdo->beginTransaction();

        // Delete mechanic logs first
        $pdo->prepare("DELETE FROM job_mechanic_logs WHERE job_id = ?")->execute([$job_id]);

        // Delete the job
        $pdo->prepare("DELETE FROM jobs WHERE id = ?")->execute([$job_id]);

        // System Log
        require_once '../assets/lib/logger.php';
        $uid = $_SESSION['user_id'] ?? null;
        log_event($pdo, $uid, 'DELETE_JOB', "Deleted job #$job_id");

        $pdo->commit();
        header("Location: all_jobs.php?msg=deleted");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        header("Location: all_jobs.php?error=delete_failed");
        exit;
    }
}

// Build filter conditions
$where_clauses = [];
$params = [];

// Specific date filter (highest priority)
if (!empty($_GET['filter_date'])) {
    $where_clauses[] = "DATE(j.received_at) = ?";
    $params[] = $_GET['filter_date'];
}
// Month and/or Year filter
elseif (!empty($_GET['filter_month']) || !empty($_GET['filter_year']) || !empty($_GET['filter_day'])) {
    if (!empty($_GET['filter_day'])) {
        $where_clauses[] = "DAY(j.received_at) = ?";
        $params[] = $_GET['filter_day'];
    }
    if (!empty($_GET['filter_month'])) {
        $where_clauses[] = "MONTH(j.received_at) = ?";
        $params[] = $_GET['filter_month'];
    }
    if (!empty($_GET['filter_year'])) {
        $where_clauses[] = "YEAR(j.received_at) = ?";
        $params[] = $_GET['filter_year'];
    }
}
// Search filter
elseif (!empty($_GET['search'])) {
    $search = trim($_GET['search']);
    $where_clauses[] = "(v.license_plate LIKE ? OR v.owner_name LIKE ? OR j.id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Build WHERE SQL
$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// Fetch ALL Jobs with Mechanics
$stmt = $pdo->prepare("
    SELECT j.*, 
           v.owner_name AS customer_name, 
           v.license_plate AS car_license,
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
    ORDER BY j.id DESC
");
$stmt->execute($params);
$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate accurate duration (Synced with Dashboard Logic: Start -> End/Now)
$job_real_durations = [];

foreach ($jobs as $j) {
    $jid = $j['id'];

    // Skip Waiting/Pending jobs
    if ($j['status'] == 'Waiting' || $j['status'] == 'Pending') {
        $job_real_durations[$jid] = 0;
        continue;
    }

    // Use accurate total_seconds from SQL which handles pauses correctly
    $total_duration = isset($j['total_seconds']) ? (int) $j['total_seconds'] : 0;

    // Explicit 0 for Waiting/Pending
    if ($j['status'] == 'Waiting' || $j['status'] == 'Pending') {
        $total_duration = 0;
    }

    // Floor to minute for display consistency
    if ($total_duration >= 60) {
        $total_duration = floor($total_duration / 60) * 60;
    }

    $job_real_durations[$jid] = $total_duration;
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สรุปงานทั้งหมด - Garage Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <!-- Google Material Symbols -->
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --primary: #1e293b;
            --accent-blue: #3b82f6;
            --accent-orange: #f59e0b;
            --accent-green: #10b981;
            --accent-red: #ef4444;
            --bg-body: #f1f5f9;
            --text-main: #334155;
            --text-sub: #64748b;
        }

        body {
            font-family: 'Sarabun', sans-serif;
            background: var(--bg-body);
            background-image:
                radial-gradient(at 0% 0%, hsla(215, 90%, 92%, 1) 0, transparent 55%),
                radial-gradient(at 100% 0%, hsla(210, 90%, 92%, 1) 0, transparent 55%),
                radial-gradient(at 50% 100%, hsla(200, 90%, 94%, 1) 0, transparent 55%);
            margin: 0;
            color: var(--text-main);
            min-height: 100vh;
        }

        /* Hide scrollbar */
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            /* IE and Edge */
            scrollbar-width: none;
            /* Firefox */
        }

        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 50%, #d946ef 100%);
            backdrop-filter: blur(20px);
            border-bottom: none;
            position: sticky;
            top: 0;
            z-index: 50;
            padding: 1.25rem 0;
            box-shadow: 0 10px 30px -5px rgba(99, 102, 241, 0.3);
        }

        .container {
            width: 100%;
            max-width: 98% !important;
            margin: 0 auto;
            padding: 0;
        }


        .nav-content {
            width: 100%;
            max-width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .nav-left {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .back-btn {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.2);
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.5);
        }

        .page-title h1 {
            font-size: 1.5rem;
            font-weight: 800;
            color: white;
            margin: 0;
            letter-spacing: -0.025em;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .page-title p {
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.9);
            margin: 4px 0 0 0;
            font-weight: 500;
        }

        /* Card & Filter */
        .main-card {
            width: 100%;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            margin-top: 1rem;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        .filter-section {
            padding: 1.5rem 2rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .form-control {
            padding: 0.5rem 1rem;
            border-radius: 12px;
            border: 1px solid #cbd5e1;
            background: white;
            font-family: inherit;
            color: var(--text-main);
            outline: none;
            transition: all 0.2s;
        }

        .form-control:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .btn-filter {
            background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 12px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.3);
            transition: all 0.2s;
        }

        .btn-filter:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 8px -1px rgba(79, 70, 229, 0.4);
        }

        .btn-clear {
            background: white;
            color: var(--text-sub);
            padding: 0.5rem 1rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 500;
            border: 1px solid #cbd5e1;
            transition: all 0.2s;
        }

        .btn-clear:hover {
            background: #f1f5f9;
        }

        /* Table */
        .table-responsive {
            overflow-x: auto;
            width: 100%;
        }

        table {
            width: 100%;
            table-layout: auto;
            min-width: 1200px;
            border-collapse: collapse;
        }

        th {
            background: #f8fafc;
            padding: 0.75rem 0.5rem;
            text-align: left;
            font-weight: 600;
            color: var(--text-sub);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid #e2e8f0;
        }

        td {
            padding: 0.75rem 0.5rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: var(--text-main);
            font-size: 0.85rem;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: #f8fafc;
        }

        /* Status Pills */
        .status-pill {
            padding: 0.35rem 0.85rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .status-pill.pending {
            background: #fef3c7;
            color: #b45309;
        }

        .status-pill.waiting {
            background: #fef3c7;
            color: #b45309;
        }

        .status-pill.doing {
            background: #e0f2fe;
            color: #0369a1;
        }

        .status-pill.fixing {
            background: #e0f2fe;
            color: #0369a1;
        }

        .status-pill.paused {
            background: #fee2e2;
            color: #b91c1c;
        }

        .status-pill.done {
            background: #d1fae5;
            color: #047857;
        }

        .status-pill.canceled {
            background: #f3f4f6;
            color: #4b5563;
        }

        /* Action Buttons */
        .action-btn {
            padding: 0.5rem;
            border-radius: 8px;
            color: var(--text-sub);
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .action-btn:hover {
            background: #f1f5f9;
            color: var(--accent-blue);
        }

        .action-btn.delete:hover {
            background: #fee2e2;
            color: var(--accent-red);
        }

        .license-tag {
            background: #eef2ff;
            color: #4338ca;
            padding: 0.25rem 0.75rem;
            border-radius: 8px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .license-tag,
        .status-pill {
            white-space: nowrap;
        }
    </style>
</head>

<body>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <div class="nav-content">
                <div class="nav-left">
                    <a href="dashboard.php" class="back-btn">
                        <i class="fas fa-arrow-left fa-lg"></i>
                    </a>
                    <div style="display: flex; gap: 1rem; align-items: center;">
                        <div
                            style="width: 48px; height: 48px; background: rgba(255, 255, 255, 0.25); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); border: 1px solid rgba(255, 255, 255, 0.3);">
                            <i class="fas fa-list-ul" style="color: white; font-size: 1.25rem;"></i>
                        </div>
                        <div class="page-title">
                            <h1>สรุปงานทั้งหมด</h1>
                            <p>รายการซ่อมบำรุงทั้งหมดในระบบ</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="container" style="padding-bottom: 4rem;">

        <!-- Main Card -->
        <div class="main-card">

            <!-- Filters -->
            <div class="filter-section">
                <form method="GET" action=""
                    style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; width: 100%;">

                    <div style="position: relative;">
                        <i class="fas fa-calendar-alt"
                            style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-sub);"></i>
                        <input type="date" name="filter_date"
                            value="<?= isset($_GET['filter_date']) ? $_GET['filter_date'] : '' ?>" class="form-control"
                            style="padding-left: 2.5rem;">
                    </div>

                    <span style="color: var(--text-sub); font-size: 0.875rem;">หรือ</span>

                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                        <select name="filter_day" class="form-control" style="min-width: 70px;">
                            <option value="">วัน</option>
                            <?php
                            $current_day = isset($_GET['filter_day']) ? $_GET['filter_day'] : '';
                            for ($d = 1; $d <= 31; $d++):
                                $sel = ($current_day == $d) ? 'selected' : '';
                                ?>
                                <option value="<?= $d ?>" <?= $sel ?>><?= $d ?></option>
                            <?php endfor; ?>
                        </select>
                        <span style="color: var(--text-sub);">/</span>
                        <select name="filter_month" class="form-control">
                            <option value="">เดือน</option>
                            <?php
                            $months_th = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
                            $current_month = isset($_GET['filter_month']) ? $_GET['filter_month'] : '';
                            for ($m = 1; $m <= 12; $m++):
                                $selected = ($current_month == $m) ? 'selected' : '';
                                ?>
                                <option value="<?= $m ?>" <?= $selected ?>><?= $months_th[$m - 1] ?></option>
                            <?php endfor; ?>
                        </select>
                        <span style="color: var(--text-sub);">/</span>
                        <select name="filter_year" class="form-control">
                            <option value="">ปี</option>
                            <?php
                            $current_year = isset($_GET['filter_year']) ? $_GET['filter_year'] : '';
                            $start_year = date('Y') - 2;
                            $end_year = date('Y') + 1;
                            for ($y = $end_year; $y >= $start_year; $y--):
                                $selected = ($current_year == $y) ? 'selected' : '';
                                $year_th = $y + 543;
                                ?>
                                <option value="<?= $y ?>" <?= $selected ?>><?= $year_th ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn-filter">
                        <i class="fas fa-filter"></i> กรองข้อมูล
                    </button>

                    <!-- Export Excel Button -->
                    <?php
                    $export_params = [];
                    if (!empty($_GET['filter_date']))
                        $export_params[] = "filter_date=" . urlencode($_GET['filter_date']);
                    if (!empty($_GET['filter_month']))
                        $export_params[] = "filter_month=" . urlencode($_GET['filter_month']);
                    if (!empty($_GET['filter_year']))
                        $export_params[] = "filter_year=" . urlencode($_GET['filter_year']);
                    if (!empty($_GET['search']))
                        $export_params[] = "search=" . urlencode($_GET['search']);
                    $export_qs = implode("&", $export_params);
                    ?>
                    <a href="export_excel.php?<?= $export_qs ?>" class="btn-filter"
                        style="background: linear-gradient(135deg, #059669 0%, #047857 100%); box-shadow: 0 4px 6px -1px rgba(5, 150, 105, 0.3); text-decoration: none;">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>

                    <?php if (!empty($_GET['filter_month']) || !empty($_GET['filter_year']) || !empty($_GET['filter_date']) || !empty($_GET['filter_day'])): ?>
                        <a href="all_jobs.php" class="btn-clear">
                            <i class="fas fa-times"></i> ล้างค่า
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Table -->
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>วันที่รับ</th>
                            <th>ทะเบียนรถ</th>
                            <th>ลูกค้า</th>
                            <th>ประเภทงาน</th>
                            <th>ช่างซ่อม</th>
                            <th>อาการ</th>
                            <th class="text-center">เวลามาตรฐาน</th>
                            <th class="text-center">เวลาที่ใช้</th>
                            <th class="text-center">เริ่ม/เสร็จ</th>
                            <th class="text-center">สถานะ</th>
                            <th class="text-center" style="padding-right: 1.5rem;">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jobs as $job):
                            // Status Classes
                            $st = strtolower($job['status']);
                            $statusClass = 'pending'; // Default
                            if ($st == 'waiting')
                                $statusClass = 'waiting';
                            if ($st == 'fixing')
                                $statusClass = 'fixing';
                            if ($st == 'paused')
                                $statusClass = 'paused';
                            if ($st == 'done')
                                $statusClass = 'done';
                            if ($st == 'canceled')
                                $statusClass = 'canceled';

                            // Format Date
                            $date = date('d/m/Y H:i', strtotime($job['received_at']));

                            // Duration (Real Used Time)
                            $seconds = isset($job_real_durations[$job['id']]) ?
                                $job_real_durations[$job['id']] :
                                (isset($job['total_seconds']) ? (int) $job['total_seconds'] : 0);

                            if ($st == 'waiting')
                                $seconds = 0;

                            $days = floor($seconds / 86400);
                            $hours = floor(($seconds % 86400) / 3600);
                            $mins = floor(($seconds % 3600) / 60);

                            $time_display = "";
                            if ($days > 0)
                                $time_display .= "{$days}ว. ";
                            if ($hours > 0)
                                $time_display .= "{$hours}ชม. ";
                            $time_display .= "{$mins}น.";
                            if ($seconds == 0)
                                $time_display = "-";

                            // Standard Time (Estimate)
                            $std_mins = isset($job['estimate_time']) ? (int) $job['estimate_time'] : 0;
                            $std_display = "-";
                            if ($std_mins > 0) {
                                $std_days = floor($std_mins / 1440);
                                $std_hours = floor(($std_mins % 1440) / 60);
                                $std_m = $std_mins % 60;

                                $std_display = "";
                                if ($std_days > 0)
                                    $std_display .= "{$std_days}ว. ";
                                if ($std_hours > 0)
                                    $std_display .= "{$std_hours}ชม. ";
                                if ($std_m > 0 || ($std_days == 0 && $std_hours == 0))
                                    $std_display .= "{$std_m}น.";
                            }

                            // Status Labels (Thai)
                            $status_labels = [
                                'Waiting' => 'รอคิว',
                                'Pending' => 'รอคิว',
                                'Fixing' => 'กำลังซ่อม',
                                'Doing' => 'กำลังซ่อม',
                                'Paused' => 'พักงาน',
                                'Done' => 'เสร็จสิ้น',
                                'Canceled' => 'ยกเลิก'
                            ];
                            $status_text = $status_labels[$job['status']] ?? $job['status'];
                            ?>
                            <tr>
                                <td style="font-weight: 700; color: var(--accent-blue);">#<?= $job['id']; ?></td>
                                <td style="font-size: 0.9em; color: var(--text-sub);">
                                    <i class="far fa-clock" style="margin-right: 4px;"></i> <?= $date; ?>
                                </td>
                                <td>
                                    <div class="license-tag">
                                        <i class="fas fa-car-side"></i> <?= htmlspecialchars($job['car_license']); ?>
                                    </div>
                                </td>
                                <td style="font-weight: 600; font-size: 0.9rem; color: #334155;">
                                    <?= htmlspecialchars($job['customer_name']) ?>
                                </td>
                                <td>
                                    <span class="badge badge-pill badge-light border"
                                        style="font-size: 0.85rem; color: #4b5563;">
                                        <?= htmlspecialchars($job['job_type'] ?: 'ทั่วไป') ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="flex items-center gap-2 text-slate-600">
                                        <span class="material-symbols-rounded text-[16px] text-slate-400">engineering</span>
                                        <span
                                            class="font-medium text-xs"><?= htmlspecialchars($job['mechanics_list'] ?: '-'); ?></span>
                                    </div>
                                </td>
                                <td
                                    style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <?= htmlspecialchars($job['symptoms']); ?>
                                </td>
                                <td
                                    style="text-align: center; font-weight: 500; font-size: 0.9rem; color: var(--text-sub);">
                                    <?= $std_display ?>
                                </td>
                                <td style="text-align: center; font-weight: 600; font-size: 0.9rem;">
                                    <?= $time_display ?>
                                </td>
                                <td style="text-align: center;">
                                    <div class="flex flex-col justify-center gap-1"
                                        style="font-size: 0.75rem; white-space: nowrap;">

                                        <?php if ($st == 'waiting' || $st == 'pending'): ?>
                                            <div class="text-slate-400 flex items-center justify-center gap-1">
                                                <i class="far fa-clock text-[10px]"></i>
                                                รอเริ่มงาน
                                            </div>
                                        <?php elseif (!empty($job['actual_start_time'])): ?>
                                            <div class="text-slate-500 flex items-center justify-center gap-1"
                                                title="เวลาเริ่มซ่อม">
                                                <i class="fas fa-play-circle text-emerald-500 text-[10px]"></i>
                                                <?= date('d/m/y H:i', strtotime($job['actual_start_time'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-slate-400 flex items-center justify-center gap-1">
                                                -
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($st == 'done' && !empty($job['finished_at'])): ?>
                                            <div class="text-slate-500 flex items-center justify-center gap-1"
                                                title="เวลาปิดงาน">
                                                <i class="fas fa-check-circle text-blue-500 text-[10px]"></i>
                                                <?= date('d/m/y H:i', strtotime($job['finished_at'])) ?>
                                            </div>
                                        <?php elseif ($st != 'waiting' && $st != 'pending'): ?>
                                            <div class="text-slate-300 flex items-center justify-center gap-1">
                                                <i class="fas fa-ellipsis-h text-[10px]"></i>
                                                รอปิดงาน
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="text-align: center;">
                                    <span class="status-pill <?= $statusClass ?>">
                                        <?= $status_text; ?>
                                    </span>
                                </td>
                                <td style="text-align: center; padding-right: 1.5rem;">
                                    <div style="display: flex; justify-content: center; gap: 0.5rem;">
                                        <a href="../jobs/update.php?id=<?= $job['id']; ?>&from=all_jobs" class="action-btn"
                                            title="แก้ไข">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="#" onclick="confirmDeleteJob(<?= $job['id']; ?>); return false;"
                                            class="action-btn delete" title="ลบ">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (empty($jobs)): ?>
                <div style="text-align: center; padding: 4rem 2rem; color: var(--text-sub);">
                    <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                    <p>ไม่พบรายการซ่อมบำรุงตามเงื่อนไขที่ระบุ</p>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmDeleteJob(id) {
            Swal.fire({
                title: 'ยืนยันการลบงาน?',
                text: "ข้อมูลนี้จะไม่สามารถกู้คืนได้ (Job #" + id + ")",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: '<i class="fas fa-trash"></i> ลบเลย',
                cancelButtonText: 'ยกเลิก',
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-xl',
                    cancelButton: 'rounded-xl'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'all_jobs.php?delete=' + id;
                }
            });
        }

        // Check for URL params to show alerts
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('msg') && urlParams.get('msg') === 'deleted') {
            Swal.fire({
                icon: 'success',
                title: 'ลบข้อมูลสำเร็จ',
                text: 'ลบงานเรียบร้อยแล้ว',
                timer: 1500,
                showConfirmButton: false,
                customClass: { popup: 'rounded-2xl' }
            }).then(() => {
                // Optional: Clean URL
                window.history.replaceState({}, document.title, window.location.pathname);
            });
        }
        if (urlParams.has('error')) {
            Swal.fire({
                icon: 'error',
                title: 'ผิดพลาด',
                text: 'เกิดข้อผิดพลาดในการลบข้อมูล',
                customClass: { popup: 'rounded-2xl' }
            });
        }
    </script>
</body>

</html>