# Complete Authentication System Analysis & Troubleshooting Guide

## Overview
This guide explains the registration and login flow, identifies common issues, and provides solutions.

---

## 📋 System Flow

### Registration Flow
1. **User enters data** → Registration form collects: name, email, password, DOB, gender, role
2. **Frontend validation** → Checks if all fields filled, password ≥ 6 chars
3. **API call** → POST to `backend/api/auth/register.php`
4. **Backend validation** → Re-validate all inputs (ALWAYS validate on backend!)
5. **Email check** → Ensures email not already registered
6. **Password hashing** → Hash password using bcrypt before storing
7. **Database insert** → Store user with hashed password, NOT plain text!
8. **Employee record** → Create employee_code and link to employees table
9. **Leave balance** → Create leave_balance record for the year
10. **Activity log** → Log the registration
11. **Response** → Return success and redirect to login.html

### Login Flow
1. **User enters credentials** → email/username, password, role
2. **Frontend validation** → Basic checks
3. **API call** → POST to `backend/api/auth/login.php`
4. **Find user** → Query database by email or username
5. **Verify password** → Use password_verify() to check against hash
6. **Check role** → Ensure selected role matches user's role
7. **Check active status** → Verify user is not deactivated
8. **Session creation** → Set $_SESSION variables
9. **Auto check-in** → Record attendance
10. **Response** → Return success with redirect URL

---

## 🐛 COMMON MISTAKES & SOLUTIONS

### Mistake #1: Storing Plain Text Passwords
**❌ WRONG:**
```php
// DON'T DO THIS!
$stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $name, $email, $password);  // Plain password!
$stmt->execute();
```

**✅ CORRECT:**
```php
// DO THIS!
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);  // Hash it first!
$stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $name, $email, $hashedPassword);  // Store hash
$stmt->execute();
```

**Why:** If database is breached, attackers get hashed passwords (which are hard to crack), not plain passwords.

---

### Mistake #2: Using Wrong Password Verification
**❌ WRONG:**
```php
// DON'T DO THIS!
if ($user['password'] === $password) {  // Direct comparison of hash to plain text!
    echo "Login success";
}
```

**✅ CORRECT:**
```php
// DO THIS!
if (password_verify($password, $user['password'])) {  // Proper verification!
    echo "Login success";
}
```

**Why:** Hashes are one-way. You can't compare plain text to hash directly. Use password_verify() to safely check.

---

### Mistake #3: Not Re-validating on Backend
**❌ WRONG:**
```javascript
// DON'T DO ONLY THIS!
// Frontend JS validation only
if (password.length < 6) {
    alert("Password too short!");
}
// Then send to backend without checking again
```

**✅ CORRECT:**
```php
// ALWAYS do this on backend!
if (empty($password)) {
    jsonResponse(['success' => false, 'message' => 'Password is required'], 400);
}

if (strlen($password) < 6) {
    jsonResponse(['success' => false, 'message' => 'Password must be at least 6 characters'], 400);
}
```

**Why:** Frontend validation can be bypassed. Backend validation ensures security.

---

### Mistake #4: Not Handling Database Connection Errors
**❌ WRONG:**
```php
// DON'T DO THIS!
$result = $conn->query("SELECT * FROM users WHERE email = ?");
if ($result) {
    $user = $result->fetch_assoc();
}
// If query fails, what happens? No error handling!
```

**✅ CORRECT:**
```php
// DO THIS!
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
if (!$stmt) {
    error_log("Database prepare error: " . $conn->error);
    jsonResponse(['success' => false, 'message' => 'Database error'], 500);
}

$stmt->bind_param("s", $email);
if (!$stmt->execute()) {
    error_log("Database execute error: " . $stmt->error);
    jsonResponse(['success' => false, 'message' => 'Database error'], 500);
}

$result = $stmt->get_result();
if ($result->num_rows === 0) {
    jsonResponse(['success' => false, 'message' => 'User not found'], 404);
}

$user = $result->fetch_assoc();
```

**Why:** Prevents silent failures and helps debug issues.

---

### Mistake #5: Not Sanitizing Input
**❌ WRONG:**
```php
// DON'T DO THIS!
$email = $_POST['email'];  // Direct input!
$name = $_POST['name'];

$stmt = $conn->prepare("INSERT INTO users (email, name) VALUES (?, ?)");
// SQL injection possible if using string concatenation instead of prepared statements
```

**✅ CORRECT:**
```php
// DO THIS!
$data = json_decode(file_get_contents('php://input'), true);
$email = sanitize($data['email'] ?? '');  // Use sanitize function
$name = sanitize($data['name'] ?? '');

// Or manually:
$email = htmlspecialchars(trim($email), ENT_QUOTES, 'UTF-8');
$name = htmlspecialchars(trim($name), ENT_QUOTES, 'UTF-8');

// Always use prepared statements with bound parameters
$stmt = $conn->prepare("INSERT INTO users (email, name) VALUES (?, ?)");
$stmt->bind_param("ss", $email, $name);
$stmt->execute();
```

**Why:** Prevents XSS and SQL injection attacks.

---

### Mistake #6: Improper Session Handling
**❌ WRONG:**
```php
// DON'T DO THIS!
// Forgetting to start session or starting it after output
echo "Some output";
session_start();  // ERROR: Headers already sent!

$_SESSION['user_id'] = $user['id'];  // Won't work
```

**✅ CORRECT:**
```php
// DO THIS!
// Make sure session_start() is FIRST thing in the file
session_start();

// Add headers BEFORE any output
header("Content-Type: application/json");

// THEN set session variables
$_SESSION['user_id'] = $user['id'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];
```

**Why:** Sessions must be initialized before any output.

---

### Mistake #7: Not Checking User Status
**❌ WRONG:**
```php
// DON'T DO THIS!
$user = getUserByEmail($email);
if (verifyPassword($password, $user['password'])) {
    // Login success - but what if user is deactivated?!
    $_SESSION['user_id'] = $user['id'];
}
```

**✅ CORRECT:**
```php
// DO THIS!
$user = getUserByEmail($email);
if (!$user) {
    jsonResponse(['success' => false, 'message' => 'Invalid credentials'], 401);
}

if (!verifyPassword($password, $user['password'])) {
    jsonResponse(['success' => false, 'message' => 'Invalid credentials'], 401);
}

// Check if account is active
if (!$user['is_active']) {
    jsonResponse(['success' => false, 'message' => 'Account deactivated. Contact admin.'], 403);
}

$_SESSION['user_id'] = $user['id'];
```

**Why:** Prevents deactivated users from logging in.

---

### Mistake #8: Case-Sensitive Email Comparison
**❌ WRONG:**
```php
// DON'T DO THIS!
// User registers with: John@Email.com
// User tries to login with: john@email.com
// These won't match if compared directly!

if ($email === $registeredEmail) {  // Case sensitive!
    // Login success
}
```

**✅ CORRECT:**
```php
// DO THIS!
// Method 1: Store emails in lowercase in database
$email = strtolower(trim($email));

// Method 2: Use LOWER() in SQL queries
$stmt = $conn->prepare("SELECT * FROM users WHERE LOWER(email) = LOWER(?)");
$stmt->bind_param("s", $email);
$stmt->execute();
```

**Why:** Email addresses are case-insensitive. Users should be able to login regardless of case.

---

### Mistake #9: Not Validating Email Format
**❌ WRONG:**
```php
// DON'T DO THIS!
if (!empty($email)) {
    // Email might be "notanemail" or "@@@@" - still accepted!
    $stmt = $conn->prepare("INSERT INTO users (email) VALUES (?)");
}
```

**✅ CORRECT:**
```php
// DO THIS!
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Invalid email format'], 400);
}

// Or use helper function:
if (!isValidEmail($email)) {
    jsonResponse(['success' => false, 'message' => 'Invalid email format'], 400);
}
```

**Why:** Prevents invalid email addresses in the system.

---

### Mistake #10: Not Checking for Duplicate Emails on Registration
**❌ WRONG:**
```php
// DON'T DO THIS!
// User submits registration without checking if email exists
$stmt = $conn->prepare("INSERT INTO users (email, password) VALUES (?, ?)");
$stmt->execute();  // Will fail if email exists - poor user experience!
```

**✅ CORRECT:**
```php
// DO THIS!
$existingUser = getUserByEmail($email);
if ($existingUser) {
    jsonResponse(['success' => false, 'message' => 'Email already registered!'], 409);
}

// Only then insert
$stmt = $conn->prepare("INSERT INTO users (email, password) VALUES (?, ?)");
$stmt->execute();
```

**Why:** Provides better error feedback and prevents cryptic database errors.

---

## 🔍 DEBUGGING CHECKLIST

If login fails after registration, check these in order:

### 1. Database Connection
```php
<?php
require 'backend/config/database.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} else {
    echo "Connected successfully!";
    
    // Check if users table exists
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result->num_rows > 0) {
        echo "Users table exists!";
    } else {
        echo "ERROR: Users table not found!";
    }
}
?>
```

### 2. User Registration Verification
```php
<?php
require 'backend/config/database.php';

$email = 'test@example.com';
$stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo "User found in database:<br>";
    echo "ID: " . $user['id'] . "<br>";
    echo "Name: " . $user['name'] . "<br>";
    echo "Email: " . $user['email'] . "<br>";
    echo "Role: " . $user['role'] . "<br>";
    echo "Password Hash: " . substr($user['password'], 0, 20) . "...<br>";
} else {
    echo "User NOT found in database!";
}
?>
```

### 3. Password Verification
```php
<?php
require 'backend/config/functions.php';
require 'backend/config/database.php';

$testPassword = 'test123';
$email = 'test@example.com';

$stmt = $conn->prepare("SELECT password FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (password_verify($testPassword, $user['password'])) {
    echo "✓ Password verification WORKS!";
} else {
    echo "✗ Password verification FAILED!<br>";
    echo "Hash in DB: " . $user['password'] . "<br>";
    echo "Testing password: " . $testPassword . "<br>";
}
?>
```

### 4. Session Testing
```php
<?php
// Add to top of login.php for debugging
error_log("Session ID: " . session_id());
error_log("Session status: " . session_status());
error_log("SESSION variables: " . print_r($_SESSION, true));
```

### 5. API Response Testing
```php
<?php
// Test registration
$ch = curl_init("http://localhost/Emp_track/backend/api/auth/register.php");
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'name' => 'Test User',
    'email' => 'test@example.com',
    'password' => 'test123',
    'dob' => '2000-01-01',
    'gender' => 'Male',
    'role' => 'Employee'
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
$response = curl_exec($ch);
echo "Registration Response: " . $response;

// Then test login
$ch = curl_init("http://localhost/Emp_track/backend/api/auth/login.php");
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'username' => 'test@example.com',
    'password' => 'test123',
    'role' => 'Employee'
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
$response = curl_exec($ch);
echo "Login Response: " . $response;
?>
```

---

## ✅ VERIFICATION STEPS

### After Registration:
1. ✓ Check user appears in database
2. ✓ Verify password is hashed (starts with $2y$)
3. ✓ Check email is exact match
4. ✓ Verify role is set correctly
5. ✓ Check is_active = 1

### Before Login:
1. ✓ User record exists in database
2. ✓ Email matches exactly (case-insensitive recommended)
3. ✓ Password hash is valid bcrypt format
4. ✓ User role exists in system

### During Login:
1. ✓ Database query finds the user
2. ✓ Password verification passes
3. ✓ Role matches selected role
4. ✓ User is active (is_active = 1)
5. ✓ Session created successfully

---

## 🛡️ SECURITY BEST PRACTICES

1. **Always hash passwords** - Use PASSWORD_DEFAULT (currently bcrypt)
2. **Use prepared statements** - Prevents SQL injection
3. **Validate on both ends** - Frontend AND backend
4. **Don't expose sensitive info** - Don't say "email doesn't exist" vs "email or password wrong"
5. **Use HTTPS** - Especially for authentication
6. **Log failed attempts** - Track suspicious activity
7. **Implement rate limiting** - Prevent brute force attacks
8. **Use strong session security** - Regenerate session ID after login
9. **Clear sensitive data** - Don't store passwords in logs or URLs
10. **Keep dependencies updated** - PHP, MySQL, libraries

---

## 📝 TESTING AUTHENTICATION SYSTEM

See `test_auth_complete.php` in project root for automated testing.

Run it: `php test_auth_complete.php`

It will test:
- Database connectivity
- User registration with validation
- Password hashing
- Duplicate email detection
- User login with password verification
- Role validation
- Session handling

---

## 💡 COMMON ERROR MESSAGES & FIXES

| Error | Cause | Solution |
|-------|-------|----------|
| "Invalid credentials" | Often password wrong (hash mismatch) | Re-register, ensure password hashed |
| "Email already registered" | User registered before | Check database, use different email |
| "Database error" | Connection or query issue | Check database credentials, connection |
| "Headers already sent" | Session start after output | Move session_start() to top of file |
| "Table doesn't exist" | Tables not created | Run setup_fresh.php |
| "user_id not set in SESSION" | Login failed silently | Check password_verify() result |
| "Email not found" | Wrong email/username | Verify email in database, case-sensitive? |

---

## 📚 FILES INVOLVED

- `backend/api/auth/register.php` - Registration endpoint
- `backend/api/auth/login.php` - Login endpoint
- `backend/config/database.php` - Database connection
- `backend/config/functions.php` - Helper functions (password_hash, password_verify, etc)
- `Register.html` - Registration form
- `login.html` - Login form
- `backend/database.sql` - Database schema

---

## 🎯 QUICK FIX STEPS

If registration works but login fails:

1. **Check database**: Run debugging query for user
2. **Test password**: Use password_verify() with known credentials
3. **Check session**: Verify session_start() and $_SESSION setup
4. **Check role**: Ensure role in database matches role selector
5. **Check active**: Verify is_active = 1
6. **Check API**: Test API directly with curl or Postman

See sections above for exact code and testing methods.
