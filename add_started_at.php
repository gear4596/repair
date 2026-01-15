<?php
require_once 'assets/config/db.php';

try {
    $pdo->exec("ALTER TABLE jobs ADD COLUMN started_at DATETIME NULL AFTER received_at");
    echo "Successfully added 'started_at' column.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column 'started_at' already exists.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>