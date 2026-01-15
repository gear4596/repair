<?php
require_once 'assets/config/db.php';

try {
    // Add new enum values. We keep existing ones to avoid data loss just in case.
    // The current create.php uses: 'General Repair', 'Periodic Maintenance', 'Denting/Painting', 'Check Up'
    // The DB has: 'Checkup', 'Repair', 'Claim'
    // New ones: 'Wheel Balancing', 'Wheel Alignment', 'PDI'

    $sql = "ALTER TABLE jobs MODIFY COLUMN job_type ENUM(
        'Checkup',
        'Repair',
        'Claim',
        'General Repair',
        'Periodic Maintenance',
        'Denting/Painting',
        'Check Up',
        'Wheel Balancing',
        'Wheel Alignment',
        'PDI'
    ) NOT NULL DEFAULT 'General Repair'";

    $pdo->exec($sql);
    echo "Database schema updated successfully.\n";

} catch (PDOException $e) {
    echo "Error updating schema: " . $e->getMessage();
}
?>