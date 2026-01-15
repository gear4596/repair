<?php
require_once 'assets/config/db.php';
$stmt = $pdo->query("SHOW COLUMNS FROM jobs LIKE 'job_type'");
$col = $stmt->fetch(PDO::FETCH_ASSOC);
print_r($col);
?>