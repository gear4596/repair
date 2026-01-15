<?php
require_once 'assets/config/db.php';
$stmt = $pdo->query("DESCRIBE jobs");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($cols);
?>