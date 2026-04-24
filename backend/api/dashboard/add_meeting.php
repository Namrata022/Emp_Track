<?php
/**
 * Create Meeting API for EMP Track
 */

require_once '../../config/database.php';
require_once '../../config/functions.php';

// Require login
requireLogin();

// Only Admin, HR/Manager, or Task Manager can create meetings
$role = getCurrentUserRole();
if (!in_array($role, ['Admin', 'HR/Manager', 'Task Manager'])) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized to create meetings'], 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

// Get POST data
$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    jsonResponse(['success' => false, 'message' => 'No data provided'], 400);
}

$title = $data['title'] ?? '';
$description = $data['description'] ?? '';
$date = $data['date'] ?? '';
$startTime = $data['startTime'] ?? '';
$endTime = $data['endTime'] ?? '';
$link = $data['link'] ?? '';
$participantType = $data['participantType'] ?? 'All';
$department = $data['department'] ?? null;
$userIdLimit = $data['userId'] ?? null;
$createdBy = getCurrentUserId();

if (empty($title) || empty($date) || empty($startTime) || empty($endTime)) {
    jsonResponse(['success' => false, 'message' => 'Title, date, and times are required'], 400);
}

try {
    $stmt = $conn->prepare("INSERT INTO meetings (title, description, meeting_date, start_time, end_time, meeting_link, participant_type, department, user_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssii", $title, $description, $date, $startTime, $endTime, $link, $participantType, $department, $userIdLimit, $createdBy);
    
    if ($stmt->execute()) {
        logActivity($createdBy, 'Created Meeting', "Created meeting: $title");
        jsonResponse(['success' => true, 'message' => 'Meeting scheduled successfully']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Failed to schedule meeting'], 500);
    }
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Database error'], 500);
}
?>
