<?php
require_once 'auth.php';

$auth->requireAdmin();

// Filters
$employee = $_GET['employee'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? '';

$where = [];
$params = [];
if ($employee !== '') { $where[] = 'a.employee_id = ?'; $params[] = $employee; }
if ($date_from !== '') { $where[] = 'a.date >= ?'; $params[] = $date_from; }
if ($date_to !== '') { $where[] = 'a.date <= ?'; $params[] = $date_to; }
if ($status !== '') { $where[] = 'a.status = ?'; $params[] = $status; }
$where_clause = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_report.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Employee ID','Name','Department','Date','Time In','Time Out','Status','Notes','Updated At']);

    $stmt = $pdo->prepare("SELECT a.*, e.first_name, e.last_name, e.department FROM attendance a JOIN employees e ON a.employee_id = e.employee_id $where_clause ORDER BY a.date DESC, a.employee_id");
    $stmt->execute($params);
    while ($r = $stmt->fetch()) {
        fputcsv($out, [
            $r['employee_id'],
            $r['first_name'] . ' ' . $r['last_name'],
            $r['department'],
            $r['date'],
            $r['time_in'],
            $r['time_out'],
            $r['status'],
            $r['notes'],
            $r['updated_at'],
        ]);
    }
    fclose($out);
    exit;
}

// Load employees
$employees = $pdo->query("SELECT employee_id, first_name, last_name FROM employees ORDER BY first_name, last_name")->fetchAll();

// Load results for viewing
$stmt = $pdo->prepare("SELECT a.*, e.first_name, e.last_name, e.department FROM attendance a JOIN employees e ON a.employee_id = e.employee_id $where_clause ORDER BY a.date DESC, a.employee_id LIMIT 500");
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Reports</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1><?php echo APP_NAME; ?></h1>
            <nav>
                <a href="admin_dashboard.php">Admin Dashboard</a>
                <a href="reports.php" class="active">Reports</a>
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <main>
            <div class="view-container">
                <h2>Attendance Reports</h2>
                <div class="filters">
                    <form method="GET" class="filter-form">
                        <div class="filter-row">
                            <div class="filter-group">
                                <label for="employee">Employee</label>
                                <select name="employee" id="employee">
                                    <option value="">All</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?php echo htmlspecialchars($emp['employee_id']); ?>" <?php echo $employee===$emp['employee_id']?'selected':''; ?>>
                                            <?php echo htmlspecialchars($emp['employee_id'] . ' - ' . $emp['first_name'] . ' ' . $emp['last_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="date_from">From</label>
                                <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                            </div>
                            <div class="filter-group">
                                <label for="date_to">To</label>
                                <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                            </div>
                            <div class="filter-group">
                                <label for="status">Status</label>
                                <select id="status" name="status">
                                    <option value="">All</option>
                                    <?php foreach (['Present','Late','Absent','Half Day'] as $s): ?>
                                        <option value="<?php echo $s; ?>" <?php echo $status===$s?'selected':''; ?>><?php echo $s; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-actions">
                                <button class="btn btn-primary" type="submit">Apply</button>
                                <a class="btn btn-secondary" href="reports.php">Clear</a>
                                <a class="btn btn-primary" href="<?php echo 'reports.php?'.http_build_query(array_merge($_GET,['export'=>'csv'])); ?>">Export CSV</a>
                            </div>
                        </div>
                    </form>
                </div>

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
                                <th>Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows)): ?>
                                <tr><td colspan="9" class="no-data">No records.</td></tr>
                            <?php else: ?>
                                <?php foreach ($rows as $r): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($r['employee_id']); ?></td>
                                        <td><?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($r['department']); ?></td>
                                        <td><?php echo htmlspecialchars($r['date']); ?></td>
                                        <td><?php echo htmlspecialchars($r['time_in']); ?></td>
                                        <td><?php echo htmlspecialchars($r['time_out']); ?></td>
                                        <td><span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $r['status'])); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
                                        <td><?php echo htmlspecialchars($r['notes']); ?></td>
                                        <td><?php echo htmlspecialchars($r['updated_at']); ?></td>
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


