# EMP Track Project - Complete Setup Guide

## Quick Start:

### 1. Start XAMPP
- Open XAMPP Control Panel
- Click **Start** next to **Apache**
- Click **Start** next to **MySQL**

### 2. Set Up Database
1. Open browser and go to: http://localhost/phpmyadmin
2. Click **New** to create database
3. Database name: `emp_track`
4. Collation: utf8mb4_general_ci
5. Click **Create**

### 3. Import Database
1. Click on `emp_track` database
2. Click **Import** tab
3. Click **Choose File** and select: `EMP track project/backend/database.sql`
4. Click **Go** button

### 4. Run Application
Open browser and go to:
```
http://localhost/EMP%20track%20project/login.html
```

### 5. Login (Default Admin):
- **Email:** admin@emptrack.com
- **Password:** admin123

---

## Auto Attendance Feature:
- **Login** = Automatic Check-in (records current time as check-in)
- **Logout** = Automatic Check-out (records current time as check-out and calculates work hours)
- If login after 9:30 AM, status is marked as "Late"

---

## Backend Features Included:

### Database (MySQLi):
- 9 tables: users, employees, attendance, tasks, leave_requests, payroll, announcements, activity_logs, leave_balance
- Complete schema with foreign keys and indexes

### API Endpoints:
| Module | Endpoints |
|--------|-----------|
| **Auth** | login, register, logout, session |
| **Employees** | list, create, update, delete, get, departments |
| **Attendance** | checkin, checkout, mark, today, list, stats |
| **Leave** | apply, approve_leader, approve_hr, approve_admin, reject, cancel, balance, my |
| **Tasks** | create, update, delete, my, list, stats |
| **Payroll** | create, process, update, list, my, stats |
| **Reports** | attendance, payroll, leave, employees, tasks, summary |
| **Dashboard** | role-based stats for Admin, HR, Task Manager, Employee |

---

## If You Get Errors:

**"Connection refused":**
- Make sure MySQL is running in XAMPP

**"Database doesn't exist":**
- Create database `emp_track` in phpMyAdmin
- Import database.sql

**"Access denied":**
- Check database credentials in backend/config/database.php
- Default: username='root', password=''

---

## File Structure:
```
EMP track project/
├── login.html              # Main login
├── Register.html           # User registration  
├── A_dashboard.html        # Admin dashboard
├── HR_dashboard.html       # HR Manager dashboard
├── L_dashboard.html        # Task Manager dashboard
├── E_dashbord.html         # Employee dashboard
├── backend/
│   ├── config/
│   │   ├── database.php    # MySQLi connection
│   │   └── functions.php  # Helper functions
│   ├── api/
│   │   ├── auth/           # Login/Register/Logout
│   │   ├── employees/     # Employee CRUD
│   │   ├── attendance/    # Check-in/out
│   │   ├── leave/         # Leave management
│   │   ├── tasks/         # Task management
│   │   ├── payroll/       # Salary management
│   │   ├── reports/      # Reports generation
│   │   └── dashboard/     # Statistics
│   └── database.sql       # Database schema
