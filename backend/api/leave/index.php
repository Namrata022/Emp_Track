<?php
/**
 * Leave API for EMP Track Project (MySQLi)
 * Multi-level approval flow: Employee -> Task Manager (Leader) -> HR -> Admin -> Approved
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
    default:
        jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

function handleGet($action) {
    global $conn;
    $userId = getCurrentUserId();
    $role = getCurrentUserRole();
    
    try {
        switch ($action) {
            case 'balance':
                $year = $_GET['year'] ?? date('Y');
                
                $balance = getLeaveBalance($userId, $year);
                
                if (!$balance) {
                    createLeaveBalance($userId, $year);
                    $balance = getLeaveBalance($userId, $year);
                }
                
                jsonResponse([
                    'success' => true,
                    'balance' => $balance
                ]);
                break;
                
            case 'types':
                jsonResponse([
                    'success' => true,
                    'types' => getLeaveTypes()
                ]);
                break;
                
            case 'my':
                $stmt = $conn->prepare("SELECT l.*, 
                        u.name as employee_name,
                        lu.name as leader_approver,
                        hu.name as hr_approver,
                        au.name as admin_approver
                        FROM leave_requests l
                        JOIN users u ON l.user_id = u.id
                        LEFT JOIN users lu ON l.leader_approved_by = lu.id
                        LEFT JOIN users hu ON l.hr_approved_by = hu.id
                        LEFT JOIN users au ON l.admin_approved_by = au.id
                        WHERE l.user_id = ?
                        ORDER BY l.created_at DESC");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                $result = $stmt->get_result();
                $requests = $result->fetch_all(MYSQLI_ASSOC);
                
                jsonResponse([
                    'success' => true,
                    'requests' => $requests
                ]);
                break;
                
            case 'list':
                $status = $_GET['status'] ?? '';
                
                if ($role === 'Admin') {
                    $sql = "SELECT l.*, u.name as employee_name, e.employee_code,
                            lu.name as leader_approver, hu.name as hr_approver, au.name as admin_approver
                            FROM leave_requests l
                            JOIN users u ON l.user_id = u.id
                            LEFT JOIN employees e ON u.id = e.user_id
                            LEFT JOIN users lu ON l.leader_approved_by = lu.id
                            LEFT JOIN users hu ON l.hr_approved_by = hu.id
                            LEFT JOIN users au ON l.admin_approved_by = au.id
                            WHERE 1=1";
                    
                    if (!empty($status)) {
                        $sql .= " AND l.status = ?";
                    }
                    
                    $sql .= " ORDER BY l.created_at DESC";
                    
                    $stmt = $conn->prepare($sql);
                    if (!empty($status)) {
                        $stmt->bind_param("s", $status);
                    }
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $requests = $result->fetch_all(MYSQLI_ASSOC);
                    
                } elseif ($role === 'HR/Manager') {
                    $stmt = $conn->query("SELECT l.*, u.name as employee_name, e.employee_code,
                            lu.name as leader_approver, hu.name as hr_approver, au.name as admin_approver
                            FROM leave_requests l
                            JOIN users u ON l.user_id = u.id
                            LEFT JOIN employees e ON u.id = e.user_id
                            LEFT JOIN users lu ON l.leader_approved_by = lu.id
                            LEFT JOIN users hu ON l.hr_approved_by = hu.id
                            LEFT JOIN users au ON l.admin_approved_by = au.id
                            ORDER BY l.created_at DESC");
                    $requests = $stmt->fetch_all(MYSQLI_ASSOC);
                    
                } elseif ($role === 'Task Manager') {
                    $stmt = $conn->query("SELECT l.*, u.name as employee_name, e.employee_code,
                            lu.name as leader_approver, hu.name as hr_approver, au.name as admin_approver
                            FROM leave_requests l
                            JOIN users u ON l.user_id = u.id
                            LEFT JOIN employees e ON u.id = e.user_id
                            LEFT JOIN users lu ON l.leader_approved_by = lu.id
                            LEFT JOIN users hu ON l.hr_approved_by = hu.id
                            LEFT JOIN users au ON l.admin_approved_by = au.id
                            WHERE l.status IN ('Pending', 'Pending_Leader', 'Pending_HR')
                            ORDER BY l.created_at DESC");
                    $requests = $stmt->fetch_all(MYSQLI_ASSOC);
                    
                } else {
                    $stmt = $conn->prepare("SELECT l.*, u.name as employee_name,
                            lu.name as leader_approver, hu.name as hr_approver, au.name as admin_approver
                            FROM leave_requests l
                            JOIN users u ON l.user_id = u.id
                            LEFT JOIN users lu ON l.leader_approved_by = lu.id
                            LEFT JOIN users hu ON l.hr_approved_by = hu.id
                            LEFT JOIN users au ON l.admin_approved_by = au.id
                            WHERE l.user_id = ?
                            ORDER BY l.created_at DESC");
                    $stmt->bind_param("i", $userId);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $requests = $result->fetch_all(MYSQLI_ASSOC);
                }
                
                if (isset($_GET['format']) && $_GET['format'] === 'csv') {
                    header('Content-Type: text/csv');
                    header('Content-Disposition: attachment; filename="leave_report_' . date('Y-m-d') . '.csv"');
                    $output = fopen('php://output', 'w');
                    fputcsv($output, ['ID', 'Employee Name', 'Emp Code', 'Leave Type', 'Start Date', 'End Date', 'Total Days', 'Reason', 'Status', 'Current Stage', 'Leader Approver', 'HR Approver', 'Admin Approver', 'Created At']);
                    
                    foreach ($requests as $req) {
                        fputcsv($output, [
                            $req['id'] ?? 'N/A',
                            $req['employee_name'] ?? 'N/A',
                            $req['employee_code'] ?? 'N/A',
                            $req['leave_type'] ?? 'N/A',
                            $req['start_date'] ?? 'N/A',
                            $req['end_date'] ?? 'N/A',
                            $req['total_days'] ?? '0',
                            $req['reason'] ?? 'N/A',
                            $req['status'] ?? 'N/A',
                            $req['current_stage'] ?? 'N/A',
                            $req['leader_approver'] ?? 'N/A',
                            $req['hr_approver'] ?? 'N/A',
                            $req['admin_approver'] ?? 'N/A',
                            $req['created_at'] ?? 'N/A'
                        ]);
                    }
                    fclose($output);
                    exit;
                }

                jsonResponse([
                    'success' => true,
                    'requests' => $requests
                ]);
                break;
                
            case 'pending':
                if ($role === 'Admin') {
                    $stmt = $conn->query("SELECT l.*, u.name as employee_name, e.employee_code
                                         FROM leave_requests l
                                         JOIN users u ON l.user_id = u.id
                                         LEFT JOIN employees e ON u.id = e.user_id
                                         WHERE l.status = 'Pending_Admin'
                                         ORDER BY l.created_at DESC");
                } elseif ($role === 'HR/Manager') {
                    $stmt = $conn->query("SELECT l.*, u.name as employee_name, e.employee_code
                                         FROM leave_requests l
                                         JOIN users u ON l.user_id = u.id
                                         LEFT JOIN employees e ON u.id = e.user_id
                                         WHERE l.status = 'Pending_HR'
                                         ORDER BY l.created_at DESC");
                } elseif ($role === 'Task Manager') {
                    $stmt = $conn->query("SELECT l.*, u.name as employee_name, e.employee_code
                                         FROM leave_requests l
                                         JOIN users u ON l.user_id = u.id
                                         LEFT JOIN employees e ON u.id = e.user_id
                                         WHERE l.status = 'Pending_Leader'
                                         ORDER BY l.created_at DESC");
                } else {
                    jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
                }
                
                $requests = $stmt->fetch_all(MYSQLI_ASSOC);
                
                jsonResponse([
                    'success' => true,
                    'requests' => $requests
                ]);
                break;
                
            case 'stats':
                if (in_array($role, ['Admin', 'HR/Manager'])) {
                    $result = $conn->query("SELECT COUNT(*) as total FROM leave_requests WHERE status = 'Pending_Leader'");
                    $pendingLeader = $result->fetch_assoc()['total'];
                    
                    $result = $conn->query("SELECT COUNT(*) as total FROM leave_requests WHERE status = 'Pending_HR'");
                    $pendingHR = $result->fetch_assoc()['total'];
                    
                    $result = $conn->query("SELECT COUNT(*) as total FROM leave_requests WHERE status = 'Pending_Admin'");
                    $pendingAdmin = $result->fetch_assoc()['total'];
                    
                    $result = $conn->query("SELECT COUNT(*) as total FROM leave_requests WHERE status = 'Approved'");
                    $approved = $result->fetch_assoc()['total'];
                    
                    $result = $conn->query("SELECT COUNT(*) as total FROM leave_requests WHERE status = 'Rejected'");
                    $rejected = $result->fetch_assoc()['total'];
                    
                    jsonResponse([
                        'success' => true,
                        'stats' => [
                            'pending_leader' => $pendingLeader,
                            'pending_hr' => $pendingHR,
                            'pending_admin' => $pendingAdmin,
                            'approved' => $approved,
                            'rejected' => $rejected
                        ]
                    ]);
                } else {
                    $year = date('Y');
                    $balance = getLeaveBalance($userId, $year);
                    
                    $stmt = $conn->prepare("SELECT 
                        SUM(CASE WHEN status = 'Approved' THEN total_days ELSE 0 END) as approved_days
                        FROM leave_requests 
                        WHERE user_id = ? AND YEAR(start_date) = ?");
                    $stmt->bind_param("ii", $userId, $year);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $approvedDays = $result->fetch_assoc()['approved_days'] ?? 0;
                    
                    jsonResponse([
                        'success' => true,
                        'stats' => [
                            'balance' => $balance,
                            'approved_days' => $approvedDays
                        ]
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
            case 'apply':
                $leaveType = sanitize($data['leave_type'] ?? '');
                $startDate = $data['start_date'] ?? '';
                $endDate = $data['end_date'] ?? '';
                $reason = sanitize($data['reason'] ?? '');
                
                if (empty($leaveType) || empty($startDate) || empty($endDate)) {
                    jsonResponse(['success' => false, 'message' => 'Leave type, start date and end date are required'], 400);
                }
                
                $start = new DateTime($startDate);
                $end = new DateTime($endDate);
                $diff = $end->diff($start);
                $totalDays = $diff->days + 1;
                
                $year = date('Y', strtotime($startDate));
                $balance = getLeaveBalance($userId, $year);
                
                if ($balance) {
                    $available = 0;
                    switch ($leaveType) {
                        case 'Sick Leave':
                            $available = $balance['sick_leave'] - $balance['used_sick_leave'];
                            break;
                        case 'Casual Leave':
                            $available = $balance['casual_leave'] - $balance['used_casual_leave'];
                            break;
                        case 'Annual Leave':
                            $available = $balance['annual_leave'] - $balance['used_annual_leave'];
                            break;
                    }
                    
                    if ($totalDays > $available) {
                        jsonResponse(['success' => false, 'message' => 'Insufficient leave balance. Available: ' . $available . ' days'], 400);
                    }
                }
                
                // Approval Flow Routing
                if ($role === 'HR/Manager') {
                    $initStatus = 'Pending_Admin';
                    $initStage  = 'Admin';
                    $logMsg     = "HR applied for $leaveType ($totalDays days) - Pending Admin Approval";
                    $nextStage  = 'Admin';
                    $submitMsg  = 'Leave request submitted! Pending Admin final approval.';
                } elseif ($role === 'Task Manager') {
                    $initStatus = 'Pending_HR';
                    $initStage  = 'HR';
                    $logMsg     = "Task Manager applied for $leaveType ($totalDays days) - Pending HR Approval";
                    $nextStage  = 'HR/Manager';
                    $submitMsg  = 'Leave request submitted! Pending HR/Manager approval.';
                } else {
                    $initStatus = 'Pending_Leader';
                    $initStage  = 'Leader';
                    $logMsg     = "Applied for $leaveType ($totalDays days) - Pending Leader Approval";
                    $nextStage  = 'Task Manager (Leader)';
                    $submitMsg  = 'Leave request submitted! Pending Task Manager approval.';
                }

                $stmt = $conn->prepare("INSERT INTO leave_requests 
                    (user_id, leave_type, start_date, end_date, total_days, reason, status, current_stage) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("isssssss", $userId, $leaveType, $startDate, $endDate, $totalDays, $reason, $initStatus, $initStage);
                $stmt->execute();

                $requestId = $conn->insert_id;

                logActivity($userId, 'Leave Application', $logMsg);

                jsonResponse([
                    'success'    => true,
                    'message'    => $submitMsg,
                    'request_id' => $requestId,
                    'next_stage' => $nextStage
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
            case 'approve_leader':
                if ($role !== 'Task Manager') {
                    jsonResponse(['success' => false, 'message' => 'Only Task Manager can approve at this stage'], 403);
                }
                
                $id = $data['id'] ?? null;
                $comment = sanitize($data['comment'] ?? '');
                
                if (!$id) {
                    jsonResponse(['success' => false, 'message' => 'Request ID required'], 400);
                }
                
                $stmt = $conn->prepare("SELECT * FROM leave_requests WHERE id = ? AND status = 'Pending_Leader'");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $request = $result->fetch_assoc();
                
                if (!$request) {
                    jsonResponse(['success' => false, 'message' => 'Request not found or already processed'], 404);
                }
                
                $updateStmt = $conn->prepare("UPDATE leave_requests 
                    SET status = 'Approved', current_stage = 'Final',
                    leader_approved_by = ?, leader_approved_at = NOW(), leader_comment = ?
                    WHERE id = ?");
                $updateStmt->bind_param("ssi", $userId, $comment, $id);
                $updateStmt->execute();
                
                finalizeLeaveApproval($id);
                
                logActivity($userId, 'Leader Final Approve Leave', "Leader approved leave ID: $id - Leave approved");
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Leave request approved successfully!',
                    'next_stage' => 'Final'
                ]);
                break;
                
            case 'approve_hr':
                if ($role !== 'HR/Manager') {
                    jsonResponse(['success' => false, 'message' => 'Only HR can approve at this stage'], 403);
                }
                
                $id = $data['id'] ?? null;
                $comment = sanitize($data['comment'] ?? '');
                
                if (!$id) {
                    jsonResponse(['success' => false, 'message' => 'Request ID required'], 400);
                }
                
                $stmt = $conn->prepare("SELECT * FROM leave_requests WHERE id = ? AND status = 'Pending_HR'");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $request = $result->fetch_assoc();
                
                if (!$request) {
                    jsonResponse(['success' => false, 'message' => 'Request not found or already processed'], 404);
                }

                $updateStmt = $conn->prepare("UPDATE leave_requests 
                    SET status = 'Approved', current_stage = 'Final',
                    hr_approved_by = ?, hr_approved_at = NOW(), hr_comment = ?
                    WHERE id = ?");
                $updateStmt->bind_param("ssi", $userId, $comment, $id);
                $updateStmt->execute();

                finalizeLeaveApproval($id);

                logActivity($userId, 'HR Final Approve Leave', "HR approved leave ID: $id - Leave approved");

                jsonResponse([
                    'success'    => true,
                    'message'    => 'Leave request approved successfully!',
                    'next_stage' => 'Final'
                ]);
                break;
                
            case 'approve_admin':
                if ($role !== 'Admin') {
                    jsonResponse(['success' => false, 'message' => 'Only Admin can give final approval'], 403);
                }
                
                $id = $data['id'] ?? null;
                $comment = sanitize($data['comment'] ?? '');
                
                if (!$id) {
                    jsonResponse(['success' => false, 'message' => 'Request ID required'], 400);
                }
                
                $stmt = $conn->prepare("SELECT * FROM leave_requests WHERE id = ? AND status = 'Pending_Admin'");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $request = $result->fetch_assoc();
                
                if (!$request) {
                    jsonResponse(['success' => false, 'message' => 'Request not found or already processed'], 404);
                }
                
                $updateStmt = $conn->prepare("UPDATE leave_requests 
                    SET status = 'Approved', current_stage = 'Final',
                    admin_approved_by = ?, admin_approved_at = NOW(), admin_comment = ?
                    WHERE id = ?");
                $updateStmt->bind_param("ssi", $userId, $comment, $id);
                $updateStmt->execute();
                
                finalizeLeaveApproval($id);
                
                logActivity($userId, 'Admin Final Approve Leave', "Admin approved leave ID: $id - Leave approved");
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Leave request approved successfully!',
                    'status' => 'Approved'
                ]);
                break;
                
            case 'reject':
                $id = $data['id'] ?? null;
                $comment = sanitize($data['comment'] ?? '');
                
                if (!$id) {
                    jsonResponse(['success' => false, 'message' => 'Request ID required'], 400);
                }
                
                $stmt = $conn->prepare("SELECT * FROM leave_requests WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $request = $result->fetch_assoc();
                
                if (!$request) {
                    jsonResponse(['success' => false, 'message' => 'Request not found'], 404);
                }
                
                $canReject = false;
                $rejectField = '';
                
                if ($role === 'Task Manager' && $request['status'] === 'Pending_Leader') {
                    $canReject = true;
                    $rejectField = 'leader';
                } elseif ($role === 'HR/Manager' && $request['status'] === 'Pending_HR') {
                    $canReject = true;
                    $rejectField = 'hr';
                } elseif ($role === 'Admin' && $request['status'] === 'Pending_Admin') {
                    $canReject = true;
                    $rejectField = 'admin';
                }
                
                if (!$canReject) {
                    jsonResponse(['success' => false, 'message' => 'Cannot reject at this stage'], 403);
                }
                
                $updateSql = "UPDATE leave_requests SET status = 'Rejected', current_stage = 'Final'";
                if ($rejectField === 'leader') {
                    $updateSql .= ", leader_approved_by = ?, leader_comment = ?";
                } elseif ($rejectField === 'hr') {
                    $updateSql .= ", hr_approved_by = ?, hr_comment = ?";
                } else {
                    $updateSql .= ", admin_approved_by = ?, admin_comment = ?";
                }
                $updateSql .= " WHERE id = ?";
                
                $updateStmt = $conn->prepare($updateSql);
                $updateStmt->bind_param("ssi", $userId, $comment, $id);
                $updateStmt->execute();
                
                logActivity($userId, 'Reject Leave', "Rejected leave ID: $id at $rejectField stage");
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Leave request rejected!'
                ]);
                break;
                
            case 'cancel':
                $id = $data['id'] ?? null;
                
                if (!$id) {
                    jsonResponse(['success' => false, 'message' => 'Request ID required'], 400);
                }
                
                $stmt = $conn->prepare("SELECT * FROM leave_requests WHERE id = ? AND user_id = ?");
                $stmt->bind_param("ii", $id, $userId);
                $stmt->execute();
                $result = $stmt->get_result();
                $request = $result->fetch_assoc();
                
                if (!$request) {
                    jsonResponse(['success' => false, 'message' => 'Request not found'], 404);
                }
                
                if (!in_array($request['status'], ['Pending', 'Pending_Leader'])) {
                    jsonResponse(['success' => false, 'message' => 'Cannot cancel request that is already in advanced approval stage'], 400);
                }
                
                $updateStmt = $conn->prepare("UPDATE leave_requests SET status = 'Cancelled', current_stage = 'Final' WHERE id = ?");
                $updateStmt->bind_param("i", $id);
                $updateStmt->execute();
                
                logActivity($userId, 'Cancel Leave', "Cancelled leave request ID: $id");
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Leave request cancelled!'
                ]);
                break;
                
            case 'update':
                $id = $data['id'] ?? null;
                $leaveType = sanitize($data['leave_type'] ?? '');
                $startDate = $data['start_date'] ?? '';
                $endDate = $data['end_date'] ?? '';
                $reason = sanitize($data['reason'] ?? '');
                
                if (!$id || empty($leaveType) || empty($startDate) || empty($endDate)) {
                    jsonResponse(['success' => false, 'message' => 'Missing required fields'], 400);
                }
                
                $stmt = $conn->prepare("SELECT * FROM leave_requests WHERE id = ? AND user_id = ?");
                $stmt->bind_param("ii", $id, $userId);
                $stmt->execute();
                $result = $stmt->get_result();
                $request = $result->fetch_assoc();
                
                if (!$request) {
                    jsonResponse(['success' => false, 'message' => 'Request not found'], 404);
                }
                
                if (!str_contains($request['status'], 'Pending')) {
                    jsonResponse(['success' => false, 'message' => 'Cannot update processed request'], 400);
                }
                
                $start = new DateTime($startDate);
                $end = new DateTime($endDate);
                $diff = $end->diff($start);
                $totalDays = $diff->days + 1;
                
                $updateStmt = $conn->prepare("UPDATE leave_requests SET leave_type = ?, start_date = ?, end_date = ?, total_days = ?, reason = ? WHERE id = ?");
                $updateStmt->bind_param("sssisi", $leaveType, $startDate, $endDate, $totalDays, $reason, $id);
                $updateStmt->execute();
                
                logActivity($userId, 'Update Leave', "Updated leave request ID: $id");
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Leave request updated successfully!'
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

/**
 * Finalize leave approval: update balance and mark attendance
 */
function finalizeLeaveApproval($requestId) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT * FROM leave_requests WHERE id = ?");
    $stmt->bind_param("i", $requestId);
    $stmt->execute();
    $request = $stmt->get_result()->fetch_assoc();
    
    if (!$request) return;

    // Update leave balance
    updateLeaveBalance($request['user_id'], date('Y', strtotime($request['start_date'])), $request['leave_type'], $request['total_days']);
    
    // Mark attendance as 'On Leave'
    $currentDate = new DateTime($request['start_date']);
    $endDate = new DateTime($request['end_date']);
    
    while ($currentDate <= $endDate) {
        $dateStr = $currentDate->format('Y-m-d');
        
        $attStmt = $conn->prepare("SELECT id FROM attendance WHERE user_id = ? AND date = ?");
        $attStmt->bind_param("is", $request['user_id'], $dateStr);
        $attStmt->execute();
        $attResult = $attStmt->get_result();
        
        if ($attResult->num_rows === 0) {
            $insStmt = $conn->prepare("INSERT INTO attendance (user_id, date, status) VALUES (?, ?, 'On Leave')");
            $insStmt->bind_param("is", $request['user_id'], $dateStr);
            $insStmt->execute();
        }
        
        $currentDate->modify('+1 day');
    }
}
