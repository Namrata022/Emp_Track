<?php
require 'backend/config/database.php';
$res = $conn->query('SELECT * FROM payroll');
print_r($res->fetch_all(MYSQLI_ASSOC));
?>
