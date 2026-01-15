<?php
require_once __DIR__ . '/config/db.php';

try {
    // 1. Create Vehicles Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS vehicles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        license_plate VARCHAR(20) UNIQUE NOT NULL,
        vin VARCHAR(50),
        model_year VARCHAR(100),
        mileage INT,
        owner_name VARCHAR(100),
        phone VARCHAR(20),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "Table 'vehicles' created successfully.<br>";

    // 2. Create Mechanics Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS mechanics (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL
    )");
    echo "Table 'mechanics' created successfully.<br>";

    // Seed Mechanics if empty
    $stmt = $pdo->query("SELECT COUNT(*) FROM mechanics");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO mechanics (name) VALUES ('ช่างหนึ่ง'), ('ช่างสอง'), ('ช่างสาม')");
        echo "Seeded 'mechanics' data.<br>";
    }

    // 3. Create Jobs Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS jobs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        vehicle_id INT NOT NULL,
        mechanic_id INT,
        job_type ENUM(
            'Checkup', 'Repair', 'Claim', 
            'General Repair', 'Periodic Maintenance', 'Denting/Painting', 'Check Up',
            'Wheel Balancing', 'Wheel Alignment', 'PDI'
        ) NOT NULL DEFAULT 'General Repair',
        symptoms TEXT,
        status ENUM('Waiting', 'Fixing', 'Done', 'Paused') DEFAULT 'Waiting',
        received_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        finished_at DATETIME,
        FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
        FOREIGN KEY (mechanic_id) REFERENCES mechanics(id)
    )");
    echo "Table 'jobs' created successfully.<br>";

    echo "<h3>System Installed Successfully!</h3>";
    echo "<a href='index.php'>Go to Dashboard</a>";

} catch (PDOException $e) {
    die("Installation failed: " . $e->getMessage());
}
?>