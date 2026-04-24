<?php
/**
 * Employees API for EMP Track Project (MySQLi)
 * Handles all employee-related operations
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
                if (in_array($role, ['Admin', 'HR/Manager', 'Task Manager'])) {
                    $search = $_GET['search'] ?? '';
                    $department = $_GET['department'] ?? '';
                    $status = $_GET['status'] ?? '';
                    
                    $sql = "SELECT u.*, e.*, 
                            (SELECT COUNT(*) FROM tasks WHERE assigned_to = u.id AND status != 'Completed') as pending_tasks
                            FROM users u 
                            LEFT JOIN employees e ON u.id = e.user_id 
                            WHERE 1";
                    
                    $params = [];
                    
                    if (!empty($search)) {
                        $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR e.employee_code LIKE ?)";
                        $searchTerm = "%$search%";
                        $params[] = $searchTerm;
                        $params[] = $searchTerm;
                        $params[] = $searchTerm;
                    }
                    
                    if (!empty($department)) {
                        $sql .= " AND e.department = ?";
                        $params[] = $department;
                    }
                    
                    if (!empty($status)) {
                        $sql .= " AND u.role = ?";
                        $params[] = $status;
                    }
                    
                    $sql .= " ORDER BY u.created_at DESC";
                    
                    $stmt = $conn->prepare($sql);
                    if (!empty($params)) {
                        $types = str_repeat('s', count($params));
                        $stmt->bind_param($types, ...$params);
                    }
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $employees = $result->fetch_all(MYSQLI_ASSOC);
                    
                    if (isset($_GET['format']) && $_GET['format'] === 'csv') {
                        header('Content-Type: text/csv');
                        header('Content-Disposition: attachment; filename="employees_report_' . date('Y-m-d') . '.csv"');
                        $output = fopen('php://output', 'w');
                        fputcsv($output, ['ID', 'Emp Code', 'Name', 'Email', 'Phone', 'Address', 'Department', 'Position', 'Salary', 'Join Date', 'Type', 'Contract Duration', 'Role']);
                        
                        foreach ($employees as $emp) {
                            fputcsv($output, [
                                $emp['id'] ?? 'N/A',
                                $emp['employee_code'] ?? 'N/A',
                                $emp['name'] ?? 'N/A',
                                $emp['email'] ?? 'N/A',
                                $emp['phone'] ?? 'N/A',
                                $emp['address'] ?? 'N/A',
                                $emp['department'] ?? 'N/A',
                                $emp['position'] ?? 'N/A',
                                $emp['salary'] ?? 0,
                                $emp['join_date'] ?? 'N/A',
                                $emp['employment_type'] ?? 'N/A',
                                $emp['contract_duration'] ?? 'N/A',
                                $emp['role'] ?? 'N/A'
                            ]);
                        }
                        fclose($output);
                        exit;
                    }

                    jsonResponse([
                        'success' => true,
                        'employees' => $employees
                    ]);
                } else {
                    $stmt = $conn->prepare("SELECT u.*, e.* FROM users u 
                                           LEFT JOIN employees e ON u.id = e.user_id 
                                           WHERE u.id = ?");
                    $stmt->bind_param("i", $userId);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $employee = $result->fetch_assoc();
                    
                    jsonResponse([
                        'success' => true,
                        'employee' => $employee
                    ]);
                }
                break;
                
            case 'get':
                $id = $_GET['id'] ?? $userId;
                
                if ($role === 'Employee' && $id != $userId) {
                    jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
                }
                
                $stmt = $conn->prepare("SELECT u.*, e.* FROM users u 
                                       LEFT JOIN employees e ON u.id = e.user_id 
                                       WHERE u.id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $employee = $result->fetch_assoc();
                
                if (!$employee) {
                    jsonResponse(['success' => false, 'message' => 'Employee not found'], 404);
                }
                
                jsonResponse([
                    'success' => true,
                    'employee' => $employee
                ]);
                break;
                
            case 'departments':
                jsonResponse([
                    'success' => true,
                    'departments' => getDepartments()
                ]);
                break;
                
            case 'stats':
                if (!in_array($role, ['Admin', 'HR/Manager'])) {
                    jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
                }
                
                $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_active = 1");
                $totalEmployees = $result->fetch_assoc()['total'];
                
                $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
                $newEmployees = $result->fetch_assoc()['total'];
                
                $result = $conn->query("SELECT department, COUNT(*) as count FROM employees GROUP BY department");
                $byDepartment = $result->fetch_all(MYSQLI_ASSOC);
                
                jsonResponse([
                    'success' => true,
                    'stats' => [
                        'total_employees' => $totalEmployees,
                        'new_employees' => $newEmployees,
                        'by_department' => $byDepartment
                    ]
                ]);
                break;
                
            default:
                $stmt = $conn->prepare("SELECT u.*, e.* FROM users u 
                                       LEFT JOIN employees e ON u.id = e.user_id 
                                       WHERE u.id = ?");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                $result = $stmt->get_result();
                $employee = $result->fetch_assoc();
                
                jsonResponse([
                    'success' => true,
                    'employee' => $employee
                ]);
        }
    } catch (Exception $e) {
        error_log("Error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Database error'], 500);
    }
}

function handlePost($action) {
    global $conn;
    $role = getCurrentUserRole();
    
    if (!in_array($role, ['Admin', 'HR/Manager', 'Task Manager'])) {
        jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    try {
        switch ($action) {
            case 'create':
                $name = sanitize($data['name'] ?? '');
                $email = sanitize($data['email'] ?? '');
                $password = $data['password'] ?? '';
                $department = sanitize($data['department'] ?? '');
                $position = sanitize($data['position'] ?? '');
                $salary = $data['salary'] ?? 0;
                $joinDate = $data['join_date'] ?? date('Y-m-d');
                $employmentType = $data['employment_type'] ?? 'Full-time';
                
                $contractDuration = sanitize($data['contract_duration'] ?? '');
                
                if (empty($name) || empty($email) || empty($password)) {
                    jsonResponse(['success' => false, 'message' => 'Name, email and password are required'], 400);
                }
                
                if (getUserByEmail($email)) {
                    jsonResponse(['success' => false, 'message' => 'Email already exists'], 409);
                }
                
                $phone = sanitize($data['phone'] ?? '');
                $address = sanitize($data['address'] ?? '');
                
                $hashedPassword = hashPassword($password);
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, 'Employee', ?, ?)");
                $stmt->bind_param("sssss", $name, $email, $hashedPassword, $phone, $address);
                $stmt->execute();
                $newUserId = $conn->insert_id;
                
                $employeeCode = generateEmployeeCode();
                
                $empStmt = $conn->prepare("INSERT INTO employees (user_id, employee_code, department, position, salary, join_date, employment_type, contract_duration) 
                                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $empStmt->bind_param("isssdsss", $newUserId, $employeeCode, $department, $position, $salary, $joinDate, $employmentType, $contractDuration);
                $empStmt->execute();
                
                createLeaveBalance($newUserId);
                
                logActivity(getCurrentUserId(), 'Create Employee', "Created employee: $name");
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Employee created successfully!',
                    'employee_id' => $newUserId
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
                $id = $data['id'] ?? $data['user_id'] ?? $userId;
                
                if ($role === 'Employee' && $id != $userId) {
                    jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
                }
                
                $userFields = [];
                $userParams = [];
                $types = "";
                
                if (isset($data['name'])) {
                    $userFields[] = 'name = ?';
                    $userParams[] = sanitize($data['name']);
                    $types .= "s";
                }
                if (isset($data['phone'])) {
                    $userFields[] = 'phone = ?';
                    $userParams[] = sanitize($data['phone']);
                    $types .= "s";
                }
                if (isset($data['address'])) {
                    $userFields[] = 'address = ?';
                    $userParams[] = sanitize($data['address']);
                    $types .= "s";
                }
                if (isset($data['is_active'])) {
                    $userFields[] = 'is_active = ?';
                    $userParams[] = (int)$data['is_active'];
                    $types .= "i";
                }
                
                if (!empty($userFields)) {
                    $userParams[] = $id;
                    $types .= "i";
                    $sql = "UPDATE users SET " . implode(', ', $userFields) . " WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param($types, ...$userParams);
                    $stmt->execute();
                }
                
                if (in_array($role, ['Admin', 'HR/Manager'])) {
                    $empFields = [];
                    $empParams = [];
                    $empTypes = "";
                    
                    if (isset($data['department'])) {
                        $empFields[] = 'department = ?';
                        $empParams[] = sanitize($data['department']);
                        $empTypes .= "s";
                    }
                    if (isset($data['position'])) {
                        $empFields[] = 'position = ?';
                        $empParams[] = sanitize($data['position']);
                        $empTypes .= "s";
                    }
                    if (isset($data['salary'])) {
                        $empFields[] = 'salary = ?';
                        $empParams[] = $data['salary'];
                        $empTypes .= "d";
                    }
                    if (isset($data['employment_type'])) {
                        $empFields[] = 'employment_type = ?';
                        $empParams[] = sanitize($data['employment_type']);
                        $empTypes .= "s";
                    }
                    if (isset($data['contract_duration'])) {
                        $empFields[] = 'contract_duration = ?';
                        $empParams[] = sanitize($data['contract_duration']);
                        $empTypes .= "s";
                    }
                    
                    if (!empty($empFields)) {
                        $empParams[] = $id;
                        $empTypes .= "i";
                        $sql = "UPDATE employees SET " . implode(', ', $empFields) . " WHERE user_id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param($empTypes, ...$empParams);
                        $stmt->execute();
                    }
                }
                
                logActivity($userId, 'Update Profile', "Updated profile for user ID: $id");
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Profile updated successfully!'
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
    $role = getCurrentUserRole();
    
    if (!in_array($role, ['Admin', 'HR/Manager'])) {
        jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? $data['user_id'] ?? $_GET['id'] ?? null;
    
    if (!$id) {
        jsonResponse(['success' => false, 'message' => 'Employee ID required'], 400);
    }
    
    try {
        $stmt = $conn->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        logActivity(getCurrentUserId(), 'Delete Employee', "Deactivated employee ID: $id");
        
        jsonResponse([
            'success' => true,
            'message' => 'Employee deactivated successfully!'
        ]);
    } catch (Exception $e) {
        error_log("Error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Database error'], 500);
    }
}
