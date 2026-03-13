<?php
header('Content-Type: application/json');
session_start();

// Check if admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
}

require_once '../../config/database.php';

$search = isset($_GET['search']) ? $_GET['search'] : '';
$role = isset($_GET['role']) ? $_GET['role'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

$query = "SELECT id, email, name, role, is_active, created_at FROM users WHERE 1=1";

if ($search) {
    $search = '%' . $search . '%';
    $query .= " AND (email LIKE ? OR name LIKE ?)";
}

if ($role) {
    $query .= " AND role = ?";
}

if ($status !== '') {
    $query .= " AND is_active = ?";
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);

if (!$stmt) {
    jsonResponse(['success' => false, 'message' => $conn->error], 500);
}

// Bind parameters
$params = [];
$types = '';

if ($search) {
    $params[] = $search;
    $params[] = $search;
    $types .= 'ss';
}

if ($role) {
    $params[] = $role;
    $types .= 's';
}

if ($status !== '') {
    $params[] = (int)$status;
    $types .= 'i';
}

if ($params) {
    $stmt->bind_param($types, ...$params);
}

if (!$stmt->execute()) {
    jsonResponse(['success' => false, 'message' => $stmt->error], 500);
}

$result = $stmt->get_result();
$users = [];

while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

jsonResponse(['success' => true, 'users' => $users]);

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}
?>
