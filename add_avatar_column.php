<?php
require_once 'assets/config/db.php';

try {
    $pdo->exec("ALTER TABLE mechanics ADD COLUMN avatar VARCHAR(255) DEFAULT NULL;");
    echo "Column 'avatar' added successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>