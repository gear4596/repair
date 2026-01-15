<?php
/**
 * Log a system event
 *
 * @param PDO $pdo Database connection
 * @param int|null $user_id User ID performing the action (null if unknown/system)
 * @param string $action Short action code (e.g. 'LOGIN', 'CREATE_JOB')
 * @param string $description Human readable description
 */
function log_event($pdo, $user_id, $action, $description)
{
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt = $pdo->prepare("INSERT INTO system_logs (user_id, action, description, ip_address, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$user_id, $action, $description, $ip]);
    } catch (Exception $e) {
        // Silently fail to avoid breaking main flow, or log to file/error log
        error_log("Failed to write to system_logs: " . $e->getMessage());
    }
}
?>