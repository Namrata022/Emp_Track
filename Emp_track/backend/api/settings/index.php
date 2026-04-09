<?php
/**
 * Settings API for EMP Track Project
 */

require_once '../../config/database.php';
require_once '../../config/functions.php';

requireLogin();
if (!hasRole('Admin')) {
    jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGet();
        break;
    case 'POST':
        handlePost();
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

function handleGet() {
    global $conn;
    $res = $conn->query("SELECT * FROM system_settings LIMIT 1");
    $settings = $res->fetch_assoc();
    
    if (!$settings) {
        jsonResponse(['success' => false, 'message' => 'Settings not found'], 404);
    }
    
    jsonResponse(['success' => true, 'settings' => $settings]);
}

function handlePost() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        jsonResponse(['success' => false, 'message' => 'No data provided'], 400);
    }
    
    $fields = [
        'company_name', 'business_email', 'tax_id', 'timezone', 'phone_number', 'country', 'company_address',
        'email_notifications', 'auto_approve_leave', 'two_factor_auth', 'self_service_portal', 'gps_tracking', 'weekly_reports',
        'annual_casual_leave', 'annual_sick_leave', 'annual_paid_leave', 'carry_forward_limit', 'min_notice_period', 'max_consecutive_days'
    ];
    
    $updateParts = [];
    $types = '';
    $params = [];
    
    foreach ($fields as $field) {
        if (isset($data[$field])) {
            $updateParts[] = "$field = ?";
            $val = $data[$field];
            
            // Type conversion
            if (in_array($field, ['email_notifications', 'auto_approve_leave', 'two_factor_auth', 'self_service_portal', 'gps_tracking', 'weekly_reports'])) {
                $val = (int)$val;
                $types .= 'i';
            } elseif (strpos($field, 'annual_') === 0 || in_array($field, ['carry_forward_limit', 'min_notice_period', 'max_consecutive_days'])) {
                $val = (int)$val;
                $types .= 'i';
            } else {
                $val = (string)$val;
                $types .= 's';
            }
            $params[] = $val;
        }
    }
    
    if (empty($updateParts)) {
        jsonResponse(['success' => false, 'message' => 'No valid fields to update'], 400);
    }
    
    $sql = "UPDATE system_settings SET " . implode(', ', $updateParts) . " WHERE id = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        logActivity(getCurrentUserId(), 'Update Settings', "Updated system settings");
        jsonResponse(['success' => true, 'message' => 'Settings updated successfully']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Update failed: ' . $conn->error], 500);
    }
}
?>
