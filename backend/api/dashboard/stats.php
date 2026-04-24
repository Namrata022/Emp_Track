<?php
/**
 * Dashboard Stats API for EMP Track Project (MySQLi)
 * Returns statistics for dashboard based on user role
 */

require_once '../../config/database.php';
require_once '../../config/functions.php';

// Require login
requireLogin();

$userId = getCurrentUserId();
$role = getCurrentUserRole();

try {
    $stats = [];
    
    // Common user stats
    $stats['user'] = [
        'id' => $userId,
        'name' => $_SESSION['name'] ?? '',
        'role' => $role
    ];
    
    if ($role === 'Admin') {
        // Admin stats
        $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_active = 1");
        $totalEmployees = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
        $newEmployees = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT SUM(net_salary) as total FROM payroll WHERE payment_status = 'Paid'");
        $totalPayroll = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM leave_requests WHERE status = 'Pending_Admin'");
        $pendingLeave = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM tasks");
        $totalTasks = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE status = 'Completed'");
        $completedTasks = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE status = 'Pending'");
        $pendingTasks = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM attendance WHERE date = CURDATE() AND status = 'On Leave'");
        $onLeaveToday = $result->fetch_assoc()['total'];
        
        // Trends & Department Data
        $payrollTrend = [];
        $res = $conn->query("SELECT DATE_FORMAT(payment_date, '%b') as month, SUM(net_salary) as total 
                             FROM payroll WHERE payment_status = 'Paid' 
                             GROUP BY month ORDER BY payment_date DESC LIMIT 6");
        while($row = $res->fetch_assoc()) $payrollTrend[] = $row;

        $attendanceTrend = [];
        $res = $conn->query("SELECT DATE_FORMAT(date, '%a') as day, 
                             SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present,
                             SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent
                             FROM attendance WHERE date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                             GROUP BY date ORDER BY date ASC");
        while($row = $res->fetch_assoc()) $attendanceTrend[] = $row;

        $deptBreakdown = [];
        $res = $conn->query("SELECT department, COUNT(*) as count FROM employees GROUP BY department");
        while($row = $res->fetch_assoc()) $deptBreakdown[] = $row;
        
        // Attendance Rate
        $res = $conn->query("SELECT 
                             COUNT(*) as total,
                             SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present
                             FROM attendance WHERE MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())");
        $attData = $res->fetch_assoc();
        $attRate = $attData['total'] > 0 ? round(($attData['present'] / $attData['total']) * 100) : 95;

        $stats['dashboard'] = [
            'total_employees' => $totalEmployees,
            'new_employees' => $newEmployees,
            'total_payroll' => $totalPayroll ?? 0,
            'pending_leave' => $pendingLeave,
            'attendance_rate' => $attRate,
            'total_tasks' => $totalTasks,
            'completed_tasks' => $completedTasks,
            'pending_tasks' => $pendingTasks,
            'on_leave_today' => $onLeaveToday,
            'payroll_trend' => array_reverse($payrollTrend),
            'attendance_trend' => $attendanceTrend,
            'department_breakdown' => $deptBreakdown
        ];
        
    } elseif ($role === 'HR/Manager') {
        // HR stats
        $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_active = 1");
        $totalEmployees = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM leave_requests WHERE status = 'Pending_HR'");
        $pendingLeave = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(DISTINCT department) as total FROM employees WHERE department IS NOT NULL");
        $totalDepartments = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT SUM(net_salary) as total FROM payroll WHERE payment_status = 'Paid'");
        $totalPayroll = $result->fetch_assoc()['total'];
        
        $stats['dashboard'] = [
            'total_employees' => $totalEmployees,
            'new_employees' => $conn->query("SELECT COUNT(*) as total FROM users WHERE MONTH(created_at) = MONTH(CURDATE())")->fetch_assoc()['total'],
            'total_payroll' => $totalPayroll ?? 0,
            'pending_leave' => $pendingLeave,
            'total_departments' => $totalDepartments,
            'job_applications' => 15
        ];
        
    } elseif ($role === 'Task Manager') {
        // Task Manager stats
        $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_active = 1");
        $totalEmployees = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM attendance WHERE date = CURDATE() AND status = 'On Leave'");
        $onLeave = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM tasks");
        $totalTasks = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE status = 'Completed'");
        $completedTasks = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE status IN ('Pending', 'In Progress')");
        $pendingTasks = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE due_date < CURDATE() AND status != 'Completed'");
        $overdueTasks = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT SUM(net_salary) as total FROM payroll WHERE payment_status = 'Paid'");
        $totalPayroll = $result->fetch_assoc()['total'];
        
        $stats['dashboard'] = [
            'total_employees' => $totalEmployees,
            'on_leave' => $onLeave,
            'total_payroll' => $totalPayroll ?? 0,
            'total_tasks' => $totalTasks,
            'completed_tasks' => $completedTasks,
            'pending_tasks' => $pendingTasks,
            'overdue_tasks' => $overdueTasks
        ];
    } else {
        // Employee stats
        $stmt = $conn->prepare("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN due_date < CURDATE() AND status != 'Completed' THEN 1 ELSE 0 END) as overdue
            FROM tasks WHERE assigned_to = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $taskStats = $result->fetch_assoc();
        
        $year = date('Y');
        $balance = getLeaveBalance($userId, $year);
        
        $stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = CURDATE()");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $todayAttendance = $result->fetch_assoc();

        $stats['dashboard'] = [
            'tasks' => [
                'total' => $taskStats['total'],
                'completed' => $taskStats['completed'],
                'pending' => $taskStats['pending'],
                'in_progress' => $taskStats['in_progress'],
                'overdue' => $taskStats['overdue']
            ],
            'leave_balance' => [
                'sick' => ($balance['sick_leave'] ?? 10) - ($balance['used_sick_leave'] ?? 0),
                'casual' => ($balance['casual_leave'] ?? 12) - ($balance['used_casual_leave'] ?? 0),
                'annual' => ($balance['annual_leave'] ?? 15) - ($balance['used_annual_leave'] ?? 0)
            ],
            'attendance' => [
                'status' => $todayAttendance['status'] ?? 'Not Marked',
                'check_in' => $todayAttendance['check_in'] ?? null,
                'check_out' => $todayAttendance['check_out'] ?? null
            ]
        ];
    }
    
    // Ensure meetings table exists (Global)
    $conn->query("CREATE TABLE IF NOT EXISTS meetings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        description TEXT,
        meeting_date DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        meeting_link VARCHAR(255),
        participant_type ENUM('All', 'Department', 'Individual') DEFAULT 'All',
        department VARCHAR(50),
        user_id INT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Fetch department for current user
    $empDept = '';
    $stmt = $conn->prepare("SELECT department FROM employees WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $empDeptSearchResult = $stmt->get_result()->fetch_assoc();
    $empDept = $empDeptSearchResult['department'] ?? '';

    // Get upcoming meetings for anyone
    $stmt = $conn->prepare("SELECT * FROM meetings 
                            WHERE meeting_date >= CURDATE() 
                            AND (participant_type = 'All' 
                                 OR (participant_type = 'Department' AND department = ?) 
                                 OR (participant_type = 'Individual' AND user_id = ?))
                            ORDER BY meeting_date ASC, start_time ASC LIMIT 5");
    $stmt->bind_param("si", $empDept, $userId);
    $stmt->execute();
    $upcomingMeetings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Merge meetings into stats if dashboard exists
    if (isset($stats['dashboard'])) {
        $stats['dashboard']['meetings'] = [
            'total' => count($upcomingMeetings),
            'list' => $upcomingMeetings
        ];
    }

    
    // Get recent announcements
    $result = $conn->query("SELECT * FROM announcements WHERE is_active = 1 ORDER BY created_at DESC LIMIT 5");
    $stats['announcements'] = $result->fetch_all(MYSQLI_ASSOC);
    
    // Get upcoming tasks
    if ($role !== 'Admin') {
        $stmt = $conn->prepare("SELECT t.*, u.name as created_by_name 
                                FROM tasks t 
                                JOIN users u ON t.created_by = u.id 
                                WHERE t.assigned_to = ? AND t.status != 'Completed' 
                                ORDER BY t.due_date ASC LIMIT 5");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['upcoming_tasks'] = $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Fetch personal attendance for any logged in user (to show personal timer on dashboard)
    $stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = CURDATE()");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $todayAttendance = $result->fetch_assoc();
    
    if (isset($stats['dashboard'])) {
        $stats['dashboard']['personal_attendance'] = [
            'status' => $todayAttendance['status'] ?? 'Not Marked',
            'check_in' => $todayAttendance['check_in'] ?? null,
            'check_out' => $todayAttendance['check_out'] ?? null
        ];
        
        // For backwards compatibility with Employee dashboard
        if ($role === 'Employee') {
            $stats['dashboard']['attendance'] = $stats['dashboard']['personal_attendance'];
        }
    }

    jsonResponse([
        'success' => true,
        'stats' => $stats
    ]);
    
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Database error'], 500);
}
