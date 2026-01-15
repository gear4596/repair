<?php
require_once 'assets/config/db.php';
$stmt = $pdo->query("DESCRIBE mechanics");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($columns);
echo "</pre>";
