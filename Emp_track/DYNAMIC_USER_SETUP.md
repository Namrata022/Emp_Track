## How to Add Users Dynamically

After setting up the system, only the **Admin** user exists by default.  
To add other users (like Biju Badhu, HR Managers, Task Managers, and Employees), you need to create them dynamically through the application.

### Default Admin Credentials
- **Email:** admin@emptrack.com
- **Password:** admin123
- **Role:** Admin

---

## Adding Users Dynamically

### Method 1: Using Admin Panel (Recommended)
1. Log in as Admin using credentials above
2. Navigate to Admin Dashboard (A_dashboard.html)
3. Go to "Employee Management" or "User Management" section
4. Click "Add New User" or "Add Employee"
5. Fill in the user details:
   - **Name:** e.g., "Biju Badhu"
   - **Email:** e.g., "biju@emptrack.com"
   - **Password:** Set initial password
   - **Role:** Select from dropdown (Employee, HR/Manager, Task Manager)
   - **Department:** e.g., "Engineering"
   - **Position:** e.g., "Senior Developer"
   - **Salary:** Amount

6. Click "Create User"

### Method 2: Direct Database SQL

If you prefer to add users directly via SQL:

```sql
-- Add Biju Badhu as Employee
INSERT INTO users (name, email, password, role, is_active) 
VALUES ('Biju Badhu', 'biju@emptrack.com', '$2y$10$...hashed_password...', 'Employee', 1);

-- Get the user ID (usually the last inserted ID)
SET @user_id = LAST_INSERT_ID();

-- Add Employee Details
INSERT INTO employees (user_id, employee_code, department, position, salary, join_date, employment_type) 
VALUES (@user_id, 'EMP002', 'Engineering', 'Senior Developer', 35000, CURDATE(), 'Full-time');

-- Add Leave Balance
INSERT INTO leave_balance (user_id, year, sick_leave, casual_leave, annual_leave) 
VALUES (@user_id, 2026, 10, 12, 15);
```

### To Generate Password Hash

Use this PHP snippet to generate a secure password hash:

```php
<?php
$password = "biju123";  // The password
$hash = password_hash($password, PASSWORD_DEFAULT);
echo $hash;
?>
```

---

## User Roles Explained

### Admin
- Full access to all features
- Can manage all users
- Can create, edit, delete users
- Can approve leave requests
- Can view all reports

### HR/Manager  
- Manage employee records
- Approve/reject leave requests (second level)
- View payroll information
- Access HR dashboard

### Task Manager (Lead)
- Assign and manage tasks
- Track employee task progress
- Approve/reject leave requests (first level)
- View team performance

### Employee
- View own profile and records
- Request leave
- View assigned tasks
- Check attendance history
- View own payroll

---

## Example: Adding Biju Badhu as Employee

1. **Step 1:** Generate password hash for "biju123"
   - Hash: `$2y$10$7LIVw6y7hHMqc/npUhcaW.aG1m7tGBjb3H4gGKzopOZEj0YuVMxMm`

2. **Step 2:** Insert into database (using SQL method above)

3. **Step 3:** Login with credentials:
   - **Email:** biju@emptrack.com
   - **Password:** biju123
   - **Role (dropdown):** Employee

---

## Changing User Roles

To change a user's role from one to another (e.g., Employee → HR Manager):

```sql
UPDATE users SET role = 'HR/Manager' WHERE email = 'biju@emptrack.com';
```

---

## Deactivating Users

To deactivate a user without deleting their records:

```sql
UPDATE users SET is_active = 0 WHERE email = 'biju@emptrack.com';
```

To reactivate:

```sql
UPDATE users SET is_active = 1 WHERE email = 'biju@emptrack.com';
```

---

## Default Setup Files

- `setup_fresh.php` - Complete database setup script (only creates Admin)
- `setup.php` - Alternative setup script
- `backend/database.sql` - SQL schema with Admin user

To reset the database and recreate with fresh Admin user:
1. Open your browser and go to: `http://localhost/Emp_track/setup_fresh.php`
2. Or run SQL: `DROP DATABASE emp_track;` then run setup script again

---

## Files Involved

- [backend/config/database.php](backend/config/database.php) - Database connection
- [backend/api/auth/login.php](backend/api/auth/login.php) - Login API endpoint
- [login.html](login.html) - Login page frontend
- [A_dashboard.html](A_dashboard.html) - Admin dashboard (add users here)

---

## Security Notes

✓ All passwords are hashed using bcrypt (PASSWORD_DEFAULT)  
✓ Only Admin can be created by default to prevent unauthorized access  
✓ Use strong passwords for all users  
✓ Deactivate inactive users instead of deleting them  
✓ Change default admin password after first login (recommended)
