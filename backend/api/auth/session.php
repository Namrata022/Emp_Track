<?php
/**
 * Session Check API for EMP Track Project (MySQLi)
 * Checks if user is logged in and returns session data
 */

session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

if (!isLoggedIn()) {
    jsonResponse([
        'success' => false,
        'logged_in' => false,
        'message' => 'Not logged in'
    ], 401);
}

// Get user details
$user = getUserById(getCurrentUserId());

if (!$user) {
    // Invalid session, destroy it
    session_destroy();
    jsonResponse([
        'success' => false,
        'logged_in' => false,
        'message' => 'Session expired'
    ], 401);
}

// Get employee details if available
$empStmt = $conn->prepare("SELECT * FROM employees WHERE user_id = ?");
$empStmt->bind_param("i", getCurrentUserId());
$empStmt->execute();
$empResult = $empStmt->get_result();
$employee = $empResult->fetch_assoc();

// Determine redirect based on role (FIXED: E_dashbord -> E_dashboard)
$redirect = 'E_dashboard.html';
if ($user['role'] === 'HR/Manager') {
    $redirect = 'HR_dashboard.html';
} elseif ($user['role'] === 'Task Manager') {
    $redirect = 'L_dashboard.html';
} elseif ($user['role'] === 'Admin') {
    $redirect = 'A_dashboard.html';
}

jsonResponse([
    'success' => true,
    'logged_in' => true,
    'user' => [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'dob' => $user['dob'],
        'gender' => $user['gender']
    ],
    'employee' => $employee,
    'redirect' => $redirect
]);
