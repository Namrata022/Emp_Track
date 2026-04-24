<?php
/**
 * Login API for EMP Track Project (MySQLi)
 * Auto check-in on login
 */

session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

// Get input data
$data = json_decode(file_get_contents('php://input'), true);
$username = sanitize($data['username'] ?? '');
$password = $data['password'] ?? '';


// Validate input
if (empty($username) || empty($password)) {
    jsonResponse(['success' => false, 'message' => 'Username and password are required'], 400);
}

try {
    $user = null;

    // ── LOGIN VERIFICATION (All Roles) ──────────────────────────────────
    
    // Try finding user by email first, then by name
    $user = getUserByEmail($username);

    if (!$user) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE name = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user   = $result->fetch_assoc();
    }

    // Verify user exists and password is correct
    if (!$user || !verifyPassword($password, $user['password'])) {
        jsonResponse(['success' => false, 'message' => 'Invalid credentials!'], 401);
        exit;
    }



    // Check if account is active
    if (!$user['is_active']) {
        jsonResponse(['success' => false, 'message' => 'Your account has been deactivated. Please contact administrator.'], 401);
        exit;
    }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];

        logActivity($user['id'], 'Login', 'User logged in');
        $checkInResult = autoCheckIn($user['id']);

        // FIX 1: Corrected typo E_dashbord → E_dashboard
        // Determine redirect based on database role
        $role = $user['role'];
        $redirect = 'A_dashboard.html';
        if ($role === 'HR/Manager') {
            $redirect = 'HR_dashboard.html';
        } elseif ($role === 'Task Manager') {
            $redirect = 'L_dashboard.html';
        } elseif ($role === 'Employee') {
            $redirect = 'E_dashboard.html';
        }

        jsonResponse([
            'success'    => true,
            'message'    => $role . ' Login Successful!',
            'redirect'   => $redirect,
            'user'       => [
                'id'    => $user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role']
            ],
            'attendance' => $checkInResult
        ]);

} catch (Exception $e) {
    error_log("Login Error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'An error occurred during login'], 500);
}

// ── AUTO CHECK-IN ────────────────────────────────────────────────────────────
function autoCheckIn($userId) {
    global $conn;

    $checkIn       = date('H:i:s');
    $today         = date('Y-m-d');
    $status        = 'Present';
    $checkInTime   = strtotime($checkIn);
    $workStartTime = strtotime('09:00:00');

    // Mark Late if login is after 9:30 AM
    if ($checkInTime > $workStartTime + 1800) {
        $status = 'Late';
    }

    // Check if there is an existing record for today
    $stmt = $conn->prepare("SELECT id, check_out FROM attendance WHERE user_id = ? AND date = ?");
    $stmt->bind_param("is", $userId, $today);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing = $result->fetch_assoc();

    if (!$existing) {
        // No record for today, insert new check-in
        $insertStmt = $conn->prepare("INSERT INTO attendance (user_id, date, check_in, status) VALUES (?, ?, ?, ?)");
        $insertStmt->bind_param("isss", $userId, $today, $checkIn, $status);
        $insertStmt->execute();

        return [
            'checked_in' => true,
            'check_in'   => $checkIn,
            'status'     => $status,
            'message'    => 'Auto check-in recorded'
        ];
    } else if ($existing['check_out'] !== null) {
        // Record exists but is checked out. Clear checkout to resume session on re-login.
        $updateStmt = $conn->prepare("UPDATE attendance SET check_out = NULL, work_hours = 0 WHERE id = ?");
        $updateStmt->bind_param("i", $existing['id']);
        $updateStmt->execute();

        return [
            'checked_in' => true,
            'check_in'   => $checkIn, // Current login time
            'status'     => $status,
            'message'    => 'Session resumed on login'
        ];
    }

    return [
        'checked_in' => false,
        'message'    => 'Already checked in today'
    ];
}