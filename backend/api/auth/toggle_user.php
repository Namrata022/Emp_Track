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

if (!$id) {
    jsonResponse(['success' => false, 'message' => 'Invalid user ID'], 400);
}

// Get current status
$stmt = $conn->prepare("SELECT is_active FROM users WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    jsonResponse(['success' => false, 'message' => 'User not found'], 404);
}

$user = $result->fetch_assoc();
$new_status = $user['is_active'] ? 0 : 1;

// Update status
$stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
$stmt->bind_param('ii', $new_status, $id);

if ($stmt->execute()) {
    jsonResponse(['success' => true, 'message' => 'User status updated', 'new_status' => $new_status]);
} else {
    jsonResponse(['success' => false, 'message' => $stmt->error], 500);
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}
?>
