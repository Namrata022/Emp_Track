<?php
/**
 * Helper Functions for EMP Track Project (MySQLi version)
 */

require_once 'database.php';

/**
 * Send JSON response
 */
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

/**
 * Validate email format
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 */
function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Check if user has specific role
 */
function hasRole($role) {
    return getCurrentUserRole() === $role;
}

/**
 * Require login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'Authentication required'], 401);
    }
}

/**
 * Require specific role
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
    }
}

/**
 * Sanitize input
 */
function sanitize($data) {
    global $conn;
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Get user by ID
 */
function getUserById($id) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Get user by email
 */
function getUserByEmail($email) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Log activity
 */
function logActivity($userId, $action, $description = '') {
    global $conn;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $userId, $action, $description, $ip, $userAgent);
    $stmt->execute();
}

/**
 * Generate employee code
 */
function generateEmployeeCode() {
    global $conn;
    $result = $conn->query("SELECT MAX(CAST(SUBSTRING(employee_code, 4) AS UNSIGNED)) as max_code FROM employees");
    $row = $result->fetch_assoc();
    $maxCode = $row['max_code'] ?? 0;
    return 'EMP' . str_pad($maxCode + 1, 3, '0', STR_PAD_LEFT);
}

/**
 * Calculate work hours
 */
function calculateWorkHours($checkIn, $checkOut) {
    if (empty($checkIn) || empty($checkOut)) {
        return 0;
    }
    
    $in = strtotime($checkIn);
    $out = strtotime($checkOut);
    $diff = $out - $in;
    
    return round($diff / 3600, 2);
}

/**
 * Get leave balance for user
 */
function getLeaveBalance($userId, $year = null) {
    global $conn;
    $year = $year ?? date('Y');
    
    $stmt = $conn->prepare("SELECT * FROM leave_balance WHERE user_id = ? AND year = ?");
    $stmt->bind_param("ii", $userId, $year);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Update leave balance
 */
function updateLeaveBalance($userId, $year, $leaveType, $days) {
    global $conn;
    
    $field = '';
    switch($leaveType) {
        case 'Sick Leave':
            $field = 'used_sick_leave';
            break;
        case 'Casual Leave':
            $field = 'used_casual_leave';
            break;
        case 'Annual Leave':
            $field = 'used_annual_leave';
            break;
        default:
            return false;
    }
    
    $stmt = $conn->prepare("UPDATE leave_balance SET {$field} = {$field} + ? WHERE user_id = ? AND year = ?");
    $stmt->bind_param("dii", $days, $userId, $year);
    return $stmt->execute();
}

/**
 * Create initial leave balance for user
 */
function createLeaveBalance($userId, $year = null) {
    global $conn;
    $year = $year ?? date('Y');
    
    $stmt = $conn->prepare("INSERT INTO leave_balance (user_id, year) VALUES (?, ?)");
    $stmt->bind_param("ii", $userId, $year);
    return $stmt->execute();
}

/**
 * Get all departments
 */
function getDepartments() {
    return [
        'Frontend Development',
        'Backend Development',
        'Full Stack',
        'UI/UX Design',
        'QA & Testing',
        'DevOps',
        'IT Support',
        'Project Management',
        'System Administration'
    ];
}

/**
 * Get leave types
 */
function getLeaveTypes() {
    return [
        'Sick Leave',
        'Casual Leave',
        'Annual Leave',
        'Work From Home',
        'Maternity Leave',
        'Paternity Leave'
    ];
}
