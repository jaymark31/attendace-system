<?php
require_once 'auth.php';

// Require admin
$auth->requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: admin_dashboard.php');
    exit;
}

// Load attendance record
$stmt = $pdo->prepare("SELECT * FROM attendance WHERE id = ?");
$stmt->execute([$id]);
$record = $stmt->fetch();

if (!$record) {
    header('Location: admin_dashboard.php');
    exit;
}

// Load employees for dropdown
$employeesStmt = $pdo->query("SELECT employee_id, first_name, last_name FROM employees ORDER BY first_name, last_name");
$employees = $employeesStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Edit Attendance</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1><?php echo APP_NAME; ?></h1>
            <nav>
                <a href="admin_dashboard.php">Admin Dashboard</a>
                <a href="view.php">View Attendance</a>
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <main>
            <div class="form-container">
                <h2>Edit Attendance (ID: <?php echo htmlspecialchars($record['id']); ?>)</h2>
                <form action="admin_update_attendance.php" method="POST">
                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($record['id']); ?>">

                    <div class="form-group">
                        <label for="employee_id">Employee</label>
                        <select name="employee_id" id="employee_id" required>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?php echo htmlspecialchars($employee['employee_id']); ?>" <?php echo $employee['employee_id'] == $record['employee_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($employee['employee_id'] . ' - ' . $employee['first_name'] . ' ' . $employee['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="date">Date</label>
                        <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($record['date']); ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="time_in">Time In</label>
                            <input type="time" id="time_in" name="time_in" value="<?php echo htmlspecialchars($record['time_in']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="time_out">Time Out</label>
                            <input type="time" id="time_out" name="time_out" value="<?php echo htmlspecialchars($record['time_out']); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" required>
                            <?php $statuses = ['Present','Late','Absent','Half Day']; ?>
                            <?php foreach ($statuses as $status): ?>
                                <option value="<?php echo $status; ?>" <?php echo $record['status'] === $status ? 'selected' : ''; ?>><?php echo $status; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="3"><?php echo htmlspecialchars($record['notes']); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update</button>
                        <a class="btn btn-secondary" href="admin_dashboard.php">Cancel</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>


