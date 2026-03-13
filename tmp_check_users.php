<?php
require 'backend/config/database.php';
$res = $conn->query('SELECT id, name FROM users');
$users = [];
while($row = $res->fetch_assoc()) $users[] = $row;
echo json_encode($users);
