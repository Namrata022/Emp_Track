<?php
/**
 * Database Setup Script for EMP Track
 * Run this file to set up the database and create test users
 */

$host = "localhost";
$username = "root";
$password = "";
$dbname = "emp_track";

echo "<h1>EMP Track Database Setup</h1>";

// Create connection
$conn = new mysqli("localhost", "root", "", "emp_track", 3306);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<p>✓ Connected to MySQL successfully</p>";

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    echo "<p>✓ Database '$dbname' created or already exists</p>";
} else {
    die("<p style='color:red'>Error creating database: " . $conn->error . "</p>");
}

$conn->select_db($dbname);
echo "<p>✓ Using database: $dbname</p>";

// Read and execute SQL file
$sql_file = file_get_contents('backend/database.sql');
$statements = explode(';', $sql_file);

foreach ($statements as $statement) {
    $statement = trim($statement);
    if (!empty($statement) && strpos($statement, '--') !== 0) {
        $conn->query($statement);
    }
}
echo "<p>✓ Tables created successfully</p>";

// Create test users - Only Admin by default, other users can be added dynamically
$users = [
    ['name' => 'Admin', 'email' => 'admin@emptrack.com', 'password' => password_hash('admin123', PASSWORD_DEFAULT), 'role' => 'Admin', 'dept' => 'Administration', 'position' => 'System Administrator', 'salary' => 50000],
];

foreach ($users as $user) {
    // Check if user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $user['email']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, is_active) VALUES (?, ?, ?, ?, 1)");
        $stmt->bind_param("ssss", $user['name'], $user['email'], $user['password'], $user['role']);
        $stmt->execute();
        $user_id = $conn->insert_id;
        
        // Insert employee details
        $emp_code = 'EMP' . str_pad($user_id, 3, '0', STR_PAD_LEFT);
        $stmt = $conn->prepare("INSERT INTO employees (user_id, employee_code, department, position, salary, join_date, employment_type) VALUES (?, ?, ?, ?, ?, CURDATE(), 'Full-time')");
        $stmt->bind_param("isssd", $user_id, $emp_code, $user['dept'], $user['position'], $user['salary']);
        $stmt->execute();
        
        // Insert leave balance
        $year = date('Y');
        $stmt = $conn->prepare("INSERT INTO leave_balance (user_id, year, sick_leave, casual_leave, annual_leave) VALUES (?, ?, 10, 12, 15)");
        $stmt->bind_param("ii", $user_id, $year);
        $stmt->execute();
        
        echo "<p style='color:green'>✓ Created user: " . $user['name'] . " (" . $user['role'] . ") - " . $user['email'] . "</p>";
    } else {
        echo "<p style='color:blue'>○ User already exists: " . $user['name'] . " (" . $user['role'] . ")</p>";
    }
}

// Create sample announcements
$announcements = [
    ['title' => 'Welcome to EMP Track', 'content' => 'Welcome to our new Employee Management System!', 'priority' => 'High'],
    ['title' => 'Office Timing Update', 'content' => 'Office timing is now 9:00 AM to 6:00 PM', 'priority' => 'Normal'],
    ['title' => 'New HR Policy', 'content' => 'Please check the new HR policies in the documents section.', 'priority' => 'Normal'],
];

foreach ($announcements as $ann) {
    $stmt = $conn->prepare("INSERT INTO announcements (title, content, posted_by, priority, is_active) VALUES (?, ?, 1, ?, 1)");
    $stmt->bind_param("sss", $ann['title'], $ann['content'], $ann['priority']);
    $stmt->execute();
}
echo "<p>✓ Sample announcements created</p>";

// Create sample payroll records
$month = date('n');
$year = date('Y');

$user_ids = $conn->query("SELECT id FROM users");
while ($row = $user_ids->fetch_assoc()) {
    $user_id = $row['id'];
    
    // Check if payroll exists
    $stmt = $conn->prepare("SELECT id FROM payroll WHERE user_id = ? AND month = ? AND year = ?");
    $stmt->bind_param("iii", $user_id, $month, $year);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        $salary = 30000;
        $tax = $salary * 0.1;
        $net = $salary - $tax;
        
        $stmt = $conn->prepare("INSERT INTO payroll (user_id, month, year, basic_salary, tax, net_salary, payment_date, payment_status) VALUES (?, ?, ?, ?, ?, ?, CURDATE(), 'Paid')");
        $stmt->bind_param("iiiddd", $user_id, $month, $year, $salary, $tax, $net);
        $stmt->execute();
    }
}
echo "<p>✓ Sample payroll records created</p>";

echo "<hr>";
echo "<h2>Setup Complete!</h2>";
echo "<h3>Test Login Credentials:</h3>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Role</th><th>Name</th><th>Email</th><th>Password</th></tr>";
echo "<tr><td>Admin</td><td>Admin</td><td>admin@emptrack.com</td><td>admin123</td></tr>";
echo "</table>";

echo "<p><strong>Note:</strong> Only Admin user is created by default. Additional users (HR/Manager, Task Manager, Employees) should be added dynamically through the admin panel.</p>";
echo "<p><a href='login.html'>Go to Login Page</a></p>";

$conn->close();
?>
