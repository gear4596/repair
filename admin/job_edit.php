<?php
require_once '../assets/config/db.php';

// If no ID is provided, this is likely a "New Job" request from Admin
if (!isset($_GET['id'])) {
    header("Location: ../jobs/create.php?from=admin");
    exit;
}

$job_id = $_GET['id'];
$stmt = $pdo->prepare("
SELECT j.*, v.license_plate, v.model_year, v.owner_name, v.phone, v.mileage
FROM jobs j
JOIN vehicles v ON j.vehicle_id = v.id
WHERE j.id = ?
");
$stmt->execute([$job_id]);
$job = $stmt->fetch();

// Fetch currently active mechanics for this job to pre-fill checkboxes
$active_mechanics_stmt = $pdo->prepare("SELECT mechanic_id FROM job_mechanic_logs WHERE job_id = ? AND ended_at IS NULL");
$active_mechanics_stmt->execute([$job_id]);
$active_mechanic_ids = $active_mechanics_stmt->fetchAll(PDO::FETCH_COLUMN);

if (!$job) {
    die("Job not found!");
}

$mechanics = $pdo->query("SELECT * FROM mechanics ORDER BY id ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'];
    $status = $_POST['status'];
    $mechanic_ids = isset($_POST['mechanic_ids']) ? $_POST['mechanic_ids'] : [];
    $mechanic_id = !empty($mechanic_ids) ? $mechanic_ids[0] : null; // Primary holder
    $man_hours = !empty($_POST['man_hours']) ? $_POST['man_hours'] : null;
    $symptoms = $_POST['symptoms'];

    // Validation: Cannot set to Done if not currently Fixing (unless it's already Done)
    if ($status == 'Done' && $job['status'] != 'Fixing' && $job['status'] != 'Done') {
        // For admin, maybe just redirect with error msg to be consistent or alert
        header("Location: dashboard.php?msg=error_must_start_first");
        exit;
    }

    // 1. Update Vehicle Info
    $license_plate = $_POST['license_plate'];
    $model_year = $_POST['model_year'];
    $owner_name = $_POST['owner_name'];
    $phone = $_POST['phone'];
    $mileage = !empty($_POST['mileage']) ? $_POST['mileage'] : null;

    $pdo->prepare("UPDATE vehicles SET license_plate=?, model_year=?, owner_name=?, phone=?, mileage=? WHERE id=?")
        ->execute([$license_plate, $model_year, $owner_name, $phone, $mileage, $job['vehicle_id']]);

    // 2. Update Job Info
    $symptoms = $_POST['symptoms'];
    $repair_code = $_POST['repair_code'] ?? '';

    $sql = "UPDATE jobs SET status = ?, mechanic_id = ?, symptoms = ?, repair_code = ?";

    // --- Audit Log Deletion ---
    if (isset($_POST['delete_log_id'])) {
        $del_id = $_POST['delete_log_id'];
        $pdo->prepare("DELETE FROM job_mechanic_logs WHERE id = ? AND job_id = ?")->execute([$del_id, $job_id]);

        // Recalculate duration?? Maybe not strictly needed if we rely on logs for reports, 
        // but let's ensure we don't leave mess. Ideally we just delete the log.
    }

    // --- Multi-Mechanic Sync Logic ---
    // 1. Get currently active mechanics (Open Logs)
    $active_stmt = $pdo->prepare("SELECT mechanic_id FROM job_mechanic_logs WHERE job_id = ? AND ended_at IS NULL");
    $active_stmt->execute([$job_id]);
    $current_active_ids = $active_stmt->fetchAll(PDO::FETCH_COLUMN);

    // 2. Identify Changes
    $to_start = array_diff($mechanic_ids, $current_active_ids); // Selected but not active -> Start
    $to_stop = array_diff($current_active_ids, $mechanic_ids); // Active but not selected -> Stop

    // 3. Apply Changes & SMART STATUS
    if (!empty($to_start)) {
        // Force status to Fixing if we are starting new mechanics!
        if ($status == 'Paused' || $status == 'Waiting') {
            $status = 'Fixing';
            $symptoms .= "\n[System] Status auto-switched to Fixing due to mechanic assignment.";
        }
    }

    if ($status == 'Fixing') {
        // Start new timers
        $start_log = $pdo->prepare("INSERT INTO job_mechanic_logs (job_id, mechanic_id, started_at) VALUES (?, ?, NOW())");
        foreach ($to_start as $mid) {
            $start_log->execute([$job_id, $mid]);
        }
        // Stop removed mechanics
        $stop_log = $pdo->prepare("UPDATE job_mechanic_logs SET ended_at = NOW() WHERE job_id = ? AND mechanic_id = ? AND ended_at IS NULL");
        foreach ($to_stop as $mid) {
            $stop_log->execute([$job_id, $mid]);
        }
    } elseif ($status == 'Paused' || $status == 'Waiting') {
        // If paused, stop ALL active timers
        $pdo->prepare("UPDATE job_mechanic_logs SET ended_at = NOW() WHERE job_id = ? AND ended_at IS NULL")->execute([$job_id]);
    }
    // Note: 'Done' status is handled further down via dashboard logic or similar, but let's ensure cleanup here too if status changes to Done
    if ($status == 'Done') {
        $pdo->prepare("UPDATE job_mechanic_logs SET ended_at = NOW() WHERE job_id = ? AND ended_at IS NULL")->execute([$job_id]);
    }
    // ---------------------------------
    $params = [$status, $mechanic_id, $symptoms, $repair_code];

    // --- Status Transition Logic ---
    if ($status != $job['status']) {
        $new_duration = isset($job['work_duration']) ? $job['work_duration'] : 0;

        // 1. If currently Fixing, accumulate time before changing status
        if ($job['status'] == 'Fixing') {
            if (!empty($job['last_session_start'])) {
                // Determine start time based on what's available
                $start_time = strtotime($job['last_session_start']);
                $current_time = time();

                // Calculate difference, ensure non-negative
                $diff = max(0, $current_time - $start_time);
                $new_duration += $diff;
            } elseif (!empty($job['started_at'])) {
                // Legacy fallback
                $start_time = strtotime($job['started_at']);
                $current_time = time();
                $diff = max(0, $current_time - $start_time);
                $new_duration += $diff;
            }
        }

        // 2. Handle Target Status
        if ($status == 'Waiting') {
            $sql .= ", started_at = NULL, finished_at = NULL, last_session_start = NULL";
            $new_duration = 0; // Reset
        } elseif ($status == 'Fixing') {
            $sql .= ", finished_at = NULL, last_session_start = NOW()";
            if (empty($job['started_at'])) {
                $sql .= ", started_at = NOW()";
            }
        } elseif ($status == 'Paused') {
            $sql .= ", finished_at = NULL, last_session_start = NULL";
        } elseif ($status == 'Done') {
            $sql .= ", finished_at = NOW(), last_session_start = NULL";
        }

        $sql .= ", work_duration = ?";
        $params[] = $new_duration;
    }

    $sql .= " WHERE id = ?";
    $params[] = $job_id;

    $pdo->prepare($sql)->execute($params);

    // Always redirect to admin
    header("Location: dashboard.php?msg=updated");
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขงานซ่อม (Admin)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            --success-gradient: linear-gradient(135deg, #2af598 0%, #009efd 100%);
            --card-bg: rgba(255, 255, 255, 0.95);
            --glass-border: 1px solid rgba(255, 255, 255, 0.5);
            --shadow-soft: 0 10px 40px rgba(0, 0, 0, 0.05);
            --shadow-hover: 0 20px 50px rgba(0, 0, 0, 0.1);
            --text-main: #2d3748;
            --text-muted: #718096;
            --primary-color: #5a67d8;
        }

        body {
            font-family: 'Sarabun', sans-serif;
            background-color: #f0f2f5;
            background-image:
                radial-gradient(at 0% 0%, hsla(253, 16%, 7%, 1) 0, transparent 50%),
                radial-gradient(at 50% 0%, hsla(225, 39%, 30%, 1) 0, transparent 50%),
                radial-gradient(at 100% 0%, hsla(339, 49%, 30%, 1) 0, transparent 50%);
            background-attachment: fixed;
            margin: 0;
            color: var(--text-main);
            min-height: 100vh;
        }

        /* Ambient Background Overlay */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            pointer-events: none;
            z-index: -1;
        }

        .header {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            padding: 15px 0;
            border-bottom: var(--glass-border);
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.03);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .logo-box {
            background: var(--primary-gradient);
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
            font-size: 1.25rem;
        }

        .container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .layout-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            align-items: start;
        }

        @media (max-width: 900px) {
            .layout-grid {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 30px;
            box-shadow: var(--shadow-soft);
            border: var(--glass-border);
            backdrop-filter: blur(20px);
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-main);
            margin-top: 0;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #edf2f7;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-main);
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
            background: #f8fafc;
            color: #2d3748;
            font-family: inherit;
            font-size: 1rem;
            transition: all 0.3s;
            box-sizing: border-box;
        }

        .form-control:focus {
            outline: none;
            border-color: #a18cd1;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(161, 140, 209, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .btn-back {
            background: white;
            color: var(--text-main);
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s;
            font-size: 0.9rem;
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border-color: #cbd5e0;
        }

        .btn-save {
            background: var(--success-gradient);
            color: white;
            border: none;
            width: 100%;
            padding: 16px;
            border-radius: 16px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(42, 245, 152, 0.4);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(42, 245, 152, 0.6);
        }

        /* Status Colors */
        .status-option {
            font-weight: bold;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>

    <div class="header">
        <div class="header-content">
            <div style="display: flex; align-items: center; gap: 20px;">
                <div class="logo-box">
                    <i class="fas fa-edit"></i>
                </div>
                <div>
                    <h1 style="font-size: 1.4rem; margin: 0; font-weight: 800; letter-spacing: -0.5px;">
                        แก้ไขงานซ่อม
                    </h1>
                    <p style="margin: 2px 0 0 0; opacity: 0.6; font-weight: 500; font-size: 0.9rem;">
                        Admin Dashboard Editor
                    </p>
                </div>
            </div>

            <a href="dashboard.php" class="btn-back">
                <i class="fas fa-arrow-left"></i>
                <span>กลับหน้าหลัก</span>
            </a>
        </div>
    </div>

    <div class="container">
        <form method="POST">
            <div class="layout-grid">

                <!-- Main Content: Job Details -->
                <div class="main-column">
                    <!-- Vehicle Info Card -->
                    <div class="card">
                        <h3 class="section-title">
                            <i class="fas fa-car" style="color: #667eea;"></i> ข้อมูลรถและลูกค้า
                        </h3>

                        <div class="form-row">
                            <div class="form-group">
                                <label>ทะเบียนรถ</label>
                                <input type="text" name="license_plate" class="form-control"
                                    value="<?= htmlspecialchars($job['license_plate']) ?>" required
                                    style="font-weight: 800; letter-spacing: 1px; color: var(--primary-color);">
                            </div>
                            <div class="form-group">
                                <label>รุ่น / ปี</label>
                                <input type="text" name="model_year" class="form-control"
                                    value="<?= htmlspecialchars($job['model_year']) ?>" list="model_list">
                                <datalist id="model_list">
                                    <?php
                                    // Fetch car models dynamically
                                    $car_models = $pdo->query("SELECT name FROM car_models ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
                                    foreach ($car_models as $model) {
                                        echo '<option value="' . htmlspecialchars($model) . '">';
                                    }
                                    ?>
                                </datalist>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>ชื่อลูกค้า</label>
                                <input type="text" name="owner_name" class="form-control"
                                    value="<?= htmlspecialchars($job['owner_name']) ?>">
                            </div>
                            <div class="form-group">
                                <label>เบอร์โทรศัพท์</label>
                                <input type="text" name="phone" class="form-control"
                                    value="<?= htmlspecialchars($job['phone'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>เลขไมล์ (กม.)</label>
                            <input type="number" name="mileage" class="form-control"
                                value="<?= htmlspecialchars($job['mileage'] ?? '') ?>">
                        </div>
                    </div>

                    <!-- Symptoms Card -->
                    <div class="card">
                        <h3 class="section-title">
                            <i class="fas fa-clipboard-list" style="color: #f6ad55;"></i> รายละเอียดอาการ
                        </h3>
                        <div class="form-group">
                            <label>อาการที่แจ้ง / รายการซ่อม</label>
                            <textarea name="symptoms" class="form-control" rows="5"
                                placeholder="ระบุอาการรถ..."><?= htmlspecialchars($job['symptoms']) ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Sidebar: Status & Actions -->
                <div class="side-column">
                    <div class="card" style="position: sticky; top: 100px;">
                        <h3 class="section-title">
                            <i class="fas fa-tasks" style="color: #68d391;"></i> สถานะงาน
                        </h3>

                        <div class="form-group">
                            <label>สถานะปัจจุบัน</label>
                            <select name="status" class="form-control" style="font-weight: bold;">
                                <option value="Waiting" class="status-option" style="color: #d69e2e;"
                                    <?= $job['status'] == 'Waiting' ? 'selected' : '' ?>>🕒 รอซ่อม (Waiting)</option>
                                <option value="Fixing" class="status-option" style="color: #3182ce;"
                                    <?= $job['status'] == 'Fixing' ? 'selected' : '' ?>>
                                    <?= $job['status'] == 'Paused' ? '▶️ เริ่มงานต่อ (Resume)' : '⚙️ กำลังซ่อม (Fixing)' ?>
                                </option>
                                <?php if ($job['status'] == 'Fixing' || $job['status'] == 'Paused'): ?>
                                    <option value="Paused" class="status-option" style="color: #ef4444;"
                                        <?= $job['status'] == 'Paused' ? 'selected' : '' ?>>⏸️ พักงาน (Paused)</option>
                                <?php endif; ?>
                                <option value="Done" class="status-option" style="color: #38a169;"
                                    <?= $job['status'] == 'Done' ? 'selected' : '' ?>>✅ เสร็จเรียบร้อย (Done)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>ช่างผู้รับผิดชอบ (เลือกได้หลายคน)</label>
                            <div
                                style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 10px;">
                                <?php foreach ($mechanics as $m): ?>
                                    <?php $isActive = in_array($m['id'], $active_mechanic_ids); ?>
                                    <label class="mech-card" style="cursor: pointer; position: relative;">
                                        <input type="checkbox" name="mechanic_ids[]" value="<?= $m['id'] ?>"
                                            style="display: none;" <?= $isActive ? 'checked' : '' ?>>
                                        <div class="card-content"
                                            style="border: 2px solid #e2e8f0; border-radius: 12px; padding: 10px; display: flex; flex-direction: column; align-items: center; transition: 0.2s; background: white;">
                                            <img src="<?= $m['avatar'] ? '../uploads/mechanics/' . $m['avatar'] : 'https://ui-avatars.com/api/?name=' . urlencode($m['name']) . '&background=random' ?>"
                                                style="width: 40px; height: 40px; border-radius: 50%; margin-bottom: 6px; object-fit: cover;">
                                            <span
                                                style="font-size: 0.85rem; font-weight: 700; text-align: center; color: #4a5568; line-height: 1.2;">
                                                <?= htmlspecialchars($m['name']) ?>
                                            </span>
                                            <!-- Green check for selection -->
                                            <div class="check-icon"
                                                style="position: absolute; top: 5px; right: 5px; opacity: 0; transform: scale(0.5); transition: 0.2s;">
                                                <i class="fas fa-check-circle" style="color: #10b981; font-size: 1rem;"></i>
                                            </div>
                                            <!-- Live Work Indicator (only if truly active in DB, separate from selection but useful context) -->
                                            <?php if ($isActive): ?>
                                                <div style="margin-top:4px; font-size:0.65rem; color:#10b981; font-weight:700;">
                                                    <i class="fas fa-bolt"></i> Active
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <style>
                                .mech-card input:checked+.card-content {
                                    border-color: #10b981;
                                    background: #f0fdf4;
                                    box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.1);
                                }

                                .mech-card input:checked+.card-content .check-icon {
                                    opacity: 1;
                                    transform: scale(1);
                                }
                            </style>
                        </div>

                        <div class="form-group">
                            <label>เลขที่ใบสั่งซ่อม</label>
                            <input type="text" name="repair_code" class="form-control"
                                value="<?= htmlspecialchars($job['repair_code'] ?? '') ?>"
                                placeholder="ระบุเลขที่ใบสั่งซ่อม">
                        </div>

                        <hr style="border: 0; border-top: 1px solid #edf2f7; margin: 20px 0;">

                        <!-- Audit Logs Section -->
                        <div style="margin-bottom: 20px;">
                            <h3
                                style="font-size: 1rem; color: #4a5568; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center;">
                                <span><i class="fas fa-history" style="color: #64748b;"></i> ประวัติเวลาทำงาน</span>
                                <span
                                    style="font-size: 0.8rem; font-weight: normal; color: #a0aec0;">(ใช้สำหรับแก้ไขกรณีผิดพลาด)</span>
                            </h3>
                            <div
                                style="max-height: 200px; overflow-y: auto; background: white; border: 1px solid #e2e8f0; border-radius: 8px;">
                                <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                                    <thead style="background: #f8fafc; position: sticky; top: 0;">
                                        <tr>
                                            <th style="padding: 8px; text-align: left; color: #64748b;">ช่าง</th>
                                            <th style="padding: 8px; text-align: left; color: #64748b;">เริ่ม</th>
                                            <th style="padding: 8px; text-align: left; color: #64748b;">สิ้นสุด</th>
                                            <th style="padding: 8px; text-align: center;">ลบ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $logs_history = $pdo->prepare("SELECT jml.*, m.name 
                                                                     FROM job_mechanic_logs jml 
                                                                     JOIN mechanics m ON jml.mechanic_id = m.id 
                                                                     WHERE jml.job_id = ? 
                                                                     ORDER BY jml.started_at DESC");
                                        $logs_history->execute([$job_id]);
                                        while ($log = $logs_history->fetch()):
                                            $duration = 'Running...';
                                            if ($log['ended_at']) {
                                                $diff = strtotime($log['ended_at']) - strtotime($log['started_at']);
                                                $duration = floor($diff / 60) . 'm';
                                            }
                                            ?>
                                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                                <td style="padding: 8px; color: #2d3748;">
                                                    <?= htmlspecialchars($log['name']) ?></td>
                                                <td style="padding: 8px; color: #718096;">
                                                    <?= date('d/m H:i', strtotime($log['started_at'])) ?></td>
                                                <td style="padding: 8px; color: #718096;">
                                                    <?= $log['ended_at'] ? date('H:i', strtotime($log['ended_at'])) . " ($duration)" : '<span style="color:#10b981; font-weight:bold;">Running</span>' ?>
                                                </td>
                                                <td style="padding: 8px; text-align: center;">
                                                    <button type="submit" name="delete_log_id" value="<?= $log['id'] ?>"
                                                        onclick="return confirm('ต้องการลบรายการนี้ใช่หรือไม่? การกระทำนี้ไม่สามารถย้อนกลับได้')"
                                                        style="background: none; border: none; color: #ef4444; cursor: pointer; padding: 4px;">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 20px;">
                            <div><i class="far fa-calendar-alt"></i> รับรถเมื่อ:</div>
                            <div style="font-weight: 600; color: var(--text-main);">
                                <?= date('d M Y, H:i', strtotime($job['received_at'])) ?>
                            </div>
                        </div>

                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> บันทึกการแก้ไข
                        </button>
                    </div>
                </div>

            </div>
        </form>
    </div>

</body>

</html>