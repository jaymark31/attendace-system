<?php
require_once 'auth.php';

// Require admin access for manual attendance entry
$auth->requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$employee_id = trim($_POST['employee_id'] ?? '');
$date = $_POST['date'] ?? '';
$time_in = $_POST['time_in'] ?? null;
$time_out = $_POST['time_out'] ?? null;
$status = $_POST['status'] ?? 'Present';
$notes = trim($_POST['notes'] ?? '');

// Validation
if (empty($employee_id) || empty($date)) {
    header('Location: index.php?msg=' . urlencode('Error: Employee and Date are required.'));
    exit;
}

// Validate employee exists
$stmt = $pdo->prepare("SELECT employee_id FROM employees WHERE employee_id = ?");
$stmt->execute([$employee_id]);
if (!$stmt->fetch()) {
    header('Location: index.php?msg=' . urlencode('Error: Invalid employee ID.'));
    exit;
}

// Convert empty time strings to NULL
$time_in = empty($time_in) ? null : $time_in;
$time_out = empty($time_out) ? null : $time_out;

try {
    // Check if attendance record exists for this employee and date
    $stmt = $pdo->prepare("SELECT id FROM attendance WHERE employee_id = ? AND date = ?");
    $stmt->execute([$employee_id, $date]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Update existing record
        $stmt = $pdo->prepare("
            UPDATE attendance 
            SET time_in = ?, time_out = ?, status = ?, notes = ?, updated_at = CURRENT_TIMESTAMP
            WHERE employee_id = ? AND date = ?
        ");
        $stmt->execute([$time_in, $time_out, $status, $notes, $employee_id, $date]);
        $message = 'Attendance updated successfully!';
    } else {
        // Insert new record
        $stmt = $pdo->prepare("
            INSERT INTO attendance (employee_id, date, time_in, time_out, status, notes) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$employee_id, $date, $time_in, $time_out, $status, $notes]);
        $message = 'Attendance recorded successfully!';
    }

    header('Location: index.php?msg=' . urlencode($message));
    exit;

} catch (PDOException $e) {
    error_log("Attendance error: " . $e->getMessage());
    header('Location: index.php?msg=' . urlencode('Error: Could not save attendance record.'));
    exit;
}
?>
