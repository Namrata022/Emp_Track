<?php
header('Content-Type: application/json');
require_once '../../config/database.php';
require_once '../../config/functions.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);

$current_password = $input['current_password'] ?? '';
$new_password = $input['new_password'] ?? '';
$userId = getCurrentUserId();

if (empty($current_password) || empty($new_password)) {
    jsonResponse(['success' => false, 'message' => 'Current and new password are required'], 400);
}

// Fetch user
$stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user || !verifyPassword($current_password, $user['password'])) {
    jsonResponse(['success' => false, 'message' => 'Incorrect current password'], 401);
}

// Update password
$hashedPassword = hashPassword($new_password);
$updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
$updateStmt->bind_param("si", $hashedPassword, $userId);

if ($updateStmt->execute()) {
    logActivity($userId, 'Change Password', 'User changed their password');
    jsonResponse(['success' => true, 'message' => 'Password changed successfully!']);
} else {
    jsonResponse(['success' => false, 'message' => 'Database error'], 500);
}
