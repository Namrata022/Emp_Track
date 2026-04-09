# HR Pages Dynamication Plan

## Files to Modify:
1. HR_dashboard.html - Main dashboard with stats and activities
2. HR_employee.html - Employee list management
3. HR_leave.html - Leave management with approve/reject
4. HR_payroll.html - Payroll management
5. HR_settings.html - Settings with logout

## Implementation Details:

### 1. HR_dashboard.html
- [ ] Add checkAuthAndLoadData() - checks localStorage for user, redirects to login if not found
- [ ] Add loadDashboardStats() - fetch from ../backend/api/dashboard/stats.php
- [ ] Add loadActivities() - fetch announcements from API
- [ ] Update header with dynamic user info (userName, userId from localStorage)
- [ ] Make stat cards dynamic (Total Employee, Net Pay, New Employee, Job Applied)
- [ ] Make activities section dynamic
- [ ] Add logout button functionality

### 2. HR_employee.html  
- [ ] Add checkAuthAndLoadData()
- [ ] Add loadEmployees() - fetch from ../backend/api/employees/index.php?action=list
- [ ] Add loadDepartments() - populate department filter dynamically
- [ ] Update header with dynamic user info
- [ ] Make table rows dynamic from API
- [ ] Add search/filter functionality with API

### 3. HR_leave.html
- [ ] Add checkAuthAndLoadData()
- [ ] Add loadPendingLeaves() - fetch from ../backend/api/leave/index.php?action=list
- [ ] Add loadMyLeaves() - fetch user's own leaves
- [ ] Add approveLeave(id) - call API to approve
- [ ] Add rejectLeave(id) - call API to reject
- [ ] Add submitLeaveRequest() - POST to API
- [ ] Update header with dynamic user info

### 4. HR_payroll.html
- [ ] Add checkAuthAndLoadData()
- [ ] Add loadPayrollStats() - fetch from ../backend/api/payroll/index.php?action=stats
- [ ] Add loadPayrollList() - fetch from ../backend/api/payroll/index.php?action=list
- [ ] Update stat cards dynamically
- [ ] Make table rows dynamic
- [ ] Add approvePayroll(id) / rejectPayroll(id)

### 5. HR_settings.html
- [ ] Add checkAuthAndLoadData()
- [ ] Add loadUserProfile() - fetch from API
- [ ] Add updateProfile() - PUT to API
- [ ] Fix logout - use correct API path and credentials
- [ ] Update header with dynamic user info

## Common Functions to Add:
```
javascript
const API_BASE = '../backend/api';

async function checkAuthAndLoadData() {
    const user = JSON.parse(localStorage.getItem('user') || '{}');
    if (!user.id) {
        window.location.href = 'login.html';
        return;
    }
    // Set user info in header
    document.getElementById('userName').textContent = (user.name || 'User') + ' 👋';
    document.getElementById('userId').textContent = 'ID: ' + user.id;
    // Load page-specific data
    await loadPageData();
}

async function handleLogout() {
    if (confirm('Are you sure you want to logout?')) {
        try {
            await fetch(API_BASE + '/auth/logout.php', {
                method: 'POST',
                credentials: 'include'
            });
        } catch (e) {}
        localStorage.removeItem('user');
        showToast('Logged Out', 'Redirecting...', 'info');
        setTimeout(() => window.location.href = 'login.html', 1000);
    }
}
```

## API Endpoints Used:
- GET /dashboard/stats.php - Dashboard statistics
- GET /employees/index.php?action=list - Employee list
- GET /employees/index.php?action=departments - Department list
- GET /leave/index.php?action=list - Leave requests
- GET /leave/index.php?action=my - User's own leaves
- PUT /leave/index.php?action=approve_hr - Approve leave (HR)
- PUT /leave/index.php?action=reject - Reject leave
- POST /leave/index.php?action=apply - Apply for leave
- GET /payroll/index.php?action=list - Payroll records
- GET /payroll/index.php?action=stats - Payroll statistics
- GET /auth/session.php - Get current session
