<?php
require_once '../assets/config/db.php';

if (!isset($_GET['id'])) {
    header("Location: ../index.php");
    exit;
}

$job_id = $_GET['id'];
$stmt = $pdo->prepare("
    SELECT j.*, v.license_plate, v.model_year, v.owner_name, v.phone, v.mileage, v.vin
    FROM jobs j 
    JOIN vehicles v ON j.vehicle_id = v.id 
    WHERE j.id = ?
");
$stmt->execute([$job_id]);
$job = $stmt->fetch();

// Fetch currently active mechanics for this job to pre-fill checkboxes
// For Paused or Done jobs, logic differs:
// - Done: Show only mechanics who were active at completion
// - Paused: Show Last Session (to resume easily)
if ($job && $job['status'] == 'Done') {
    // Get mechanics whose ended_at matches finished_at (within 2 seconds)
    $active_mechanics_stmt = $pdo->prepare("SELECT DISTINCT mechanic_id FROM job_mechanic_logs WHERE job_id = ? AND YEAR(started_at) >= 2000 AND ended_at IS NOT NULL AND ABS(TIMESTAMPDIFF(SECOND, ended_at, ?)) <= 2");
    $active_mechanics_stmt->execute([$job_id, $job['finished_at']]);
} elseif ($job && $job['status'] == 'Paused') {
    // For paused jobs:
    // Priority 1: Mechanics with placeholder logs (ended_at IS NULL) -> Currently assigned
    // Priority 2: If NO placeholders exist (e.g. legacy paused), fallback to last session
    $check_placeholders = $pdo->prepare("SELECT COUNT(*) FROM job_mechanic_logs WHERE job_id = ? AND ended_at IS NULL");
    $check_placeholders->execute([$job_id]);
    $has_placeholders = $check_placeholders->fetchColumn() > 0;

    if ($has_placeholders) {
        $active_mechanics_stmt = $pdo->prepare("SELECT DISTINCT mechanic_id FROM job_mechanic_logs WHERE job_id = ? AND ended_at IS NULL");
        $active_mechanics_stmt->execute([$job_id]);
    } else {
        $active_mechanics_stmt = $pdo->prepare("
            SELECT DISTINCT mechanic_id 
            FROM job_mechanic_logs 
            WHERE job_id = ? 
            AND ended_at = (
                SELECT MAX(ended_at) 
                FROM job_mechanic_logs 
                WHERE job_id = ?
            )
        ");
        $active_mechanics_stmt->execute([$job_id, $job_id]);
    }
} else {
    // For other statuses, only get currently active mechanics (timer running OR assigned in waiting)
    $active_mechanics_stmt = $pdo->prepare("SELECT mechanic_id FROM job_mechanic_logs WHERE job_id = ? AND ended_at IS NULL");
    $active_mechanics_stmt->execute([$job_id]);
}
$active_mechanic_ids = $active_mechanics_stmt->fetchAll(PDO::FETCH_COLUMN);

if (!$job)
    die("Job not found");

$mechanics = $pdo->query("SELECT * FROM mechanics")->fetchAll();

// Fetch active mechanics with names for display
if ($job['status'] == 'Done') {
    // For Done jobs, get mechanics whose log was closed at job completion time
    $active_mechanics_display_stmt = $pdo->prepare("
        SELECT DISTINCT m.id, m.name 
        FROM job_mechanic_logs jml
        JOIN mechanics m ON jml.mechanic_id = m.id
        WHERE jml.job_id = ? 
        AND jml.ended_at IS NOT NULL 
        AND YEAR(jml.started_at) >= 2000
        AND ABS(TIMESTAMPDIFF(SECOND, jml.ended_at, ?)) <= 2
    ");
    $active_mechanics_display_stmt->execute([$job_id, $job['finished_at']]);
} else {
    // For active jobs, get mechanics with ended_at IS NULL
    $active_mechanics_display_stmt = $pdo->prepare("
        SELECT DISTINCT m.id, m.name 
        FROM job_mechanic_logs jml
        JOIN mechanics m ON jml.mechanic_id = m.id
        WHERE jml.job_id = ? AND jml.ended_at IS NULL
    ");
    $active_mechanics_display_stmt->execute([$job_id]);
}
$active_working_mechanics = $active_mechanics_display_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'];
    $status = $_POST['status'];
    $mechanic_ids = isset($_POST['mechanic_ids']) ? $_POST['mechanic_ids'] : [];
    $mechanic_id = !empty($mechanic_ids) ? $mechanic_ids[0] : null; // Primary mechanic placeholder
    $symptoms = $_POST['symptoms'];
    $repair_code = $_POST['repair_code'] ?? '';
    $job_type = $_POST['job_type'] ?? 'ทั่วไป';

    if ($status == 'Done' && $job['status'] != 'Fixing' && $job['status'] != 'Done') {
        echo "<script>alert('ไม่สามารถจบงานได้! ต้องกด \"เริ่มงาน\" (กำลังซ่อม) ก่อนเสมอ'); window.history.back();</script>";
        exit;
    }

    $license_plate = $_POST['license_plate'];
    $model_year = $_POST['model_year'];
    $owner_name = $_POST['owner_name'];
    $phone = $_POST['phone'];
    $mileage = !empty($_POST['mileage']) ? $_POST['mileage'] : null;
    $vin = $_POST['vin'] ?? '';

    // Calculate Estimate Time
    $est_d = isset($_POST['estimate_day']) ? (int) $_POST['estimate_day'] : 0;
    $est_h = isset($_POST['estimate_hour']) ? (int) $_POST['estimate_hour'] : 0;
    $est_m = isset($_POST['estimate_min']) ? (int) $_POST['estimate_min'] : 0;
    $estimate_time = ($est_d * 1440) + ($est_h * 60) + $est_m;

    $pdo->prepare("UPDATE vehicles SET license_plate=?, model_year=?, owner_name=?, phone=?, mileage=?, vin=? WHERE id=?")
        ->execute([$license_plate, $model_year, $owner_name, $phone, $mileage, $vin, $job['vehicle_id']]);

    $sql = "UPDATE jobs SET status = ?, mechanic_id = ?, symptoms = ?, repair_code = ?, estimate_time = ?, job_type = ?";

    // --- Multi-Mechanic Sync Logic ---
    // 1. Get currently active mechanics (Open Logs)
    $active_stmt = $pdo->prepare("SELECT mechanic_id FROM job_mechanic_logs WHERE job_id = ? AND ended_at IS NULL");
    $active_stmt->execute([$job_id]);
    $current_active_ids = $active_stmt->fetchAll(PDO::FETCH_COLUMN);

    // 2. Identify Changes
    $to_start = array_diff($mechanic_ids, $current_active_ids); // Selected but not active -> Start
    $to_stop = array_diff($current_active_ids, $mechanic_ids); // Active but not selected -> Stop

    // 3. Apply Changes (Allow mechanic changes in all active statuses)
    if ($status == 'Fixing' || $status == 'Waiting' || $status == 'Paused') {
        // Start new timers when status is Fixing, or assign placeholder if Waiting/Paused
        $current_ts = date('Y-m-d H:i:s');
        $start_val = ($status == 'Fixing') ? $current_ts : '1000-01-01 00:00:00'; // Placeholder for Waiting/Paused

        // CRITICAL: If transitioning from Waiting/Paused to Fixing, activate existing mechanics
        if (($job['status'] == 'Waiting' || $job['status'] == 'Paused') && $status == 'Fixing') {
            // Update all placeholder logs to real timestamps
            $pdo->prepare("UPDATE job_mechanic_logs SET started_at = ? WHERE job_id = ? AND ended_at IS NULL AND YEAR(started_at) < 2000")
                ->execute([$current_ts, $job_id]);
        }

        // If transitioning from Fixing to Paused, we must pause active timers
        if ($job['status'] == 'Fixing' && $status == 'Paused') {
             $pdo->prepare("UPDATE job_mechanic_logs SET ended_at = ? WHERE job_id = ? AND ended_at IS NULL")->execute([$current_ts, $job_id]);
             // Re-create them as placeholders immediately so they stay "Assigned"
             // Wait, no. If we end them, they are gone from "active". 
             // We should CLOSE current logs, and CREATE new placeholder logs for all currently assigned mechanics.
             
             // BUT, the logic below handles "to_start".
             // If we just paushed, everyone currently active is "to_stop" technically if we don't treat them properly.
             // Let's refine:
             
             // 1. Close ALL currently running logs (Year >= 2000)
             $pdo->prepare("UPDATE job_mechanic_logs SET ended_at = ? WHERE job_id = ? AND ended_at IS NULL AND YEAR(started_at) >= 2000")->execute([$current_ts, $job_id]);
             
             // 2. We need to ensure everyone in $mechanic_ids has a placeholder log.
             // The loop below adds for $to_start. But if they were active, they aren't in $to_start (since they were in $current_active_ids).
             // So we must manually re-add placeholders for those who were active.
             
             // Identify those who were active and are STILL selected
             $staying_active = array_intersect($current_active_ids, $mechanic_ids);
             $restart_log = $pdo->prepare("INSERT INTO job_mechanic_logs (job_id, mechanic_id, started_at) VALUES (?, ?, ?)");
             foreach ($staying_active as $mid) {
                 $restart_log->execute([$job_id, $mid, '1000-01-01 00:00:00']);
             }
        }
        
        $start_log = $pdo->prepare("INSERT INTO job_mechanic_logs (job_id, mechanic_id, started_at) VALUES (?, ?, ?)");
        foreach ($to_start as $mid) {
            $start_log->execute([$job_id, $mid, $start_val]);
        }

        // Stop/Remove unchecked mechanics
        foreach ($to_stop as $mid) {
            // Check if this is a placeholder log (hasn't started working yet)
            $check_stmt = $pdo->prepare("SELECT id, started_at FROM job_mechanic_logs WHERE job_id = ? AND mechanic_id = ? AND ended_at IS NULL");
            $check_stmt->execute([$job_id, $mid]);
            $existing_log = $check_stmt->fetch();
            
            if ($existing_log) {
                if (intval(substr($existing_log['started_at'], 0, 4)) < 2000) {
                    // Placeholder log - DELETE it completely
                    $pdo->prepare("DELETE FROM job_mechanic_logs WHERE id = ?")->execute([$existing_log['id']]);
                } else {
                    // Real log - just close it with ended_at
                    $pdo->prepare("UPDATE job_mechanic_logs SET ended_at = ? WHERE id = ?")->execute([$current_ts, $existing_log['id']]);
                }
            }
        }
    } elseif ($status == 'Done') {
        $current_ts = date('Y-m-d H:i:s');
        // If Done, allow adding late mechanics (0 duration log)
        $add_log = $pdo->prepare("INSERT INTO job_mechanic_logs (job_id, mechanic_id, started_at, ended_at) VALUES (?, ?, ?, ?)");
        foreach ($to_start as $mid) {
            $add_log->execute([$job_id, $mid, $current_ts, $current_ts]);
        }
        // Removing mechanics from a Done job? Maybe remove their logs?
        // Let's just handle Adding for now as per user request.
        // If user unchecks a mechanic in Done status, strict logic would be to DELETE their logs or keep them?
        // Let's stick to ADDING as the user asked "why they are not showing".
    }
    // Note: 'Done' status timestamp handling is further down
    // ---------------------------------
    $params = [$status, $mechanic_id, $symptoms, $repair_code, $estimate_time, $job_type];

    if ($status != $job['status']) {
        // ROBUST RECALCULATION: Calculate "Elapsed Time" from logs (Union of Intervals)
        // This avoids double-counting (Man-Hours) and accumulator drift.
        
        // 1. Fetch all completed/closed logs for this job
        $log_stmt = $pdo->prepare("SELECT started_at, COALESCE(ended_at, NOW()) as ended_at FROM job_mechanic_logs WHERE job_id = ? AND YEAR(started_at) >= 2000 ORDER BY started_at ASC");
        $log_stmt->execute([$job_id]);
        $logs = $log_stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Merge Intervals
        $merged_intervals = [];
        foreach ($logs as $log) {
            $start = strtotime($log['started_at']);
            $end = strtotime($log['ended_at']);

            // Validate timestamps
            if ($end < $start) continue;

            if (empty($merged_intervals)) {
                $merged_intervals[] = ['start' => $start, 'end' => $end];
            } else {
                $last = &$merged_intervals[count($merged_intervals) - 1];
                if ($start <= $last['end']) {
                    // Overlap: Extend end if needed
                    $last['end'] = max($last['end'], $end);
                } else {
                    // No overlap: Add new interval
                    $merged_intervals[] = ['start' => $start, 'end' => $end];
                }
            }
        }

        // 3. Sum Duration
        $recalc_duration = 0;
        foreach ($merged_intervals as $interval) {
            $recalc_duration += ($interval['end'] - $interval['start']);
        }
        
        $new_duration = $recalc_duration;

        // 2. Handle Target Status
        if ($status == 'Waiting') {
            $sql .= ", started_at = NULL, finished_at = NULL, last_session_start = NULL";
            $new_duration = 0; // Reset
        } elseif ($status == 'Fixing') {
            $sql .= ", finished_at = NULL, last_session_start = ?";
            $params[] = date('Y-m-d H:i:s');
            if (empty($job['started_at'])) {
                $sql .= ", started_at = ?";
                $params[] = date('Y-m-d H:i:s');
            }
        } elseif ($status == 'Paused') {
            $sql .= ", finished_at = NULL, last_session_start = NULL";
        } elseif ($status == 'Done') {
            $sql .= ", finished_at = ?, last_session_start = NULL";
            $params[] = date('Y-m-d H:i:s');
        }

        $sql .= ", work_duration = ?";
        $params[] = $new_duration;
    }

    // --- Performance Check Logic ---
    $redirect_params = "";
    if ($status == 'Done' && $status != $job['status']) { // Check if just completed
        // Close all open mechanic logs
        $completion_time = date('Y-m-d H:i:s');
        $pdo->prepare("UPDATE job_mechanic_logs SET ended_at = ? WHERE job_id = ? AND ended_at IS NULL")->execute([$completion_time, $job_id]);

        // Calculate Summary - only include mechanics whose log was just closed (within 2 seconds of now)
        $sum_sql = "SELECT m.name, m.avatar, SUM(TIMESTAMPDIFF(SECOND, started_at, ended_at)) as seconds 
                    FROM job_mechanic_logs jml
                    JOIN mechanics m ON jml.mechanic_id = m.id
                    WHERE jml.job_id = ? 
                    AND YEAR(jml.started_at) >= 2000
                    AND ABS(TIMESTAMPDIFF(SECOND, jml.ended_at, ?)) <= 2
                    GROUP BY jml.mechanic_id";
        $sum_stmt = $pdo->prepare($sum_sql);
        $sum_stmt->execute([$job_id, $completion_time]);
        $mechanic_summary = $sum_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Count final mechanics for split calculation
        $mech_count = count($mechanic_summary);

        if (!empty($mechanic_summary)) {
            $_SESSION['job_summary'] = $mechanic_summary;
        }

        // Use Estimate Time (Already calculated above)
        $std_time_mins = $estimate_time;

        if ($std_time_mins > 0) {
            // Calculate Job Duration from job's started_at to now (since we're just marking it Done)
            // Get the updated job data after we set finished_at
            // NEW LOGIC: Calculate actual duration from logs (excluding pauses)
            // Use the calculated elapsed duration (Time Spent on Job)
            // $new_duration is already calculated above (includes previous duration + current session diff)
            $job_seconds = $new_duration;

            // Floor to minute for display consistency
            if ($job_seconds >= 60) {
                $job_seconds = floor($job_seconds / 60) * 60;
            }

            // Total Job Duration in minutes
            $total_minutes = floor($job_seconds / 60);

            // Calculate split time (total / mechanic count)
            // Note: If using Elapsed Time, split time might mean "Employee Hours"?
            // But user just wants the "Main Time" to be correct (15h). 
            // Let's keep split logic as is (15h / 2 people = 7.5h each? or just show 15h?)
            // Usually split is Man-Hours / People. 
            // If we show Elapsed Time 15h. Split might not be relevant or should be 15h.
            // Let's set split to total for now as "Time per person if working alone" which is same as elapsed.
            $split_minutes = $total_minutes;

            // Calculate formatted standard text
            $st_d = floor($std_time_mins / 1440);
            $st_h = floor(($std_time_mins % 1440) / 60);
            $st_m = $std_time_mins % 60;
            $std_text = "";
            if ($st_d > 0)
                $std_text .= "{$st_d} วัน ";
            if ($st_h > 0)
                $std_text .= "{$st_h} ชม. ";
            if ($st_m > 0 || empty($std_text))
                $std_text .= "{$st_m} นาที";
            $std_text = trim($std_text);
            $std_text_encoded = urlencode($std_text);

            // Compare Total Man-Hours vs Standard Prediction
            $diff = $total_minutes - $std_time_mins;

            $redirect_params .= "&time={$total_minutes}&std={$std_time_mins}&std_text={$std_text_encoded}";
            $redirect_params .= "&split={$split_minutes}&count={$mech_count}";

            if ($diff <= 0) {
                $redirect_params .= "&perf=ontime";
            } else {
                $diff = abs($diff);
                $redirect_params .= "&perf=late&diff={$diff}";
            }
        }
    }
    // -------------------------------

    $sql .= " WHERE id = ?";
    $params[] = $job_id;
    $pdo->prepare($sql)->execute($params);

    // System Log
    require_once '../assets/lib/logger.php';
    if (session_status() === PHP_SESSION_NONE) session_start();
    $uid = $_SESSION['user_id'] ?? null;
    $log_desc = "Updated job #$job_id status to $status";
    if ($status == 'Done') $log_desc .= " (Completed)";
    log_event($pdo, $uid, 'UPDATE_JOB', $log_desc);

    if (isset($_GET['from']) && $_GET['from'] == 'admin') {
        header("Location: ../admin/dashboard.php?msg=updated" . $redirect_params);
    } else {
        header("Location: ../index.php?msg=updated" . $redirect_params);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>อัปเดตงานซ่อม | Job #<?= $job['id'] ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #eef2ff;
            --accent: #3f37c9;
            --success: #10b981;
            --warning: #f59e0b;
            --bg-body: #f1f5f9;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --card-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
        }

        body {
            font-family: 'Sarabun', sans-serif;
            background: linear-gradient(135deg, #f1f5f9 0%, #cbd5e1 100%);
            background-attachment: fixed;
            min-height: 100vh;
            margin: 0;
            color: var(--text-main);
            line-height: 1.6;
        }

        /* Animated Header */
        .header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #db2777 100%);
            backdrop-filter: blur(10px);
            padding: 16px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px -5px rgba(0, 0, 0, 0.2);
            color: white;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 25px;
        }

        .brand-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-box {
            background: rgba(255, 255, 255, 0.2);
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.2);
            font-size: 1.25rem;
        }

        .container {
            max-width: 1000px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .job-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .form-card {
            background: #ffffff;
            padding: 28px;
            border-radius: 24px;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(255, 255, 255, 0.7);
            transition: transform 0.3s ease;
        }

        .section-title {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 25px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--primary-light);
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--text-main);
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.85rem;
            margin-bottom: 8px;
            color: var(--text-muted);
            padding-left: 4px;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px 16px;
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            font-family: inherit;
            font-size: 0.95rem;
            box-sizing: border-box;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            background-color: #f8fafc;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: var(--primary);
            background-color: #fff;
            outline: none;
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
        }

        /* Status Colors */
        select[name="status"] {
            cursor: pointer;
        }

        .status-badge-info {
            background: var(--primary-light);
            padding: 15px;
            border-radius: 15px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-save {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            color: white;
            border: none;
            padding: 16px;
            border-radius: 16px;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
            font-size: 1.05rem;
            transition: 0.3s;
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.2);
            margin-top: 10px;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(67, 97, 238, 0.3);
            filter: brightness(1.1);
        }

        .btn-back {
            background: #fff;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 10px 18px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            gap: 8px;
            transition: 0.2s;
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(4px);
        }

        .btn-back:hover {
            border-color: rgba(255, 255, 255, 0.6);
            background: rgba(255, 255, 255, 0.2);
        }

        .time-info {
            font-size: 0.8rem;
            color: var(--text-muted);
            background: #f8fafc;
            padding: 12px;
            border-radius: 12px;
            border-left: 4px solid var(--primary);
        }

        @media (max-width: 850px) {
            .job-grid {
                grid-template-columns: 1fr;
            }

            .header-content {
                flex-direction: column;
                gap: 15px;
                padding: 15px;
            }

            .brand-section {
                text-align: center;
            }
        }
    </style>
</head>

<body>

    <div class="header">
        <div class="header-content">
            <div class="brand-section">
                <div class="logo-box">
                    <i class="fas fa-file-pen"></i>
                </div>
                <div>
                    <h1 style="font-size: 1.5rem; margin: 0; font-weight: 800; color: white; text-shadow: 0 2px 4px rgba(0,0,0,0.1);">อัปเดตงานซ่อม</h1>
                    <p style="margin: 0; color: rgba(255, 255, 255, 0.8); font-size: 0.85rem; font-weight: 600;">
                        Job Ticket #<?= str_pad($job['id'], 5, '0', STR_PAD_LEFT) ?>
                        <span style="margin-left: 8px; background: rgba(255,255,255,0.2); backdrop-filter:blur(5px); color:white; padding: 2px 10px; border-radius: 20px; font-weight: 500; font-size: 0.8rem;">
                            <?= htmlspecialchars($job['job_type'] ?: 'ทั่วไป') ?>
                        </span>
                    </p>
                </div>
            </div>
            <div style="display: flex; gap: 12px;">

                <?php
                $backLink = '../index.php';
                if (isset($_GET['from'])) {
                    if ($_GET['from'] == 'dashboard') {
                        $backLink = '../admin/dashboard.php';
                    } elseif ($_GET['from'] == 'all_jobs') {
                        $backLink = '../admin/all_jobs.php';
                    } elseif ($_GET['from'] == 'mechanic_profile' && isset($_GET['mechanic_id'])) {
                        $backLink = '../admin/mechanic_profile.php?id=' . $_GET['mechanic_id'];
                    }
                }
                ?>
                <a href="<?= $backLink ?>" class="btn-back"><i class="fas fa-chevron-left"></i> ย้อนกลับ</a>
            </div>
        </div>
    </div>

    <div class="container">
        <form method="POST">
            <div class="job-grid">

                <div class="form-card">
                    <div class="section-title">
                        <i class="fas fa-car-side" style="color: var(--primary);"></i> ข้อมูลรถและเจ้าของ
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label><i class="fas fa-id-card-alt"></i> ทะเบียนรถ</label>
                            <input type="text" name="license_plate"
                                value="<?= htmlspecialchars($job['license_plate']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-tachometer-alt"></i> เลขไมล์ (กม.)</label>
                            <input type="number" name="mileage" value="<?= htmlspecialchars($job['mileage'] ?? '') ?>"
                                placeholder="0">
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-car"></i> ยี่ห้อ / รุ่นรถยนต์</label>
                        <input type="text" name="model_year" value="<?= htmlspecialchars($job['model_year']) ?>"
                            list="model_list" placeholder="ระบุรุ่นรถ">
                        <datalist id="model_list">
                            <option value="BYD SEAL 5 DM-i">
                            <option value="BYD SEALION 7">
                            <option value="BYD M6">
                            <option value="BYD SEALION 6 DM-i">
                            <option value="BYD SEAL">
                            <option value="NEW BYD ATTO 3">
                            <option value="NEW BYD DOLPHIN">
                        </datalist>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-barcode"></i> เลขตัวถัง (VIN)</label>
                        <input type="text" name="vin" value="<?= htmlspecialchars($job['vin'] ?? '') ?>"
                            placeholder="ระบุเลขตัวถัง">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-user"></i> ชื่อผู้ติดต่อ</label>
                        <input type="text" name="owner_name" value="<?= htmlspecialchars($job['owner_name']) ?>">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> เบอร์โทรศัพท์</label>
                        <input type="text" name="phone" value="<?= htmlspecialchars($job['phone'] ?? '') ?>">
                    </div>

                    <div class="time-info">
                        <i class="far fa-clock"></i> รับเข้าระบบเมื่อ:
                        <strong><?= date('d/m/Y H:i', strtotime($job['received_at'])) ?> น.</strong>
                    </div>

                    <!-- Active Mechanics Display -->
                    <!-- Active Mechanics Display -->
                    <div id="active-mechanics-wrapper"
                        style="display: <?= !empty($active_working_mechanics) ? 'block' : 'none' ?>; background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border-left: 4px solid #10b981; padding: 15px; border-radius: 12px; margin-top: 15px;">
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                            <i class="fas fa-users-cog" style="color: #10b981; font-size: 1.2rem;"></i>
                            <strong style="color: #065f46; font-size: 0.95rem;">ช่างที่กำลังทำงาน:</strong>
                        </div>
                        <div id="active-mechanics-list" style="display: flex; flex-wrap: wrap; gap: 8px;">
                            <?php if (!empty($active_working_mechanics)): ?>
                                <?php foreach ($active_working_mechanics as $mech): ?>
                                    <div class="active-mech-pill" data-id="<?= $mech['id'] ?>"
                                        style="background: white; padding: 8px 14px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; color: #047857; border: 2px solid #a7f3d0; display: flex; align-items: center; gap: 6px;">
                                        <span
                                            style="width: 8px; height: 8px; background: #10b981; border-radius: 50%; animation: pulse 2s infinite;"></span>
                                        <?php echo htmlspecialchars($mech['name']); ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top: 20px;">
                        <label><i class="fas fa-file-invoice"></i> เลขที่ใบสั่งซ่อม</label>
                        <input type="text" name="repair_code" value="<?= htmlspecialchars($job['repair_code'] ?? '') ?>"
                            placeholder="ระบุเลขที่ใบสั่งซ่อม">
                    </div>
                </div>

                <div class="form-card" style="border-top: 5px solid var(--primary);">
                    <div class="section-title">
                        <i class="fas fa-tools" style="color: var(--primary);"></i> สถานะการดำเนินงาน
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> ประเภทงาน</label>
                        <select name="job_type"
                            style="width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 12px; font-weight: 600;">
                            <?php
                            try {
                                $db_types = $pdo->query("SELECT name FROM job_types ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
                            } catch (Exception $e) {
                                $db_types = [];
                            }
                            
                            // If current job type is not in list (legacy or custom), add it
                            $current_type = $job['job_type'] ?: 'ทั่วไป';
                            if (!in_array($current_type, $db_types) && $current_type != 'ทั่วไป') {
                                $db_types[] = $current_type;
                            }
                            // Ensure 'ทั่วไป' is available if DB is empty or doesn't have it
                            if (empty($db_types)) {
                                $db_types = ['ทั่วไป', 'เช็คระยะ', 'ซ่อมหนัก'];
                            }

                            foreach ($db_types as $t) {
                                $selected = ($current_type == $t) ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($t) . '" ' . $selected . '>' . htmlspecialchars($t) . '</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>ขั้นตอนปัจจุบัน</label>
                        <select name="status" id="statusSelect" style="font-weight: 700;">
                            <option value="Waiting" <?= $job['status'] == 'Waiting' ? 'selected' : '' ?>>🕒 รอซ่อม
                                (Waiting)</option>
                            <option value="Fixing" <?= $job['status'] == 'Fixing' ? 'selected' : '' ?>>
                                <?= $job['status'] == 'Paused' ? '▶️ เริ่มงานต่อ (Resume)' : '⚙️ กำลังซ่อม (Fixing)' ?>
                            </option>
                            <?php if ($job['status'] == 'Fixing' || $job['status'] == 'Paused'): ?>
                                <option value="Paused" <?= $job['status'] == 'Paused' ? 'selected' : '' ?>>
                                    ⏸️ พักงาน (Paused)
                                </option>
                            <?php endif; ?>
                            <option value="Done" <?= $job['status'] == 'Done' ? 'selected' : '' ?>>✅ เสร็จเรียบร้อย (Done)
                            </option>
                        </select>
                    </div>

                    <?php
                    // Find active mechanic names
                    $active_names = [];
                    foreach ($mechanics as $m) {
                        if (in_array($m['id'], $active_mechanic_ids)) {
                            $active_names[] = $m['name'];
                        }
                    }
                    ?>
                    <?php if (!empty($active_names)): ?>
                        <div class="form-group"
                            style="background: #ecfdf5; padding: 10px; border-radius: 8px; border: 1px solid #10b981;">
                            <label style="color: #047857; margin-bottom: 5px;"><i class="fas fa-user-clock"></i>
                                ช่างที่กำลังปฏิบัติงาน:</label>
                            <div style="font-weight: bold; color: #065f46;">
                                <?= implode(', ', $active_names) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label>ช่างผู้รับผิดชอบงาน (เลือกได้หลายคน)</label>
                        <div
                            style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 10px; padding: 5px;">
                            <?php foreach ($mechanics as $m): ?>
                                <?php $isActive = in_array($m['id'], $active_mechanic_ids); ?>
                                <label class="mech-card" style="cursor: pointer; position: relative;">
                                    <input type="checkbox" name="mechanic_ids[]" value="<?= $m['id'] ?>" data-name="<?= htmlspecialchars($m['name']) ?>"
                                        style="display: none;" <?= $isActive ? 'checked' : '' ?>>
                                    <div class="card-content"
                                        style="border: 2px solid #e2e8f0; border-radius: 10px; padding: 6px; display: flex; flex-direction: column; align-items: center; transition: 0.2s; background: white; box-shadow: none;">
                                        <img src="<?= $m['avatar'] ? '../uploads/mechanics/' . $m['avatar'] : 'https://ui-avatars.com/api/?name=' . urlencode($m['name']) . '&background=random' ?>"
                                            style="width: 35px; height: 35px; border-radius: 50%; margin-bottom: 5px; object-fit: cover;">
                                        <span
                                            style="font-size: 0.8rem; font-weight: 600; text-align: center; color: #4a5568; line-height: 1.2;">
                                            <?= htmlspecialchars($m['name']) ?>
                                        </span>
                                        <div class="check-icon"
                                            style="position: absolute; top: 6px; right: 6px; opacity: 0; transform: scale(0.5); transition: 0.2s;">
                                            <i class="fas fa-check-circle" style="color: #10b981; font-size: 1rem;"></i>
                                        </div>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <style>
                            .mech-card input:checked+.card-content {
                                border-color: #10b981 !important;
                                background: #f0fdf4 !important;
                                box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.1) !important;
                            }

                            .mech-card input:checked+.card-content .check-icon {
                                opacity: 1 !important;
                                transform: scale(1) !important;
                            }
                        </style>
                    </div>

                    <div class="form-group">
                        <label>รายละเอียดงานซ่อม / หมายเหตุ</label>
                        <textarea name="symptoms" rows="5"
                            placeholder="ระบุอาการหรือสิ่งที่ช่างได้แก้ไข..."><?= htmlspecialchars($job['symptoms']) ?></textarea>
                    </div>

                    <?php
                    // Calculate Time Breakdown
                    $total_mins = isset($job['estimate_time']) ? (int) $job['estimate_time'] : 0;
                    $d = floor($total_mins / 1440);
                    $rem_mins = $total_mins % 1440;
                    $h = floor($rem_mins / 60);
                    $m = $rem_mins % 60;
                    ?>
                    <div class="form-group">
                        <label style="display:block; margin-bottom:10px; font-weight:600; color:#2d3748;"><i
                                class="fas fa-clock"></i> เวลามาตรฐาน (ที่ตั้งไว้)</label>
                        <div style="display: flex; gap: 10px;">
                            <div style="flex: 1;">
                                <input type="number" name="estimate_day" value="<?= $d ?>" min="0"
                                    style="width:100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 12px;">
                                <small style="color: #718096; display: block; margin-top: 5px;">วัน</small>
                            </div>
                            <div style="flex: 1;">
                                <input type="number" name="estimate_hour" value="<?= $h ?>" min="0" max="23"
                                    style="width:100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 12px;">
                                <small style="color: #718096; display: block; margin-top: 5px;">ชั่วโมง</small>
                            </div>
                            <div style="flex: 1;">
                                <input type="number" name="estimate_min" value="<?= $m ?>" min="0" max="59"
                                    style="width:100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 12px;">
                                <small style="color: #718096; display: block; margin-top: 5px;">นาที</small>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> บันทึกข้อมูลทั้งหมด
                    </button>
                </div>

            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Live update Active Mechanic Pills
        const mechCheckboxes = document.querySelectorAll('input[name="mechanic_ids[]"]');
        const activeWrapper = document.getElementById('active-mechanics-wrapper');
        const activeContainer = document.getElementById('active-mechanics-list');

        mechCheckboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                if (this.checked) {
                    // Check if pill already exists
                    let pill = activeContainer.querySelector(`.active-mech-pill[data-id="${this.value}"]`);
                    if (!pill) {
                        // Create new pill
                        pill = document.createElement('div');
                        pill.className = 'active-mech-pill';
                        pill.dataset.id = this.value;
                        pill.style.cssText = 'background: white; padding: 8px 14px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; color: #047857; border: 2px solid #a7f3d0; display: flex; align-items: center; gap: 6px;';
                        pill.innerHTML = `<span style="width: 8px; height: 8px; background: #10b981; border-radius: 50%; animation: pulse 2s infinite;"></span> ${this.dataset.name}`;
                        activeContainer.appendChild(pill);
                    } else {
                        pill.style.display = 'flex';
                    }
                } else {
                    // Remove pill
                    const pill = activeContainer.querySelector(`.active-mech-pill[data-id="${this.value}"]`);
                    if (pill) {
                        pill.remove();
                    }
                }

                // Toggle Wrapper Visibility
                if (activeContainer.children.length > 0) {
                    activeWrapper.style.display = 'block';
                } else {
                    activeWrapper.style.display = 'none';
                }
            });
        });

        // เปลี่ยนสี Select ตามสถานะที่เลือก
        const statusSelect = document.getElementById('statusSelect');
        function updateStatusStyle() {
            const colors = {
                'Waiting': '#f59e0b',
                'Fixing': '#4361ee',
                'Paused': '#ef4444',
                'Done': '#10b981'
            };
            statusSelect.style.color = colors[statusSelect.value];
        }
        statusSelect.addEventListener('change', updateStatusStyle);
        updateStatusStyle();

        // SweetAlert Confirmation
        document.querySelector('form').addEventListener('submit', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'ยืนยันการบันทึก?',
                text: "ข้อมูลการอัปเดตจะถูกบันทึกลงระบบทันที",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4361ee',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'ใช่, บันทึกข้อมูล',
                cancelButtonText: 'ยกเลิก',
                borderRadius: '15px'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submit();
                }
            });

        });

        // Show Success Alert for initial creation
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('msg') === 'created') {
            Swal.fire({
                icon: 'success',
                title: 'บันทึกสำเร็จ',
                text: 'เพิ่มงานซ่อมเรียบร้อยแล้ว',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                // Clear the msg param from URL without reloading
                window.history.replaceState(null, null, window.location.pathname + '?id=' + urlParams.get('id'));
            });
        }
    </script>
</body>

</html>