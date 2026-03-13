<?php
// Mock session for testing
session_start();
$_SESSION['user_id'] = 1; // Admin or some existing user
$_SESSION['role'] = 'Task Manager';

// Capture output
ob_start();
require_once 'backend/api/dashboard/stats.php';
$output = ob_get_clean();

echo $output;
?>
