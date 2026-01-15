<?php
require_once 'assets/config/db.php';
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM jobs LIKE 'job_type'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Column Type: " . $result['Type'];
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>