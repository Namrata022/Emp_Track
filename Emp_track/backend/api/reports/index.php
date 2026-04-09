<?php
/**
 * Reports API for EMP Track Project (MySQLi)
 * Generates various reports for Admin/HR
 */

require_once '../../config/database.php';
require_once '../../config/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Require login
requireLogin();
$role = getCurrentUserRole();

// Only Admin/HR can access reports
if (!in_array($role, ['Admin', 'HR/Manager'])) {
    jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
}

try {
    switch ($action) {
        case 'attendance':
            // Attendance report
            $month = $_GET['month'] ?? date('n');
            $year = $_GET['year'] ?? date('Y');
            
            $stmt = $conn->prepare("SELECT 
                u.id,
                u.name,
                e.employee_code,
                e.department,
                COUNT(a.id) as total_days,
                SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) as late_days,
                SUM(CASE WHEN a.status = 'On Leave' THEN 1 ELSE 0 END) as leave_days,
                SUM(a.work_hours) as total_hours
                FROM users u
                LEFT JOIN employees e ON u.id = e.user_id
                LEFT JOIN attendance a ON u.id = a.user_id 
                    AND MONTH(a.date) = ? AND YEAR(a.date) = ?
                WHERE u.is_active = 1
                GROUP BY u.id, u.name, e.employee_code, e.department
                ORDER BY u.name");
            
            $stmt->bind_param("ii", $month, $year);
            $stmt->execute();
            $result = $stmt->get_result();
            $report = $result->fetch_all(MYSQLI_ASSOC);
            
            jsonResponse([
                'success' => true,
                'report' => $report,
                'month' => $month,
                'year' => $year
            ]);
            break;
            
        case 'payroll':
            // Payroll report
            $month = $_GET['month'] ?? date('n');
            $year = $_GET['year'] ?? date('Y');
            
            $stmt = $conn->prepare("SELECT 
                u.id,
                u.name,
                e.employee_code,
                e.department,
                p.basic_salary,
                p.allowances,
                p.deductions,
                p.tax,
                p.net_salary,
                p.payment_status
                FROM users u
                LEFT JOIN employees e ON u.id = e.user_id
                LEFT JOIN payroll p ON u.id = p.user_id 
                    AND p.month = ? AND p.year = ?
                WHERE u.is_active = 1
                ORDER BY u.name");
            
            $stmt->bind_param("ii", $month, $year);
            $stmt->execute();
            $result = $stmt->get_result();
            $report = $result->fetch_all(MYSQLI_ASSOC);
            
            // Calculate totals
            $totals = [
                'basic_salary' => 0,
                'allowances' => 0,
                'deductions' => 0,
                'tax' => 0,
                'net_salary' => 0
            ];
            
            foreach ($report as $row) {
                $totals['basic_salary'] += $row['basic_salary'] ?? 0;
                $totals['allowances'] += $row['allowances'] ?? 0;
                $totals['deductions'] += $row['deductions'] ?? 0;
                $totals['tax'] += $row['tax'] ?? 0;
                $totals['net_salary'] += $row['net_salary'] ?? 0;
            }
            
            jsonResponse([
                'success' => true,
                'report' => $report,
                'totals' => $totals,
                'month' => $month,
                'year' => $year
            ]);
            break;
            
        case 'leave':
            // Leave report
            $year = $_GET['year'] ?? date('Y');
            
            $stmt = $conn->prepare("SELECT 
                u.id,
                u.name,
                e.employee_code,
                e.department,
                lb.sick_leave,
                lb.used_sick_leave,
                lb.casual_leave,
                lb.used_casual_leave,
                lb.annual_leave,
                lb.used_annual_leave,
                (SELECT COUNT(*) FROM leave_requests WHERE user_id = u.id AND YEAR(start_date) = ? AND status = 'Approved') as total_leave_taken
                FROM users u
                LEFT JOIN employees e ON u.id = e.user_id
                LEFT JOIN leave_balance lb ON u.id = lb.user_id AND lb.year = ?
                WHERE u.is_active = 1
                ORDER BY u.name");
            
            $stmt->bind_param("ii", $year, $year);
            $stmt->execute();
            $result = $stmt->get_result();
            $report = $result->fetch_all(MYSQLI_ASSOC);
            
            jsonResponse([
                'success' => true,
                'report' => $report,
                'year' => $year
            ]);
            break;
            
        case 'employees':
            // Employee report
            $department = $_GET['department'] ?? '';
            
            $sql = "SELECT 
                u.id,
                u.name,
                u.email,
                u.role,
                u.gender,
                u.created_at,
                e.employee_code,
                e.department,
                e.position,
                e.salary,
                e.join_date,
                e.employment_type
                FROM users u
                LEFT JOIN employees e ON u.id = e.user_id
                WHERE u.is_active = 1";
            
            if (!empty($department)) {
                $sql .= " AND e.department = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $department);
                $stmt->execute();
                $result = $stmt->get_result();
                $report = $result->fetch_all(MYSQLI_ASSOC);
            } else {
                $result = $conn->query($sql);
                $report = $result->fetch_all(MYSQLI_ASSOC);
            }
            
            jsonResponse([
                'success' => true,
                'report' => $report
            ]);
            break;
            
        case 'tasks':
            // Tasks report
            $status = $_GET['status'] ?? '';
            $assignedTo = $_GET['assigned_to'] ?? '';
            
            $sql = "SELECT 
                t.id,
                t.title,
                t.status,
                t.priority,
                t.due_date,
                t.completed_date,
                t.created_at,
                u.name as assigned_to,
                c.name as created_by
                FROM tasks t
                JOIN users u ON t.assigned_to = u.id
                JOIN users c ON t.created_by = c.id
                WHERE 1=1";
            
            if (!empty($status)) {
                $sql .= " AND t.status = ?";
                $hasStatus = true;
            } else {
                $hasStatus = false;
            }
            
            if (!empty($assignedTo)) {
                $sql .= " AND t.assigned_to = ?";
                $hasAssigned = true;
            } else {
                $hasAssigned = false;
            }
            
            $sql .= " ORDER BY t.due_date ASC, 
                CASE t.priority 
                    WHEN 'Urgent' THEN 1 
                    WHEN 'High' THEN 2 
                    WHEN 'Medium' THEN 3 
                    WHEN 'Low' THEN 4 
                END";
            
            if ($hasStatus || $hasAssigned) {
                $stmt = $conn->prepare($sql);
                if ($hasStatus && $hasAssigned) {
                    $stmt->bind_param("si", $status, $assignedTo);
                } elseif ($hasStatus) {
                    $stmt->bind_param("s", $status);
                } else {
                    $stmt->bind_param("i", $assignedTo);
                }
                $stmt->execute();
                $result = $stmt->get_result();
                $report = $result->fetch_all(MYSQLI_ASSOC);
            } else {
                $result = $conn->query($sql);
                $report = $result->fetch_all(MYSQLI_ASSOC);
            }
            
            jsonResponse([
                'success' => true,
                'report' => $report
            ]);
            break;
            
        case 'summary':
            // Overall summary report
            $month = $_GET['month'] ?? date('n');
            $year = $_GET['year'] ?? date('Y');
            
            // Employee stats
            $totalEmployees = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_active = 1")->fetch_assoc()['total'];
            $newEmployees = $conn->query("SELECT COUNT(*) as total FROM users WHERE MONTH(created_at) = $month AND YEAR(created_at) = $year")->fetch_assoc()['total'];
            
            // Attendance stats
            $attendanceStats = $conn->query("SELECT 
                SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present,
                SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent,
                SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late,
                SUM(CASE WHEN status = 'On Leave' THEN 1 ELSE 0 END) as on_leave
                FROM attendance 
                WHERE MONTH(date) = $month AND YEAR(date) = $year")->fetch_assoc();
            
            // Leave stats
            $leaveStats = $conn->query("SELECT 
                SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
                FROM leave_requests 
                WHERE YEAR(start_date) = $year")->fetch_assoc();
            
            // Task stats
            $taskStats = $conn->query("SELECT 
                SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'Overdue' THEN 1 ELSE 0 END) as overdue
                FROM tasks")->fetch_assoc();
            
            // Payroll total
            $payrollResult = $conn->query("SELECT SUM(net_salary) as total FROM payroll WHERE month = $month AND year = $year AND payment_status = 'Paid'");
            $payrollTotal = $payrollResult->fetch_assoc()['total'];
            
            jsonResponse([
                'success' => true,
                'report' => [
                    'employees' => [
                        'total' => $totalEmployees,
                        'new' => $newEmployees
                    ],
                    'attendance' => $attendanceStats,
                    'leave' => $leaveStats,
                    'tasks' => $taskStats,
                    'payroll' => [
                        'total' => $payrollTotal ?? 0
                    ]
                ],
                'month' => $month,
                'year' => $year
            ]);
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Invalid report type'], 400);
    }
    
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Database error'], 500);
}
