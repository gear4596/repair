<?php
header('Content-Type: application/json');
require_once '../../assets/config/db.php';

// Get last check timestamp from request
$last_check = isset($_GET['last_check']) ? $_GET['last_check'] : date('Y-m-d H:i:s', strtotime('-24 hours'));

// Query for new jobs since last check
$stmt = $pdo->prepare("
    SELECT COUNT(*) as new_count
    FROM jobs
    WHERE received_at > ?
");
$stmt->execute([$last_check]);
$result = $stmt->fetch();

// Get the newest jobs for notification detail
$jobs_stmt = $pdo->prepare("
    SELECT j.id, j.received_at, v.license_plate, j.status
    FROM jobs j
    LEFT JOIN vehicles v ON j.vehicle_id = v.id
    WHERE j.received_at > ?
    ORDER BY j.received_at DESC
    LIMIT 5
");
$jobs_stmt->execute([$last_check]);
$new_jobs = $jobs_stmt->fetchAll(PDO::FETCH_ASSOC);

// Return response
echo json_encode([
    'success' => true,
    'new_count' => (int) $result['new_count'],
    'jobs' => $new_jobs,
    'timestamp' => date('Y-m-d H:i:s')
]);
