<?php
require 'backend/config/database.php';

$userId = 3; // Mayur

// Add April 2025
$conn->query("INSERT INTO payroll (user_id, month, year, basic_salary, allowances, deductions, tax, net_salary, payment_status, payment_date) 
VALUES ($userId, 4, 2025, 25000, 4000, 1000, 500, 27500, 'Paid', '2025-04-30')
ON DUPLICATE KEY UPDATE net_salary = 27500");

// Add March 2025
$conn->query("INSERT INTO payroll (user_id, month, year, basic_salary, allowances, deductions, tax, net_salary, payment_status, payment_date) 
VALUES ($userId, 3, 2025, 25000, 4000, 1000, 500, 27500, 'Paid', '2025-03-31')
ON DUPLICATE KEY UPDATE net_salary = 27500");

echo "Seeded 2 months for Mayur (ID 3)";
?>
