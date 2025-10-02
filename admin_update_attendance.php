<?php
require_once 'auth.php';

$auth->requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_dashboard.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$employee_id = trim($_POST['employee_id'] ?? '');
$date = $_POST['date'] ?? '';
$time_in = $_POST['time_in'] ?? null;
$time_out = $_POST['time_out'] ?? null;
$status = $_POST['status'] ?? 'Present';
$notes = trim($_POST['notes'] ?? '');

if ($id <= 0 || empty($employee_id) || empty($date)) {
    header('Location: admin_dashboard.php');
    exit;
}

// Convert empty time strings to NULL
$time_in = empty($time_in) ? null : $time_in;
$time_out = empty($time_out) ? null : $time_out;

try {
    $stmt = $pdo->prepare("UPDATE attendance SET employee_id = ?, date = ?, time_in = ?, time_out = ?, status = ?, notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$employee_id, $date, $time_in, $time_out, $status, $notes, $id]);
    header('Location: admin_dashboard.php');
    exit;
} catch (PDOException $e) {
    error_log('Admin update attendance error: ' . $e->getMessage());
    header('Location: admin_dashboard.php');
    exit;
}


