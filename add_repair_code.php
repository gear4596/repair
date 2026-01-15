<?php
require_once 'assets/config/db.php';

try {
    $sql = "ALTER TABLE jobs ADD COLUMN repair_code VARCHAR(50) NULL AFTER id";
    $pdo->exec($sql);
    echo "Added repair_code column successfully.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "Duplicate column name") !== false) {
        echo "Column repair_code already exists.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>