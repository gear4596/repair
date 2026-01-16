<?php
session_start();
require_once '../assets/config/db.php';
require_once '../assets/lib/auth.php';
checkAdmin();

// Handle Job Deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $job_id = $_GET['delete'];
    try {
        $pdo->beginTransaction();
        // Delete logs first
        $pdo->prepare("DELETE FROM job_mechanic_logs WHERE job_id = ?")->execute([$job_id]);
        // Delete job
        $pdo->prepare("DELETE FROM jobs WHERE id = ?")->execute([$job_id]);
        $pdo->commit();
        header("Location: dashboard.php?msg=deleted");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        header("Location: dashboard.php?error=delete_failed");
        exit;
    }
}

// --------------------------------------------------------------------------
// FILTER & DATA LOGIC
// --------------------------------------------------------------------------
$day = isset($_GET['day']) ? $_GET['day'] : null;
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');

$where_clauses = [];
$params = [];

if ($day) {
    $where_clauses[] = "DAY(received_at) = ?";
    $params[] = $day;
}
if ($month) {
    $where_clauses[] = "MONTH(received_at) = ?";
    $params[] = $month;
}
if ($year) {
    $where_clauses[] = "YEAR(received_at) = ?";
    $params[] = $year;
}

// Specific date filter (overrides month/year)
if (!empty($_GET['filter_date'])) {
    // Clear all date filters and use specific date
    $new_clauses = [];
    $new_params = [];

    for ($i = 0; $i < count($where_clauses); $i++) {
        if (
            strpos($where_clauses[$i], 'DAY(received_at)') === false &&
            strpos($where_clauses[$i], 'MONTH(received_at)') === false &&
            strpos($where_clauses[$i], 'YEAR(received_at)') === false
        ) {
            $new_clauses[] = $where_clauses[$i];
            $new_params[] = $params[$i];
        }
    }

    $new_clauses[] = "DATE(j.received_at) = ?";
    $new_params[] = $_GET['filter_date'];

    $where_clauses = $new_clauses;
    $params = $new_params;
}
// Override with dashboard filter if provided  
elseif (!empty($_GET['filter_month']) || !empty($_GET['filter_year'])) {
    // Rebuild filters
    $new_clauses = [];
    $new_params = [];

    // Keep non-date filters
    for ($i = 0; $i < count($where_clauses); $i++) {
        if (
            strpos($where_clauses[$i], 'MONTH(received_at)') === false &&
            strpos($where_clauses[$i], 'YEAR(received_at)') === false
        ) {
            $new_clauses[] = $where_clauses[$i];
            $new_params[] = $params[$i];
        }
    }

    // Add new date filters
    if (!empty($_GET['filter_month'])) {
        $new_clauses[] = "MONTH(j.received_at) = ?";
        $new_params[] = $_GET['filter_month'];
    }
    if (!empty($_GET['filter_year'])) {
        $new_clauses[] = "YEAR(j.received_at) = ?";
        $new_params[] = $_GET['filter_year'];
    }

    $where_clauses = $new_clauses;
    $params = $new_params;
}

$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// Determine dynamic filter period label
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

$filter_period_label = "(เดือนนี้)"; // Default

if (!empty($_GET['filter_date'])) {
    // Specific date filter
    $date_obj = DateTime::createFromFormat('Y-m-d', $_GET['filter_date']);
    if ($date_obj) {
        $filter_period_label = "(วันที่ " . $date_obj->format('j') . " " . $thai_months[(int) $date_obj->format('n')] . " " . ($date_obj->format('Y') + 543) . ")";
    } else {
        $filter_period_label = "(วันที่เลือก)";
    }
} elseif (!empty($day) && !empty($month) && !empty($year)) {
    // Day + Month + Year filter
    $filter_period_label = "(วันที่ " . $day . " " . $thai_months[(int) $month] . " " . ($year + 543) . ")";
} elseif (!empty($day) && !empty($month)) {
    // Day + Month filter
    $filter_period_label = "(วันที่ " . $day . " " . $thai_months[(int) $month] . ")";
} elseif (!empty($day)) {
    // Only day filter
    $filter_period_label = "(วันที่ " . $day . ")";
} elseif (!empty($_GET['filter_month']) && !empty($_GET['filter_year'])) {
    // Month + Year from filter form
    $filter_period_label = "(" . $thai_months[(int) $_GET['filter_month']] . " " . ($_GET['filter_year'] + 543) . ")";
} elseif (!empty($_GET['filter_month'])) {
    // Only month from filter form
    $filter_period_label = "(" . $thai_months[(int) $_GET['filter_month']] . ")";
} elseif (!empty($_GET['filter_year'])) {
    // Only year from filter form
    $filter_period_label = "(ปี " . ($_GET['filter_year'] + 543) . ")";
} elseif (!empty($month) && !empty($year)) {
    // Default month + year
    $filter_period_label = "(" . $thai_months[(int) $month] . " " . ($year + 543) . ")";
}

// Fetch Jobs
$stmt = $pdo->prepare("
    SELECT j.*, v.owner_name AS customer_name, v.license_plate AS car_license,
           (
               SELECT GROUP_CONCAT(DISTINCT m2.name SEPARATOR ', ')
               FROM job_mechanic_logs jml2
               JOIN mechanics m2 ON jml2.mechanic_id = m2.id
               WHERE jml2.job_id = j.id
               AND (
                   (j.status = 'Done' AND jml2.ended_at IS NOT NULL AND YEAR(jml2.started_at) >= 2000 AND ABS(TIMESTAMPDIFF(SECOND, jml2.ended_at, j.finished_at)) <= 2) OR
                   (j.status != 'Done' AND jml2.ended_at IS NULL)
               )
           ) AS mechanic_names,
                   (
                       CASE 
                           WHEN j.status = 'Fixing' THEN 
                               COALESCE(j.work_duration, 0) + 
                               TIMESTAMPDIFF(SECOND, 
                                   COALESCE(j.last_session_start, (SELECT MIN(started_at) FROM job_mechanic_logs WHERE job_id = j.id AND ended_at IS NULL)), 
                                   NOW()
                               )
                           ELSE 
                               COALESCE(j.work_duration, 0)
                       END
                   ) AS total_seconds,
                    (
                        SELECT MIN(started_at)
                        FROM job_mechanic_logs
                        WHERE job_id = j.id AND YEAR(started_at) >= 2000
                    ) AS actual_start_times
    FROM jobs j
    LEFT JOIN vehicles v ON j.vehicle_id = v.id
    $where_sql 
    GROUP BY j.id
    ORDER BY j.id DESC
");
$stmt->execute($params);
$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculation
$total_income = 0;
$job_count = count($jobs);
$daily_income = [];

foreach ($jobs as $j) {
    if ($j['status'] == 'Done') {
        $cost = isset($j['repair_cost']) ? $j['repair_cost'] : 0;
        $total_income += $cost;
        $d = (int) date('d', strtotime($j['received_at']));
        if (!isset($daily_income[$d]))
            $daily_income[$d] = 0;
        $daily_income[$d] += $cost;
    }
}

// Prepare Chart Data
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);
$chart_revenue_categories = [];
$chart_revenue_data = [];
for ($i = 1; $i <= $days_in_month; $i++) {
    $chart_revenue_categories[] = $i;
    $chart_revenue_data[] = isset($daily_income[$i]) ? $daily_income[$i] : 0;
}

// Calculate Available Mechanics (not currently working on any "Fixing" job)
$total_mechanics_stmt = $pdo->query("SELECT COUNT(*) FROM mechanics");
$total_mechanics = $total_mechanics_stmt->fetchColumn();

$busy_mechanics_stmt = $pdo->query("
    SELECT COUNT(DISTINCT jml.mechanic_id) 
    FROM job_mechanic_logs jml
    JOIN jobs j ON jml.job_id = j.id
    WHERE jml.ended_at IS NULL 
    AND j.status = 'Fixing'
    AND YEAR(jml.started_at) >= 2000
");
$busy_mechanics = $busy_mechanics_stmt->fetchColumn();

$available_mechanics = $total_mechanics - $busy_mechanics;

// Fetch list of available mechanics (not busy)
$available_mechanics_list_stmt = $pdo->query("
    SELECT m.id, m.name, m.avatar 
    FROM mechanics m
    WHERE m.id NOT IN (
        SELECT DISTINCT jml.mechanic_id 
        FROM job_mechanic_logs jml
        JOIN jobs j ON jml.job_id = j.id
        WHERE jml.ended_at IS NULL 
        AND j.status = 'Fixing'
        AND YEAR(jml.started_at) >= 2000
    )
    ORDER BY m.name ASC
");
$available_mechanics_list = $available_mechanics_list_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch list of busy mechanics (currently working)
$busy_mechanics_list_stmt = $pdo->query("
    SELECT DISTINCT m.id, m.name, m.avatar 
    FROM mechanics m
    JOIN job_mechanic_logs jml ON m.id = jml.mechanic_id
    JOIN jobs j ON jml.job_id = j.id
    WHERE jml.ended_at IS NULL 
    AND j.status = 'Fixing'
    AND YEAR(jml.started_at) >= 2000
    ORDER BY m.name ASC
");
$busy_mechanics_list = $busy_mechanics_list_stmt->fetchAll(PDO::FETCH_ASSOC);

// Mechanic Stats
$stmt_mech = $pdo->query("SELECT * FROM mechanics ORDER BY name ASC");
$all_mechanics = $stmt_mech->fetchAll(PDO::FETCH_ASSOC);
$mechanic_stats = [];
foreach ($all_mechanics as $m) {
    $mechanic_stats[$m['id']] = ['id' => $m['id'], 'name' => $m['name'], 'avatar' => $m['avatar'] ?? null, 'total_seconds' => 0, 'job_count' => 0];
}

// Simplified Time Calculation: Job Duration / Number of Mechanics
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

    // Get CURRENT mechanics (those who are still assigned, not removed)
    // For Done jobs: count those who were active at completion (ended_at matches finished_at)
    // For active jobs: count those with ended_at IS NULL
    if ($j['status'] == 'Done') {
        $mech_stmt = $pdo->prepare("SELECT DISTINCT mechanic_id FROM job_mechanic_logs WHERE job_id = ? AND YEAR(started_at) >= 2000 AND ended_at IS NOT NULL AND ABS(TIMESTAMPDIFF(SECOND, ended_at, ?)) <= 2");
        $mech_stmt->execute([$jid, $j['finished_at']]);
    } else {
        $mech_stmt = $pdo->prepare("SELECT DISTINCT mechanic_id FROM job_mechanic_logs WHERE job_id = ? AND ended_at IS NULL");
        $mech_stmt->execute([$jid]);
    }
    $job_mechanics = $mech_stmt->fetchAll(PDO::FETCH_COLUMN);

    $mech_count = count($job_mechanics);

    if ($mech_count > 0) {
        $share = $total_duration / $mech_count;
        foreach ($job_mechanics as $mid) {
            if (isset($mechanic_stats[$mid])) {
                $mechanic_stats[$mid]['total_seconds'] += $share;
                $mechanic_stats[$mid]['job_count']++;
            }
        }
    }
}



usort($mechanic_stats, function ($a, $b) {
    return $b['total_seconds'] <=> $a['total_seconds'];
});
$grand_total_seconds = array_sum(array_column($mechanic_stats, 'total_seconds'));

// Prepare Mechanic Chart Data
$chart_mech_names = [];
$chart_mech_time = [];
$chart_mech_jobs = [];
$chart_mech_avatars = []; // Array for avatar URLs

// Take top 5 or all? Let's show all active ones to fit the graph
foreach ($mechanic_stats as $stat) {
    // Optional: Filter out zero activity if desired, but user asked for "each mechanic"
    $chart_mech_names[] = $stat['name'];
    $chart_mech_time[] = round($stat['total_seconds'] / 3600, 4); // Hours with 4 decimals (for accurate minute conversion)
    $chart_mech_jobs[] = $stat['job_count'];

    // Prepare avatar URL
    if (!empty($stat['avatar'])) {
        $chart_mech_avatars[] = '../uploads/mechanics/' . $stat['avatar'];
    } else {
        // Use UI Avatars as fallback
        $chart_mech_avatars[] = 'https://ui-avatars.com/api/?name=' . urlencode($stat['name']) . '&background=e2e8f0&color=64748b&size=64';
    }
}

// Thai Months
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

// --------------------------------------------------------------------------
// PREPARE TOTAL WORK HOURS CHART DATA
// --------------------------------------------------------------------------
$chart_hours_categories = [];
$chart_hours_series = [];
$chart_title = "";

if (!empty($day)) {
    // Day View: Breakdown by Hour (0-23) based on received_at
    $chart_title = "ชั่วโมงทำงานรายชั่วโมง (วันที่ $day)";
    for ($h = 0; $h < 24; $h++) {
        $chart_hours_categories[] = sprintf("%02d:00", $h);
        $chart_hours_series[$h] = 0;
    }

    foreach ($jobs as $j) {
        if (isset($job_real_durations[$j['id']])) {
            $h = (int) date('H', strtotime($j['received_at']));
            $hours = $job_real_durations[$j['id']] / 3600;
            $chart_hours_series[$h] += $hours;
        }
    }
} elseif (!empty($month)) {
    // Month View: Breakdown by Day (1-31)
    $chart_title = "ชั่วโมงทำงานรายวัน (เดือน " . $thai_months[(int) $month] . ")";
    $days_in_m = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    for ($d = 1; $d <= $days_in_m; $d++) {
        $chart_hours_categories[] = $d;
        $chart_hours_series[$d] = 0;
    }

    foreach ($jobs as $j) {
        if (isset($job_real_durations[$j['id']])) {
            $d = (int) date('d', strtotime($j['received_at']));
            $hours = $job_real_durations[$j['id']] / 3600;
            if (isset($chart_hours_series[$d])) {
                $chart_hours_series[$d] += $hours;
            }
        }
    }
} else {
    // Year View: Breakdown by Month (1-12)
    $chart_title = "ชั่วโมงทำงานรายเดือน (ปี " . ($year + 543) . ")";
    foreach ($thai_months as $i => $name) {
        $chart_hours_categories[] = $name;
        $chart_hours_series[$i] = 0;
    }

    foreach ($jobs as $j) {
        if (isset($job_real_durations[$j['id']])) {
            $m = (int) date('n', strtotime($j['received_at']));
            $hours = $job_real_durations[$j['id']] / 3600;
            if (isset($chart_hours_series[$m])) {
                $chart_hours_series[$m] += $hours;
            }
        }
    }
}

// Flatten series for JSON
$chart_hours_series = array_values($chart_hours_series);
$chart_hours_series = array_map(function ($val) {
    return round($val, 2);
}, $chart_hours_series);
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BYD Pride Auto | Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <!-- Google Material Symbols -->
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap');

        body {
            font-family: 'Sarabun', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            background-attachment: fixed;
            min-height: 100vh;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background:
                radial-gradient(ellipse at 20% 0%, rgba(124, 58, 237, 0.25) 0, transparent 50%),
                radial-gradient(ellipse at 80% 0%, rgba(236, 72, 153, 0.25) 0, transparent 50%),
                radial-gradient(ellipse at 50% 50%, rgba(99, 102, 241, 0.15) 0, transparent 60%),
                radial-gradient(ellipse at 0% 100%, rgba(79, 70, 229, 0.2) 0, transparent 50%),
                radial-gradient(ellipse at 100% 100%, rgba(167, 139, 250, 0.2) 0, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 400 400' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)'/%3E%3C/svg%3E");
            opacity: 0.03;
            pointer-events: none;
            z-index: -1;
        }

        /* Material Symbols overrides for better alignment */
        .material-symbols-rounded {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            vertical-align: middle;
        }

        .icon-filled {
            font-variation-settings: 'FILL' 1 !important;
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

        /* Premium Soft Gradient Background */
        body {
            /* Cool Grey (Masculine Tech Theme) */
            background: linear-gradient(135deg, #f1f5f9 0%, #cbd5e1 100%);
            background-attachment: fixed;
        }

        /* Add subtle overlay for better content visibility */
        .flex.h-screen.overflow-hidden::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(100px);
            pointer-events: none;
            z-index: 0;
        }

        /* Hide scrollbar for Chrome, Safari and Opera */
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        /* Hide scrollbar for IE, Edge and Firefox */
        .no-scrollbar {
            -ms-overflow-style: none;
            /* IE and Edge */
            scrollbar-width: none;
            /* Firefox */
        }
    </style>
</head>

<body x-data="{ sidebarToggle: false }"
    class="bg-slate-50 text-slate-900 antialiased selection:bg-indigo-500 selection:text-white">

    <div class="flex h-screen overflow-hidden">

        <!-- SIDEBAR -->
        <?php include 'layout/sidebar.php'; ?>

        <!-- MAIN CONTENT -->
        <div class="relative flex flex-col flex-1 overflow-hidden">

            <!-- HEADER -->
            <?php include 'layout/header.php'; ?>

            <!-- DASHBOARD CONTENT -->
            <main class="flex-1 overflow-y-auto p-4 md:p-8 space-y-8 no-scrollbar scroll-smooth">

                <!-- TOP BAR: Title & Filter -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 animate-fade-in-up">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-800 tracking-tight">ภาพรวมระบบ (Dashboard)</h1>
                        <p class="text-slate-500 text-sm font-medium mt-1">ยินดีต้อนรับกลับ,
                            นี่คือสรุปข้อมูลงานซ่อมของวันนี้</p>
                    </div>

                    <form method="GET"
                        class="flex items-center gap-2 bg-white p-1.5 rounded-2xl shadow-sm border border-slate-200 hover:shadow-md transition-shadow">
                        <div class="flex items-center gap-1 px-3 py-1.5 text-sm font-medium text-slate-600">
                            <span class="material-symbols-rounded text-indigo-500 text-[20px]">calendar_month</span>

                            <!-- Day Select -->
                            <select name="day" onchange="this.form.submit()"
                                class="bg-transparent outline-none cursor-pointer hover:text-indigo-600 transition-colors border-none focus:ring-0 py-0 pl-2">
                                <option value="">ทุกวัน</option>
                                <?php for ($d = 1; $d <= 31; $d++): ?>
                                    <option value="<?php echo $d; ?>" <?php echo $day == $d ? 'selected' : ''; ?>>
                                        <?php echo $d; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                            <span class="mx-1 text-slate-300">/</span>

                            <!-- Month Select -->
                            <select name="month" onchange="this.form.submit()"
                                class="bg-transparent outline-none cursor-pointer hover:text-indigo-600 transition-colors border-none focus:ring-0 py-0 pl-0">
                                <?php foreach ($thai_months as $m_num => $m_name): ?>
                                    <option value="<?php echo $m_num; ?>" <?php echo $month == $m_num ? 'selected' : ''; ?>>
                                        <?php echo $m_name; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="mx-1 text-slate-300">/</span>
                            <!-- Year Select -->
                            <select name="year" onchange="this.form.submit()"
                                class="bg-transparent outline-none cursor-pointer hover:text-indigo-600 transition-colors border-none focus:ring-0 py-0">
                                <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                                    <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                                        <?php echo $y + 543; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </form>
                </div>

                <!-- STATS CARDS -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 animate-fade-in-up delay-100">
                    <div onclick="openMechanicsModal()"
                        class="bg-white p-6 rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.1)] border border-slate-100 hover-card group cursor-pointer relative overflow-hidden transition-all hover:shadow-[0_8px_30px_-4px_rgba(16,185,129,0.25)] hover:border-emerald-200">
                        <div
                            class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity transform group-hover:scale-110 duration-500">
                            <span class="material-symbols-rounded text-8xl text-emerald-600">engineering</span>
                        </div>
                        <div class="flex justify-between items-start mb-4 relative z-10">
                            <div
                                class="p-3.5 rounded-2xl bg-emerald-100 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white transition-colors duration-300 shadow-sm ring-1 ring-emerald-200/50">
                                <span class="material-symbols-rounded">engineering</span>
                            </div>
                            <span
                                class="text-xs text-slate-400 font-medium bg-slate-100 px-2 py-1 rounded-full">คลิกเพื่อดูรายชื่อ</span>
                        </div>
                        <div class="relative z-10">
                            <p class="text-slate-500 text-sm font-bold uppercase tracking-wider">ช่างพร้อมทำงาน
                            </p>
                            <h3
                                class="text-3xl font-bold text-slate-800 mt-2 tracking-tight group-hover:text-emerald-700 transition-colors">
                                <?php echo $available_mechanics; ?> <span class="text-lg text-slate-400 font-medium">/
                                    <?php echo $total_mechanics; ?> คน</span>
                            </h3>
                        </div>
                    </div>

                    <!-- Jobs -->
                    <a href="all_jobs.php?filter_month=<?= $month ?>&filter_year=<?= $year ?>"
                        class="bg-white p-6 rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.1)] border border-slate-100 hover-card group cursor-pointer relative overflow-hidden block">
                        <div
                            class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity transform group-hover:scale-110 duration-500">
                            <span class="material-symbols-rounded text-8xl text-indigo-600">assignment_turned_in</span>
                        </div>
                        <div class="flex justify-between items-start mb-4 relative z-10">
                            <div
                                class="p-3.5 rounded-2xl bg-indigo-100 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition-colors duration-300 shadow-sm ring-1 ring-indigo-200/50">
                                <span class="material-symbols-rounded">assignment</span>
                            </div>
                            <span
                                class="text-xs text-slate-400 font-medium bg-slate-100 px-2 py-1 rounded-full">คลิกเพื่อดูรายการ</span>
                        </div>
                        <div class="relative z-10">
                            <p class="text-slate-500 text-sm font-bold uppercase tracking-wider">งานซ่อมทั้งหมด
                                <?= $filter_period_label ?>
                            </p>
                            <h3
                                class="text-3xl font-bold text-slate-800 mt-2 tracking-tight group-hover:text-indigo-700 transition-colors">
                                <?php echo $job_count; ?> <span class="text-lg text-slate-400 font-medium">งาน</span>
                            </h3>
                        </div>
                    </a>

                    <!-- Man-Hours -->
                    <div onclick="openWorkHoursModal()"
                        class="bg-white p-6 rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.1)] border border-slate-100 hover-card group cursor-pointer relative overflow-hidden transition-all hover:shadow-[0_8px_30px_-4px_rgba(249,115,22,0.25)] hover:border-orange-200">
                        <div
                            class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity transform group-hover:scale-110 duration-500">
                            <span class="material-symbols-rounded text-8xl text-orange-600">schedule</span>
                        </div>
                        <div class="flex justify-between items-start mb-4 relative z-10">
                            <div
                                class="p-3.5 rounded-2xl bg-orange-100 text-orange-600 group-hover:bg-orange-600 group-hover:text-white transition-colors duration-300 shadow-sm ring-1 ring-orange-200/50">
                                <span class="material-symbols-rounded">schedule</span>
                            </div>
                            <span
                                class="text-xs text-slate-400 font-medium bg-slate-100 px-2 py-1 rounded-full">คลิกเพื่อดูกราฟ</span>
                        </div>
                        <div class="relative z-10">
                            <p class="text-slate-500 text-sm font-bold uppercase tracking-wider">ชั่วโมงทำงานรวม</p>
                            <h3
                                class="text-3xl font-bold text-slate-800 mt-2 tracking-tight group-hover:text-orange-700 transition-colors">
                                <?php
                                $hours = floor($grand_total_seconds / 3600);
                                $minutes = floor(($grand_total_seconds % 3600) / 60);

                                if ($hours > 0) {
                                    echo $hours;
                                    echo " <span class='text-lg text-slate-400 font-medium'>ชม.</span> ";
                                }

                                if ($minutes > 0 || $hours == 0) {
                                    echo $minutes;
                                    echo " <span class='text-lg text-slate-400 font-medium'>น.</span>";
                                }
                                ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <!-- MAIN GRID: Tables & Charts -->
                <div class="space-y-8 animate-fade-in-up delay-200">

                    <!-- TOP ROW: Recent Jobs + Revenue Chart (Side by Side) -->
                    <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">
                        <!-- Recent Jobs Section (3/5 width) -->
                        <div
                            class="lg:col-span-3 bg-white rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.1)] border border-slate-200 overflow-hidden">
                            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-rounded text-indigo-500">receipt_long</span>
                                    <h2 class="text-lg font-bold text-slate-800">สถานะงานล่าสุด</h2>
                                </div>
                                <a href="all_jobs.php?from=dashboard"
                                    class="text-indigo-600 font-bold text-sm hover:underline">ดูทั้งหมด</a>
                            </div>

                            <!-- Date Filter -->
                            <div class="px-6 py-4 bg-slate-50/50 border-b border-slate-100">
                                <form method="GET" action="" class="flex items-center gap-3 flex-wrap">
                                    <!-- Date Picker -->
                                    <div
                                        class="flex items-center gap-2 bg-white px-4 py-2 rounded-xl border border-slate-200 shadow-sm">
                                        <span class="material-symbols-rounded text-indigo-500 text-[20px]">event</span>
                                        <input type="date" name="filter_date"
                                            value="<?= isset($_GET['filter_date']) ? $_GET['filter_date'] : '' ?>"
                                            class="border-0 focus:ring-0 text-sm font-medium text-slate-700 bg-transparent cursor-pointer w-36">
                                    </div>

                                    <span class="text-slate-400 text-sm">หรือ</span>

                                    <!-- Month/Year Dropdowns -->
                                    <div
                                        class="flex items-center gap-2 bg-white px-4 py-2 rounded-xl border border-slate-200 shadow-sm">
                                        <span
                                            class="material-symbols-rounded text-indigo-500 text-[20px]">calendar_month</span>
                                        <select name="filter_month"
                                            class="border-0 focus:ring-0 text-sm font-medium text-slate-700 bg-transparent cursor-pointer">
                                            <option value="">เดือน</option>
                                            <?php
                                            $months_th = [
                                                'มกราคม',
                                                'กุมภาพันธ์',
                                                'มีนาคม',
                                                'เมษายน',
                                                'พฤษภาคม',
                                                'มิถุนายน',
                                                'กรกฎาคม',
                                                'สิงหาคม',
                                                'กันยายน',
                                                'ตุลาคม',
                                                'พฤศจิกายน',
                                                'ธันวาคม'
                                            ];
                                            $current_month = isset($_GET['filter_month']) ? $_GET['filter_month'] : '';
                                            for ($m = 1; $m <= 12; $m++):
                                                $selected = ($current_month == $m) ? 'selected' : '';
                                                ?>
                                                <option value="<?= $m ?>" <?= $selected ?>><?= $months_th[$m - 1] ?></option>
                                            <?php endfor; ?>
                                        </select>
                                        <span class="text-slate-300">/</span>
                                        <select name="filter_year"
                                            class="border-0 focus:ring-0 text-sm font-medium text-slate-700 bg-transparent cursor-pointer">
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
                                    <button type="submit"
                                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-semibold transition-colors flex items-center gap-1.5">
                                        <span class="material-symbols-rounded text-[18px]">filter_alt</span>
                                        กรอง
                                    </button>
                                    <?php if (!empty($_GET['filter_month']) || !empty($_GET['filter_year']) || !empty($_GET['filter_date'])): ?>
                                        <a href="dashboard.php"
                                            class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition-colors">
                                            ล้าง
                                        </a>
                                    <?php endif; ?>
                                </form>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left" style="table-layout: fixed;">
                                    <thead>
                                        <tr
                                            class="bg-slate-50 text-slate-500 text-[11px] font-bold uppercase tracking-wider">
                                            <th class="px-3 py-3" style="width: 10%;">วันที่</th>
                                            <th class="px-3 py-3" style="width: 12%;">ทะเบียนรถ</th>
                                            <th class="px-3 py-3" style="width: 18%;">ประเภท</th>
                                            <th class="px-3 py-3" style="width: 20%;">ช่างรับผิดชอบ</th>
                                            <th class="px-3 py-3 text-center" style="width: 10%;">เวลาที่ใช้</th>
                                            <th class="px-3 py-3" style="width: 14%;">สถานะ</th>
                                            <th class="pl-3 pr-6 py-3 text-center" style="width: 10%;">จัดการ</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php
                                        // Re-slice just in case
                                        $recent_jobs = array_slice($jobs, 0, 10); // Show top 10
                                        foreach ($recent_jobs as $job):
                                            $statusColor = 'bg-slate-100 text-slate-600';
                                            if ($job['status'] == 'Pending')
                                                $statusColor = 'bg-amber-100 text-amber-700';
                                            if ($job['status'] == 'Doing' || $job['status'] == 'Fixing') // Added Fixing/Doing consistency
                                                $statusColor = 'bg-blue-100 text-blue-700';
                                            if ($job['status'] == 'Done')
                                                $statusColor = 'bg-emerald-100 text-emerald-700';
                                            if ($job['status'] == 'Canceled')
                                                $statusColor = 'bg-red-100 text-red-700';

                                            // Status labels in Thai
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

                                            // Fallback for mechanics
                                            $mechanic_display = !empty($job['mechanic_names']) ? $job['mechanic_names'] : '-';
                                            ?>
                                            <tr class="hover:bg-slate-50/80 transition-colors">
                                                <td class="px-3 py-4 text-slate-600 text-xs">
                                                    <?php echo date('d/m/Y', strtotime($job['received_at'])); ?>
                                                </td>
                                                <td class="px-3 py-4">
                                                    <div class="flex items-center gap-2">
                                                        <div
                                                            class="w-7 h-7 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600">
                                                            <span
                                                                class="material-symbols-rounded text-[16px]">directions_car</span>
                                                        </div>
                                                        <span
                                                            class="font-semibold text-slate-700 text-xs"><?php echo htmlspecialchars($job['car_license']); ?></span>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-4">
                                                    <span
                                                        class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-500">
                                                        <?= htmlspecialchars($job['job_type'] ?: 'ทั่วไป') ?>
                                                    </span>
                                                </td>
                                                <td class="px-3 py-4">
                                                    <div class="flex items-center gap-2 text-slate-600">
                                                        <span
                                                            class="material-symbols-rounded text-[16px] text-slate-400">engineering</span>
                                                        <span
                                                            class="font-medium text-xs"><?php echo htmlspecialchars($mechanic_display); ?></span>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-4 text-center text-xs font-bold text-slate-700">
                                                    <?php
                                                    $seconds = isset($job_real_durations[$job['id']]) ?
                                                        $job_real_durations[$job['id']] :
                                                        (isset($job['total_seconds']) ? (int) $job['total_seconds'] : 0);

                                                    // Use Request: "If hasn't started (Waiting), don't count time"
                                                    if ($job['status'] == 'Waiting' || $job['status'] == 'Pending') {
                                                        $seconds = 0;
                                                    }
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
                                                    echo $time_display;
                                                    ?>
                                                </td>
                                                <td class="px-3 py-4">
                                                    <span
                                                        class="px-2 py-0.5 rounded-full text-[11px] font-bold whitespace-nowrap <?php echo $statusColor; ?>">
                                                        <?php echo $status_text; ?>
                                                    </span>
                                                </td>
                                                <td class="pl-3 pr-6 py-4 text-center">
                                                    <div class="flex items-center justify-center gap-1">
                                                        <a href="../jobs/update.php?id=<?php echo $job['id']; ?>&from=dashboard"
                                                            class="text-slate-400 hover:text-indigo-600 transition-colors inline-block p-1.5 hover:bg-slate-100 rounded-lg"
                                                            title="แก้ไข">
                                                            <span
                                                                class="material-symbols-rounded text-[18px]">edit_square</span>
                                                        </a>
                                                        <a href="#"
                                                            onclick="confirmDeleteJob(<?php echo $job['id']; ?>); return false;"
                                                            class="text-slate-400 hover:text-red-600 transition-colors inline-block p-1.5 hover:bg-red-50 rounded-lg"
                                                            title="ลบ">
                                                            <span class="material-symbols-rounded text-[18px]">delete</span>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Right Column: Stats & Team (2/5 width) -->
                        <div class="lg:col-span-2 flex flex-col gap-6 self-start">

                            <!-- Mechanic Chart -->
                            <div
                                class="bg-white rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.1)] border border-slate-200 p-6 hover:shadow-lg transition-shadow duration-300 relative overflow-hidden">
                                <!-- Decorative Blob -->
                                <div
                                    class="absolute -top-10 -right-10 w-32 h-32 bg-indigo-50 rounded-full blur-3xl opacity-50 pointer-events-none">
                                </div>

                                <div class="flex items-center justify-between mb-4 relative z-10">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-rounded text-indigo-500">bar_chart</span>
                                        <h2 class="text-lg font-bold text-slate-800">ประสิทธิภาพรายบุคคล</h2>
                                    </div>
                                    <div
                                        class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase bg-slate-50 px-2 py-1 rounded-lg">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                        เรียงตามเวลาทำงาน
                                    </div>
                                </div>

                                <!-- ApexChart -->
                                <div id="mechanicChart" style="min-height: 250px;"></div>
                            </div>

                            <!-- Team Performance Table -->
                            <div
                                class="bg-white rounded-3xl shadow-[0_4px_20px_-2px_rgba(0,0,0,0.1)] border border-slate-200 overflow-hidden hover:shadow-lg transition-shadow duration-300">
                                <div <div
                                    class="p-6 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-white to-slate-50/50">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-rounded text-indigo-500">schedule</span>
                                        <h2 class="text-lg font-bold text-slate-800">ชั่วโมงงานของช่าง</h2>
                                    </div>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left border-collapse">
                                        <thead>
                                            <tr
                                                class="bg-slate-100/50 text-slate-600 text-[13px] font-bold uppercase tracking-wider border-b border-slate-200">
                                                <th class="px-6 py-4 w-[50%] first:pl-8 rounded-tl-xl">ชื่อช่าง</th>
                                                <th class="px-6 py-4 text-center w-[20%] whitespace-nowrap">งานที่ทำ
                                                </th>
                                                <th class="px-6 py-4 text-center w-[30%] rounded-tr-xl">เวลาทำงานจริง
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 bg-white">
                                            <?php foreach ($mechanic_stats as $stat):
                                                $sec = $stat['total_seconds'];
                                                $mins = floor($sec / 60);
                                                $h = floor($mins / 60);
                                                $m = $mins % 60;
                                                $time_str = "";
                                                if ($h > 0)
                                                    $time_str .= "{$h} <span class='text-[11px] text-slate-400 font-normal mr-1'>ชม.</span> ";
                                                if ($m > 0 || $h == 0)
                                                    $time_str .= "{$m} <span class='text-[11px] text-slate-400 font-normal'>น.</span>";
                                                ?>
                                                <tr onclick="window.location.href='mechanic_profile.php?id=<?php echo $stat['id']; ?>'"
                                                    class="hover:bg-indigo-50/40 transition-all duration-200 group cursor-pointer last:rounded-b-2xl relative">
                                                    <td class="px-6 py-4 first:pl-8">
                                                        <div class="flex items-center gap-4">
                                                            <div
                                                                class="relative transition-transform duration-300 group-hover:scale-110">
                                                                <?php if (!empty($stat['avatar'])): ?>
                                                                    <img src="../uploads/mechanics/<?php echo htmlspecialchars($stat['avatar']); ?>"
                                                                        alt="<?php echo htmlspecialchars($stat['name']); ?>"
                                                                        class="w-11 h-11 rounded-full object-cover border-[3px] border-white shadow-md ring-1 ring-slate-100">
                                                                <?php else: ?>
                                                                    <div
                                                                        class="w-11 h-11 rounded-full bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center text-slate-500 font-bold shadow-md border-[3px] border-white ring-1 ring-slate-100">
                                                                        <?php echo mb_substr($stat['name'], 0, 1); ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="flex flex-col">
                                                                <span
                                                                    class="font-bold text-slate-700 text-[15px] group-hover:text-indigo-600 transition-colors">
                                                                    <?php echo htmlspecialchars($stat['name']); ?>
                                                                </span>
                                                                <span
                                                                    class="text-[11px] text-slate-400 font-medium tracking-wide">Mechanic</span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-6 py-4 text-center">
                                                        <div
                                                            class="inline-flex items-center justify-center min-w-[32px] h-[32px] bg-indigo-50 text-indigo-600 rounded-lg text-sm font-bold shadow-sm border border-indigo-100 group-hover:bg-indigo-600 group-hover:text-white group-hover:border-indigo-600 transition-all duration-300">
                                                            <?php echo $stat['job_count']; ?>
                                                        </div>
                                                    </td>
                                                    <td class="px-6 py-4 text-center">
                                                        <div
                                                            class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-slate-50 border border-slate-100 group-hover:border-indigo-100 group-hover:bg-white group-hover:shadow-sm transition-all duration-300">
                                                            <span
                                                                class="material-symbols-rounded text-[18px] text-slate-400 group-hover:text-indigo-500 transition-colors">schedule</span>
                                                            <span
                                                                class="font-semibold text-slate-600 text-sm tracking-wide whitespace-nowrap">
                                                                <?php echo $time_str; ?>
                                                            </span>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                        </div>
                    </div>



                </div>
        </div>



        </main>
    </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Check for success message from URL
        const urlParams = new URLSearchParams(window.location.search);
        const msg = urlParams.get('msg');
        const perf = urlParams.get('perf');

        if (perf) {
            // Performance Feedback Alert
            const timeVal = parseInt(urlParams.get('time'));
            const std = urlParams.get('std');
            const stdText = urlParams.get('std_text') || (std + ' นาที');

            // Helper to format minutes to Hr/Min (No Days)
            function formatTime(minutes) {
                if (minutes < 60) return minutes + ' นาที';
                let hours = Math.floor(minutes / 60);
                let mins = minutes % 60;
                let text = hours + ' ชม.';
                if (mins > 0) text += ' ' + mins + ' นาที';
                return text;
            }

            const timeText = formatTime(timeVal);

            if (perf === 'ontime') {
                Swal.fire({
                    icon: 'success',
                    title: 'ยอดเยี่ยม! เสร็จตามเวลา',
                    html: `ใช้เวลาทั้งหมด <b>${timeText}</b> <br> (เวลามาตรฐาน: ${stdText})`,
                    confirmButtonText: 'รับทราบ',
                    confirmButtonColor: '#10b981',
                    timer: 8000
                }).then(() => {
                    window.history.replaceState(null, null, window.location.pathname);
                });
            } else if (perf === 'late') {
                const diffVal = parseInt(urlParams.get('diff'));
                const diffText = formatTime(diffVal);

                Swal.fire({
                    icon: 'warning',
                    title: 'เสร็จงาน (ล่าช้ากว่ากำหนด)',
                    html: `ใช้เวลาทั้งหมด <b>${timeText}</b> <br> (เวลามาตรฐาน: ${stdText}) <br><span style="color:#ef4444; font-weight:bold;">เกินเวลาไป ${diffText}</span>`,
                    confirmButtonText: 'ตกลง',
                    confirmButtonColor: '#ef4444'
                }).then(() => {
                    window.history.replaceState(null, null, window.location.pathname);
                });
            }
        } else if (msg === 'created') {
            Swal.fire({
                icon: 'success',
                title: 'บันทึกสำเร็จ',
                text: 'เพิ่มงานซ่อมเรียบร้อยแล้ว',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.history.replaceState(null, null, window.location.pathname);
            });
        } else if (msg === 'updated') {
            Swal.fire({
                icon: 'success',
                title: 'บันทึกสำเร็จ',
                text: 'อัปเดตข้อมูลสำเร็จ',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.history.replaceState(null, null, window.location.pathname);
            });
        } else if (msg === 'added') {
            Swal.fire({
                icon: 'success',
                title: 'บันทึกสำเร็จ',
                text: 'เพิ่มข้อมูลเรียบร้อยแล้ว',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.history.replaceState(null, null, window.location.pathname);
            });
        } else if (msg === 'mechanic_added') {
            Swal.fire({
                icon: 'success',
                title: 'สำเร็จ',
                text: 'เพิ่มข้อมูลช่างเรียบร้อยแล้ว',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.history.replaceState(null, null, window.location.pathname);
            });
        } else if (msg === 'mechanic_updated') {
            Swal.fire({
                icon: 'success',
                title: 'สำเร็จ',
                text: 'อัปเดตข้อมูลช่างเรียบร้อยแล้ว',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.history.replaceState(null, null, window.location.pathname);
            });
        } else if (msg === 'deleted') {
            Swal.fire({
                icon: 'success',
                title: 'ลบข้อมูลสำเร็จ',
                text: 'ลบข้อมูลเรียบร้อยแล้ว',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.history.replaceState(null, null, window.location.pathname);
            });
        }
    </script>
    <script>
        var mechOptions = {
            series: [{
                name: 'ชั่วโมงงาน (ชม.)',
                data: <?php echo json_encode($chart_mech_time); ?>
            }, {
                name: 'จำนวนงาน (คัน)',
                data: <?php echo json_encode($chart_mech_jobs); ?>
            }],
            chart: {
                type: 'bar',
                height: 400, // Increased height slightly for breathing room
                toolbar: { show: false },
                fontFamily: 'Sarabun, sans-serif',
                animations: {
                    enabled: true,
                    easing: 'easeinout',
                    speed: 800,
                    animateGradually: { enabled: true, delay: 150 },
                    dynamicAnimation: { enabled: true, speed: 350 }
                }
            },
            colors: ['#8b5cf6', '#f59e0b'],
            fill: {
                type: 'gradient',
                gradient: {
                    shade: 'light',
                    type: 'horizontal',
                    shadeIntensity: 0.4,
                    gradientToColors: ['#c084fc', '#fbbf24'],
                    inverseColors: false,
                    opacityFrom: 1,
                    opacityTo: 0.9,
                    stops: [0, 100]
                }
            },
            plotOptions: {
                bar: {
                    horizontal: true,
                    dataLabels: { position: 'top' }, // Labels at the end
                    borderRadius: 6,
                    barHeight: '60%', // Thinner bars for elegance
                    columnWidth: '60%',
                }
            },
            dataLabels: {
                enabled: true,
                textAnchor: 'start', // Align text start
                offsetX: 10,  // Push slightly right from bar end
                style: {
                    fontSize: '13px',
                    colors: ['#475569'], // Slate 600 - Clean dark text
                    fontWeight: 600,
                    fontFamily: 'Sarabun, sans-serif',
                },
                background: {
                    enabled: false, // NO BOX BACKGROUND
                },
                formatter: function (val, opt) {
                    // Hide 0 values to clean up "0 hr / 0 jobs" piles
                    if (val == 0) return "";

                    if (opt.seriesIndex === 0) {
                        if (val > 0 && val < 1) {
                            var mins = val * 60;
                            var formatted = Number.isInteger(mins) ? mins : mins.toFixed(1).replace(/\.0$/, '');
                            return formatted + " นาที";
                        }
                        return Number(val).toFixed(2).replace(/\.00$/, '') + " ชม.";
                    }
                    return val + " งาน";
                }
            },
            stroke: {
                show: true,
                width: 1,
                colors: ['#fff']
            },
            xaxis: {
                categories: <?php echo json_encode($chart_mech_names); ?>,
                labels: {
                    style: {
                        colors: '#64748b',
                        fontSize: '13px',
                        fontWeight: 500
                    }
                },
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: {
                labels: {
                    style: {
                        fontSize: '14px',
                        fontWeight: 600,
                        fontFamily: 'Sarabun, sans-serif',
                        colors: '#334155'
                    }
                }
            },
            grid: {
                borderColor: '#f1f5f9', // Very light grid
                strokeDashArray: 4,
                xaxis: { lines: { show: true } },
                yaxis: { lines: { show: false } }, // No horizontal lines between bars
                padding: { left: 10, right: 30 } // Right padding for labels
            },
            tooltip: {
                theme: 'light', // Clean light tooltip
                style: {
                    fontSize: '13px',
                    fontFamily: 'Sarabun, sans-serif'
                },
                y: {
                    formatter: function (val, { seriesIndex }) {
                        if (seriesIndex === 0) {
                            if (val > 0 && val < 1) {
                                var mins = val * 60;
                                var formatted = Number.isInteger(mins) ? mins : mins.toFixed(1).replace(/\.0$/, '');
                                return formatted + " นาที";
                            }
                            return Number(val).toFixed(2).replace(/\.00$/, '') + " ชม.";
                        }
                        return val + " งาน";
                    }
                }
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right', // Align legend right
                fontFamily: 'Sarabun, sans-serif',
                markers: { radius: 12 }, // Circular markers
                itemMargin: { horizontal: 10 }
            }
        };

        new ApexCharts(document.querySelector("#mechanicChart"), mechOptions).render();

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
                    window.location.href = 'dashboard.php?delete=' + id;
                }
            });
        }

        function openMechanicsModal() {
            document.getElementById('mechanicsModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeMechanicsModal() {
            document.getElementById('mechanicsModal').classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        // Close modal on Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeMechanicsModal();
            }
        });
    </script>

    <!-- Mechanics Modal -->
    <div id="mechanicsModal" class="hidden fixed inset-0 z-50 overflow-y-auto"
        onclick="if(event.target === this) closeMechanicsModal()">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>

            <div
                class="relative bg-white rounded-3xl shadow-2xl max-w-lg w-full p-0 overflow-hidden transform transition-all">
                <!-- Header -->
                <div class="bg-gradient-to-r from-emerald-500 to-teal-600 px-6 py-5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-white/20 rounded-xl">
                                <span class="material-symbols-rounded text-white">engineering</span>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-white">สถานะช่างทั้งหมด</h3>
                                <p class="text-sm text-emerald-100"><?= $available_mechanics ?> คนว่าง /
                                    <?= $total_mechanics ?> คน
                                </p>
                            </div>
                        </div>
                        <button onclick="closeMechanicsModal()"
                            class="p-2 hover:bg-white/20 rounded-xl transition-colors">
                            <span class="material-symbols-rounded text-white">close</span>
                        </button>
                    </div>
                </div>

                <!-- Content -->
                <div class="p-6 max-h-[60vh] overflow-y-auto">
                    <!-- Available Mechanics -->
                    <div class="mb-6">
                        <div class="flex items-center gap-2 mb-4">
                            <span class="w-3 h-3 bg-emerald-500 rounded-full animate-pulse"></span>
                            <h4 class="font-bold text-emerald-700">ช่างพร้อมทำงาน
                                (<?= count($available_mechanics_list) ?>)</h4>
                        </div>
                        <?php if (empty($available_mechanics_list)): ?>
                            <div class="text-center py-6 text-slate-400">
                                <span class="material-symbols-rounded text-4xl mb-2 block">engineering</span>
                                <p>ไม่มีช่างว่าง</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-2">
                                <?php foreach ($available_mechanics_list as $mech): ?>
                                    <div
                                        class="flex items-center gap-3 p-3 bg-emerald-50 rounded-xl border border-emerald-100 hover:bg-emerald-100 transition-colors">
                                        <div
                                            class="w-10 h-10 rounded-full bg-gradient-to-br from-emerald-400 to-teal-500 flex items-center justify-center text-white font-bold shadow-sm">
                                            <?= mb_substr($mech['name'], 0, 1) ?>
                                        </div>
                                        <div class="flex-grow">
                                            <p class="font-semibold text-slate-800"><?= htmlspecialchars($mech['name']) ?></p>
                                            <p class="text-xs text-emerald-600 font-medium">✓ พร้อมรับงาน</p>
                                        </div>
                                        <span class="material-symbols-rounded text-emerald-500">check_circle</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Busy Mechanics -->
                    <div>
                        <div class="flex items-center gap-2 mb-4">
                            <span class="w-3 h-3 bg-amber-500 rounded-full"></span>
                            <h4 class="font-bold text-amber-700">กำลังทำงาน (<?= count($busy_mechanics_list) ?>)</h4>
                        </div>
                        <?php if (empty($busy_mechanics_list)): ?>
                            <div class="text-center py-6 text-slate-400">
                                <span class="material-symbols-rounded text-4xl mb-2 block">person_off</span>
                                <p>ไม่มีช่างที่กำลังทำงาน</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-2">
                                <?php foreach ($busy_mechanics_list as $mech): ?>
                                    <div class="flex items-center gap-3 p-3 bg-amber-50 rounded-xl border border-amber-100">
                                        <div
                                            class="w-10 h-10 rounded-full bg-gradient-to-br from-amber-400 to-orange-500 flex items-center justify-center text-white font-bold shadow-sm">
                                            <?= mb_substr($mech['name'], 0, 1) ?>
                                        </div>
                                        <div class="flex-grow">
                                            <p class="font-semibold text-slate-800"><?= htmlspecialchars($mech['name']) ?></p>
                                            <p class="text-xs text-amber-600 font-medium">⚡ กำลังซ่อม</p>
                                        </div>
                                        <span class="material-symbols-rounded text-amber-500">build</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100">
                    <button onclick="closeMechanicsModal()"
                        class="w-full py-3 bg-gradient-to-r from-slate-700 to-slate-800 text-white font-semibold rounded-xl hover:from-slate-800 hover:to-slate-900 transition-all shadow-lg">
                        ปิด
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- Work Hours Chart Modal -->
    <div id="workHoursModal" class="hidden fixed inset-0 z-50 overflow-y-auto"
        onclick="if(event.target === this) closeWorkHoursModal()">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>
            <div
                class="relative bg-white rounded-3xl shadow-2xl max-w-4xl w-full p-0 overflow-hidden transform transition-all">
                <!-- Header -->
                <div class="bg-gradient-to-r from-orange-500 to-amber-600 px-6 py-5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-white/20 rounded-xl">
                                <span class="material-symbols-rounded text-white">schedule</span>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-white"><?= $chart_title ?></h3>
                                <p class="text-sm text-orange-100">รวมเวลาทั้งหมด:
                                    <?=
                                        (floor($grand_total_seconds / 3600) > 0) ?
                                        floor($grand_total_seconds / 3600) . ' ชม.' :
                                        floor($grand_total_seconds / 60) . ' นาที'
                                        ?>
                                </p>
                            </div>
                        </div>
                        <button onclick="closeWorkHoursModal()"
                            class="p-2 hover:bg-white/20 rounded-xl transition-colors">
                            <span class="material-symbols-rounded text-white">close</span>
                        </button>
                    </div>
                </div>

                <!-- Content -->
                <div class="p-6">
                    <div id="workHoursChart" style="min-height: 350px;"></div>
                </div>

                <!-- Footer -->
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                    <button onclick="closeWorkHoursModal()"
                        class="px-6 py-2 bg-slate-200 text-slate-700 font-semibold rounded-xl hover:bg-slate-300 transition-colors">
                        ปิด
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openWorkHoursModal() {
            document.getElementById('workHoursModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';

            // Render Chart if not already rendered
            if (!window.workHoursChartRendered) {
                renderWorkHoursChart();
                window.workHoursChartRendered = true;
            }
        }

        function closeWorkHoursModal() {
            document.getElementById('workHoursModal').classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        function renderWorkHoursChart() {
            var options = {
                series: [{
                    name: 'ชั่วโมงทำงาน',
                    data: <?php echo json_encode($chart_hours_series); ?>
                }],
                chart: {
                    type: 'bar',
                    height: 350,
                    fontFamily: 'Sarabun, sans-serif',
                    toolbar: { show: false }
                },
                plotOptions: {
                    bar: {
                        borderRadius: 4,
                        columnWidth: '50%',
                        dataLabels: {
                            position: 'top', // top, center, bottom
                        },
                    }
                },
                dataLabels: {
                    enabled: true,
                    formatter: function (val) {
                        return val + " ชม.";
                    },
                    offsetY: -20,
                    style: {
                        fontSize: '12px',
                        colors: ["#304758"]
                    }
                },
                xaxis: {
                    categories: <?php echo json_encode($chart_hours_categories); ?>,
                    position: 'bottom',
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                    crosshairs: {
                        fill: {
                            type: 'gradient',
                            gradient: {
                                colorFrom: '#D8E3F0',
                                colorTo: '#BED1E6',
                                stops: [0, 100],
                                opacityFrom: 0.4,
                                opacityTo: 0.5,
                            }
                        }
                    },
                    tooltip: { enabled: true }
                },
                yaxis: {
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                    labels: {
                        show: true,
                        formatter: function (val) {
                            return val + " ชม.";
                        }
                    }
                },
                colors: ['#F97316'],
                fill: {
                    type: 'gradient',
                    gradient: {
                        shade: 'light',
                        type: "vertical",
                        shadeIntensity: 0.25,
                        gradientToColors: undefined,
                        inverseColors: true,
                        opacityFrom: 0.85,
                        opacityTo: 0.85,
                        stops: [50, 0, 100]
                    },
                },
                title: {
                    text: 'สถิติการใช้เวลาทำงาน',
                    floating: true,
                    offsetY: 0,
                    align: 'center',
                    style: { color: '#444' }
                }
            };

            var chart = new ApexCharts(document.querySelector("#workHoursChart"), options);
            chart.render();
        }
    </script>
</body>

</html>