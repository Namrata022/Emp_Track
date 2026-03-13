# Authentication System - Issue Resolution Flowchart

## When Login Fails After Registration

Use this flowchart to identify and fix the issue:

```
START: User registers successfully but login fails
│
├─ STEP 1: Check if user exists in database
│  │
│  ├─ NO → User NOT saved!
│  │   ├─ Check registration API response
│  │   ├─ Check database connection
│  │   ├─ Check INSERT statement in register.php
│  │   └─ Check PHP error logs
│  │
│  └─ YES → Continue to STEP 2
│
├─ STEP 2: Check password hash format
│  │
│  ├─ NOT starting with $2y$ → WRONG!
│  │   ├─ Likely plain text password stored
│  │   ├─ Solution: Update password using password_hash()
│  │   ├─┬ SQL: UPDATE users SET password = '...' WHERE email = '...'
│  │   ├─┴ Or re-register user
│  │   └─ Check line in register.php: hashPassword() used?
│  │
│  ├─ Length ≠ 60 → INVALID!
│  │   ├─ Truncated hash
│  │   ├─ Solution: Same as above
│  │   └─ Check password column in DB is VARCHAR(255) or TEXT
│  │
│  └─ Looks correct → Continue to STEP 3
│
├─ STEP 3: Test password_verify() function
│  │
│  ├─ FAILS → Password mismatch
│  │   ├─ Possible causes:
│  │   │  1. User forgot actual password
│  │   │  2. Password stored incorrectly
│  │   │  3. Different password hashing method used
│  │   └─ Solution: Re-register with known password
│  │
│  └─ PASSES → Continue to STEP 4
│
├─ STEP 4: Check login.php logic
│  │
│  ├─ Line: if (verifyPassword($password, $user['password']))
│  │   ├─ Should be: password_verify($password, $user['password'])
│  │   └─ If using ===, that's WRONG!
│  │
│  ├─ Check role validation:
│  │   ├─ if ($user['role'] !== $role) → Fails
│  │   ├─ Did user select correct role in login form?
│  │   └─ Check database role matches dropdown selection
│  │
│  └─ Check is_active status:
│      ├─ if (!$user['is_active']) → Fails with "Account deactivated"
│      └─ Solution: UPDATE users SET is_active = 1 WHERE email = '...'
│
├─ STEP 5: Check session handling
│  │
│  ├─ Session not starting:
│  │   ├─ session_start() not at top of login.php?
│  │   ├─ Output before session_start()?
│  │   └─ Solution: Move session_start() to first line
│  │
│  └─ Session variables not set:
│      ├─ $_SESSION['user_id'] = $_SESSION['email'] = $_SESSION['role'] = ?
│      └─ Solution: Add these lines after password verification
│
└─ SUCCESS: All checks passed, it works!
```

---

## 10-Minute Diagnostic Test

### Quick Test 1: Database Connection (1 min)
```php
<?php
require 'backend/config/database.php';
echo ($conn->connect_error ? "FAIL: " . $conn->connect_error : "PASS: Connected");
?>
```

### Quick Test 2: User Exists (1 min)
```sql
SELECT email, role FROM users WHERE email = 'your-test@email.com' LIMIT 1;
```
- **Expected:** 1 row with correct role
- **If not found:** User wasn't saved during registration

### Quick Test 3: Password Hash Valid (1 min)
```sql
SELECT 
  email,
  PASSWORD_START = LEFT(password, 4) as starts_with_2y,
  PASSWORD_LENGTH = LENGTH(password) as is_60_chars
FROM users 
WHERE email = 'your-test@email.com';
```
- **Expected:** starts_with_2y=1, is_60_chars=1
- **If not:** Password stored incorrectly

### Quick Test 4: Password Verification (1 min)
```php
<?php
require 'backend/config/functions.php';
require 'backend/config/database.php';

$stmt = $conn->prepare("SELECT password FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$email = 'your-test@email.com';
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$testPassword = 'your-password-here';
echo (password_verify($testPassword, $user['password']) ? "PASS: Password matches" : "FAIL: Password mismatch");
?>
```

### Quick Test 5: API Direct (1 min)
Using Browser Console (F12 → Console):
```javascript
// Test login API directly
fetch('backend/api/auth/login.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
        username: 'your-test@email.com',
        password: 'your-password-here',
        role: 'Employee'
    })
})
.then(r => r.json())
.then(d => console.log(d))
.catch(e => console.error(e));
```
- **Check Response tab** in Network tab
- **Should show:** `{success: true, ...}` or error message

### Quick Test 6: Session (1 min)
Add to top of login.php:
```php
error_log("SESSION: " . print_r($_SESSION, true));
```
Check logs to see if session variables are set.

---

## Most Common Causes & Fixes (80/20 Rule)

### #1: Plain Text Password (40% of cases)
**Symptom:** Password verification always fails

**Root Cause:**
```php
// WRONG - in register.php
$stmt = $conn->prepare("INSERT INTO users (password) VALUES (?)");
$stmt->bind_param("s", $password);  // Plain password!
$stmt->execute();
```

**Fix:**
```php
// CORRECT - in register.php
$hashedPassword = hashPassword($password);  // Hash FIRST!
$stmt = $conn->prepare("INSERT INTO users (password) VALUES (?)");
$stmt->bind_param("s", $hashedPassword);    // Insert hash
$stmt->execute();
```

**Verify:** Check password field starts with `$2y$`

### #2: Wrong Password Comparison (30% of cases)
**Symptom:** Even correct password fails

**Root Cause:**
```php
// WRONG - in login.php
if ($password === $user['password']) {  // Direct comparison with hash!
    echo "Login success";
}
```

**Fix:**
```php
// CORRECT - in login.php
if (password_verify($password, $user['password'])) {  // Use proper function!
    echo "Login success";
}
```

### #3: Role Mismatch (15% of cases)
**Symptom:** "Invalid role selected for this account"

**Root Cause:**
```javascript
// User registered as Employee
// But selected HR/Manager in login dropdown
```

**Fix:**
- Ensure role selected in login matches role user registered with
- Check database: `SELECT role FROM users WHERE email = '...'`

### #4: User Not Saved (10% of cases)
**Symptom:** User can register but not login (user not in database)

**Root Cause:**
- Database connection failed
- Email already existed (duplicate check failed)
- INSERT statement had error
- User clicked back before registration completed

**Fix:**
- Check if user appears in database
- Check for MySQL errors in logs
- Try registering again with different email

### #5: Session Not Set (5% of cases)
**Symptom:** Login succeeds but user gets logged out immediately

**Root Cause:**
```php
// WRONG - session_start() in middle of file
echo "Logging in...";
session_start();  // Too late! Headers already sent
```

**Fix:**
```php
// CORRECT - session_start() at TOP of file
<?php
session_start();  // First line!
// ... rest of code
```

---

## SQL Commands to Fix Issues

### Fix 1: User Password Plain Text → Hash
```sql
UPDATE users 
SET password = '$2y$10$awlM1323SDLQ6fYX5ODlx.vBPaYvm6oMOrkimaW4CyP0nba0a7nQi'
WHERE email = 'user@email.com';
-- This sets password to: admin123
```

### Fix 2: Reactivate Deactivated User
```sql
UPDATE users SET is_active = 1 WHERE email = 'user@email.com';
```

### Fix 3: Change User Role
```sql
UPDATE users SET role = 'HR/Manager' WHERE email = 'user@email.com';
```

### Fix 4: Delete Problematic User (and re-register)
```sql
DELETE FROM users WHERE email = 'user@email.com';
-- This cascades to employees, attendance, tasks, etc.
```

### Fix 5: See All Invalid Users
```sql
-- Plain text passwords
SELECT email FROM users WHERE password NOT LIKE '$2%' AND password != '';

-- Null/empty passwords
SELECT email FROM users WHERE password IS NULL OR password = '';

-- Inactive users
SELECT email FROM users WHERE is_active = 0;

-- Verify good users
SELECT email, LENGTH(password) as pwd_len FROM users 
WHERE password LIKE '$2y$%' AND is_active = 1;
```

---

## PHP Code Snippets to Add to Files

### Add to register.php (after password hashing)
```php
// Verify password was hashed correctly
if (strlen($hashedPassword) !== 60) {
    error_log("ERROR: Password hash length is " . strlen($hashedPassword) . ", expected 60");
    jsonResponse(['success' => false, 'message' => 'Password hashing error'], 500);
}
```

### Add to login.php (for debugging)
```php
// Debug: Log login attempt
error_log("Login attempt - Email: $username, Role: $role");

$user = getUserByEmail($username);
if (!$user) {
    error_log("  → User not found");
    jsonResponse(['success' => false, 'message' => 'Invalid credentials'], 401);
}

error_log("  → User found: " . $user['name']);

if (!password_verify($password, $user['password'])) {
    error_log("  → Password verification failed");
    error_log("  → Input hash attempt: " . substr(password_hash($password, PASSWORD_DEFAULT), 0, 20));
    jsonResponse(['success' => false, 'message' => 'Invalid credentials'], 401);
}

error_log("  → Password verified!");
// Continue with login...
```

### Add to Register.html (for debugging)
```javascript
// In the register form submission error handler:
.catch(error => {
    console.error('Registration failed:', error);
    console.log('Check:');
    console.log('1. API path is correct: backend/api/auth/register.php');
    console.log('2. Network tab for response');
    console.log('3. PHP error logs');
    alert('Registration failed - check console for details');
});
```

---

## When to Call Your Hosting Provider

If all above fails:

1. **Verify WAMP services are running:**
   - Apache running?
   - MySQL running?
   - PHP version 7.4+ or 8.0+?

2. **Verify file permissions:**
   - backend/ folder readable/writable?
   - logs/ folder writable?

3. **Verify MySQL:**
   - Can connect?
   - Tables exist?
   - Credentials correct?

4. **Verify PHP:**
   - bcrypt support enabled?
   - mysqli extension loaded?
   - json extension loaded?

---

## Quick Reference: File Paths

```
Emp_track/
├── Register.html              ← Registration form
├── login.html                 ← Login form
├── A_dashboard.html           ← Admin dashboard
├── E_dashboard.html           ← Employee dashboard
├── backend/
│   ├── api/auth/
│   │   ├── register.php       ← Registration API
│   │   ├── login.php          ← Login API
│   │   └── logout.php         ← Logout API
│   ├── config/
│   │   ├── database.php       ← DB connection
│   │   └── functions.php      ← Helper functions
│   └── database.sql           ← DB schema
├── AUTHENTICATION_GUIDE.md    ← Detailed guide
└── REGISTRATION_LOGIN_GUIDE.md ← Testing guide
```

---

## Testing Timeframe

- **Database connectivity:** 1 minute
- **User registration verification:** 2 minutes
- **Password hash validation:** 2 minutes
- **Login testing:** 2 minutes
- **Full flow testing:** 2 minutes

**Total:** ~10 minutes to diagnose any issue

---

## Success Criteria

✓ User can register with valid data
✓ User appears in database with hashed password
✓ User can login with correct email/password/role
✓ User cannot login with wrong password
✓ User cannot login with wrong role
✓ Deactivated users cannot login
✓ Session is set after login
✓ Can access dashboard after login
✓ Can logout and session ends
✓ No plain text passwords in database

If ALL above are true, your authentication system is working correctly!
