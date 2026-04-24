<?php
/**
 * Attendance API for EMP Track Project (MySQLi)
 * Handles all attendance-related operations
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
    default:
        jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

function handleGet($action) {
    global $conn;
    $userId = getCurrentUserId();
    $role = getCurrentUserRole();
    
    try {
        switch ($action) {
            case 'today':
                $stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = CURDATE()");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                $result = $stmt->get_result();
                $attendance = $result->fetch_assoc();
                
                // If user is currently checked out today, automatically resume (clear checkout)
                // This fixes the issue where auto-checkout on logout blocks re-login sessions
                if ($attendance && $attendance['check_out'] !== null) {
                    $updateStmt = $conn->prepare("UPDATE attendance SET check_out = NULL, work_hours = 0 WHERE id = ?");
                    $updateStmt->bind_param("i", $attendance['id']);
                    $updateStmt->execute();
                    $attendance['check_out'] = null;
                    $attendance['work_hours'] = 0;
                }
                
                jsonResponse([
                    'success' => true,
                    'attendance' => $attendance
                ]);
                break;
                
            case 'list':
                $page = $_GET['page'] ?? 1;
                $limit = $_GET['limit'] ?? 30;
                $offset = ($page - 1) * $limit;
                
                if (in_array($role, ['Admin', 'HR/Manager'])) {
                    $userIdFilter = $_GET['user_id'] ?? null;
                    $dateFrom = $_GET['date_from'] ?? null;
                    $dateTo = $_GET['date_to'] ?? null;
                    $status = $_GET['status'] ?? null;
                    
                    $sql = "SELECT a.*, u.name as employee_name, e.employee_code 
                            FROM attendance a 
                            JOIN users u ON a.user_id = u.id 
                            LEFT JOIN employees e ON u.id = e.user_id 
                            WHERE 1=1";
                    
                    $params = [];
                    $types = "";
                    
                    if ($userIdFilter) {
                        $sql .= " AND a.user_id = ?";
                        $params[] = $userIdFilter;
                        $types .= "i";
                    }
                    
                    if ($dateFrom) {
                        $sql .= " AND a.date >= ?";
                        $params[] = $dateFrom;
                        $types .= "s";
                    }
                    
                    if ($dateTo) {
                        $sql .= " AND a.date <= ?";
                        $params[] = $dateTo;
                        $types .= "s";
                    }
                    
                    if ($status) {
                        $sql .= " AND a.status = ?";
                        $params[] = $status;
                        $types .= "s";
                    }
                    
                    $sql .= " ORDER BY a.date DESC, a.check_in DESC LIMIT ? OFFSET ?";
                    $params[] = $limit;
                    $params[] = $offset;
                    $types .= "ii";
                    
                    $stmt = $conn->prepare($sql);
                    if (!empty($params)) {
                        $stmt->bind_param($types, ...$params);
                    }
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $records = $result->fetch_all(MYSQLI_ASSOC);
                    
                    jsonResponse([
                        'success' => true,
                        'records' => $records,
                        'page' => $page,
                        'limit' => $limit
                    ]);
                } else {
                    $stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? ORDER BY date DESC LIMIT ? OFFSET ?");
                    $stmt->bind_param("iii", $userId, $limit, $offset);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $records = $result->fetch_all(MYSQLI_ASSOC);
                    
                    jsonResponse([
                        'success' => true,
                        'records' => $records,
                        'page' => $page,
                        'limit' => $limit
                    ]);
                }
                break;
                
            case 'stats':
                if (in_array($role, ['Admin', 'HR/Manager', 'Task Manager']) && !isset($_GET['personal'])) {
                    $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_active = 1");
                    $totalEmployees = $result->fetch_assoc()['total'];
                    
                    $result = $conn->query("SELECT COUNT(*) as total FROM attendance WHERE date = CURDATE() AND status = 'Present'");
                    $presentToday = $result->fetch_assoc()['total'];
                    
                    $absentToday = $totalEmployees - $presentToday;
                    
                    $result = $conn->query("SELECT COUNT(*) as total FROM attendance WHERE date = CURDATE() AND status = 'On Leave'");
                    $onLeave = $result->fetch_assoc()['total'];
                    
                    jsonResponse([
                        'success' => true,
                        'stats' => [
                            'total_employees' => $totalEmployees,
                            'present_today' => $presentToday,
                            'absent_today' => $absentToday,
                            'on_leave' => $onLeave
                        ]
                    ]);
                } else {
                    $month = (int)date('n');
                    $year = (int)date('Y');
                    $today = (int)date('j');
                    
                    // Calculate working days (Mon-Fri) so far this month
                    $workingDaysSoFar = 0;
                    for ($d = 1; $d < $today; $d++) { // Up to yesterday
                        $time = strtotime("$year-$month-$d");
                        $w = (int)date('w', $time);
                        if ($w != 0 && $w != 6) { // Not Sat (6) or Sun (0)
                            $workingDaysSoFar++;
                        }
                    }
                    // Today counts if user has already checked in or if it's late in the day
                    // But to be safe, let's just use days passed.

                    $stmt = $conn->prepare("SELECT 
                        COUNT(*) as total_days,
                        SUM(CASE WHEN status IN ('Present', 'Late') THEN 1 ELSE 0 END) as present_days,
                        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as explicit_absent_days,
                        SUM(CASE WHEN status = 'On Leave' THEN 1 ELSE 0 END) as leave_days,
                        SUM(work_hours) as total_hours
                        FROM attendance 
                        WHERE user_id = ? AND MONTH(date) = ? AND YEAR(date) = ?");
                    $stmt->bind_param("iii", $userId, $month, $year);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stats = $result->fetch_assoc();
                    
                    // Calculate implicit absences: Working days so far - (Present + Leave)
                    $present = (int)$stats['present_days'];
                    $leave = (int)$stats['leave_days'];
                    $implicitAbsences = $workingDaysSoFar - ($present + $leave);
                    if ($implicitAbsences < 0) $implicitAbsences = 0;

                    // Final absent days = manual marks + implicit misses
                    $stats['absent_days'] = (int)$stats['explicit_absent_days'] + $implicitAbsences;
                    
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
            case 'checkin':
                $checkIn = date('H:i:s');
                $today = date('Y-m-d');
                
                $stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = ?");
                $stmt->bind_param("is", $userId, $today);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    jsonResponse(['success' => false, 'message' => 'Already checked in today!'], 400);
                }
                
                $status = 'Present';
                $checkInTime = strtotime($checkIn);
                $workStartTime = strtotime('09:00:00');
                
                if ($checkInTime > $workStartTime + 1800) {
                    $status = 'Late';
                }
                
                $insertStmt = $conn->prepare("INSERT INTO attendance (user_id, date, check_in, status) VALUES (?, ?, ?, ?)");
                $insertStmt->bind_param("isss", $userId, $today, $checkIn, $status);
                $insertStmt->execute();
                
                logActivity($userId, 'Check In', "Checked in at $checkIn");
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Check-in successful!',
                    'check_in' => $checkIn,
                    'status' => $status
                ]);
                break;
                
            case 'checkout':
                $checkOut = date('H:i:s');
                $today = date('Y-m-d');
                
                $stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = ?");
                $stmt->bind_param("is", $userId, $today);
                $stmt->execute();
                $result = $stmt->get_result();
                $attendance = $result->fetch_assoc();
                
                if (!$attendance) {
                    jsonResponse(['success' => false, 'message' => 'No check-in record found for today!'], 400);
                }
                
                if ($attendance['check_out']) {
                    jsonResponse(['success' => false, 'message' => 'Already checked out today!'], 400);
                }
                
                $workHours = calculateWorkHours($attendance['check_in'], $checkOut);
                
                $updateStmt = $conn->prepare("UPDATE attendance SET check_out = ?, work_hours = ? WHERE id = ?");
                $updateStmt->bind_param("sdi", $checkOut, $workHours, $attendance['id']);
                $updateStmt->execute();
                
                logActivity($userId, 'Check Out', "Checked out at $checkOut, Hours: $workHours");
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Check-out successful!',
                    'check_out' => $checkOut,
                    'work_hours' => $workHours
                ]);
                break;
                
            case 'mark':
                if (!in_array($role, ['Admin', 'HR/Manager'])) {
                    jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
                }
                
                $targetUserId = $data['user_id'] ?? null;
                $date = $data['date'] ?? date('Y-m-d');
                $status = $data['status'] ?? 'Present';
                $checkIn = $data['check_in'] ?? null;
                $checkOut = $data['check_out'] ?? null;
                
                if (!$targetUserId) {
                    jsonResponse(['success' => false, 'message' => 'User ID required'], 400);
                }
                
                $workHours = 0;
                if ($checkIn && $checkOut) {
                    $workHours = calculateWorkHours($checkIn, $checkOut);
                }
                
                $stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = ?");
                $stmt->bind_param("is", $targetUserId, $date);
                $stmt->execute();
                $result = $stmt->get_result();
                $existing = $result->fetch_assoc();
                
                if ($existing) {
                    $updateStmt = $conn->prepare("UPDATE attendance SET status = ?, check_in = ?, check_out = ?, work_hours = ? WHERE id = ?");
                    $updateStmt->bind_param("sssdi", $status, $checkIn, $checkOut, $workHours, $existing['id']);
                    $updateStmt->execute();
                } else {
                    $insertStmt = $conn->prepare("INSERT INTO attendance (user_id, date, status, check_in, check_out, work_hours) VALUES (?, ?, ?, ?, ?, ?)");
                    $insertStmt->bind_param("issssd", $targetUserId, $date, $status, $checkIn, $checkOut, $workHours);
                    $insertStmt->execute();
                }
                
                logActivity(getCurrentUserId(), 'Mark Attendance', "Marked attendance for user $targetUserId on $date");
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Attendance marked successfully!'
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
