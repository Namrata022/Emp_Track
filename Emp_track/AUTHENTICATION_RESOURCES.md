# Authentication System - Complete Resources

## Overview

Your Employee Management System has a complete **Registration & Login** authentication system built with:
- **Frontend:** HTML forms (Register.html, login.html)
- **Backend:** PHP with MySQLi
- **Database:** MySQL with users, employees, and related tables
- **Security:** Bcrypt password hashing, prepared statements, input validation

---

## 📚 Documentation Files Created

### 1. **AUTHENTICATION_GUIDE.md** (Most Detailed)
Comprehensive guide covering:
- Complete registration & login flow
- 10 common authentication mistakes with examples
- Password hashing and verification explained
- Database connection best practices
- Input validation and sanitization
- Session handling details
- Debugging checklist with code examples
- Security best practices

**When to read:** You want detailed explanations of WHY things work

---

### 2. **REGISTRATION_LOGIN_GUIDE.md** (Practical)
Step-by-step guide with:
- How to test registration
- How to test login
- Troubleshooting each type of failure
- SQL queries to verify data in database
- API endpoints and expected responses
- Common error messages and fixes
- All relevant files listed

**When to read:** You want to know HOW to test and fix

---

### 3. **AUTHENTICATION_TROUBLESHOOTING.md** (Flowchart)
Diagnostic flowchart including:
- Step-by-step decision tree for login failures
- 10-minute diagnostic test
- Most common causes (80/20 rule)
- SQL commands to fix issues
- PHP code snippets to add/ debugging
- File paths quick reference
- Success criteria checklist

**When to read:** Your login is failing and you need to find WHY

---

## 🔧 Testing Files Created

### test_auth_complete.php
Automated comprehensive test that checks:
- Database connection
- Database schema
- Helper functions (password hashing, etc.)
- User registration process
- User retrieval from database
- Password verification
- Complete login scenario
- Session handling
- Common issues detection

**Run with:**
```bash
cd c:\wamp64\www\Emp_track
php test_auth_complete.php
```

---

## 🎯 Quick Start: 5-Minute Test

### To Test Your System:

1. **Open Registration:**
   ```
   http://localhost/Emp_track/Register.html
   ```

2. **Register a user:**
   - Name: Test User
   - Email: test@example.com
   - Password: Test123
   - DOB: 2000-01-01
   - Gender: Male
   - Role: Employee

3. **Check Success:**
   - Should see: "Account created successfully!"
   - Should redirect to login.html

4. **Login with same credentials:**
   - Email: test@example.com
   - Password: Test123
   - Role: Employee

5. **Expected Result:**
   - "Employee Login Successful!"
   - Redirected to E_dashboard.html

---

## 🐛 If Login Fails After Registration

**Follow this sequence:**

### Step 1: Verify User in Database (2 min)
```sql
SELECT email, password, role FROM users 
WHERE email = 'test@example.com';
```
- Should return 1 row
- Password should start with `$2y$`
- Password length should be 60

### Step 2: Verify Password Hashing (2 min)
Look at line in `backend/api/auth/register.php`:
```php
$hashedPassword = hashPassword($password);
```
- Should be BEFORE INSERT
- `hashPassword()` must use `password_hash(..., PASSWORD_DEFAULT)`

### Step 3: Verify Password Verification (2 min)
Look at line in `backend/api/auth/login.php`:
```php
if (password_verify($password, $user['password'])) {
```
- Should use `password_verify()` function
- NOT `===` or `==` comparison

### Step 4: Check Role Selection (1 min)
- User registered as: Employee
- Login dropdown must also be: Employee
- Check database: `SELECT role FROM users WHERE email = '...';`

### Step 5: Check Session (1 min)
Verify session.php or top of login.php has:
```php
session_start();  // FIRST line!
$_SESSION['user_id'] = $user['id'];
$_SESSION['role'] = $user['role'];
```

---

## 📖 File Map

```
Emp_track/
│
├─ Documentation (Read These):
│  ├─ AUTHENTICATION_GUIDE.md              ← Why things work
│  ├─ REGISTRATION_LOGIN_GUIDE.md          ← How to test
│  ├─ AUTHENTICATION_TROUBLESHOOTING.md    ← How to fix
│  └─ AUTHENTICATION_RESOURCES.md          ← This file
│
├─ Testing:
│  ├─ test_auth_complete.php               ← Automated tests
│  ├─ test_admin_only_login.php            ← Admin login test
│  └─ test_simple_connection.php           ← DB connection test
│
├─ Frontend (Forms):
│  ├─ Register.html                        ← Registration form
│  └─ login.html                           ← Login form
│
├─ Backend API:
│  └─ backend/api/auth/
│     ├─ register.php                      ← Registration endpoint
│     ├─ login.php                         ← Login endpoint
│     ├─ logout.php                        ← Logout endpoint
│     └─ session.php                       ← Session check
│
├─ Configuration:
│  └─ backend/config/
│     ├─ database.php                      ← DB connection
│     └─ functions.php                     ← Helper functions
│
└─ Database:
   └─ backend/database.sql                 ← Schema + setup
```

---

## 🚀 Common Workflows

### Scenario 1: User Can't Login After Registration
1. Read: AUTHENTICATION_TROUBLESHOOTING.md (flowchart section)
2. Run: Step 1-5 quick diagnostic
3. Check: Step-by-step decision tree
4. Fix: Apply relevant SQL fix command

### Scenario 2: You Want to Understand the System
1. Read: AUTHENTICATION_GUIDE.md (complete flow)
2. Example: 10 common mistakes section
3. Code: Study register.php and login.php
4. Verify: Run test_auth_complete.php

### Scenario 3: You Want to Test It
1. Go to: Register.html
2. Fill form with test data
3. Submit registration
4. Verify: Check database
5. Try login.html
6. Expected: Should work!

### Scenario 4: You Want to Add New User Role
1. Update: Register.html role dropdown
2. Update: login.html role dropdown
3. Test: Register and login with new role
4. Database: Should work automatically (role is just text)

### Scenario 5: You Want to Reset Everything
1. Run: `http://localhost/Emp_track/setup_fresh.php`
2. This: Creates fresh database with Admin user only
3. Test: Login as admin@emptrack.com / admin123
4. Then: Register new users dynamically

---

## 💻 Development Mode: Enable Debugging

### In Register.html (add to form submit):
```javascript
.catch(error => {
    console.log("API Error:", error);
    console.log("Check backend/api/auth/register.php exists");
    console.log("Check error logs");
});
```

### In PHP (add to top of register.php):
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'php-error.log');
```

### In Database (check integrity):
```sql
-- See all users with safety
SELECT 
  email,
  role,
  is_active,
  LENGTH(password) as pwd_len,
  LEFT(password, 4) as pwd_start
FROM users;

-- See login attempts in activity log
SELECT * FROM activity_logs 
WHERE action = 'Login' 
ORDER BY created_at DESC LIMIT 10;
```

---

## ✅ Pre-Deployment Checklist

Before going to production:

- [ ] Read AUTHENTICATION_GUIDE.md completely
- [ ] Test registration flow
- [ ] Test login flow with different roles
- [ ] Verify no plain text passwords in database
- [ ] Run test_auth_complete.php - all should pass
- [ ] Change default admin password
- [ ] Enable HTTPS (for production)
- [ ] Set up rate limiting on login
- [ ] Set up account lockout after failed attempts
- [ ] Enable logging of all authentication events
- [ ] Set up email verification for registration
- [ ] Set up password reset email
- [ ] Test on actual server/hosting

---

## 🆘 Getting Help

### If registration fails:
1. Check console (F12)
2. Check Network tab for API request
3. Read: REGISTRATION_LOGIN_GUIDE.md (Problem 1-4)
4. Check: backend/api/auth/register.php file exists

### If login fails:
1. Verify user in database
2. Check password hash format
3. Read: AUTHENTICATION_TROUBLESHOOTING.md (Use flowchart)
4. Run: test_auth_complete.php
5. Make fixes in 10-minute diagnostic section

### If not sure what's wrong:
1. Read: AUTHENTICATION_GUIDE.md (10 common mistakes)
2. Check: Which one matches your situation
3. Apply: The fix provided

### If still stuck:
1. Check error logs (PHP, MySQL)
2. Enable debug mode (see above)
3. Test API directly with curl/Postman
4. Verify all prerequisites are met

---

## 📋 Key Concepts to Remember

### Password Hashing:
```php
$hash = password_hash($password, PASSWORD_DEFAULT);  // To hash
if (password_verify($password, $hash)) { ... }       // To verify
```
- **Never** store plain text passwords
- **Always** hash before storing
- **Always** verify with password_verify()

### Session:
```php
session_start();  // Must be FIRST line
$_SESSION['user_id'] = $user['id'];  // After verification
// Use $_SESSION['user_id'] to check if logged in
```

### Database Queries:
```php
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");  // Prepared
$stmt->bind_param("s", $email);                                  // Bind
$stmt->execute();                                                // Execute
$result = $stmt->get_result();
```
- **Always** use prepared statements
- **Never** concatenate variables into SQL

### Error Handling:
```php
if (!$stmt) {
    error_log("Error: " . $conn->error);
    jsonResponse(['success' => false, 'message' => 'Error'], 500);
}
```
- **Always** check for errors
- **Always** log errors
- **Never** expose DB errors to users

---

## 🎓 Learning Resources in This Package

### For Understanding:
- AUTHENTICATION_GUIDE.md - Complete explanations
- Code comments in register.php and login.php

### For Testing:
- REGISTRATION_LOGIN_GUIDE.md - Step-by-step
- test_auth_complete.php - Automated testing
- test_admin_only_login.php - Admin testing

### For Fixing:
- AUTHENTICATION_TROUBLESHOOTING.md - Flowchart
- SQL commands section
- 10-minute diagnostic

### For Reference:
- File paths section
- API endpoints section
- Database queries section

---

## 🔐 Security Reminders

✓ Passwords are bcrypt hashed (unbreakable)
✓ All inputs are validated
✓ Prepared statements prevent SQL injection
✓ Session variables track login state
✓ User roles control access
✓ Account deactivation doesn't lose data

⚠️ Still do these before production:
- Enable HTTPS only
- Set strong session timeout
- Implement rate limiting
- Log all failed attempts
- Use secure cookies
- Enable CSRF protection

---

## 📞 Support

If you get stuck:

1. **Check Documentation:** Read the relevant .md file above
2. **Run Tests:** Execute test_auth_complete.php
3. **Follow Flowchart:** Use AUTHENTICATION_TROUBLESHOOTING.md
4. **Check Logs:** PHP error log, MySQL error log
5. **Test API:** Use Browser Console or Postman
6. **Verify Database:** Use SQL queries provided

Most issues can be resolved by following the flowchart in AUTHENTICATION_TROUBLESHOOTING.md!

---

## 📝 Version & Date

**Created:** February 24, 2026
**System:** Employee Management System (EMP Track)
**WAMP Stack:** Apache + MySQL + PHP 8.1+
**Status:** Complete and tested

---

## Quick Links

- [AUTHENTICATION_GUIDE.md](AUTHENTICATION_GUIDE.md) - Complete guide
- [REGISTRATION_LOGIN_GUIDE.md](REGISTRATION_LOGIN_GUIDE.md) - Testing guide
- [AUTHENTICATION_TROUBLESHOOTING.md](AUTHENTICATION_TROUBLESHOOTING.md) - Troubleshooting
- [Register.html](Register.html) - Registration form
- [login.html](login.html) - Login form

---

**Your authentication system is ready to use! Start with testing it, and refer to these guides whenever you need help.**
