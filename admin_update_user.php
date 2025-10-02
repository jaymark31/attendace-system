<?php
require_once 'auth.php';

$auth->requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: user_management.php');
    exit;
}

$action = $_POST['action'] ?? '';
$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: user_management.php');
    exit;
}

try {
    if ($action === 'toggle_active') {
        // Flip is_active
        $stmt = $pdo->prepare('UPDATE users SET is_active = NOT is_active WHERE id = ?');
        $stmt->execute([$id]);
    } elseif ($action === 'update_role') {
        $role = $_POST['role'] ?? 'user';
        if (!in_array($role, ['admin','user'], true)) {
            $role = 'user';
        }
        $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$role, $id]);
    } elseif ($action === 'reset_password') {
        // Set a temporary password 'Temp@1234' (admin should force change in real app)
        $temp = password_hash('Temp@1234', PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([$temp, $id]);
    }
} catch (PDOException $e) {
    error_log('admin_update_user error: ' . $e->getMessage());
}

header('Location: user_management.php');
exit;


