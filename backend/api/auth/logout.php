<?php
/**
 * Logout API for EMP Track Project (MySQLi)
 * Auto check-out on logout
 */

session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

// Log activity before destroying session
if (isLoggedIn()) {
    $userId = getCurrentUserId();
    error_log("Logging out user: " . $userId);
    
    // Auto check-out on logout (Disabled as per user request to keep sessions active)
    // $checkOutResult = autoCheckOut($userId);
    
    // Log activity
    logActivity($userId, 'Logout', 'User logged out');
} else {
    error_log("Logout called but user is not logged in (session empty)");
}

// Destroy session
session_destroy();

jsonResponse([
    'success' => true,
    'message' => 'Logout successful!',
    'redirect' => '../login.html',
    'attendance' => $checkOutResult ?? null
]);

/**
 * Auto check-out function
 * Records checkout time when user logs out
 */
function autoCheckOut($userId) {
    global $conn;
    
    $checkOut = date('H:i:s');
    $today = date('Y-m-d');
    
    // Check if there's an attendance record for today without checkout
    $stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = ? AND check_out IS NULL");
    $stmt->bind_param("is", $userId, $today);
    $stmt->execute();
    $result = $stmt->get_result();
    $attendance = $result->fetch_assoc();
    
    if ($attendance) {
        // Calculate work hours
        $workHours = calculateWorkHours($attendance['check_in'], $checkOut);
        
        // Update attendance with checkout time
        $updateStmt = $conn->prepare("UPDATE attendance SET check_out = ?, work_hours = ? WHERE id = ?");
        $updateStmt->bind_param("sdi", $checkOut, $workHours, $attendance['id']);
        $updateStmt->execute();
        
        return [
            'checked_out' => true,
            'check_out' => $checkOut,
            'work_hours' => $workHours,
            'message' => 'Auto check-out recorded'
        ];
    }
    
    return [
        'checked_out' => false,
        'message' => 'No attendance record found for today'
    ];
}
