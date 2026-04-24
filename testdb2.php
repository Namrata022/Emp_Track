<?php
require 'backend/config/database.php';
$res = $conn->query("SELECT * FROM users WHERE id=16 OR name LIKE '%Mayur%'");
print_r($res->fetch_all(MYSQLI_ASSOC));
$res2 = $conn->query("SELECT * FROM employees WHERE user_id=16");
print_r($res2->fetch_all(MYSQLI_ASSOC));
$res3 = $conn->query("SELECT * FROM payroll WHERE user_id=16");
print_r($res3->fetch_all(MYSQLI_ASSOC));
?>
