<?php
require_once __DIR__ . '/config/db.php';

try {
    // Check if column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM jobs LIKE 'man_hours'");
    $exists = $stmt->fetch();

    if (!$exists) {
        $pdo->exec("ALTER TABLE jobs ADD COLUMN man_hours DECIMAL(10, 2) DEFAULT NULL AFTER status");
        echo "Column 'man_hours' added successfully.<br>";
    } else {
        echo "Column 'man_hours' already exists.<br>";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>