<?php
require_once 'auth.php';

// Require login
$auth->requireLogin();

$user = $auth->getCurrentUser();
$is_admin = $auth->isAdmin();

// Redirect admins to admin dashboard
if ($is_admin) {
    header('Location: admin_dashboard.php');
    exit;
}

// Get user's recent attendance records
$stmt = $pdo->prepare("
    SELECT a.*, e.first_name, e.last_name, e.department, e.position
    FROM attendance a
    JOIN employees e ON a.employee_id = e.employee_id
    WHERE a.employee_id = ?
    ORDER BY a.date DESC
    LIMIT 10
");
$stmt->execute([$user['employee_id']]);
$recent_attendance = $stmt->fetchAll();

// Get today's attendance
$stmt = $pdo->prepare("
    SELECT * FROM attendance 
    WHERE employee_id = ? AND date = CURDATE()
");
$stmt->execute([$user['employee_id']]);
$today_attendance = $stmt->fetch();

// Get attendance stats for this month
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_days,
        SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late_days,
        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_days
    FROM attendance 
    WHERE employee_id = ? AND MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())
");
$stmt->execute([$user['employee_id']]);
$monthly_stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Clean Dashboard Layout */
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Header Section */
        .dashboard-header {
            background: linear-gradient(135deg, #0066cc 0%, #004499 100%);
            color: white;
            padding: 40px 30px;
            margin-bottom: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 102, 204, 0.2);
        }
        
        .welcome-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .welcome-text h1 {
            font-size: 2.2rem;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
            background: rgba(255, 255, 255, 0.1);
            padding: 15px 20px;
            border-radius: 8px;
            backdrop-filter: blur(10px);
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .user-info h3 {
            margin: 0 0 5px 0;
            font-size: 1.1rem;
        }
        
        .user-info p {
            margin: 0;
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-1px);
        }
        
        /* Main Content Grid */
        .main-content {
            display: block;
            margin-bottom: 30px;
        }
        
        .content-section {
            background: white;
            border: 1px solid #e0e6ed;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        
        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f8ff;
        }
        
        .section-title {
            font-size: 1.3rem;
            color: #333;
            margin: 0;
            font-weight: 600;
        }
        
        .section-icon {
            width: 24px;
            height: 24px;
            background: #0066cc;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.8rem;
        }
        
        /* Today's Status Card */
        .status-card {
            text-align: center;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .status-card.present {
            background: linear-gradient(135deg, #e8f5e8 0%, #f0f8f0 100%);
            border: 2px solid #28a745;
            color: #155724;
        }
        
        .status-card.late {
            background: linear-gradient(135deg, #fff3cd 0%, #fef9e7 100%);
            border: 2px solid #ffc107;
            color: #856404;
        }
        
        .status-card.absent {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            border: 2px solid #dc3545;
            color: #721c24;
        }
        
        .status-card.no-record {
            background: linear-gradient(135deg, #e2e3e5 0%, #f8f9fa 100%);
            border: 2px solid #6c757d;
            color: #495057;
        }
        
        .status-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .status-title {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .status-details {
            font-size: 0.95rem;
            opacity: 0.8;
        }
        
        /* Stats Grid */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .stat-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 102, 204, 0.1);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #0066cc;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #666;
            font-weight: 500;
        }
        
        /* Quick Actions */
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
        }
        
        .action-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px 20px;
            background: #0066cc;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: 1px solid #004499;
        }
        
        .action-btn:hover {
            background: #004499;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 102, 204, 0.3);
        }
        
        .action-icon {
            width: 20px;
            height: 20px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }
        
        .action-btn.admin {
            background: #004499;
            border-color: #003366;
        }
        
        .action-btn.admin:hover {
            background: #003366;
        }
        
        /* Recent Attendance Table */
        .table-container {
            overflow-x: auto;
            border-radius: 10px;
            border: 1px solid #e0e6ed;
        }
        
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }
        
        .attendance-table th {
            background: #0066cc;
            color: white;
            padding: 15px 12px;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .attendance-table td {
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 0.9rem;
        }
        
        .attendance-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-present {
            background: #d4edda;
            color: #155724;
        }
        
        .status-late {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-absent {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-half-day {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }
        
        .empty-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard-container {
                padding: 15px;
            }
            
            .welcome-section {
                flex-direction: column;
                text-align: center;
            }
            
            .main-content {
                display: block;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .actions-grid {
                grid-template-columns: 1fr;
            }
            
            .welcome-text h1 {
                font-size: 1.8rem;
            }
        }
        
        @media (max-width: 480px) {
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .attendance-table {
                font-size: 0.8rem;
            }
            
            .attendance-table th,
            .attendance-table td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header Section -->
        <div class="dashboard-header">
            <div class="welcome-section">
                <div class="welcome-text">
                    <h1>Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>!</h1>
                    <p>Here's your attendance overview for today</p>
                </div>
                <div class="user-profile">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                    </div>
                    <div class="user-info">
                        <h3><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h3>
                        <p><?php echo htmlspecialchars($user['department'] . ' • ' . $user['position']); ?></p>
                        <p>ID: <?php echo htmlspecialchars($user['employee_id']); ?></p>
                    </div>
                    <a href="logout.php" class="logout-btn">Logout</a>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="main-content">
            <!-- Monthly Stats -->
            <div class="content-section">
                <div class="section-header">
                    <h2 class="section-title">This Month's Stats</h2>
                    <div class="section-icon">📊</div>
                </div>
                
                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $monthly_stats['present_days']; ?></div>
                        <div class="stat-label">Present Days</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $monthly_stats['late_days']; ?></div>
                        <div class="stat-label">Late Days</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $monthly_stats['absent_days']; ?></div>
                        <div class="stat-label">Absent Days</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $monthly_stats['total_days']; ?></div>
                        <div class="stat-label">Total Days</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="content-section">
            <div class="section-header">
                <h2 class="section-title">Quick Actions</h2>
                <div class="section-icon">⚡</div>
            </div>
            
            <div class="actions-grid">
                <?php if (!$is_admin): ?>
                    <a href="attendance_form.php" class="action-btn">
                        <div class="action-icon">🕐</div>
                        <span>Check In/Out</span>
                    </a>
                    <a href="my_attendance.php" class="action-btn">
                        <div class="action-icon">📋</div>
                        <span>My Attendance</span>
                    </a>
                <?php else: ?>
                    <a href="admin_dashboard.php" class="action-btn admin">
                        <div class="action-icon">👑</div>
                        <span>Admin Dashboard</span>
                    </a>
                    <a href="view.php" class="action-btn admin">
                        <div class="action-icon">👥</div>
                        <span>All Attendance</span>
                    </a>
                    <a href="index.php" class="action-btn admin">
                        <div class="action-icon">✏️</div>
                        <span>Manual Entry</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Attendance -->
        <div class="content-section">
            <div class="section-header">
                <h2 class="section-title">Recent Attendance</h2>
                <div class="section-icon">📈</div>
            </div>
            
            <?php if (empty($recent_attendance)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📭</div>
                    <h3>No Records Found</h3>
                    <p>Your attendance records will appear here once you start checking in.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time In</th>
                                <th>Time Out</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_attendance as $record): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                                    <td><?php echo $record['time_in'] ? date('h:i A', strtotime($record['time_in'])) : '-'; ?></td>
                                    <td><?php echo $record['time_out'] ? date('h:i A', strtotime($record['time_out'])) : '-'; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $record['status'])); ?>">
                                            <?php echo htmlspecialchars($record['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
