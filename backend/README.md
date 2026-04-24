# How to Run the EMP Track Backend

## Prerequisites:
1. **XAMPP** (Recommended) - Download from https://www.apachefriends.org/
   OR
2. **WAMP** - Download from https://www.wampserver.com/
   OR
3. **PHP built-in server** - If you have PHP installed

---

## Method 1: Using XAMPP (Recommended)

### Step 1: Install XAMPP
- Download XAMPP from https://www.apachefriends.org/
- Install it (choose default options)
- Start Apache and MySQL services from XAMPP Control Panel

### Step 2: Set Up Database
1. Open browser and go to: http://localhost/phpmyadmin
2. Click "New" to create a new database
3. Database name: `emp_track`
4. Select "Collation": utf8mb4_general_ci
5. Click "Create"

### Step 3: Import Database
1. Click on the `emp_track` database you just created
2. Click "Import" tab
3. Click "Choose File" and select `backend/database.sql`
4. Click "Go" button at the bottom

### Step 4: Place Project Files
1. Go to XAMPP's htdocs folder (usually: `C:\xampp\htdocs\`)
2. Create a folder named `emp-track`
3. Copy all files from `EMP track project` folder to `C:\xampp\htdocs\emp-track\`

### Step 5: Update Database Connection (if needed)
Open `backend/config/database.php` and verify these settings:
```
php
$host = 'localhost';
$db_name = 'emp_track';
$username = 'root';
$password = '';  // Default XAMPP password is empty
```

### Step 6: Run the Application
1. Open browser and go to: http://localhost/emp-track/login.html

---

## Method 2: Using PHP Built-in Server

### Step 1: Install PHP
- Download PHP from https://windows.php.net/download/
- Or use PHP from a bundled package

### Step 2: Install MySQL
- Install MySQL separately or use a MySQL server
- Create database `emp_track` and import `database.sql`

### Step 3: Start PHP Server
1. Open Command Prompt
2. Navigate to project folder:
   
```
   cd C:\Users\Mayur\Downloads\EMP track project
   
```
3. Start PHP server:
   
```
   php -S localhost:8000
   
```

### Step 4: Run the Application
- Open browser and go to: http://localhost:8000/login.html

---

## Default Login Credentials

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@emptrack.com | admin123 |

After login, you can register new users with different roles (Employee, HR/Manager, Task Manager).

---

## Troubleshooting

### Error: "Connection refused"
- Make sure MySQL service is running
- Check if database name is correct

### Error: "Access denied"
- Check username and password in database.php
- Default XAMPP: username='root', password=''

### Error: "Database doesn't exist"
- Make sure you created the database in phpMyAdmin
- Verify the database name matches exactly

### CORS Error
- The backend already includes CORS headers
- If still issues, check browser console for details
