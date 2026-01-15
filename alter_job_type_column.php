<?php
require_once 'assets/config/db.php';

try {
    // 1. Check current type
    $stmt = $pdo->query("SHOW COLUMNS FROM jobs LIKE 'job_type'");
    $col = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Current Type: " . $col['Type'] . "<br>";

    // 2. Alter table
    echo "Altering table...<br>";
    $pdo->exec("ALTER TABLE jobs MODIFY COLUMN job_type VARCHAR(100) NOT NULL");
    echo "Table altered successfully.<br>";

    // 3. Verify
    $stmt = $pdo->query("SHOW COLUMNS FROM jobs LIKE 'job_type'");
    $col = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "New Type: " . $col['Type'] . "<br>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>