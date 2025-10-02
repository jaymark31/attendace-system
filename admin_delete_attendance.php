<?php
require_once 'auth.php';

$auth->requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: admin_dashboard.php');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM attendance WHERE id = ?');
    $stmt->execute([$id]);
} catch (PDOException $e) {
    error_log('Admin delete attendance error: ' . $e->getMessage());
}

header('Location: admin_dashboard.php');
exit;


