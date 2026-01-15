<?php
require_once '../assets/config/db.php';

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$mechanic_id = $_GET['id'];

// Handle job deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $job_id = $_GET['delete'];
    try {
        $pdo->beginTransaction();

        // Delete mechanic logs first
        $pdo->prepare("DELETE FROM job_mechanic_logs WHERE job_id = ?")->execute([$job_id]);

        // Delete the job
        $pdo->prepare("DELETE FROM jobs WHERE id = ?")->execute([$job_id]);

        $pdo->commit();
        header("Location: mechanic_profile.php?id=$mechanic_id&msg=deleted");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        header("Location: mechanic_profile.php?id=$mechanic_id&error=delete_failed");
        exit;
    }
}

// Fetch mechanic info
$mech_stmt = $pdo->prepare("SELECT * FROM mechanics WHERE id = ?");
$mech_stmt->execute([$mechanic_id]);
$mechanic = $mech_stmt->fetch();

if (!$mechanic) {
    header("Location: dashboard.php");
    exit;
}

// Get filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query for job history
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

// Fetch job history
$jobs_stmt = $pdo->prepare("
    SELECT j.*, v.license_plate, v.model_year,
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
    LIMIT 50
");
$jobs_stmt->execute($params);
$jobs = $jobs_stmt->fetchAll();

// Calculate statistics for this mechanic
// Calculate statistics (PHP Logic for Split Time)
$stats_job_ids_stmt = $pdo->prepare("SELECT DISTINCT job_id FROM job_mechanic_logs WHERE mechanic_id = ? AND YEAR(started_at) >= 2000");
$stats_job_ids_stmt->execute([$mechanic_id]);
$my_job_ids = $stats_job_ids_stmt->fetchAll(PDO::FETCH_COLUMN);

$total_seconds = 0; // Split time (for Average)
$total_seconds_full = 0; // Full time (for Total)
$total_jobs = 0;

if (!empty($my_job_ids)) {
    $in_placeholder = str_repeat('?,', count($my_job_ids) - 1) . '?';
    $jobs_info_stmt = $pdo->prepare("
        SELECT j.id, j.started_at, j.finished_at, j.status,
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
           ) AS total_seconds
        FROM jobs j WHERE j.id IN ($in_placeholder) AND j.status NOT IN ('Waiting', 'Pending')
    ");
    $jobs_info_stmt->execute($my_job_ids);
    $valid_jobs = $jobs_info_stmt->fetchAll(PDO::FETCH_ASSOC);
    $total_jobs = count($valid_jobs);

    foreach ($valid_jobs as $vj) {
        // Use accurate total_seconds from SQL which handles pauses correctly
        $job_duration = isset($vj['total_seconds']) ? (int) $vj['total_seconds'] : 0;

        // Sync with Dashboard: Floor to minute for display consistency
        if ($job_duration >= 60) {
            $job_duration = floor($job_duration / 60) * 60;
        }

        // Count CURRENT mechanics (those still assigned at completion)
        if ($vj['status'] == 'Done') {
            $mech_count_stmt = $pdo->prepare("SELECT COUNT(DISTINCT mechanic_id) FROM job_mechanic_logs WHERE job_id = ? AND YEAR(started_at) >= 2000 AND ended_at IS NOT NULL AND ABS(TIMESTAMPDIFF(SECOND, ended_at, ?)) <= 2");
            $mech_count_stmt->execute([$vj['id'], $vj['finished_at']]);
        } else {
            $mech_count_stmt = $pdo->prepare("SELECT COUNT(DISTINCT mechanic_id) FROM job_mechanic_logs WHERE job_id = ? AND ended_at IS NULL");
            $mech_count_stmt->execute([$vj['id']]);
        }
        $mech_count = $mech_count_stmt->fetchColumn();

        if ($mech_count > 0) {
            $total_seconds += $job_duration / $mech_count;
            $total_seconds_full += $job_duration;
        }
    }
}

// User Request: 'Average Time' card should show the Sum of Shared Times (Net Mechanic Time)
// Job 1 (2m, 2ppl -> 1m) + Job 2 (2m, 1ppl -> 2m) = 3m
$avg_seconds = $total_seconds;

$total_hours = floor($total_seconds_full / 3600);
$total_minutes = floor($total_seconds_full / 60);

$avg_hours = floor($avg_seconds / 3600);
$avg_minutes = floor($avg_seconds / 60);
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>โปรไฟล์ช่าง - <?= htmlspecialchars($mechanic['name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap');

        body {
            font-family: 'Sarabun', sans-serif;
            background: #f0f4f8;
            background-image:
                radial-gradient(at 0% 0%, rgba(79, 70, 229, 0.18) 0, transparent 55%),
                radial-gradient(at 100% 0%, rgba(219, 39, 119, 0.18) 0, transparent 55%),
                radial-gradient(at 50% 100%, rgba(124, 58, 237, 0.18) 0, transparent 55%);
            background-attachment: fixed;
            min-height: 100vh;
        }

        .material-symbols-rounded {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            vertical-align: middle;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in-up {
            animation: fadeInUp 0.5s ease-out forwards;
        }

        .delay-100 {
            animation-delay: 0.1s;
        }

        .delay-200 {
            animation-delay: 0.2s;
        }

        .delay-300 {
            animation-delay: 0.3s;
        }

        /* Hover Effects */
        .hover-card {
            transition: all 0.3s ease;
        }

        .hover-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        }

        /* Hide scrollbar */
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>

<body x-data="{ sidebarToggle: false }" class="text-slate-900 antialiased selection:bg-indigo-500 selection:text-white">

    <div class="flex h-screen overflow-hidden">

        <!-- SIDEBAR -->
        <?php include 'layout/sidebar.php'; ?>

        <!-- MAIN CONTENT -->
        <div class="relative flex flex-col flex-1 overflow-hidden">

            <!-- HEADER -->
            <?php include 'layout/header.php'; ?>

            <!-- CONTENT -->
            <main class="flex-1 overflow-y-auto p-4 md:p-8 space-y-8 no-scrollbar scroll-smooth">

                <!-- Mechanic Header -->
                <div
                    class="bg-white rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.1)] border border-slate-100 p-8 animate-fade-in-up relative overflow-hidden">
                    <!-- Decorative Blob -->
                    <div
                        class="absolute top-0 right-0 w-64 h-64 bg-indigo-50 rounded-full blur-3xl opacity-50 pointer-events-none -mr-16 -mt-16">
                    </div>

                    <div class="flex flex-col md:flex-row items-center gap-8 relative z-10">
                        <div
                            class="w-32 h-32 rounded-full overflow-hidden border-4 border-white shadow-lg ring-4 ring-indigo-50 flex-shrink-0">
                            <?php if (!empty($mechanic['avatar'])): ?>
                                <img src="../uploads/mechanics/<?= htmlspecialchars($mechanic['avatar']) ?>"
                                    class="w-full h-full object-cover">
                            <?php else: ?>
                                <div
                                    class="w-full h-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-4xl font-bold">
                                    <?= mb_substr($mechanic['name'], 0, 1) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="flex-1 text-center md:text-left">
                            <h1 class="text-3xl font-bold text-slate-800 tracking-tight">
                                <?= htmlspecialchars($mechanic['name']) ?>
                            </h1>
                            <div class="flex items-center justify-center md:justify-start gap-2 mt-2">
                                <span
                                    class="px-3 py-1 bg-indigo-50 text-indigo-600 rounded-full text-sm font-semibold border border-indigo-100">
                                    ช่างซ่อมบำรุง
                                </span>
                                <span class="text-slate-400">|</span>
                                <p class="text-slate-500">รหัสพนักงาน:
                                    #<?= str_pad($mechanic['id'], 5, '0', STR_PAD_LEFT) ?></p>
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <a href="dashboard.php"
                                class="px-5 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 rounded-xl text-slate-700 transition-all font-semibold flex items-center gap-2 shadow-sm">
                                <span class="material-symbols-rounded text-[20px]">arrow_back</span>
                                กลับ Dashboard
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 animate-fade-in-up delay-100">
                    <!-- Total Jobs -->
                    <div
                        class="bg-white p-6 rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.1)] border border-slate-100 hover-card group cursor-default relative overflow-hidden">
                        <div
                            class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity transform group-hover:scale-110 duration-500">
                            <span class="material-symbols-rounded text-8xl text-indigo-600">assignment_turned_in</span>
                        </div>
                        <div class="flex items-center gap-4 relative z-10">
                            <div
                                class="p-4 rounded-2xl bg-indigo-50 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition-colors duration-300 ring-1 ring-indigo-100">
                                <span class="material-symbols-rounded text-3xl">assignment</span>
                            </div>
                            <div>
                                <p class="text-slate-500 text-sm font-bold uppercase tracking-wider">งานทั้งหมด</p>
                                <h3 class="text-3xl font-bold text-slate-800 mt-1"><?= $total_jobs ?> <span
                                        class="text-lg text-slate-400 font-medium">งาน</span></h3>
                            </div>
                        </div>
                    </div>

                    <!-- Total Hours -->
                    <div
                        class="bg-white p-6 rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.1)] border border-slate-100 hover-card group cursor-default relative overflow-hidden">
                        <div
                            class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity transform group-hover:scale-110 duration-500">
                            <span class="material-symbols-rounded text-8xl text-orange-600">schedule</span>
                        </div>
                        <div class="flex items-center gap-4 relative z-10">
                            <div
                                class="p-4 rounded-2xl bg-orange-50 text-orange-600 group-hover:bg-orange-600 group-hover:text-white transition-colors duration-300 ring-1 ring-orange-100">
                                <span class="material-symbols-rounded text-3xl">schedule</span>
                            </div>
                            <div>
                                <p class="text-slate-500 text-sm font-bold uppercase tracking-wider">เวลาทำงานรวม</p>
                                <h3 class="text-3xl font-bold text-slate-800 mt-1">
                                    <?php if ($total_hours > 0): ?>
                                        <?= $total_hours ?> <span class="text-lg text-slate-400 font-medium">ชม.</span>
                                        <?php if ($total_minutes % 60 > 0): ?>
                                            <?= $total_minutes % 60 ?> <span
                                                class="text-lg text-slate-400 font-medium">นาที</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?= floatval(number_format($total_seconds_full / 60, 1)) ?> <span
                                            class="text-lg text-slate-400 font-medium">นาที</span>
                                    <?php endif; ?>
                                </h3>
                            </div>
                        </div>
                    </div>

                    <!-- Average Time -->
                    <div
                        class="bg-white p-6 rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.1)] border border-slate-100 hover-card group cursor-default relative overflow-hidden">
                        <div
                            class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity transform group-hover:scale-110 duration-500">
                            <span class="material-symbols-rounded text-8xl text-emerald-600">avg_time</span>
                        </div>
                        <div class="flex items-center gap-4 relative z-10">
                            <div
                                class="p-4 rounded-2xl bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white transition-colors duration-300 ring-1 ring-emerald-100">
                                <span class="material-symbols-rounded text-3xl">avg_time</span>
                            </div>
                            <div>
                                <p class="text-slate-500 text-sm font-bold uppercase tracking-wider">เวลาเฉลี่ย/งาน</p>
                                <h3 class="text-3xl font-bold text-slate-800 mt-1">
                                    <?php if ($avg_hours > 0): ?>
                                        <?= $avg_hours ?> <span class="text-lg text-slate-400 font-medium">ชม.</span>
                                        <?php if ($avg_minutes % 60 > 0): ?>
                                            <?= $avg_minutes % 60 ?> <span
                                                class="text-lg text-slate-400 font-medium">นาที</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?= floatval(number_format($avg_seconds / 60, 1)) ?> <span
                                            class="text-lg text-slate-400 font-medium">นาที</span>
                                    <?php endif; ?>
                                </h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Job History with Filters -->
                <div
                    class="bg-white rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.1)] border border-slate-100 overflow-hidden animate-fade-in-up delay-200">
                    <div
                        class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4 bg-gradient-to-r from-white to-slate-50/50">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-indigo-50 rounded-lg text-indigo-600">
                                <span class="material-symbols-rounded">history</span>
                            </div>
                            <h2 class="text-xl font-bold text-slate-800">ประวัติการซ่อมบำรุง</h2>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="p-6 bg-slate-50/50 border-b border-slate-100">
                        <form method="GET" class="flex flex-wrap gap-4 items-end">
                            <input type="hidden" name="id" value="<?= $mechanic_id ?>">

                            <div class="flex-1 min-w-[180px]">
                                <label
                                    class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">สถานะงาน</label>
                                <div class="relative">
                                    <span
                                        class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 material-symbols-rounded text-[20px]">filter_list</span>
                                    <select name="status"
                                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition-all bg-white text-sm font-medium text-slate-700 appearance-none cursor-pointer">
                                        <option value="">ทั้งหมด</option>
                                        <option value="Waiting" <?= $status_filter == 'Waiting' ? 'selected' : '' ?>>รอคิว
                                        </option>
                                        <option value="Fixing" <?= $status_filter == 'Fixing' ? 'selected' : '' ?>>
                                            กำลังซ่อม
                                        </option>
                                        <option value="Paused" <?= $status_filter == 'Paused' ? 'selected' : '' ?>>พักงาน
                                        </option>
                                        <option value="Done" <?= $status_filter == 'Done' ? 'selected' : '' ?>>เสร็จสิ้น
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="flex-1 min-w-[180px]">
                                <label
                                    class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">จากวันที่</label>
                                <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition-all bg-white text-sm font-medium text-slate-700">
                            </div>

                            <div class="flex-1 min-w-[180px]">
                                <label
                                    class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">ถึงวันที่</label>
                                <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition-all bg-white text-sm font-medium text-slate-700">
                            </div>

                            <div class="flex gap-2">
                                <button type="submit"
                                    class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl transition-all shadow-md hover:shadow-lg font-semibold flex items-center gap-2">
                                    <span class="material-symbols-rounded text-[20px]">search</span>
                                    ค้นหา
                                </button>

                                <a href="export_excel.php?id=<?= $mechanic_id ?>&status=<?= $status_filter ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>"
                                    target="_blank"
                                    class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl transition-all shadow-md hover:shadow-lg font-semibold flex items-center gap-2">
                                    <span class="material-symbols-rounded text-[20px]">file_download</span>
                                    Excel
                                </a>

                                <?php if ($status_filter || $date_from || $date_to): ?>
                                    <a href="?id=<?= $mechanic_id ?>"
                                        class="px-4 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl transition-all font-semibold flex items-center justify-center min-w-[44px]"
                                        title="ล้างตัวกรอง">
                                        <span class="material-symbols-rounded">restart_alt</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <!-- Job Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left" style="table-layout: fixed;">
                            <thead>
                                <tr
                                    class="bg-slate-50 text-slate-500 text-xs font-bold uppercase tracking-wider border-b border-slate-100">
                                    <th class="py-4 px-6" style="width: 12%;">วันที่รับรถ</th>
                                    <th class="py-4 px-6" style="width: 12%;">ทะเบียนรถ</th>
                                    <th class="py-4 px-6" style="width: 15%;">ประเภท</th>
                                    <th class="py-4 px-6" style="width: 20%;">รุ่นรถ</th>
                                    <th class="py-4 px-6 text-center" style="width: 8%;">มาตรฐาน</th>
                                    <th class="py-4 px-6 text-center" style="width: 8%;">เวลางาน</th>
                                    <th class="py-4 px-6 text-center" style="width: 8%;">เวลาเฉลี่ย</th>
                                    <th class="py-4 px-6" style="width: 13%;">สถานะ</th>
                                    <th class="py-4 px-6 text-right" style="width: 12%;">ดำเนินการ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php if (empty($jobs)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-12 text-slate-400">
                                            <div class="flex flex-col items-center gap-3">
                                                <div
                                                    class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center">
                                                    <span
                                                        class="material-symbols-rounded text-3xl text-slate-300">inbox</span>
                                                </div>
                                                <p class="font-medium">ไม่พบข้อมูลงานซ่อมในช่วงนี้</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($jobs as $job): ?>
                                        <tr class="hover:bg-slate-50/80 transition-colors group">
                                            <td class="py-4 px-6 text-slate-600 text-sm font-medium">
                                                <div class="flex items-center gap-2">
                                                    <span
                                                        class="material-symbols-rounded text-slate-400 text-[18px]">calendar_today</span>
                                                    <?= date('d/m/Y', strtotime($job['received_at'])) ?>
                                                </div>
                                            </td>
                                            <td class="py-4 px-6">
                                                <div class="flex items-center gap-3">
                                                    <div
                                                        class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600">
                                                        <span class="material-symbols-rounded text-[18px]">directions_car</span>
                                                    </div>
                                                    <span
                                                        class="font-bold text-slate-700"><?= htmlspecialchars($job['license_plate']) ?></span>
                                                </div>
                                            </td>
                                            <td class="py-4 px-6 text-sm text-slate-600">
                                                <span
                                                    class="px-2 py-1 rounded bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-500">
                                                    <?= htmlspecialchars($job['job_type'] ?: 'ทั่วไป') ?>
                                                </span>
                                            </td>
                                            <td class="py-4 px-6 text-slate-600 text-sm font-medium">
                                                <?= htmlspecialchars($job['model_year']) ?>
                                            </td>
                                            <td class="py-4 px-6 text-center text-slate-600 text-sm font-medium">
                                                <?php
                                                $std_mins = (int) ($job['estimate_time'] ?? 0);
                                                if ($std_mins > 0) {
                                                    $d = floor($std_mins / 1440);
                                                    $h = floor(($std_mins % 1440) / 60);
                                                    $m = $std_mins % 60;
                                                    $s_str = "";
                                                    if ($d > 0)
                                                        $s_str .= "{$d}ว. ";
                                                    if ($h > 0)
                                                        $s_str .= "{$h}ชม. ";
                                                    if ($m > 0 || empty($s_str))
                                                        $s_str .= "{$m}น.";
                                                    echo $s_str;
                                                } else {
                                                    echo "-";
                                                }
                                                ?>
                                            </td>
                                            <td class="py-4 px-6 text-center text-slate-600 text-sm font-medium">
                                                <?php
                                                $full_sec = (int) ($job['full_job_seconds'] ?? 0);
                                                if ($job['status'] == 'Waiting' || $job['status'] == 'Pending')
                                                    $full_sec = 0;
                                                if ($full_sec > 0) {
                                                    $fd = floor($full_sec / 86400);
                                                    $fh = floor(($full_sec % 86400) / 3600);
                                                    $fm = floor(($full_sec % 3600) / 60);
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
                                            <td class="py-4 px-6 text-center text-slate-600 text-sm font-medium">
                                                <?php
                                                $full_seconds = isset($job['full_job_seconds']) ? (int) $job['full_job_seconds'] : 0;
                                                // 1. Floor to minute (Base Duration)
                                                if ($full_seconds >= 60) {
                                                    $full_seconds = floor($full_seconds / 60) * 60;
                                                }

                                                // 2. Count mechanics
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
                                                        $m = floor(($shared_seconds % 3600) / 60);
                                                        echo "{$h} ชม. ";
                                                        if ($m > 0)
                                                            echo "{$m} น.";
                                                    } else {
                                                        $m = $shared_seconds / 60;
                                                        echo floatval(number_format($m, 1)) . " น.";
                                                    }
                                                } else {
                                                    echo "-";
                                                }
                                                ?>
                                            </td>
                                            <td class="py-4 px-6">
                                                <?php
                                                $status_colors = [
                                                    'Waiting' => 'bg-amber-100 text-amber-700 ring-1 ring-amber-200/50',
                                                    'Fixing' => 'bg-blue-100 text-blue-700 ring-1 ring-blue-200/50',
                                                    'Paused' => 'bg-red-100 text-red-700 ring-1 ring-red-200/50',
                                                    'Done' => 'bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200/50'
                                                ];
                                                $status_labels = [
                                                    'Waiting' => 'รอคิว',
                                                    'Fixing' => 'กำลังซ่อม',
                                                    'Paused' => 'พักงาน',
                                                    'Done' => 'เสร็จสิ้น'
                                                ];
                                                $color_class = $status_colors[$job['status']] ?? 'bg-slate-100 text-slate-700 ring-1 ring-slate-200/50';
                                                $status_text = $status_labels[$job['status']] ?? $job['status'];
                                                ?>
                                                <span
                                                    class="px-3 py-1 rounded-full text-xs font-bold <?= $color_class ?> inline-flex items-center gap-1.5">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-60"></span>
                                                    <?= $status_text ?>
                                                </span>
                                            </td>
                                            <td class="py-4 px-6 text-right">
                                                <div
                                                    class="flex items-center justify-end gap-2 opacity-80 group-hover:opacity-100 transition-opacity">
                                                    <a href="../jobs/update.php?id=<?= $job['id'] ?>&from=mechanic_profile&mechanic_id=<?= $mechanic_id ?>"
                                                        class="p-2 text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors"
                                                        title="แก้ไข">
                                                        <span class="material-symbols-rounded text-[20px]">edit_square</span>
                                                    </a>
                                                    <a href="#"
                                                        onclick="if(confirm('คุณต้องการลบงาน #<?= str_pad($job['id'], 5, '0', STR_PAD_LEFT) ?> หรือไม่?')) { window.location.href='mechanic_profile.php?id=<?= $mechanic_id ?>&delete=<?= $job['id'] ?>'; } return false;"
                                                        class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                                        title="ลบ">
                                                        <span class="material-symbols-rounded text-[20px]">delete</span>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </main>
        </div>
    </div>

</body>

</html>