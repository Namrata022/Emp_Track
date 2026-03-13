<?php
require_once 'backend/config/database.php';

try {
    // Add contract_duration to employees table if not exists
    $res = $conn->query("SHOW COLUMNS FROM employees LIKE 'contract_duration'");
    if ($res->num_rows == 0) {
        $conn->query("ALTER TABLE employees ADD COLUMN contract_duration VARCHAR(50) AFTER employment_type");
        echo "Added contract_duration column to employees table.\n";
    } else {
        echo "contract_duration column already exists.\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
