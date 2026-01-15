<?php
require_once 'assets/config/db.php';
$stmt = $pdo->query("SELECT id, status, last_session_start, work_duration FROM jobs WHERE status = 'Paused' AND last_session_start IS NOT NULL");
$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($jobs) > 0) {
    echo "Found BUG: Paused jobs with active timer:\n";
    print_r($jobs);
} else {
    echo "All Paused jobs have stopped timers (last_session_start is NULL).\n";
}

// Also check specific job data for recent update
$stmt2 = $pdo->query("SELECT id, status, last_session_start, work_duration FROM jobs ORDER BY id DESC LIMIT 5");
echo "\nRecent Jobs:\n";
print_r($stmt2->fetchAll(PDO::FETCH_ASSOC));
?>