<?php
/**
 * Policy API for EMP Track Project (MySQLi)
 * Handles viewing and updating company policies
 */

require_once '../../config/database.php';
require_once '../../config/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Require login for all operations
requireLogin();

switch ($method) {
    case 'GET':
        handleGet();
        break;
    case 'POST':
    case 'PUT':
        handleUpdate();
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

function handleGet() {
    global $conn;
    try {
        $result = $conn->query("SELECT * FROM policies ORDER BY id ASC");
        $policies = $result->fetch_all(MYSQLI_ASSOC);
        jsonResponse(['success' => true, 'policies' => $policies]);
    } catch (Exception $e) {
        jsonResponse(['success' => false, 'message' => 'Database error'], 500);
    }
}

function handleUpdate() {
    global $conn;
    $role = getCurrentUserRole();
    $userId = getCurrentUserId();

    // Only Admin and HR can edit
    if ($role !== 'Admin' && $role !== 'HR/Manager') {
        jsonResponse(['success' => false, 'message' => 'Unauthorized: Only Admin and HR can update policies'], 403);
    }

    $data = JSON_DECODE(file_get_contents('php://input'), true);
    $section_id = sanitize($data['section_id'] ?? '');
    $content = sanitize($data['content'] ?? '');

    if (empty($section_id) || empty($content)) {
        jsonResponse(['success' => false, 'message' => 'Section ID and Content are required'], 400);
    }

    try {
        $stmt = $conn->prepare("UPDATE policies SET content = ?, updated_by = ?, updated_at = CURRENT_TIMESTAMP WHERE section_id = ?");
        $stmt->bind_param("sis", $content, $userId, $section_id);
        
        if ($stmt->execute()) {
            jsonResponse(['success' => true, 'message' => 'Policy updated successfully']);
        } else {
            jsonResponse(['success' => false, 'message' => 'Failed to update policy'], 500);
        }
    } catch (Exception $e) {
        jsonResponse(['success' => false, 'message' => 'Database error'], 500);
    }
}
?>
