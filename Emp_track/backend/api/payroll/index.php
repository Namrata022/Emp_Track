<?php
/**
 * Payroll API for EMP Track Project (MySQLi)
 * Handles all payroll-related operations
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
            case 'list':
                if (in_array($role, ['Admin', 'HR/Manager'])) {
                    $userIdFilter = $_GET['user_id'] ?? null;
                    $month = $_GET['month'] ?? null;
                    $year = $_GET['year'] ?? null;
                    $status = $_GET['status'] ?? null;
                    
                    $sql = "SELECT p.*, u.name as employee_name, u.role as employee_role, e.employee_code, e.department
                            FROM payroll p
                            JOIN users u ON p.user_id = u.id
                            LEFT JOIN employees e ON u.id = e.user_id
                            WHERE 1=1";
                    
                    $params = [];
                    $types = "";
                    
                    if ($userIdFilter) {
                        $sql .= " AND p.user_id = ?";
                        $params[] = $userIdFilter;
                        $types .= "i";
                    }
                    
                    if ($month) {
                        $sql .= " AND p.month = ?";
                        $params[] = $month;
                        $types .= "i";
                    }
                    
                    if ($year) {
                        $sql .= " AND p.year = ?";
                        $params[] = $year;
                        $types .= "i";
                    }
                    
                    if ($status) {
                        $sql .= " AND p.payment_status = ?";
                        $params[] = $status;
                        $types .= "s";
                    }
                    
                    $sql .= " ORDER BY p.year DESC, p.month DESC";
                    
                    $stmt = $conn->prepare($sql);
                    if (!empty($params)) {
                        $stmt->bind_param($types, ...$params);
                    }
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $records = $result->fetch_all(MYSQLI_ASSOC);
                } else {
                    $stmt = $conn->prepare("SELECT p.*, u.name as employee_name, e.department 
                                            FROM payroll p 
                                            JOIN users u ON p.user_id = u.id 
                                            LEFT JOIN employees e ON u.id = e.user_id
                                            WHERE p.user_id = ? 
                                            ORDER BY p.year DESC, p.month DESC");
                    $stmt->bind_param("i", $userId);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $records = $result->fetch_all(MYSQLI_ASSOC);
                }

                if (isset($_GET['format']) && $_GET['format'] === 'csv') {
                    header('Content-Type: text/csv');
                    header('Content-Disposition: attachment; filename="payroll_report_' . date('Y-m-d') . '.csv"');
                    $output = fopen('php://output', 'w');
                    fputcsv($output, ['ID', 'Employee Name', 'Role', 'Emp Code', 'Department', 'Month', 'Year', 'Basic Salary', 'Allowances', 'Deductions', 'Tax', 'Net Salary', 'Payment Status']);
                    
                    foreach ($records as $rec) {
                        fputcsv($output, [
                            $rec['id'] ?? 'N/A',
                            $rec['employee_name'] ?? 'N/A',
                            $rec['employee_role'] ?? 'N/A',
                            $rec['employee_code'] ?? 'N/A',
                            $rec['department'] ?? 'N/A',
                            $rec['month'] ?? 'N/A',
                            $rec['year'] ?? 'N/A',
                            $rec['basic_salary'] ?? '0',
                            $rec['allowances'] ?? '0',
                            $rec['deductions'] ?? '0',
                            $rec['tax'] ?? '0',
                            $rec['net_salary'] ?? '0',
                            $rec['payment_status'] ?? 'N/A'
                        ]);
                    }
                    fclose($output);
                    exit;
                }
                
                jsonResponse([
                    'success' => true,
                    'payroll' => $records
                ]);
                break;
                
            case 'my':
                $stmt = $conn->prepare("SELECT p.*, u.name as employee_name, e.department 
                                        FROM payroll p 
                                        JOIN users u ON p.user_id = u.id 
                                        LEFT JOIN employees e ON u.id = e.user_id
                                        WHERE p.user_id = ? 
                                        ORDER BY p.year DESC, p.month DESC");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                $result = $stmt->get_result();
                $records = $result->fetch_all(MYSQLI_ASSOC);
                
                jsonResponse([
                    'success' => true,
                    'records' => $records
                ]);
                break;
                
            case 'stats':
                if (in_array($role, ['Admin', 'HR/Manager'])) {
                    $month = $_GET['month'] ?? date('n');
                    $year = $_GET['year'] ?? date('Y');

                    $result = $conn->query("SELECT SUM(net_salary) as total FROM payroll WHERE payment_status = 'Paid'");
                    $totalPayroll = $result->fetch_assoc()['total'];
                    
                    // Pending count for the filtered period
                    $pendingStmt = $conn->prepare("SELECT COUNT(*) as total FROM payroll WHERE payment_status = 'Pending' AND month = ? AND year = ?");
                    $pendingStmt->bind_param("ii", $month, $year);
                    $pendingStmt->execute();
                    $pendingPayments = $pendingStmt->get_result()->fetch_assoc()['total'];
                    
                    $stmt = $conn->prepare("SELECT 
                        SUM(CASE WHEN payment_status = 'Paid' THEN net_salary ELSE 0 END) as total_net,
                        SUM(CASE WHEN payment_status = 'Paid' THEN deductions ELSE 0 END) as total_deductions,
                        SUM(basic_salary) as all_basic,
                        SUM(allowances) as all_allowances,
                        SUM(tax) as all_tax,
                        SUM(deductions) as all_deductions,
                        SUM(net_salary) as all_net
                        FROM payroll 
                        WHERE month = ? AND year = ?");
                    $stmt->bind_param("ii", $month, $year);
                    $stmt->execute();
                    $monthStats = $stmt->get_result()->fetch_assoc();
                    
                    jsonResponse([
                        'success' => true,
                        'stats' => [
                            'total_payroll' => $totalPayroll ?? 0,
                            'pending_count' => $pendingPayments,
                            'month_stats' => $monthStats
                        ]
                    ]);
                } else {
                    $stmt = $conn->prepare("SELECT 
                        SUM(net_salary) as total_earned,
                        COUNT(*) as total_months
                        FROM payroll 
                        WHERE user_id = ? AND payment_status = 'Paid'");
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
    
    if (!in_array($role, ['Admin', 'HR/Manager'])) {
        jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    try {
        switch ($action) {
            case 'update_status':
                $id = $data['id'] ?? null;
                $status = $data['status'] ?? null;
                
                if (!$id || !$status) {
                    jsonResponse(['success' => false, 'message' => 'ID and Status required'], 400);
                }
                
                if ($role === 'HR/Manager') {
                    $checkRoleStmt = $conn->prepare("SELECT u.role FROM payroll p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
                    $checkRoleStmt->bind_param("i", $id);
                    $checkRoleStmt->execute();
                    $targetRole = $checkRoleStmt->get_result()->fetch_assoc()['role'] ?? '';
                    if (in_array($targetRole, ['Admin', 'HR/Manager'])) {
                        jsonResponse(['success' => false, 'message' => 'Only Admin can approve or reject HR/Admin payrolls'], 403);
                        return;
                    }
                }
                
                $stmt = $conn->prepare("UPDATE payroll SET payment_status = ?, 
                                        payment_date = CASE WHEN ? = 'Paid' THEN CURDATE() ELSE payment_date END
                                        WHERE id = ?");
                $stmt->bind_param("ssi", $status, $status, $id);
                
                if ($stmt->execute()) {
                    logActivity($userId, 'Update Payroll Status', "Status for ID: $id changed to $status");
                    jsonResponse(['success' => true, 'message' => 'Status updated!']);
                } else {
                    jsonResponse(['success' => false, 'message' => 'Update failed'], 500);
                }
                break;

            case 'process':
                $month = $data['month'] ?? date('n');
                $year = $data['year'] ?? date('Y');
                
                // Get all active employees with their salary info
                $result = $conn->query("SELECT u.id, e.salary FROM users u 
                                     JOIN employees e ON u.id = e.user_id 
                                     WHERE u.is_active = 1 AND u.role != 'Admin'");
                $employees = $result->fetch_all(MYSQLI_ASSOC);
                
                $processed = 0;
                foreach ($employees as $emp) {
                    $basicSalary = $emp['salary'] ?? 0;
                    if ($basicSalary <= 0) continue;

                    $allowances = round($basicSalary * 0.15, 2); // 15% allowance
                    $deductions = round($basicSalary * 0.05, 2); // 5% PF etc
                    $tax = round($basicSalary * 0.1, 2); // 10% tax
                    $netSalary = $basicSalary + $allowances - $deductions - $tax;
                    
                    $checkStmt = $conn->prepare("SELECT id FROM payroll WHERE user_id = ? AND month = ? AND year = ?");
                    $checkStmt->bind_param("iii", $emp['id'], $month, $year);
                    $checkStmt->execute();
                    $checkResult = $checkStmt->get_result();
                    $existing = $checkResult->fetch_assoc();
                    
                    if ($existing) {
                        $updateStmt = $conn->prepare("UPDATE payroll SET 
                            basic_salary = ?, allowances = ?, deductions = ?, tax = ?, net_salary = ?, payment_status = 'Pending'
                            WHERE id = ?");
                        $updateStmt->bind_param("dddddi", $basicSalary, $allowances, $deductions, $tax, $netSalary, $existing['id']);
                        $updateStmt->execute();
                    } else {
                        $insertStmt = $conn->prepare("INSERT INTO payroll 
                            (user_id, month, year, basic_salary, allowances, deductions, tax, net_salary, payment_status) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");
                        $insertStmt->bind_param("iiiddddd", $emp['id'], $month, $year, $basicSalary, $allowances, $deductions, $tax, $netSalary);
                        $insertStmt->execute();
                    }
                    
                    $processed++;
                }
                
                logActivity($userId, 'Process Payroll', "Processed payroll for $processed employees - $month/$year");
                
                jsonResponse([
                    'success' => true,
                    'message' => "Payroll processed for $processed employees!"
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
    
    if (!in_array($role, ['Admin', 'HR/Manager'])) {
        jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    try {
        switch ($action) {
            case 'update':
                $id = $data['id'] ?? null;
                
                if (!$id) {
                    jsonResponse(['success' => false, 'message' => 'Payroll ID required'], 400);
                }

                if ($role === 'HR/Manager') {
                    $checkRoleStmt = $conn->prepare("SELECT u.role FROM payroll p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
                    $checkRoleStmt->bind_param("i", $id);
                    $checkRoleStmt->execute();
                    $targetRole = $checkRoleStmt->get_result()->fetch_assoc()['role'] ?? '';
                    if (in_array($targetRole, ['Admin', 'HR/Manager'])) {
                        jsonResponse(['success' => false, 'message' => 'Only Admin can approve or update HR/Admin payrolls'], 403);
                        return;
                    }
                }
                
                $stmt = $conn->prepare("SELECT * FROM payroll WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $payroll = $result->fetch_assoc();
                
                $basic = $data['basic_salary'] ?? $payroll['basic_salary'];
                $allow = $data['allowances'] ?? $payroll['allowances'];
                $deduct = $data['deductions'] ?? $payroll['deductions'];
                $tax = $data['tax'] ?? $payroll['tax'];
                $net = $basic + $allow - $deduct - $tax;
                $status = $data['payment_status'] ?? $payroll['payment_status'];
                
                $updateStmt = $conn->prepare("UPDATE payroll SET 
                    basic_salary = ?, allowances = ?, deductions = ?, tax = ?, net_salary = ?, payment_status = ?,
                    payment_date = CASE WHEN ? = 'Paid' THEN CURDATE() ELSE payment_date END
                    WHERE id = ?");
                $updateStmt->bind_param("dddddssi", $basic, $allow, $deduct, $tax, $net, $status, $status, $id);
                $updateStmt->execute();
                
                logActivity($userId, 'Update Payroll', "Updated payroll ID: $id");
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Payroll updated successfully!'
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
