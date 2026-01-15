<?php
require_once 'assets/config/db.php';

// Handle Delete Request
if (isset($_GET['delete_job'])) {
    $id = $_GET['delete_job'];
    $stmt = $pdo->prepare("DELETE FROM jobs WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: index.php?msg=deleted");
    exit;
}

// Get Filter Parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$day = isset($_GET['day']) ? $_GET['day'] : ''; // Day Filter
$month = isset($_GET['month']) ? $_GET['month'] : date('n');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$view = isset($_GET['view']) ? $_GET['view'] : 'month';

// Base Query
if ($view === 'overdue') {
    $sql = "
        SELECT j.*, v.license_plate, v.owner_name, v.phone, v.model_year, 
               m.name as mechanic_name, m.avatar as mechanic_avatar,
        (
           SELECT GROUP_CONCAT(DISTINCT CONCAT(m2.id, '|', m2.name, '|', COALESCE(m2.avatar, '')) SEPARATOR ',')
           FROM job_mechanic_logs jml2
           JOIN mechanics m2 ON jml2.mechanic_id = m2.id
           WHERE jml2.job_id = j.id
        ) as mechanic_details,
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
        ) as total_seconds
        FROM jobs j
        JOIN vehicles v ON j.vehicle_id = v.id
        LEFT JOIN mechanics m ON j.mechanic_id = m.id
        WHERE j.status != 'Done'
    ";
    $params = [];
} else {
    $sql = "
        SELECT j.*, v.license_plate, v.owner_name, v.phone, v.model_year, 
               m.name as mechanic_name, m.avatar as mechanic_avatar,
        (
           SELECT GROUP_CONCAT(DISTINCT CONCAT(m2.id, '|', m2.name, '|', COALESCE(m2.avatar, '')) SEPARATOR ',')
           FROM job_mechanic_logs jml2
           JOIN mechanics m2 ON jml2.mechanic_id = m2.id
           WHERE jml2.job_id = j.id
        ) as mechanic_details,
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
        ) as total_seconds
        FROM jobs j
        JOIN vehicles v ON j.vehicle_id = v.id
        LEFT JOIN mechanics m ON j.mechanic_id = m.id
        WHERE MONTH(j.received_at) = :month
        AND YEAR(j.received_at) = :year
    ";
    $params = ['month' => $month, 'year' => $year];

    // Add Day Filter
    if (!empty($day)) {
        $sql .= " AND DAY(j.received_at) = :day";
        $params['day'] = $day;
    }
}

// Add Search Condition if exists
if (!empty($search)) {
    $sql .= " AND (
        v.license_plate LIKE :search OR
        v.owner_name LIKE :search OR
        v.phone LIKE :search OR
        v.model_year LIKE :search OR
        j.symptoms LIKE :search OR
        m.name LIKE :search
    )";
    $params['search'] = "%$search%";
}

$sql .= " ORDER BY CASE
    WHEN j.status = 'Fixing' THEN 1
    WHEN j.status = 'Paused' THEN 2
    WHEN j.status = 'Waiting' THEN 3
    ELSE 4
END, j.received_at DESC";

// Execute
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$waiting = array_filter($jobs, fn($j) => trim(strtolower($j['status'])) == 'waiting');
$fixing = array_filter($jobs, fn($j) => trim(strtolower($j['status'])) == 'fixing');
$paused = array_filter($jobs, fn($j) => trim(strtolower($j['status'])) == 'paused');
$done = array_filter($jobs, fn($j) => trim(strtolower($j['status'])) == 'done');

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
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BYD Pride Auto | Service Board</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        :root {
            /* Premium Palette */
            --bg-body: #f3f4f6;
            --primary: #1e293b;
            --accent-blue: #3b82f6;
            --accent-orange: #f59e0b;
            --accent-green: #10b981;

            --glass-bg: rgba(255, 255, 255, 0.7);
            --glass-border: 1px solid rgba(255, 255, 255, 0.5);
            --glass-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.1);

            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            --card-hover-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        body {
            font-family: 'Sarabun', sans-serif;
            background: #eef2f6;
            background-image:
                radial-gradient(at 0% 0%, hsla(210, 100%, 96%, 1) 0, transparent 50%),
                radial-gradient(at 50% 100%, hsla(200, 100%, 96%, 1) 0, transparent 50%);
            margin: 0;
            color: #1e293b;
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

        /* --- Header --- */
        .header {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.6);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        }

        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand-box {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: white;
            box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.5);
        }

        .brand-text h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #1e293b 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        .brand-text p {
            margin: 0;
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .btn-new {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: white;
            padding: 10px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            box-shadow: 0 4px 15px -3px rgba(37, 99, 235, 0.4);
            font-size: 0.95rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .btn-new:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.4);
        }

        /* --- Board --- */
        .board-container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 40px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            align-items: start;
        }

        .column {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 20px;
            min-height: 80vh;
            display: flex;
            flex-direction: column;
            gap: 15px;
            border: 1px solid rgba(255, 255, 255, 0.6);
        }

        .col-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 2px solid rgba(0, 0, 0, 0.03);
        }

        .col-title {
            font-size: 1.1rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .count-badge {
            background: white;
            color: #64748b;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: 0.85rem;
            font-weight: 700;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        }

        /* Column Specifics */
        .waiting .col-title {
            color: #ea580c;
        }

        .fixing .col-title {
            color: #2563eb;
        }

        .done .col-title {
            color: #059669;
        }

        .waiting {
            background: linear-gradient(180deg, rgba(255, 247, 237, 0.6) 0%, rgba(255, 255, 255, 0.4) 100%);
        }

        .fixing {
            background: linear-gradient(180deg, rgba(239, 246, 255, 0.6) 0%, rgba(255, 255, 255, 0.4) 100%);
        }

        .done {
            background: linear-gradient(180deg, rgba(236, 253, 245, 0.6) 0%, rgba(255, 255, 255, 0.4) 100%);
        }

        /* --- Cards --- */
        .job-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(226, 232, 240, 0.8);
            animation: fadeIn 0.5s ease-out backwards;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .job-card:hover {
            transform: translateY(-4px) scale(1.01);
            box-shadow: var(--card-hover-shadow);
            border-color: #cbd5e1;
            z-index: 10;
        }

        /* Status Indicators on Card */
        .job-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
        }

        .waiting .job-card::before {
            background: var(--accent-orange);
        }

        .fixing .job-card::before {
            background: var(--accent-blue);
        }

        .done .job-card::before {
            background: var(--accent-green);
        }

        .card-top {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .plate-box {
            font-size: 1.5rem;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 4px;
            letter-spacing: -0.5px;
        }

        .model-box {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 16px;
        }

        .symptom-box {
            background: #f8fafc;
            padding: 12px;
            border-radius: 10px;
            font-size: 0.9rem;
            color: #475569;
            margin-bottom: 16px;
            line-height: 1.6;
            border: 1px solid #f1f5f9;
        }

        :root {
            /* Dashboard Theme Variables */
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            --card-bg: rgba(255, 255, 255, 0.95);
            --glass-border: 1px solid rgba(255, 255, 255, 0.5);
            --shadow-soft: 0 10px 40px rgba(0, 0, 0, 0.05);
            --shadow-hover: 0 20px 50px rgba(0, 0, 0, 0.1);

            --status-waiting: #f59e0b;
            --status-fixing: #3b82f6;
            --status-done: #10b981;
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
            color: #2d3436;
            min-height: 100vh;
        }

        /* Ambient Texture */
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

        /* --- Header --- */
        .header {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            padding: 12px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1300px;
            margin: 0 auto;
            padding: 0 20px;
            gap: 20px;
        }

        .logo-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .brand-box {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-right: auto;
            /* Push everything else to the right, but filters will override this with flex */
            flex-shrink: 0;
        }

        .brand-text h1 {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 800;
            color: #1e293b;
            line-height: 1.5;
        }

        .brand-text p {
            margin: 0;
            color: #64748b;
            font-size: 0.75rem;
            font-weight: 500;
        }

        /* --- Form Elements --- */
        .search-form {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-grow: 1;
            justify-content: flex-end;
            /* Align group to the right next to button */
        }

        .form-select {
            font-family: inherit;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 8px 12px;
            font-size: 0.9rem;
            color: #475569;
            background: #fff;
            transition: all 0.2s;
            height: 40px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
            min-width: 140px;
        }

        .search-wrapper {
            position: relative;
            /* margin-left: auto; Removed to bring elements closer */
        }

        .search-input {
            font-family: inherit;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 8px 16px 8px 36px;
            /* Space for icon */
            font-size: 0.9rem;
            color: #475569;
            background: #fff;
            transition: all 0.2s;
            height: 40px;
            width: 280px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
        }

        .search-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            pointer-events: none;
            /* Icon only decorative */
        }

        /* Move icon to left as per image */
        .search-icon-left {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            pointer-events: none;
        }

        .form-select:focus,
        .search-input:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .btn-new {
            background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);
            color: white;
            padding: 0 20px;
            height: 40px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
            border: none;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .btn-new:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 15px rgba(79, 70, 229, 0.4);
        }

        @media (max-width: 1024px) {
            .header-content {
                flex-direction: column;
                align-items: stretch;
                gap: 15px;
            }

            .search-form {
                flex-direction: column;
                width: 100%;
                align-items: stretch;
            }

            .brand-box {
                margin-right: 0;
                justify-content: center;
            }

            .search-wrapper {
                margin-left: 0;
                width: 100%;
            }

            .search-input {
                width: 100%;
            }

            .btn-new {
                justify-content: center;
            }

            .btn-search-action {
                width: 100%;
            }
        }

        .btn-overdue {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
            padding: 0 16px;
            height: 40px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
            white-space: nowrap;
            font-family: inherit;
        }

        .btn-overdue:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 15px rgba(245, 158, 11, 0.4);
        }

        .btn-overdue:disabled {
            opacity: 0.7;
            cursor: default;
            transform: none;
        }

        .btn-search-action {
            background: white;
            color: #64748b;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
            flex-shrink: 0;
        }

        .btn-search-action:hover {
            background: #f8fafc;
            color: #4f46e5;
            border-color: #cbd5e0;
            transform: translateY(-1px);
        }

        /* --- Board Layout --- */
        .board-container {
            max-width: 1100px;
            /* Reduced from 1400px to make blocks smaller */
            margin: 30px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            align-items: start;
        }

        .column {
            background: #ffffff;
            border-radius: 12px;
            /* Slightly less rounded */
            padding: 0;
            /* Remove padding to let header sit flush if needed, or manage via inner */
            min-height: 500px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: none;
            position: relative;
            overflow: hidden;
        }

        /* Top Accents - thick colored line */
        .column::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            z-index: 1;
        }

        .waiting::before {
            background: #f97316;
        }

        /* Orange */
        .fixing::before {
            background: #3b82f6;
        }

        /* Blue */
        .done::before {
            background: #10b981;
        }

        /* Green */

        .col-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 20px 15px 20px;
            border-bottom: 1px dashed #e2e8f0;
            background: #fff;
        }

        .col-title {
            font-size: 1rem;
            font-weight: 700;
            color: #334155;
            display: flex;
            align-items: center;
            gap: 8px;
            text-transform: uppercase;
        }

        /* Color the icons/text in header specifically */
        .waiting .col-title {
            color: #ea580c;
        }

        .fixing .col-title {
            color: #2563eb;
        }

        .done .col-title {
            color: #059669;
        }

        .paused .col-title {
            color: #ef4444;
        }

        .paused::before {
            background: #ef4444;
        }

        .count-badge {
            background: #e2e8f0;
            color: #64748b;
            min-width: 24px;
            height: 24px;
            padding: 0 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 700;
        }

        /* Ambient Column Backgrounds - removed for crisp white look or very subtle */
        .waiting,
        .fixing,
        .done {
            background: #ffffff;
        }

        /* --- Cards --- */
        .job-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 16px;
            margin: 15px 15px 0 15px;
            /* Add margin since column has no padding */
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
            border: 1px solid #f1f5f9;
            transition: all 0.2s;
            position: relative;
            overflow: visible;
        }

        .job-card:last-child {
            margin-bottom: 20px;
        }

        .job-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            border-color: #cbd5e1;
        }

        .job-card::before {
            display: none;
        }

        /* ensure no side/top borders on card itself */

        .status-pill {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            display: inline-block;
            margin-bottom: 10px;
        }

        .waiting .status-pill {
            background: #ffedd5;
            color: #c2410c;
        }

        .fixing .status-pill {
            background: #dbeafe;
            color: #1e40af;
        }

        .done .status-pill {
            background: #dcfce7;
            color: #166534;
        }

        .card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            font-size: 0.8rem;
            color: #94a3b8;
        }

        .plate-box {
            font-size: 1.4rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 2px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .model-box {
            color: #64748b;
            font-size: 0.85rem;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
        }

        .symptom-box {
            background: #f8fafc;
            padding: 10px;
            border-radius: 8px;
            font-size: 0.85rem;
            color: #475569;
            margin-bottom: 12px;
            border: 1px solid #f1f5f9;
        }

        .mechanic-badge {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.8rem;
            color: #475569;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .card-btn {
            display: block;
            text-align: center;
            padding: 8px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
            transition: all 0.2s;
            width: 100%;
            background: #f1f5f9;
            color: #475569;
        }

        .card-btn:hover {
            background: #e2e8f0;
            color: #1e293b;
        }

        /* Done card specific button */
        .done .card-btn {
            background: #f0fdf4;
            color: #166534;
        }

        .done .card-btn:hover {
            background: #dcfce7;
        }

        /* Empty State */
        .empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            padding: 40px;
            text-align: center;
            color: #cbd5e1;
            margin-top: 60px;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            background: #f1f5f9;
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            color: #cbd5e1;
        }

        .empty-state p {
            margin: 0;
            font-weight: 500;
            font-size: 0.95rem;
        }

        @media (max-width: 1024px) {
            .board-container {
                grid-template-columns: 1fr;
                max-width: 500px;
            }

            .column {
                min-height: auto;
            }
        }
        }

        .header-content {
            flex-direction: column;
            gap: 15px;
        }

        .search-form {
            width: 100%;
            margin-right: 100px;
        }

        .search-input {
            width: 100%;
        }

        .hidden-job {
            display: none !important;
        }
        }
    </style>
</head>

<body>

    <header class="header">
        <div class="header-content">
            <div class="brand-box">
                <div class="logo-box">
                    <i class="fas fa-car"></i>
                </div>
                <div class="brand-text">
                    <h1>ศูนย์บริการ BYD Pride Auto</h1>
                    <p>ระบบติดตามงานซ่อมเรียลไทม์</p>
                </div>
            </div>

            <!-- Search & Filter Section -->
            <form method="GET" class="search-form">
                <!-- Day Filter -->
                <select name="day" onchange="this.form.submit()" class="form-select" style="min-width: 80px;">
                    <option value="">ทุกวัน</option>
                    <?php for ($d = 1; $d <= 31; $d++): ?>
                        <option value="<?= $d ?>" <?= $d == $day ? 'selected' : '' ?>><?= $d ?></option>
                    <?php endfor; ?>
                </select>
                <!-- Month Filter -->
                <select name="month" onchange="this.form.submit()" class="form-select">
                    <?php foreach ($thai_months as $k => $m): ?>
                        <option value="<?= $k ?>" <?= $k == $month ? 'selected' : '' ?>><?= $m ?></option>
                    <?php endforeach; ?>
                </select>

                <!-- Year Filter -->
                <select name="year" onchange="this.form.submit()" class="form-select">
                    <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                        <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y + 543 ?></option>
                    <?php endfor; ?>
                </select>

                <!-- Hidden Param: View -->
                <input type="hidden" name="view" id="viewParam" value="<?= htmlspecialchars($view) ?>">

                <!-- Overdue Button -->
                <?php if ($view === 'overdue'): ?>
                    <a href="index.php" class="btn-overdue"
                        style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3); text-decoration: none; justify-content: center;">
                        <i class="fas fa-calendar-alt"></i> กลับไปงานปัจจุบัน
                    </a>
                <?php else: ?>
                    <button type="button"
                        onclick="document.getElementById('viewParam').value='overdue'; this.form.submit();"
                        class="btn-overdue">
                        <i class="fas fa-history"></i> งานที่ค้างอยู่
                    </button>
                <?php endif; ?>


                <!-- Search Input -->
                <div class="search-wrapper">
                    <i class="fas fa-search search-icon-left"></i>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="ค้นหา..."
                        class="search-input">
                </div>
                <button type="submit" class="btn-search-action">
                    <i class="fas fa-search"></i>
                </button>
            </form>

            <a href="jobs/create.php" class="btn-new">
                <i class="fas fa-plus"></i>
                <span>เปิดงานซ่อมใหม่</span>
            </a>
        </div>
    </header>

    <main class="board-container">

        <!-- WAITING -->
        <div class="column waiting">
            <div class="col-header">
                <div class="col-title">
                    <i class="far fa-clock"></i> รอคิวซ่อม (Waiting)
                </div>
                <div class="count-badge"><?= count($waiting) ?></div>
            </div>

            <?php if (empty($waiting)): ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <p>ไม่มีงานรอคิวซ่อม</p>
                </div>
            <?php endif; ?>

            <?php
            $waiting_limit = 5;
            $waiting_count = count($waiting);
            // $display_waiting = array_slice($waiting, 0, $waiting_limit); // OLD LOGIC
            // New logic: loop all, hide excessive
            $w_index = 0;
            foreach ($waiting as $job):
                $is_hidden = $w_index >= $waiting_limit;
                $w_index++;
                ?>
                <!-- Job Card -->
                <div class="job-card <?= $is_hidden ? 'hidden-job hidden-waiting' : '' ?>">
                    <div class="card-top">
                        <span class="status-pill">
                            <i class="far fa-clock"></i> รอคิวซ่อม
                        </span>
                        <span>
                            <?= date('H:i', strtotime($job['received_at'])) ?> น.
                        </span>
                    </div>

                    <div class="plate-box">
                        <?= htmlspecialchars($job['license_plate']) ?>
                    </div>

                    <div class="model-box">
                        <i class="fas fa-car-side"></i>
                        <?= htmlspecialchars($job['model_year']) ?>
                    </div>

                    <?php
                    $est_time = !empty($job['estimate_time']) ? $job['estimate_time'] : ($job['standard_time'] ?? 0);
                    if ($est_time > 0):
                        $sd = floor($est_time / 1440);
                        $sh = floor(($est_time % 1440) / 60);
                        $sm = $est_time % 60;
                        ?>
                        <div
                            style="font-size: 0.75rem; color: #64748b; margin-top: 5px; background: #f8fafc; padding: 4px 8px; border-radius: 6px; border: 1px dashed #cbd5e0;">
                            <i class="fas fa-stopwatch" style="color: #a0aec0;"></i> เวลามาตรฐาน:
                            <strong>
                                <?= $sd > 0 ? "{$sd} วัน " : "" ?>
                                <?= $sh > 0 ? "{$sh} ชม. " : "" ?>
                                <?= $sm > 0 ? "{$sm} น." : "" ?>
                            </strong>
                        </div>
                    <?php endif; ?>

                    <div class="symptom-box"
                        style="padding: 6px 10px; font-size: 0.85rem; opacity: 0.9; background: linear-gradient(135deg, #eef2ff 0%, #faf5ff 100%); border: 1px solid #c7d2fe; border-radius: 8px; margin-top: 8px;">
                        <i class="fas fa-tag" style="color: #6366f1; margin-right: 5px; font-size: 0.85rem;"></i>
                        <?= !empty($job['job_type']) ? htmlspecialchars($job['job_type']) : 'ไม่ระบุประเภท' ?>
                    </div>

                    <div class="mechanic-badge-group" style="display: flex; align-items: center; margin-top: 8px; min-height: 32px;">
                            <?php
                            $mechs = [];
                            if (!empty($job['mechanic_details'])) {
                                foreach (explode(',', $job['mechanic_details']) as $m_str) {
                                    $parts = explode('|', $m_str);
                                    if (count($parts) >= 2)
                                        $mechs[] = ['id' => $parts[0], 'name' => $parts[1], 'avatar' => $parts[2] ?? ''];
                                }
                            } elseif (!empty($job['mechanic_name'])) {
                                $mechs[] = ['id' => $job['mechanic_id'], 'name' => $job['mechanic_name'], 'avatar' => $job['mechanic_avatar'] ?? ''];
                            }

                            if (empty($mechs)): ?>
                                     <div style="font-size: 0.85rem; color: #94a3b8; display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-user-slash"></i> ยังไม่ระบุช่าง
                                     </div>
                            <?php else: ?>
                                    <div style="display: flex; align-items: center;">
                                        <?php foreach ($mechs as $i => $m):
                                            $zIndex = 10 - $i;
                                            $margin = $i > 0 ? '-10px' : '0';
                                            ?>
                                                <div title="<?= htmlspecialchars($m['name']) ?>" 
                                                     style="width: 32px; height: 32px; border-radius: 50%; border: 2px solid white; background: #e2e8f0; overflow: hidden; z-index: <?= $zIndex ?>; margin-left: <?= $margin ?>; flex-shrink: 0; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(0,0,0,0.1);">
                                                    <?php if (!empty($m['avatar'])): ?>
                                                            <img src="uploads/mechanics/<?= htmlspecialchars($m['avatar']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                                    <?php else: ?>
                                                            <span style="font-size: 10px; font-weight: bold; color: #64748b;"><?= mb_substr($m['name'], 0, 1) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if (count($mechs) == 1): ?>
                                            <span style="margin-left: 8px; font-size: 0.85rem; font-weight: 500; color: #475569;"><?= htmlspecialchars($mechs[0]['name']) ?></span>
                                    <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <div style="display: flex; gap: 8px;">
                            <a href="jobs/update.php?id=<?= $job['id'] ?>" class="card-btn" style="flex-grow: 1;">
                                ดูรายละเอียด
                            </a>
                            <a href="#" class="card-btn"
                                style="width: 40px; display: flex; align-items: center; justify-content: center; background: #fee2e2; color: #ef4444;"
                                onclick="confirmDelete(<?= $job['id'] ?>); return false;">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </div>
                    </div>
            <?php endforeach; ?>

            <?php if ($waiting_count > $waiting_limit): ?>
                    <div style="text-align: center; padding: 16px;">
                        <button onclick="toggleJobs('waiting', this)"
                            style="background: linear-gradient(135deg, #f59e0b 0%, #dc2626 100%); color: white; padding: 12px 24px; border-radius: 12px; border: none; font-weight: 600; cursor: pointer; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3); transition: all 0.3s ease; width: 100%;"
                            onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(245, 158, 11, 0.4)';"
                            onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(245, 158, 11, 0.3)';">
                            <i class="fas fa-eye"></i> ดูทั้งหมด (<?= $waiting_count ?> งาน)
                        </button>
                        <!-- Old link logic removed as requested -->
                    </div>
            <?php endif; ?>
        </div>

        <!-- FIXING -->
        <div class="column fixing">
            <div class="col-header">
                <div class="col-title">
                    <i class="fas fa-wrench"></i> กำลังซ่อม (Fixing)
                </div>
                <div class="count-badge"><?= count($fixing) ?></div>
            </div>

            <?php if (empty($fixing)): ?>
                    <div class="empty-state">
                        <i class="fas fa-wrench"></i>
                        <p>ไม่มีงานที่กำลังซ่อม</p>
                    </div>
            <?php endif; ?>

            <?php
            $f_limit = 5;
            $f_count = count($fixing);
            $f_index = 0;
            foreach ($fixing as $job):
                $is_hidden = $f_index >= $f_limit;
                $f_index++;
                ?>
                    <!-- Job Card -->
                    <div class="job-card <?= $is_hidden ? 'hidden-job hidden-fixing' : '' ?>">
                        <div class="card-top">
                            <span class="status-pill"
                                style="<?= strtolower($job['status']) == 'paused' ? 'background:#fee2e2; color:#ef4444;' : '' ?>">
                                <i
                                    class="fas <?= strtolower($job['status']) == 'paused' ? 'fa-pause-circle' : 'fa-wrench' ?>"></i>
                                <?= strtolower($job['status']) == 'paused' ? 'พักงาน' : 'กำลังซ่อม' ?>
                            </span>
                            <span>
                                <?= date('H:i', strtotime($job['received_at'])) ?> น.
                            </span>
                        </div>

                        <div class="plate-box">
                            <?= htmlspecialchars($job['license_plate']) ?>
                        </div>

                        <div class="model-box">
                            <i class="fas fa-car-side"></i>
                            <?= htmlspecialchars($job['model_year']) ?>
                        </div>

                        <?php
                        $est_time = !empty($job['estimate_time']) ? $job['estimate_time'] : ($job['standard_time'] ?? 0);
                        if ($est_time > 0):
                            $sd = floor($est_time / 1440);
                            $sh = floor(($est_time % 1440) / 60);
                            $sm = $est_time % 60;
                            ?>
                                <div
                                    style="font-size: 0.75rem; color: #64748b; margin-top: 5px; background: #f8fafc; padding: 4px 8px; border-radius: 6px; border: 1px dashed #cbd5e0;">
                                    <i class="fas fa-stopwatch" style="color: #a0aec0;"></i> เวลามาตรฐาน:
                                    <strong>
                                        <?= $sd > 0 ? "{$sd} วัน " : "" ?>
                                        <?= $sh > 0 ? "{$sh} ชม. " : "" ?>
                                        <?= $sm > 0 ? "{$sm} น." : "" ?>
                                    </strong>
                                </div>
                        <?php endif; ?>

                        <div class="symptom-box"
                            style="padding: 6px 10px; font-size: 0.85rem; opacity: 0.9; background: linear-gradient(135deg, #eef2ff 0%, #faf5ff 100%); border: 1px solid #c7d2fe; border-radius: 8px; margin-top: 8px;">
                            <i class="fas fa-tag" style="color: #6366f1; margin-right: 5px; font-size: 0.85rem;"></i>
                            <?= !empty($job['job_type']) ? htmlspecialchars($job['job_type']) : 'ไม่ระบุประเภท' ?>
                        </div>

                        <div class="mechanic-badge-group" style="display: flex; align-items: center; margin-top: 8px; min-height: 32px;">
                            <?php
                            $mechs = [];
                            if (!empty($job['mechanic_details'])) {
                                foreach (explode(',', $job['mechanic_details']) as $m_str) {
                                    $parts = explode('|', $m_str);
                                    if (count($parts) >= 2)
                                        $mechs[] = ['id' => $parts[0], 'name' => $parts[1], 'avatar' => $parts[2] ?? ''];
                                }
                            } elseif (!empty($job['mechanic_name'])) {
                                $mechs[] = ['id' => $job['mechanic_id'], 'name' => $job['mechanic_name'], 'avatar' => $job['mechanic_avatar'] ?? ''];
                            }

                            if (empty($mechs)): ?>
                                     <div style="font-size: 0.85rem; color: #94a3b8; display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-user-slash"></i> ยังไม่ระบุช่าง
                                     </div>
                            <?php else: ?>
                                    <div style="display: flex; align-items: center;">
                                        <?php foreach ($mechs as $i => $m):
                                            $zIndex = 10 - $i;
                                            $margin = $i > 0 ? '-10px' : '0';
                                            ?>
                                                <div title="<?= htmlspecialchars($m['name']) ?>" 
                                                     style="width: 32px; height: 32px; border-radius: 50%; border: 2px solid white; background: #e2e8f0; overflow: hidden; z-index: <?= $zIndex ?>; margin-left: <?= $margin ?>; flex-shrink: 0; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(0,0,0,0.1);">
                                                    <?php if (!empty($m['avatar'])): ?>
                                                            <img src="uploads/mechanics/<?= htmlspecialchars($m['avatar']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                                    <?php else: ?>
                                                            <span style="font-size: 10px; font-weight: bold; color: #64748b;"><?= mb_substr($m['name'], 0, 1) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if (count($mechs) == 1): ?>
                                            <span style="margin-left: 8px; font-size: 0.85rem; font-weight: 500; color: #475569;"><?= htmlspecialchars($mechs[0]['name']) ?></span>
                                    <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <div style="display: flex; gap: 8px;">
                            <a href="jobs/update.php?id=<?= $job['id'] ?>" class="card-btn" style="flex-grow: 1;">
                                ติดตามงานซ่อม
                            </a>
                            <a href="#" class="card-btn"
                                style="width: 40px; display: flex; align-items: center; justify-content: center; background: #fee2e2; color: #ef4444;"
                                onclick="confirmDelete(<?= $job['id'] ?>); return false;">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </div>
                    </div>
            <?php endforeach; ?>
            <?php if ($f_count > $f_limit): ?>
                    <div style="text-align: center; padding: 16px;">
                        <button onclick="toggleJobs('fixing', this)"
                            style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; padding: 12px 24px; border-radius: 12px; border: none; font-weight: 600; cursor: pointer; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3); transition: all 0.3s ease; width: 100%;"
                            onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(59, 130, 246, 0.4)';"
                            onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(59, 130, 246, 0.3)';">
                            <i class="fas fa-eye"></i> ดูทั้งหมด (<?= $f_count ?> งาน)
                        </button>
                    </div>
            <?php endif; ?>
        </div>

        <!-- PAUSED -->
        <div class="column paused">
            <div class="col-header">
                <div class="col-title">
                    <i class="fas fa-pause-circle"></i> พักงาน (Paused)
                </div>
                <div class="count-badge"><?= count($paused) ?></div>
            </div>

            <?php if (empty($paused)): ?>
                    <div class="empty-state">
                        <i class="fas fa-pause-circle"></i>
                        <p>ไม่มีงานที่พักไว้</p>
                    </div>
            <?php endif; ?>

            <?php
            $p_limit = 5;
            $p_count = count($paused);
            $p_index = 0;
            foreach ($paused as $job):
                $is_hidden = $p_index >= $p_limit;
                $p_index++;
                ?>
                    <!-- Job Card -->
                    <div class="job-card <?= $is_hidden ? 'hidden-job hidden-paused' : '' ?>">
                        <div class="card-top">
                            <span class="status-pill" style="background:#fee2e2; color:#ef4444;">
                                <i class="fas fa-pause-circle"></i> พักงาน
                            </span>
                            <span>
                                <?= date('H:i', strtotime($job['received_at'])) ?> น.
                            </span>
                        </div>

                        <div class="plate-box">
                            <?= htmlspecialchars($job['license_plate']) ?>
                        </div>

                        <div class="model-box">
                            <i class="fas fa-car-side"></i>
                            <?= htmlspecialchars($job['model_year']) ?>
                        </div>

                        <?php
                        $est_time = !empty($job['estimate_time']) ? $job['estimate_time'] : ($job['standard_time'] ?? 0);
                        if ($est_time > 0):
                            $sd = floor($est_time / 1440);
                            $sh = floor(($est_time % 1440) / 60);
                            $sm = $est_time % 60;
                            ?>
                                <div
                                    style="font-size: 0.75rem; color: #64748b; margin-top: 5px; background: #f8fafc; padding: 4px 8px; border-radius: 6px; border: 1px dashed #cbd5e0;">
                                    <i class="fas fa-stopwatch" style="color: #a0aec0;"></i> เวลามาตรฐาน:
                                    <strong>
                                        <?= $sd > 0 ? "{$sd} วัน " : "" ?>
                                        <?= $sh > 0 ? "{$sh} ชม. " : "" ?>
                                        <?= $sm > 0 ? "{$sm} น." : "" ?>
                                    </strong>
                                </div>
                        <?php endif; ?>

                        <div class="symptom-box"
                            style="padding: 6px 10px; font-size: 0.85rem; opacity: 0.9; background: linear-gradient(135deg, #eef2ff 0%, #faf5ff 100%); border: 1px solid #c7d2fe; border-radius: 8px; margin-top: 8px;">
                            <i class="fas fa-tag" style="color: #6366f1; margin-right: 5px; font-size: 0.85rem;"></i>
                            <?= !empty($job['job_type']) ? htmlspecialchars($job['job_type']) : 'ไม่ระบุประเภท' ?>
                        </div>

                        <div class="mechanic-badge-group" style="display: flex; align-items: center; margin-top: 8px; min-height: 32px;">
                            <?php
                            $mechs = [];
                            if (!empty($job['mechanic_details'])) {
                                foreach (explode(',', $job['mechanic_details']) as $m_str) {
                                    $parts = explode('|', $m_str);
                                    if (count($parts) >= 2)
                                        $mechs[] = ['id' => $parts[0], 'name' => $parts[1], 'avatar' => $parts[2] ?? ''];
                                }
                            } elseif (!empty($job['mechanic_name'])) {
                                $mechs[] = ['id' => $job['mechanic_id'], 'name' => $job['mechanic_name'], 'avatar' => $job['mechanic_avatar'] ?? ''];
                            }

                            if (empty($mechs)): ?>
                                     <div style="font-size: 0.85rem; color: #94a3b8; display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-user-slash"></i> ยังไม่ระบุช่าง
                                     </div>
                            <?php else: ?>
                                    <div style="display: flex; align-items: center;">
                                        <?php foreach ($mechs as $i => $m):
                                            $zIndex = 10 - $i;
                                            $margin = $i > 0 ? '-10px' : '0';
                                            ?>
                                                <div title="<?= htmlspecialchars($m['name']) ?>" 
                                                     style="width: 32px; height: 32px; border-radius: 50%; border: 2px solid white; background: #e2e8f0; overflow: hidden; z-index: <?= $zIndex ?>; margin-left: <?= $margin ?>; flex-shrink: 0; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(0,0,0,0.1);">
                                                    <?php if (!empty($m['avatar'])): ?>
                                                            <img src="uploads/mechanics/<?= htmlspecialchars($m['avatar']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                                    <?php else: ?>
                                                            <span style="font-size: 10px; font-weight: bold; color: #64748b;"><?= mb_substr($m['name'], 0, 1) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if (count($mechs) == 1): ?>
                                            <span style="margin-left: 8px; font-size: 0.85rem; font-weight: 500; color: #475569;"><?= htmlspecialchars($mechs[0]['name']) ?></span>
                                    <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <div style="display: flex; gap: 8px;">
                            <a href="jobs/update.php?id=<?= $job['id'] ?>" class="card-btn"
                                style="flex-grow: 1; background: #fee2e2; color: #ef4444; border: 1px solid #fecaca;">
                                จัดการงานต่อ
                            </a>
                            <a href="#" class="card-btn"
                                style="width: 40px; display: flex; align-items: center; justify-content: center; background: #fee2e2; color: #ef4444;"
                                onclick="confirmDelete(<?= $job['id'] ?>); return false;">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </div>
                    </div>
            <?php endforeach; ?>
            <?php if ($p_count > $p_limit): ?>
                    <div style="text-align: center; padding: 16px;">
                        <button onclick="toggleJobs('paused', this)"
                            style="background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%); color: white; padding: 12px 24px; border-radius: 12px; border: none; font-weight: 600; cursor: pointer; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3); transition: all 0.3s ease; width: 100%;"
                            onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(239, 68, 68, 0.4)';"
                            onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(239, 68, 68, 0.3)';">
                            <i class="fas fa-eye"></i> ดูทั้งหมด (<?= $p_count ?> งาน)
                        </button>
                    </div>
            <?php endif; ?>
        </div>

        <!-- DONE -->
        <div class="column done">
            <div class="col-header">
                <div class="col-title">
                    <i class="fas fa-check-double"></i> ซ่อมเสร็จสิ้น (Done)
                </div>
                <div class="count-badge"><?= count($done) ?></div>
            </div>

            <?php
            $d_limit = 5;
            $d_count = count($done);
            $d_index = 0;
            // foreach (array_slice($done, 0, 5) as $job):  // OLD
            foreach ($done as $job):
                $is_hidden = $d_index >= $d_limit;
                $d_index++;
                ?>
                    <!-- Job Card -->
                    <div class="job-card <?= $is_hidden ? 'hidden-job hidden-done' : '' ?>">
                        <div class="card-top">
                            <span class="status-pill">
                                <i class="fas fa-check-circle"></i> เสร็จสิ้น
                            </span>
                            <span>
                                <?= date('H:i', strtotime($job['received_at'])) ?> น.
                            </span>
                        </div>

                        <div class="plate-box">
                            <i class="fas fa-check" style="color: #10b981; font-size: 0.7em; margin-right: 5px;"></i>
                            <?= htmlspecialchars($job['license_plate']) ?>
                        </div>

                        <div class="model-box">
                            <i class="fas fa-car"></i> <?= htmlspecialchars($job['model_year']) ?>
                        </div>

                        <?php
                        // Calculate time using total_seconds from DB (Standardized)
                        $disp_seconds = isset($job['total_seconds']) ? (int) $job['total_seconds'] : 0;

                        if ($job['status'] == 'Waiting' || $job['status'] == 'Pending') {
                            $disp_seconds = 0;
                        }

                        // Floor to minute for display consistency
                        if ($disp_seconds >= 60) {
                            $disp_seconds = floor($disp_seconds / 60) * 60;
                        }

                        $disp_seconds = max(0, $disp_seconds);

                        // Standard Time comparison
                        $std_minutes = !empty($job['estimate_time']) ? $job['estimate_time'] : 0;
                        $std_seconds = $std_minutes * 60;

                        if ($disp_seconds > 0):
                            $h = floor($disp_seconds / 3600);
                            $m = floor(($disp_seconds % 3600) / 60);

                            $is_over = ($std_seconds > 0 && $disp_seconds > $std_seconds);
                            ?>
                                <div
                                    style="font-size: 0.8rem; color: #64748b; margin-top: 5px; display: flex; flex-direction: column; gap: 3px;">
                                    <div style="display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-stopwatch"></i> ใช้เวลา:
                                        <span style="<?= $is_over ? 'color: #ef4444; font-weight: bold;' : 'color: #10b981;' ?>">
                                            <?= $h ?> ชม. <?= $m ?> นาที
                                        </span>
                                    </div>
                                    <?php if ($std_minutes > 0):
                                        $sd = floor($std_minutes / 1440);
                                        $sh = floor(($std_minutes % 1440) / 60);
                                        $sm = $std_minutes % 60;
                                        ?>
                                            <div style="font-size: 0.7rem; color: #94a3b8;">
                                                (มาตรฐาน:
                                                <?= $sd > 0 ? "{$sd} วัน " : "" ?>                         <?= $sh > 0 ? "{$sh} ชม." : "" ?>
                                                <?= $sm > 0 ? " {$sm} น." : "" ?>)
                                            </div>
                                    <?php endif; ?>
                                </div>
                        <?php endif; ?>

                        <div class="symptom-box"
                            style="padding: 6px 10px; font-size: 0.85rem; opacity: 0.9; background: linear-gradient(135deg, #eef2ff 0%, #faf5ff 100%); border: 1px solid #c7d2fe; border-radius: 8px; margin-top: 8px;">
                            <i class="fas fa-tag" style="color: #6366f1; margin-right: 5px; font-size: 0.85rem;"></i>
                            <?= !empty($job['job_type']) ? htmlspecialchars($job['job_type']) : 'ไม่ระบุประเภท' ?>
                        </div>

                        <div class="mechanic-badge-group" style="display: flex; align-items: center; margin-top: 8px; min-height: 32px;">
                            <?php
                            $mechs = [];
                            if (!empty($job['mechanic_details'])) {
                                foreach (explode(',', $job['mechanic_details']) as $m_str) {
                                    $parts = explode('|', $m_str);
                                    if (count($parts) >= 2)
                                        $mechs[] = ['id' => $parts[0], 'name' => $parts[1], 'avatar' => $parts[2] ?? ''];
                                }
                            } elseif (!empty($job['mechanic_name'])) {
                                $mechs[] = ['id' => $job['mechanic_id'], 'name' => $job['mechanic_name'], 'avatar' => $job['mechanic_avatar'] ?? ''];
                            }

                            if (empty($mechs)): ?>
                                     <div style="font-size: 0.85rem; color: #94a3b8; display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-user-slash"></i> ยังไม่ระบุช่าง
                                     </div>
                            <?php else: ?>
                                    <div style="display: flex; align-items: center;">
                                        <?php foreach ($mechs as $i => $m):
                                            $zIndex = 10 - $i;
                                            $margin = $i > 0 ? '-10px' : '0';
                                            ?>
                                                <div title="<?= htmlspecialchars($m['name']) ?>" 
                                                     style="width: 32px; height: 32px; border-radius: 50%; border: 2px solid white; background: #e2e8f0; overflow: hidden; z-index: <?= $zIndex ?>; margin-left: <?= $margin ?>; flex-shrink: 0; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(0,0,0,0.1);">
                                                    <?php if (!empty($m['avatar'])): ?>
                                                            <img src="uploads/mechanics/<?= htmlspecialchars($m['avatar']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                                    <?php else: ?>
                                                            <span style="font-size: 10px; font-weight: bold; color: #64748b;"><?= mb_substr($m['name'], 0, 1) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if (count($mechs) == 1): ?>
                                            <span style="margin-left: 8px; font-size: 0.85rem; font-weight: 500; color: #475569;"><?= htmlspecialchars($mechs[0]['name']) ?></span>
                                    <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <div style="display: flex; gap: 8px;">
                            <a href="jobs/update.php?id=<?= $job['id'] ?>" class="card-btn" style="flex-grow: 1;">
                                ดูใบเสร็จ / ส่งมอบ
                            </a>
                            <a href="#" class="card-btn"
                                style="width: 40px; display: flex; align-items: center; justify-content: center; background: #fee2e2; color: #ef4444;"
                                onclick="confirmDelete(<?= $job['id'] ?>); return false;">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </div>
                    </div>
            <?php endforeach; ?>

            <?php if ($d_count > $d_limit): ?>
                    <div style="text-align: center; padding: 16px;">
                        <button onclick="toggleJobs('done', this)"
                            style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 12px 24px; border-radius: 12px; border: none; font-weight: 600; cursor: pointer; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); transition: all 0.3s ease; width: 100%;"
                            onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(16, 185, 129, 0.4)';"
                            onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(16, 185, 129, 0.3)';">
                            <i class="fas fa-eye"></i> ดูทั้งหมด (<?= $d_count ?> งาน)
                        </button>
                    </div>
            <?php endif; ?>
        </div>

    </main>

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
            const split = urlParams.get('split');
            const count = urlParams.get('count');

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
                text: 'อัปเดตข้อมูลงานซ่อมเรียบร้อยแล้ว',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.history.replaceState(null, null, window.location.pathname);
            });
        } else if (msg === 'deleted') {
            Swal.fire({
                icon: 'success',
                title: 'ลบข้อมูลสำเร็จ',
                text: 'ลบข้อมูลงานซ่อมเรียบร้อยแล้ว',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.history.replaceState(null, null, window.location.pathname);
            });
        }

        function confirmDelete(id) {
            Swal.fire({
                title: 'ยืนยันการลบ?',
                text: "คุณต้องการลบงานซ่อมนี้ใช่หรือไม่? การกระทำนี้ไม่สามารถย้อนกลับได้!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'ใช่, ลบเลย!',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `?delete_job=${id}`;
                }
            })
        }

        function toggleJobs(status, btn) {
            const hiddenJobs = document.querySelectorAll('.hidden-' + status);
            hiddenJobs.forEach(job => {
                job.classList.remove('hidden-job');
                job.classList.add('animate-fade-in'); // Optional animation class if defined, or just show
                // Simple fade in effect
                job.style.opacity = 0;
                setTimeout(() => {
                    job.style.transition = 'opacity 0.5s';
                    job.style.opacity = 1;
                }, 10);
            });
            btn.closest('div').style.display = 'none';
        }
    </script>
</body>

</html>