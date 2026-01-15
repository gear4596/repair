<?php
require_once 'assets/config/db.php';

try {
    // Create job_standards table
    $sql = "CREATE TABLE IF NOT EXISTS job_standards (
        id INT AUTO_INCREMENT PRIMARY KEY,
        job_type VARCHAR(100) NOT NULL UNIQUE,
        standard_time INT DEFAULT 0 COMMENT 'Time in minutes',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $pdo->exec($sql);
    echo "Table job_standards created successfully.\n";

    // Populate with default values based on the ENUMs
    $defaults = [
        'Checkup' => 60,
        'Repair' => 120,
        'Claim' => 60,
        'General Repair' => 90,
        'Periodic Maintenance' => 120,
        'Denting/Painting' => 240,
        'Check Up' => 45,
        'Wheel Balancing' => 30,
        'Wheel Alignment' => 45,
        'PDI' => 60
    ];

    $stmt = $pdo->prepare("INSERT IGNORE INTO job_standards (job_type, standard_time) VALUES (?, ?)");

    foreach ($defaults as $type => $time) {
        $stmt->execute([$type, $time]);
    }
    echo "Default standard times populated.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>