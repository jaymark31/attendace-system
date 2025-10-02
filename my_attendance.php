<?php
require_once 'auth.php';

// Require login
$auth->requireLogin();

$user = $auth->getCurrentUser();

// Get filter parameters
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Build query with filters
$where_conditions = ["a.employee_id = ?"];
$params = [$user['employee_id']];

if (!empty($date_from)) {
    $where_conditions[] = "a.date >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "a.date <= ?";
    $params[] = $date_to;
}

if (!empty($status_filter)) {
    $where_conditions[] = "a.status = ?";
    $params[] = $status_filter;
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Get attendance records
$sql = "
    SELECT a.*, e.first_name, e.last_name, e.department, e.position
    FROM attendance a
    JOIN employees e ON a.employee_id = e.employee_id
    $where_clause
    ORDER BY a.date DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$attendance_records = $stmt->fetchAll();

// Get attendance stats
$stats_sql = "
    SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_days,
        SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late_days,
        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_days,
        SUM(CASE WHEN status = 'Half Day' THEN 1 ELSE 0 END) as half_days
    FROM attendance 
    WHERE employee_id = ?
";
$stmt = $pdo->prepare($stats_sql);
$stmt->execute([$user['employee_id']]);
$stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - My Attendance</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .stat-present .stat-number { color: #28a745; }
        .stat-late .stat-number { color: #ffc107; }
        .stat-absent .stat-number { color: #dc3545; }
        .stat-half-day .stat-number { color: #17a2b8; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1><?php echo APP_NAME; ?></h1>
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="attendance_form.php">Check In/Out</a>
                <a href="my_attendance.php" class="active">My Attendance</a>
                <?php if ($auth->isAdmin()): ?>
                    <a href="admin_dashboard.php">Admin</a>
                <?php endif; ?>
            </nav>
        </header>

        <main>
            <div class="view-container">
                <h2>My Attendance Records</h2>
                
                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-card stat-present">
                        <div class="stat-number"><?php echo $stats['present_days']; ?></div>
                        <div class="stat-label">Present Days</div>
                    </div>
                    <div class="stat-card stat-late">
                        <div class="stat-number"><?php echo $stats['late_days']; ?></div>
                        <div class="stat-label">Late Days</div>
                    </div>
                    <div class="stat-card stat-absent">
                        <div class="stat-number"><?php echo $stats['absent_days']; ?></div>
                        <div class="stat-label">Absent Days</div>
                    </div>
                    <div class="stat-card stat-half-day">
                        <div class="stat-number"><?php echo $stats['half_days']; ?></div>
                        <div class="stat-label">Half Days</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_days']; ?></div>
                        <div class="stat-label">Total Days</div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filters">
                    <form method="GET" class="filter-form">
                        <div class="filter-row">
                            <div class="filter-group">
                                <label for="date_from">From Date:</label>
                                <input type="date" name="date_from" id="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                            </div>

                            <div class="filter-group">
                                <label for="date_to">To Date:</label>
                                <input type="date" name="date_to" id="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                            </div>

                            <div class="filter-group">
                                <label for="status">Status:</label>
                                <select name="status" id="status">
                                    <option value="">All Status</option>
                                    <option value="Present" <?php echo $status_filter === 'Present' ? 'selected' : ''; ?>>Present</option>
                                    <option value="Late" <?php echo $status_filter === 'Late' ? 'selected' : ''; ?>>Late</option>
                                    <option value="Absent" <?php echo $status_filter === 'Absent' ? 'selected' : ''; ?>>Absent</option>
                                    <option value="Half Day" <?php echo $status_filter === 'Half Day' ? 'selected' : ''; ?>>Half Day</option>
                                </select>
                            </div>

                            <div class="filter-actions">
                                <button type="submit" class="btn btn-primary">Filter</button>
                                <a href="my_attendance.php" class="btn btn-secondary">Clear</a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Results -->
                <div class="results-info">
                    <p>Found <?php echo count($attendance_records); ?> record(s)</p>
                </div>

                <!-- Attendance Table -->
                <div class="table-container">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time In</th>
                                <th>Time Out</th>
                                <th>Status</th>
                                <th>Notes</th>
                                <th>Last Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($attendance_records)): ?>
                                <tr>
                                    <td colspan="6" class="no-data">No attendance records found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($attendance_records as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars(date('M d, Y', strtotime($record['date']))); ?></td>
                                        <td><?php echo $record['time_in'] ? htmlspecialchars(date('h:i A', strtotime($record['time_in']))) : '-'; ?></td>
                                        <td><?php echo $record['time_out'] ? htmlspecialchars(date('h:i A', strtotime($record['time_out']))) : '-'; ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $record['status'])); ?>">
                                                <?php echo htmlspecialchars($record['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($record['notes'] ?: '-'); ?></td>
                                        <td><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($record['updated_at']))); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
