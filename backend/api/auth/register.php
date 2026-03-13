<?php
/**
 * Register API for EMP Track Project (MySQLi)
 */

require_once '../../config/database.php';
require_once '../../config/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

// Get input data
$data = json_decode(file_get_contents('php://input'), true);
$name = sanitize($data['name'] ?? '');
$email = sanitize($data['email'] ?? '');
$password = $data['password'] ?? '';
$phone = sanitize($data['phone'] ?? '');
$dob = sanitize($data['dob'] ?? '');
$gender = sanitize($data['gender'] ?? '');
$role = sanitize($data['role'] ?? '');
$position = sanitize($data['position'] ?? '');
$employmentType = sanitize($data['employment_type'] ?? 'Full-time');
$contractDuration = sanitize($data['contract_duration'] ?? '');

// Validate input
$errors = [];

if (empty($name)) {
    $errors[] = 'Name is required';
}

if (empty($email)) {
    $errors[] = 'Email is required';
} elseif (!isValidEmail($email)) {
    $errors[] = 'Invalid email format';
}

if (empty($password)) {
    $errors[] = 'Password is required';
} elseif (strlen($password) < 6) {
    $errors[] = 'Password must be at least 6 characters';
}

if (empty($role)) {
    $errors[] = 'Role is required';
}

if (!empty($errors)) {
    jsonResponse(['success' => false, 'message' => implode(', ', $errors)], 400);
}

try {
    // Check if email already exists
    $existingUser = getUserByEmail($email);
    if ($existingUser) {
        jsonResponse(['success' => false, 'message' => 'Email already registered!'], 409);
    }
    
    // Hash password
    $hashedPassword = hashPassword($password);
    
    // Insert user
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, dob, gender, phone) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $name, $email, $hashedPassword, $role, $dob, $gender, $phone);
    $stmt->execute();
    
    $userId = $conn->insert_id;
    
    // Generate employee code
    $employeeCode = generateEmployeeCode();
    
    // Create employee record
    $today = date('Y-m-d');
    $empStmt = $conn->prepare("INSERT INTO employees (user_id, employee_code, join_date, position, employment_type, contract_duration) VALUES (?, ?, ?, ?, ?, ?)");
    $empStmt->bind_param("isssss", $userId, $employeeCode, $today, $position, $employmentType, $contractDuration);
    $empStmt->execute();
    
    // Create leave balance for current year
    createLeaveBalance($userId);
    
    // Log activity
    logActivity($userId, 'Register', 'New user registered');
    
    jsonResponse([
        'success' => true,
        'message' => 'Account created successfully!',
        'redirect' => 'login.html'
    ]);
    
} catch (Exception $e) {
    error_log("Register Error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'An error occurred during registration'], 500);
}
