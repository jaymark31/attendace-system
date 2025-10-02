<?php
require_once 'auth.php';

// Require login
$auth->requireLogin();

// Get filter parameters
$employee_filter = $_GET['employee'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Build query with filters
$where_conditions = [];
$params = [];

if (!empty($employee_filter)) {
    $where_conditions[] = "a.employee_id = ?";
    $params[] = $employee_filter;
}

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

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get attendance records
$sql = "
    SELECT a.*, e.first_name, e.last_name, e.department, e.position
    FROM attendance a
    JOIN employees e ON a.employee_id = e.employee_id
    $where_clause
    ORDER BY a.date DESC, a.employee_id
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$attendance_records = $stmt->fetchAll();

// Get all employees for filter dropdown
$employees_stmt = $pdo->query("SELECT employee_id, first_name, last_name FROM employees ORDER BY first_name, last_name");
$employees = $employees_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - View Attendance</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1><?php echo APP_NAME; ?></h1>
            <nav>
                <?php if ($auth->isAdmin()): ?>
                    <a href="admin_dashboard.php">Admin Dashboard</a>
                    <a href="index.php">Manual Entry</a>
                <?php else: ?>
                    <a href="dashboard.php">Dashboard</a>
                <?php endif; ?>
                <a href="view.php" class="active">View Attendance</a>
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <main>
            <div class="view-container">
                <h2>Attendance Records</h2>

                <!-- Filters -->
                <div class="filters">
                    <form method="GET" class="filter-form">
                        <div class="filter-row">
                            <div class="filter-group">
                                <label for="employee">Employee:</label>
                                <select name="employee" id="employee">
                                    <option value="">All Employees</option>
                                    <?php foreach ($employees as $employee): ?>
                                        <option value="<?php echo htmlspecialchars($employee['employee_id']); ?>" 
                                                <?php echo $employee_filter === $employee['employee_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($employee['employee_id'] . ' - ' . $employee['first_name'] . ' ' . $employee['last_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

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
                                <a href="view.php" class="btn btn-secondary">Clear</a>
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
                                <th>Employee ID</th>
                                <th>Name</th>
                                <th>Department</th>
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
                                    <td colspan="9" class="no-data">No attendance records found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($attendance_records as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['employee_id']); ?></td>
                                        <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($record['department']); ?></td>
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
