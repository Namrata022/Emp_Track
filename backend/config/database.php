<?php
/**
 * Database Configuration for EMP Track Project
 * Place this file at: backend/config/database.php
 */

$host = 'localhost';
$port = 3306;
$db_name = 'emp_track';
$username = 'root';
$password = ''; // Change this if your MySQL root has a password

// Create MySQLi connection
$conn = new mysqli($host, $username, $password, $db_name, $port);

// Check connection
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Database connection failed: " . $conn->connect_error
    ]);
    exit;
}

// Set charset
$conn->set_charset("utf8mb4");

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set timezone to IST (India Standard Time)
date_default_timezone_set('Asia/Kolkata');
$conn->query("SET time_zone = '+05:30'");

// CORS headers
if (!headers_sent()) {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? 'http://localhost';
    header("Access-Control-Allow-Origin: $origin");
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
}

// Handle preflight requests
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
?>