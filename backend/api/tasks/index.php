<?php
/**
 * Tasks API for EMP Track Project (MySQLi)
 * Handles all task-related operations
 */

require_once '../../config/database.php';
require_once '../../config/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Require login for all operations
requireLogin();

switch ($method) {
    case 'GET':
        handleGet($action);
        break;
    case 'POST':
        handlePost($action);
        break;
    case 'PUT':
    case 'PATCH':
        handlePut($action);
        break;
    case 'DELETE':
        handleDelete($action);
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

function handleGet($action) {
    global $conn;
    $userId = getCurrentUserId();
    $role = getCurrentUserRole();
    
    try {
        switch ($action) {
            case 'list':
                $status = $_GET['status'] ?? '';
                $priority = $_GET['priority'] ?? '';
                $assignedTo = $_GET['assigned_to'] ?? null;
                
                if (in_array($role, ['Admin', 'HR/Manager', 'Task Manager'])) {
                    $sql = "SELECT t.*, u.name as assigned_to_name, c.name as created_by_name,
                            e.employee_code
                            FROM tasks t
                            JOIN users u ON t.assigned_to = u.id
                            JOIN users c ON t.created_by = c.id
                            LEFT JOIN employees e ON u.id = e.user_id
                            WHERE 1=1";
                    
                    $params = [];
                    $types = "";
                    
                    if (!empty($status)) {
                        $sql .= " AND t.status = ?";
                        $params[] = $status;
                        $types .= "s";
                    }
                    
                    if (!empty($priority)) {
                        $sql .= " AND t.priority = ?";
                        $params[] = $priority;
                        $types .= "s";
                    }
                    
                    if ($assignedTo) {
                        $sql .= " AND t.assigned_to = ?";
                        $params[] = $assignedTo;
                        $types .= "i";
                    }
                    
                    $sql .= " ORDER BY t.status ASC, t.priority ASC, t.due_date ASC";
                    
                    $stmt = $conn->prepare($sql);
                    if (!empty($params)) {
                        $stmt->bind_param($types, ...$params);
                    }
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $tasks = $result->fetch_all(MYSQLI_ASSOC);
                    
                    jsonResponse([
                        'success' => true,
                        'tasks' => $tasks
                    ]);
                } else {
                    $sql = "SELECT t.*, u.name as assigned_to_name, c.name as created_by_name
                            FROM tasks t
                            JOIN users u ON t.assigned_to = u.id
                            JOIN users c ON t.created_by = c.id
                            WHERE t.assigned_to = ?";
                    
                    $params = [$userId];
                    $types = "i";
                    
                    if (!empty($status)) {
                        $sql .= " AND t.status = ?";
                        $params[] = $status;
                        $types .= "s";
                    }
                    
                    if (!empty($priority)) {
                        $sql .= " AND t.priority = ?";
                        $params[] = $priority;
                        $types .= "s";
                    }
                    
                    $sql .= " ORDER BY t.status ASC, t.priority ASC, t.due_date ASC";
                    
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $tasks = $result->fetch_all(MYSQLI_ASSOC);
                    
                    jsonResponse([
                        'success' => true,
                        'tasks' => $tasks
                    ]);
                }
                break;
                
            case 'my':
                $stmt = $conn->prepare("SELECT t.*, c.name as created_by_name
                        FROM tasks t
                        JOIN users c ON t.created_by = c.id
                        WHERE t.assigned_to = ?
                        ORDER BY t.status ASC, t.priority ASC, t.due_date ASC");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                $result = $stmt->get_result();
                $tasks = $result->fetch_all(MYSQLI_ASSOC);
                
                jsonResponse([
                    'success' => true,
                    'tasks' => $tasks
                ]);
                break;
                
            case 'stats':
                if (in_array($role, ['Admin', 'HR/Manager', 'Task Manager'])) {
                    $result = $conn->query("SELECT COUNT(*) as total FROM tasks");
                    $total = $result->fetch_assoc()['total'];
                    
                    $result = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE status = 'Pending'");
                    $pending = $result->fetch_assoc()['total'];
                    
                    $result = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE status = 'In Progress'");
                    $inProgress = $result->fetch_assoc()['total'];
                    
                    $result = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE status = 'Completed'");
                    $completed = $result->fetch_assoc()['total'];
                    
                    $result = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE due_date < CURDATE() AND status != 'Completed'");
                    $overdue = $result->fetch_assoc()['total'];
                    
                    jsonResponse([
                        'success' => true,
                        'stats' => [
                            'total' => $total,
                            'pending' => $pending,
                            'in_progress' => $inProgress,
                            'completed' => $completed,
                            'overdue' => $overdue
                        ]
                    ]);
                } else {
                    $stmt = $conn->prepare("SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed,
                        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending
                        FROM tasks WHERE assigned_to = ?");
                    $stmt->bind_param("i", $userId);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stats = $result->fetch_assoc();
                    
                    jsonResponse([
                        'success' => true,
                        'stats' => $stats
                    ]);
                }
                break;
                
            default:
                jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
        }
    } catch (Exception $e) {
        error_log("Error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Database error'], 500);
    }
}

function handlePost($action) {
    global $conn;
    $userId = getCurrentUserId();
    $role = getCurrentUserRole();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    try {
        switch ($action) {
            case 'create':
                $title = sanitize($data['title'] ?? '');
                $description = sanitize($data['description'] ?? '');
                $assignedTo = $data['assigned_to'] ?? $userId;
                $priority = sanitize($data['priority'] ?? 'Medium');
                $dueDate = $data['due_date'] ?? null;
                
                if (empty($title)) {
                    jsonResponse(['success' => false, 'message' => 'Title is required'], 400);
                }
                
                if (empty($assignedTo)) {
                    jsonResponse(['success' => false, 'message' => 'Assignee is required'], 400);
                }
                
                if ($assignedTo != $userId && !in_array($role, ['Admin', 'HR/Manager', 'Task Manager'])) {
                    jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
                }
                
                $stmt = $conn->prepare("INSERT INTO tasks (title, description, assigned_to, created_by, priority, due_date, status) 
                                      VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
                $stmt->bind_param("siisss", $title, $description, $assignedTo, $userId, $priority, $dueDate);
                $stmt->execute();
                
                $taskId = $conn->insert_id;
                
                logActivity($userId, 'Create Task', "Created task: $title (ID: $taskId)");
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Task created successfully!',
                    'task_id' => $taskId
                ]);
                break;
                
            default:
                jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
        }
    } catch (Exception $e) {
        error_log("Error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Database error'], 500);
    }
}

function handlePut($action) {
    global $conn;
    $userId = getCurrentUserId();
    $role = getCurrentUserRole();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    try {
        switch ($action) {
            case 'update':
                $id = $data['id'] ?? null;
                
                if (!$id) {
                    jsonResponse(['success' => false, 'message' => 'Task ID required'], 400);
                }
                
                $stmt = $conn->prepare("SELECT * FROM tasks WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $task = $result->fetch_assoc();
                
                if (!$task) {
                    jsonResponse(['success' => false, 'message' => 'Task not found'], 404);
                }
                
                if ($task['assigned_to'] != $userId && $task['created_by'] != $userId && !in_array($role, ['Admin', 'HR/Manager', 'Task Manager'])) {
                    jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
                }
                
                $fields = [];
                $params = [];
                $types = "";
                
                if (isset($data['title'])) {
                    $fields[] = 'title = ?';
                    $params[] = sanitize($data['title']);
                    $types .= "s";
                }
                if (isset($data['description'])) {
                    $fields[] = 'description = ?';
                    $params[] = sanitize($data['description']);
                    $types .= "s";
                }
                if (isset($data['priority'])) {
                    $fields[] = 'priority = ?';
                    $params[] = sanitize($data['priority']);
                    $types .= "s";
                }
                if (isset($data['due_date'])) {
                    $fields[] = 'due_date = ?';
                    $params[] = $data['due_date'];
                    $types .= "s";
                }
                if (isset($data['status'])) {
                    $fields[] = 'status = ?';
                    $params[] = sanitize($data['status']);
                    $types .= "s";
                    
                    if ($data['status'] === 'Completed') {
                        $fields[] = 'completed_date = CURDATE()';
                    }
                }
                
                if (in_array($role, ['Admin', 'HR/Manager', 'Task Manager']) && isset($data['assigned_to'])) {
                    $fields[] = 'assigned_to = ?';
                    $params[] = $data['assigned_to'];
                    $types .= "i";
                }
                
                if (!empty($fields)) {
                    $params[] = $id;
                    $types .= "i";
                    $sql = "UPDATE tasks SET " . implode(', ', $fields) . " WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                }
                
                logActivity($userId, 'Update Task', "Updated task ID: $id");
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Task updated successfully!'
                ]);
                break;
                
            default:
                jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
        }
    } catch (Exception $e) {
        error_log("Error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Database error'], 500);
    }
}

function handleDelete($action) {
    global $conn;
    $userId = getCurrentUserId();
    $role = getCurrentUserRole();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? null;
    
    if (!$id) {
        jsonResponse(['success' => false, 'message' => 'Task ID required'], 400);
    }
    
    try {
        $stmt = $conn->prepare("SELECT * FROM tasks WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $task = $result->fetch_assoc();
        
        if (!$task) {
            jsonResponse(['success' => false, 'message' => 'Task not found'], 404);
        }
        
        if ($task['created_by'] != $userId && !in_array($role, ['Admin', 'HR/Manager', 'Task Manager'])) {
            jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
        }
        
        $deleteStmt = $conn->prepare("DELETE FROM tasks WHERE id = ?");
        $deleteStmt->bind_param("i", $id);
        $deleteStmt->execute();
        
        logActivity($userId, 'Delete Task', "Deleted task ID: $id");
        
        jsonResponse([
            'success' => true,
            'message' => 'Task deleted successfully!'
        ]);
    } catch (Exception $e) {
        error_log("Error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Database error'], 500);
    }
}
