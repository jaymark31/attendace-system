<?php
require_once 'auth.php';

// Require admin access
$auth->requireAdmin();

$user = $auth->getCurrentUser();

// Get system stats
$stats = [];

// Total employees
$stmt = $pdo->query("SELECT COUNT(*) as count FROM employees");
$stats['total_employees'] = $stmt->fetch()['count'];

// Total users
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$stats['total_users'] = $stmt->fetch()['count'];

// Active users
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
$stats['active_users'] = $stmt->fetch()['count'];

// Today's attendance
$stmt = $pdo->query("SELECT COUNT(*) as count FROM attendance WHERE date = CURDATE()");
$stats['today_attendance'] = $stmt->fetch()['count'];

// This month's attendance
$stmt = $pdo->query("SELECT COUNT(*) as count FROM attendance WHERE MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())");
$stats['month_attendance'] = $stmt->fetch()['count'];

// Get recent attendance records
$stmt = $pdo->query("
    SELECT a.*, e.first_name, e.last_name, e.department, e.position
    FROM attendance a
    JOIN employees e ON a.employee_id = e.employee_id
    ORDER BY a.created_at DESC
    LIMIT 10
");
$recent_attendance = $stmt->fetchAll();

// Get all users for management
$stmt = $pdo->query("
    SELECT u.*, e.department, e.position
    FROM users u
    LEFT JOIN employees e ON u.employee_id = e.employee_id
    ORDER BY u.created_at DESC
");
$all_users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Admin Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .admin-header {
            background: #004499;
            color: white;
            padding: 30px;
            border: 2px solid #003366;
            margin-bottom: 30px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .admin-header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .admin-header p {
            opacity: 0.9;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border: 2px solid #0066cc;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #666;
            font-size: 1rem;
        }
        
        .stat-employees .stat-number { color: #0066cc; }
        .stat-users .stat-number { color: #0066cc; }
        .stat-attendance .stat-number { color: #0066cc; }
        .stat-month .stat-number { color: #0066cc; }
        
        .admin-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .admin-card {
            background: white;
            padding: 25px;
            border: 2px solid #0066cc;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .admin-card h3 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .user-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: background-color 0.3s ease;
        }
        
        .user-item:hover {
            background-color: #f0f8ff;
        }
        
        .user-item:last-child {
            border-bottom: none;
        }
        
        .user-info h4 {
            margin: 0 0 5px 0;
            color: #333;
        }
        
        .user-info p {
            margin: 0;
            color: #666;
            font-size: 0.9rem;
        }
        
        .user-role {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .role-admin {
            background-color: #004499;
            color: white;
            border: 1px solid #003366;
        }
        
        .role-user {
            background-color: #0066cc;
            color: white;
            border: 1px solid #004499;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .quick-action {
            display: block;
            padding: 15px;
            background: #0066cc;
            color: white;
            text-decoration: none;
            border: 2px solid #004499;
            text-align: center;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .quick-action:hover {
            background: #004499;
        }
        
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .attendance-table th,
        .attendance-table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .attendance-table th {
            background-color: #0066cc;
            color: white;
            font-weight: 600;
        }
        
        .attendance-table tr:hover {
            background-color: #f0f8ff;
        }
        
        /* Small buttons for table actions */
        .btn.btn-sm {
            padding: 4px 8px;
            font-size: 12px;
            border-radius: 4px;
        }

        .table-actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-present {
            background-color: #ffffff;
            color: #0066cc;
            border: 1px solid #0066cc;
        }
        
        .status-late {
            background-color: #f0f8ff;
            color: #004499;
            border: 1px solid #0066cc;
        }
        
        .status-absent {
            background-color: #ffffff;
            color: #0066cc;
            border: 1px solid #0066cc;
        }
        
        .status-half-day {
            background-color: #f0f8ff;
            color: #004499;
            border: 1px solid #0066cc;
        }
        
        @media (max-width: 768px) {
            .admin-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="admin-header">
            <h1>Admin Dashboard</h1>
            <p>Welcome, <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?> - System Administrator</p>
            <div style="margin-top:10px">
                <a href="logout.php" class="btn btn-secondary" style="background:#ffffff;color:#004499;border:1px solid #004499;padding:8px 12px;border-radius:6px;text-decoration:none;">Logout</a>
            </div>
        </div>

        <!-- System Stats -->
        <div class="stats-grid">
            <div class="stat-card stat-employees">
                <div class="stat-number"><?php echo $stats['total_employees']; ?></div>
                <div class="stat-label">Total Employees</div>
            </div>
            <div class="stat-card stat-users">
                <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card stat-attendance">
                <div class="stat-number"><?php echo $stats['today_attendance']; ?></div>
                <div class="stat-label">Today's Check-ins</div>
            </div>
            <div class="stat-card stat-month">
                <div class="stat-number"><?php echo $stats['month_attendance']; ?></div>
                <div class="stat-label">This Month's Records</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="admin-card">
            <h3>Quick Actions</h3>
            <div class="quick-actions">
                <a href="view.php" class="quick-action">View All Attendance</a>
                <a href="index.php" class="quick-action">Manual Attendance Entry</a>
                <a href="user_management.php" class="quick-action">User Management</a>
                <a href="reports.php" class="quick-action">Generate Reports</a>
            </div>
        </div>

        <div class="admin-grid">
            <!-- Recent Attendance -->
            <div class="admin-card">
                <h3>Recent Attendance Records</h3>
                <?php if (empty($recent_attendance)): ?>
                    <p style="text-align: center; color: #666; padding: 20px;">No attendance records found.</p>
                <?php else: ?>
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Date</th>
                                <th>Time In</th>
                                <th>Time Out</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_attendance as $record): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($record['employee_id']); ?></small>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                                    <td><?php echo $record['time_in'] ? date('h:i A', strtotime($record['time_in'])) : '-'; ?></td>
                                    <td><?php echo $record['time_out'] ? date('h:i A', strtotime($record['time_out'])) : '-'; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $record['status'])); ?>">
                                            <?php echo htmlspecialchars($record['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            <a class="btn btn-secondary btn-sm" href="admin_edit_attendance.php?id=<?php echo (int)$record['id']; ?>">Edit</a>
                                            <a class="btn btn-secondary btn-sm" href="admin_delete_attendance.php?id=<?php echo (int)$record['id']; ?>" onclick="return confirm('Delete this record?');">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- User Management -->
            <div class="admin-card">
                <h3>User Management</h3>
                <div class="user-list">
                    <?php foreach ($all_users as $system_user): ?>
                        <div class="user-item">
                            <div class="user-info">
                                <h4><?php echo htmlspecialchars($system_user['first_name'] . ' ' . $system_user['last_name']); ?></h4>
                                <p><?php echo htmlspecialchars($system_user['username']); ?> - <?php echo htmlspecialchars($system_user['department'] ?? 'No Department'); ?></p>
                            </div>
                            <div class="user-role role-<?php echo $system_user['role']; ?>">
                                <?php echo htmlspecialchars($system_user['role']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
