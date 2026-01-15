<?php
require_once 'assets/config/db.php';

try {
    $sql = "
    CREATE TABLE IF NOT EXISTS job_mechanic_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        job_id INT NOT NULL,
        mechanic_id INT NOT NULL,
        started_at DATETIME NOT NULL,
        ended_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (job_id),
        INDEX (mechanic_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    $pdo->exec($sql);
    echo "Table 'job_mechanic_logs' created successfully.";

} catch (PDOException $e) {
    die("DB Error: " . $e->getMessage());
}
?>