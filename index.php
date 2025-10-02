<?php
require_once 'auth.php';

// Require admin access for manual attendance entry
$auth->requireAdmin();

// Get all employees for dropdown
$stmt = $pdo->query("SELECT employee_id, first_name, last_name FROM employees ORDER BY first_name, last_name");
$employees = $stmt->fetchAll();

$message = '';
if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Employee Check-in</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1><?php echo APP_NAME; ?></h1>
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="index.php" class="active">Manual Entry</a>
                <a href="view.php">View Attendance</a>
                <a href="admin_dashboard.php">Admin</a>
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <main>
            <div class="form-container">
                <h2>Manual Attendance Entry (Admin Only)</h2>
                
                <?php if ($message): ?>
                    <div class="message <?php echo strpos($message, 'Error') !== false ? 'error' : 'success'; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <form action="attendance.php" method="POST">
                    <div class="form-group">
                        <label for="employee_id">Employee:</label>
                        <select name="employee_id" id="employee_id" required>
                            <option value="">Select Employee</option>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?php echo htmlspecialchars($employee['employee_id']); ?>">
                                    <?php echo htmlspecialchars($employee['employee_id'] . ' - ' . $employee['first_name'] . ' ' . $employee['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="date">Date:</label>
                        <input type="date" name="date" id="date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="time_in">Time In:</label>
                            <input type="time" name="time_in" id="time_in" value="<?php echo date('H:i'); ?>">
                        </div>

                        <div class="form-group">
                            <label for="time_out">Time Out:</label>
                            <input type="time" name="time_out" id="time_out">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="status">Status:</label>
                        <select name="status" id="status" required>
                            <option value="Present">Present</option>
                            <option value="Late">Late</option>
                            <option value="Absent">Absent</option>
                            <option value="Half Day">Half Day</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="notes">Notes (Optional):</label>
                        <textarea name="notes" id="notes" rows="3" placeholder="Any additional notes..."></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="action" value="checkin" class="btn btn-primary">
                            Check In/Out
                        </button>
                        <button type="reset" class="btn btn-secondary">Clear</button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        // Auto-update time every minute
        setInterval(function() {
            const now = new Date();
            const timeString = now.toTimeString().slice(0, 5);
            document.getElementById('time_in').value = timeString;
        }, 60000);

        // Set status based on time
        document.getElementById('time_in').addEventListener('change', function() {
            const timeIn = this.value;
            const statusSelect = document.getElementById('status');
            
            if (timeIn > '09:00') {
                statusSelect.value = 'Late';
            } else {
                statusSelect.value = 'Present';
            }
        });
    </script>
</body>
</html>
