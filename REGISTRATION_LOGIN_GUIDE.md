# Authentication System - Complete Implementation Guide

## Quick Start for Testing Registration & Login

### Step 1: Access the Registration Page
Open your browser and go to:
```
http://localhost/Emp_track/Register.html
```

### Step 2: Test Registration
Fill in the form with:
- **Name:** John Doe
- **Email:** john@example.com
- **Password:** Test@123
- **DOB:** 1995-05-15
- **Gender:** Male
- **Role:** Employee

Click "Sign Up" button.

Expected Result:
```
✓ Account created successfully!
→ Redirected to login.html
```

### Step 3: Verify in Database
Check that user was created:
```
User appears in: users table
Email: john@example.com
Password: Should be hashed (starts with $2y$)
Role: Employee
is_active: 1
```

### Step 4: Test Login
Go to:
```
http://localhost/Emp_track/login.html
```

Login with:
- **Username:** john@example.com
- **Password:** Test@123
- **Role:** Employee

Expected Result:
```
✓ Employee Login Successful!
→ Redirected to E_dashboard.html
```

---

## Troubleshooting Registration

### Problem 1: Registration Form Doesn't Submit
**Check:**
1. Console errors (F12 → Console tab)
2. Network tab shows POST request to `backend/api/auth/register.php`
3. All form fields filled

**Solution:**
```javascript
// Add to Register.html console to debug:
console.log("Form data:", {
    name, email, password, dob, gender, role
});
```

### Problem 2: "Registration failed" - No API Response
**Check:**
1. Backend folder structure exists
2. `backend/api/auth/register.php` file exists
3. Path is correct: `backend/api/auth/register.php`

**Test API directly:**
```bash
curl -X POST http://localhost/Emp_track/backend/api/auth/register.php \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "test@example.com",
    "password": "test123",
    "dob": "2000-01-01",
    "gender": "Male",
    "role": "Employee"
  }'
```

### Problem 3: "Email already registered"
**User exists** - Try with different email

**To reset:**
```sql
DELETE FROM users WHERE email = 'old@example.com';
```

### Problem 4: Password "too short" or not accepted
**Requirements:**
- Minimum 6 characters
- Check for typos
- Ensure no extra spaces

---

## Troubleshooting Login

### Problem 1: "Invalid credentials" After Successful Registration
**This is the MAIN issue!** Check these one by one:

#### Check 1: User in Database?
```sql
SELECT id, name, email, password, role FROM users 
WHERE email = 'john@example.com';
```

**Expected:**
- 1 row found
- Email matches exactly
- Password starts with `$2y$10$` (bcrypt hash)
- Role is set (Employee, HR/Manager, etc.)

#### Check 2: Password Hash Valid?
```sql
SELECT 
  email, 
  LENGTH(password) as hash_length,
  SUBSTRING(password, 1, 10) as hash_start
FROM users 
WHERE email = 'john@example.com';
```

**Expected:**
- hash_length: 60
- hash_start: `$2y$10$`

If hash length is wrong:
- Re-register user
- Or update with: UPDATE users SET password = PASSWORD_HASH_HERE WHERE email = '...';

#### Check 3: Verify Password Function
Test password verification in PHP:
```php
<?php
require 'backend/config/database.php';
require 'backend/config/functions.php';

$email = 'john@example.com';
$inputPassword = 'Test@123';

// Get user from DB
$stmt = $conn->prepare("SELECT password FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Test verification
if ($user) {
    if (password_verify($inputPassword, $user['password'])) {
        echo "SUCCESS: Password matches!";
    } else {
        echo "FAILED: Password does not match";
        echo "Hash: " . $user['password'];
        echo "Input: " . $inputPassword;
    }
} else {
    echo "ERROR: User not found";
}
?>
```

Run this with:
```bash
php test_password_verify.php
```

### Problem 2: "Invalid role selected"
**User role doesn't match dropdown**

Example:
- User registered as: Employee
- Login dropdown: HR/Manager
- Result: FAILS

**Solution:**
- Make sure to select correct role in login dropdown
- Check user role: `SELECT role FROM users WHERE email = 'john@example.com';`

### Problem 3: "Account deactivated"
User's `is_active` = 0

**Solution:**
```sql
UPDATE users SET is_active = 1 WHERE email = 'john@example.com';
```

### Problem 4: Session not saved
User logs in but gets logged out immediately

**Check:**
1. Cookies enabled in browser
2. Session permissions on server
3. CORS headers if using API separately

---

## Complete Registration → Login Flow Testing

### Using Browser Console (F12):

```javascript
// Test 1: Register
const registerData = {
    name: "Alice Smith",
    email: "alice@example.com",
    password: "Alice@2024",
    dob: "1998-03-20",
    gender: "Female",
    role: "HR/Manager"
};

fetch('backend/api/auth/register.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify(registerData)
})
.then(r => r.json())
.then(data => {
    console.log('Register Response:', data);
    // If success, manually test login
    
    // Test 2: Login (after registration succeeds)
    const loginData = {
        username: "alice@example.com",
        password: "Alice@2024",
        role: "HR/Manager"
    };
    
    return fetch('backend/api/auth/login.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(loginData)
    });
})
.then(r => r.json())
.then(data => console.log('Login Response:', data))
.catch(err => console.error('Error:', err));
```

---

## Admin User Setup

### Default Admin (Created by setup_fresh.php):
```
Email: admin@emptrack.com
Password: admin123
Role: Leave Role dropdown EMPTY
```

### Adding Admin Dynamically:
```sql
INSERT INTO users (name, email, password, role, is_active) 
VALUES (
    'Administrator',
    'admin@emptrack.com',
    '$2y$10$awlM1323SDLQ6fYX5ODlx.vBPaYvm6oMOrkimaW4CyP0nba0a7nQi',
    'Admin',
    1
);
```

---

## MySQL Database Queries for Debugging

### Check All Users:
```sql
SELECT id, name, email, role, is_active, created_at FROM users;
```

### Check User with Hash Safety:
```sql
SELECT 
  id,
  name,
  email,
  role,
  is_active,
  LEFT(password, 10) as pwd_hash_start,
  LENGTH(password) as pwd_length,
  created_at
FROM users 
WHERE email = 'john@example.com';
```

### Find Users with Invalid Passwords:
```sql
SELECT email, LENGTH(password) as pwd_length
FROM users
WHERE password NOT LIKE '$2%'  -- Not bcrypt
  OR password IS NULL
  OR password = '';
```

### Reset User Password:
```sql
UPDATE users 
SET password = '$2y$10$awlM1323SDLQ6fYX5ODlx.vBPaYvm6oMOrkimaW4CyP0nba0a7nQi'
WHERE email = 'user@email.com';
-- This sets password to 'admin123'
```

### Deactivate User:
```sql
UPDATE users SET is_active = 0 WHERE email = 'user@email.com';
```

### Delete User (Careful!):
```sql
DELETE FROM users WHERE email = 'user@email.com';
-- Also deletes related employee, attendance, tasks records
```

---

## Key Files

| File | Purpose |
|------|---------|
| [backend/api/auth/register.php](backend/api/auth/register.php) | Registration API endpoint |
| [backend/api/auth/login.php](backend/api/auth/login.php) | Login API endpoint |
| [Register.html](Register.html) | Registration form |
| [login.html](login.html) | Login form |
| [backend/config/database.php](backend/config/database.php) | Database connection |
| [backend/config/functions.php](backend/config/functions.php) | Helper functions |
| [backend/database.sql](backend/database.sql) | Database schema |

---

## Common Error Messages & Fixes

| Message | Cause | Fix |
|---------|-------|-----|
| "Username is required" | Didn't enter email/username | Enter your email |
| "Password is required" | Didn't enter password | Enter your password |
| "Please select your role" | Role dropdown empty | Select role from dropdown |
| "Invalid credentials" | Wrong password OR user not in DB | Check email/password match |
| "Invalid role selected" | Selected role doesn't match user role | Select correct role |
| "Your account has been deactivated" | User is_active = 0 | Contact admin to reactivate |
| "Invalid Admin Credentials" | Admin login failed | Check email/password for admin |
| "Email already registered" | During registration, email exists | Use different email |
| "Invalid email format" | Email not formatted correctly | Use format: user@example.com |
| "Password must be at least 6 characters" | Password too short | Use 6+ character password |

---

## Full Testing Checklist

- [ ] Database tables exist and are accessible
- [ ] Admin user can be created and login
- [ ] Regular user can register successfully
- [ ] Registered user appears in database with hashed password
- [ ] User can login with correct credentials
- [ ] Login fails with wrong password
- [ ] Login fails with wrong role
- [ ] User can't login if account deactivated
- [ ] Session is set after login
- [ ] Can access user dashboard after login
- [ ] Password verification uses password_verify() function
- [ ] No plain text passwords in database
- [ ] Email validation works

---

## Quick Reference: APIs

### Registration
```
POST /backend/api/auth/register.php
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "Test@123",
  "dob": "1995-05-15",
  "gender": "Male",
  "role": "Employee"
}

Response:
{
  "success": true,
  "message": "Account created successfully!",
  "redirect": "login.html"
}
```

### Login
```
POST /backend/api/auth/login.php
Content-Type: application/json

{
  "username": "john@example.com",
  "password": "Test@123",
  "role": "Employee"
}

Response:
{
  "success": true,
  "message": "Employee Login Successful!",
  "redirect": "E_dashboard.html",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "Employee"
  }
}
```

---

## When All Else Fails

1. **Reset everything:**
   ```bash
   # Delete database
   DROP DATABASE emp_track;
   
   # Recreate
   http://localhost/Emp_track/setup_fresh.php
   ```

2. **Check error logs:**
   - PHP error log (usually `/wamp64/logs/`)
   - MySQL error log
   - Browser console (F12)

3. **Verify WAMP services:**
   - Apache running
   - MySQL running
   - PHP version correct (8.1+)

4. **Review source code:**
   - [AUTHENTICATION_GUIDE.md](AUTHENTICATION_GUIDE.md) - Detailed explanation
   - [test_auth_complete.php](test_auth_complete.php) - Automated testing

---

## Need More Help?

Check the detailed authentication guide:
- [AUTHENTICATION_GUIDE.md](AUTHENTICATION_GUIDE.md)

Or test your system:
- Run: `php test_auth_complete.php`
