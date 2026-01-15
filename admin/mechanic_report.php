<?php
require_once '../assets/config/db.php';

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$mechanic_id = $_GET['id'];
$month = isset($_GET['month']) ? $_GET['month'] : date('n');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');

$stmt = $pdo->prepare("SELECT * FROM mechanics WHERE id = ?");
$stmt->execute([$mechanic_id]);
$mechanic = $stmt->fetch();

if (!$mechanic) {
    die("ไม่พบข้อมูลช่าง");
}

$sql = "
    SELECT 
        j.id, j.status, j.job_type, j.received_at, j.finished_at, j.symptoms, j.repair_code,
        v.license_plate, v.model_year, v.owner_name,
        SUM(TIMESTAMPDIFF(SECOND, jml.started_at, IFNULL(jml.ended_at, NOW()))) as mechanic_seconds
    FROM job_mechanic_logs jml
    JOIN jobs j ON jml.job_id = j.id
    JOIN vehicles v ON j.vehicle_id = v.id
    WHERE jml.mechanic_id = ?
    AND MONTH(jml.started_at) = ?
    AND YEAR(jml.started_at) = ?
    AND j.status NOT IN ('Waiting', 'Pending')
    GROUP BY j.id
    ORDER BY j.received_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$mechanic_id, $month, $year]);
$jobs = $stmt->fetchAll();

$total_jobs = count($jobs);
$total_hours = 0;

foreach ($jobs as $index => $job) {
    // Convert seconds to hours for total calculation
    $seconds = $job['mechanic_seconds'];
    $total_hours += ($seconds / 3600);

    // Update the job array in place with formulated seconds for display logic if needed downside
    $jobs[$index]['work_duration'] = $seconds;
}

$months = [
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
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายงาน: <?= htmlspecialchars($mechanic['name']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #eef2ff;
            --success: #10b981;
            --success-light: #ecfdf5;
            --warning: #f59e0b;
            --warning-light: #fffbeb;
            --danger: #ef4444;
            --slate-800: #1e293b;
            --slate-600: #475569;
            --slate-400: #94a3b8;
            --bg-body: #f8fafc;
            --card-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
        }

        body {
            font-family: 'Sarabun', sans-serif;
            background-color: var(--bg-body);
            color: var(--slate-800);
            margin: 0;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 25px;
        }

        /* Profile Header Card */
        .profile-card {
            background: linear-gradient(135deg, #0f172a, #334155);
            border-radius: 24px;
            padding: 40px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }

        .profile-card::before {
            content: '';
            position: absolute;
            top: -20%;
            left: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 50%;
        }

        .mechanic-info {
            display: flex;
            align-items: center;
            gap: 30px;
            position: relative;
            z-index: 1;
        }

        .profile-avatar {
            width: 90px;
            height: 90px;
            background: rgba(255, 255, 255, 0.15);
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: 700;
            backdrop-filter: blur(10px);
            overflow: hidden;
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Stats Section */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 24px;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(255, 255, 255, 1);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        .stat-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        .stat-val {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--slate-800);
            display: flex;
            align-items: baseline;
            gap: 8px;
        }

        .stat-val span {
            font-size: 1rem;
            color: var(--slate-400);
            font-weight: 400;
        }

        /* Filter Controls */
        .filter-container {
            background: #fff;
            padding: 15px;
            border-radius: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .filter-form {
            display: flex;
            gap: 10px;
        }

        select {
            flex: 1;
            padding: 12px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            font-family: inherit;
            outline: none;
            cursor: pointer;
        }

        .btn-search {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0 20px;
            border-radius: 12px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-search:hover {
            background: #3551d1;
        }

        /* Table Styling */
        .content-card {
            background: white;
            border-radius: 24px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            border: 1px solid #f1f5f9;
        }

        .card-header {
            padding: 25px 30px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8fafc;
            padding: 18px 25px;
            text-align: left;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--slate-600);
            font-weight: 700;
        }

        td {
            padding: 20px 25px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        tr:hover {
            background-color: #fcfdfe;
        }

        /* Status Badges */
        .badge {
            padding: 6px 16px;
            border-radius: 100px;
            font-size: 0.75rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .badge::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }

        .status-done {
            background: var(--success-light);
            color: var(--success);
        }

        .status-fixing {
            background: var(--primary-light);
            color: var(--primary);
        }

        .status-waiting {
            background: var(--warning-light);
            color: var(--warning);
        }

        .btn-back {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 15px;
            font-weight: 600;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: 0.3s;
        }

        .btn-back:hover {
            background: white;
            color: var(--slate-800);
        }

        @media (max-width: 768px) {
            .profile-card {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }

            .mechanic-info {
                flex-direction: column;
                gap: 15px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .table-responsive {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="profile-card">
            <div class="mechanic-info">
                <div class="profile-avatar">
                    <?php if (!empty($mechanic['avatar'])): ?>
                        <img src="../uploads/mechanics/<?= $mechanic['avatar'] ?>"
                            alt="<?= htmlspecialchars($mechanic['name']) ?>">
                    <?php else: ?>
                        <?= mb_substr($mechanic['name'], 0, 1) ?>
                    <?php endif; ?>
                </div>
                <div>
                    <h1 style="margin: 0; font-size: 2rem; letter-spacing: -1px;">
                        <?= htmlspecialchars($mechanic['name']) ?>
                    </h1>
                    <p style="margin: 5px 0 0; opacity: 0.8; font-weight: 300; font-size: 1.1rem;">
                        <i class="far fa-calendar-check"></i> งวดเดือน <?= $months[$month] ?> พ.ศ.
                        <?= $year + 543 ?>
                    </p>
                </div>
            </div>
            <a href="dashboard.php?month=<?= $month ?>&year=<?= $year ?>" class="btn-back">
                <i class="fas fa-chevron-left"></i> ย้อนกลับ
            </a>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon" style="background: var(--primary-light); color: var(--primary);">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div style=" color: var(--slate-600); font-weight: 600;">งานที่รับผิดชอบ
                    </div>
                </div>
                <div class="stat-val">
                    <?= $total_jobs ?> <span>งาน</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon" style="background: var(--success-light); color: var(--success);">
                        <i class="fas fa-stopwatch"></i>
                    </div>
                    <div style=" color: var(--slate-600); font-weight: 600;">เวลาซ่อมสะสม
                    </div>
                </div>
                <div class="stat-val">
                    <?php
                    $h = floor($total_hours);
                    $m = round(($total_hours - $h) * 60);

                    if ($h > 0) {
                        echo "{$h} <span>ชม.</span>";
                        if ($m > 0)
                            echo " {$m} <span>นาที</span>";
                    } else {
                        echo "{$m} <span>นาที</span>";
                    }
                    ?>
                </div>
            </div>

            <div class="stat-card filter-container">
                <div style="font-size: 0.9rem; font-weight: 700; color: var(--slate-600); margin-bottom: 5px;">
                    <i class="fas fa-filter"></i> ตัวเลือกการกรองข้อมูล
                </div>
                <form method="GET" class="filter-form"> <input type="hidden" name="id" value="
                    <?= $mechanic_id ?>">
                    <select name="month">
                        <?php foreach ($months as $k => $m): ?>
                            <option value="<?= $k ?>" <?= $k == $month ? 'selected' : '' ?>>
                                <?= $m ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="year">
                        <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                            <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>>
                                <?= $y + 543 ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    <button type="submit" class="btn-search"><i class="fas fa-search"></i></button>
                </form>
            </div>
        </div>

        <div class="content-card">
            <div class="card-header">
                <h3 style="margin:0; font-size: 1.2rem;"><i class="fas fa-list-ul"
                        style="margin-right:10px; color: var(--primary);"></i> รายละเอียดงานซ่อม</h3>
                <span
                    style="background: #f1f5f9; padding: 5px 15px; border-radius: 10px; font-size: 0.85rem; font-weight: 600; color: var(--slate-600);">
                    ทั้งหมด
                    <?= count($jobs) ?> รายการ
                </span>
            </div>

            <div class="table-responsive">
                <?php if (empty($jobs)): ?>
                    <div style="text-align: center; padding: 100px 0;">
                        <i class="fas fa-inbox fa-4x" style="color: #e2e8f0; margin-bottom: 20px;"></i>
                        <p style="color: var(--slate-400); font-size: 1.1rem;">ไม่พบข้อมูลประวัติงานในเดือนนี้</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>วัน/เวลา รับรถ</th>
                                <th>วัน/เวลา เสร็จสิ้น</th>
                                <th>ข้อมูลรถยนต์</th>
                                <th>รายละเอียดอาการ</th>
                                <th>สถานะงาน</th>
                                <th style="text-align: center;">เวลาที่ใช้</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($jobs as $job): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 700;">
                                            <?= date('d/m/Y', strtotime($job['received_at'])) ?>
                                        </div>
                                        <div style="font-size: 0.8rem; color: var(--slate-400);">
                                            <?= date('H:i', strtotime($job['received_at'])) ?> น.
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($job['finished_at'])): ?>
                                            <div style="font-weight: 700;"><?= date('d/m/Y', strtotime($job['finished_at'])) ?>
                                            </div>
                                            <div style="font-size: 0.8rem; color: var(--slate-400);">
                                                <?= date('H:i', strtotime($job['finished_at'])) ?> น.
                                            </div>
                                        <?php else: ?>
                                            <span style="color: var(--slate-400);">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="color: var(--primary); font-weight: 800;">
                                            <?= htmlspecialchars($job['license_plate']) ?>
                                        </div>
                                        <div style="font-size: 0.8rem; color: var(--slate-600);">
                                            <?= htmlspecialchars($job['model_year']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="max-width: 280px; font-size: 0.9rem; color: var(--slate-600);">
                                            <?= htmlspecialchars($job['symptoms']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        $s = strtolower($job['status']);
                                        $cls = '';
                                        $label = '';
                                        switch ($s) {
                                            case 'done':
                                                $cls = 'status-done';
                                                $label = 'เสร็จสิ้น';
                                                break;
                                            case 'fixing':
                                                $cls = 'status-fixing';
                                                $label = 'กำลังซ่อม';
                                                break;
                                            case 'waiting':
                                                $cls = 'status-waiting';
                                                $label = 'รอซ่อม';
                                                break;
                                            case 'paused':
                                                $cls = 'status-waiting';
                                                $label = 'พักงาน';
                                                break; // Re-use waiting style or add new
                                            default:
                                                $cls = 'status-waiting';
                                                $label = $job['status'];
                                        }
                                        if ($s == 'paused')
                                            $cls = 'status-fixing'; // make paused look active or distinct? Let's keep it simple.
                                        ?>
                                        <span class="badge <?= $cls ?>"
                                            style="<?= $s == 'paused' ? 'background:#fef2f2;color:#ef4444;' : '' ?>"><?= $label ?></span>
                                    </td>
                                    <td style="text-align: center; font-weight: 700;">
                                        <?php
                                        $disp_seconds = isset($job['work_duration']) ? $job['work_duration'] : 0;
                                        if (strtolower($job['status']) == 'fixing' && !empty($job['last_session_start'])) {
                                            $disp_seconds += (time() - strtotime($job['last_session_start']));
                                        }
                                        if ($disp_seconds == 0 && !empty($job['finished_at'])) {
                                            $startTime = !empty($job['started_at']) ? strtotime($job['started_at']) : strtotime($job['received_at']);
                                            $disp_seconds = max(0, strtotime($job['finished_at']) - $startTime);
                                        }

                                        $safe_seconds = max(0, $disp_seconds);
                                        if ($safe_seconds > 0) {
                                            $h = floor($safe_seconds / 3600);
                                            $m = floor(($safe_seconds % 3600) / 60);
                                            echo ($h > 0) ? "{$h} ชม. {$m} น." : "{$m} น.";
                                        } else {
                                            echo '<span style="color: #cbd5e1">-</span>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

</body>

</html>