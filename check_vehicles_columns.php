<?php
require_once 'assets/config/db.php';
try {
    $stmt = $pdo->query("DESCRIBE vehicles");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Columns in vehicles table:\n";
    print_r($columns);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>