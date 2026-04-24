<?php
header('Content-Type: application/json');
session_start();

// Check if admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
}

require_once '../../config/database.php';

$input = json_decode(file_get_contents('php://input'), true);

$id = isset($input['id']) ? (int)$input['id'] : 0;
$name = isset($input['name']) ? trim($input['name']) : '';
$email = isset($input['email']) ? trim($input['email']) : '';
$role = isset($input['role']) ? trim($input['role']) : '';
$is_active = isset($input['is_active']) ? (int)$input['is_active'] : 1;

if (!$id || !$name || !$email || !$role) {
    jsonResponse(['success' => false, 'message' => 'Missing required fields'], 400);
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Invalid email format'], 400);
}

// Check if email already exists (for other users)
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$stmt->bind_param('si', $email, $id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    jsonResponse(['success' => false, 'message' => 'Email already exists'], 400);
}

// Update user
$stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ?, is_active = ? WHERE id = ?");
$stmt->bind_param('sssii', $name, $email, $role, $is_active, $id);

if ($stmt->execute()) {
    jsonResponse(['success' => true, 'message' => 'User updated successfully']);
} else {
    jsonResponse(['success' => false, 'message' => $stmt->error], 500);
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}
?>
