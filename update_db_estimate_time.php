<?php
require_once 'assets/config/db.php';

try {
    // Check if column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM jobs LIKE 'estimate_time'");
    if ($stmt->fetch()) {
        echo "Column 'estimate_time' already exists.";
    } else {
        $pdo->exec("ALTER TABLE jobs ADD COLUMN estimate_time INT DEFAULT 0 COMMENT 'Standard time in minutes'");
        $pdo->exec("ALTER TABLE jobs ADD COLUMN logs TEXT DEFAULT NULL COMMENT 'For audit logs if needed'");
        echo "Column 'estimate_time' added successfully.";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>