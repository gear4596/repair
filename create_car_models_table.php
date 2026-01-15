<?php
require_once 'assets/config/db.php';

try {
    // 1. Create Table
    $sql = "CREATE TABLE IF NOT EXISTS car_models (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $pdo->exec($sql);
    echo "Table 'car_models' created successfully.<br>";

    // 2. Insert Default Data
    $defaults = ['BYD SEAL', 'BYD ATTO 3', 'BYD DOLPHIN', 'BYD SEALION 6'];
    $stmt = $pdo->prepare("INSERT IGNORE INTO car_models (name) VALUES (?)");

    foreach ($defaults as $model) {
        $stmt->execute([$model]);
        echo "Inserted: $model<br>";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>