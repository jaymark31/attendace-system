<?php
require_once 'auth.php';

// Admin only
$auth->requireAdmin();

// Fetch all users with optional search
$search = trim($_GET['q'] ?? '');
$params = [];
$where = '';
if ($search !== '') {
    $where = "WHERE u.username LIKE ? OR u.email LIKE ? OR e.first_name LIKE ? OR e.last_name LIKE ?";
    $s = "%$search%";
    $params = [$s, $s, $s, $s];
}

$stmt = $pdo->prepare("
    SELECT u.id, u.username, u.email, u.role, u.is_active, u.employee_id,
           e.first_name, e.last_name, e.department
    FROM users u
    LEFT JOIN employees e ON u.employee_id = e.employee_id
    $where
    ORDER BY u.created_at DESC
");
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - User Management</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .actions { display: flex; gap: 8px; align-items: center; }
        .inline-form { display: inline; margin: 0; }
        .user-table th { position: sticky; top: 0; }
        .filters-bar { display:flex; gap:10px; margin-bottom:15px; align-items:center; }
        .btn.btn-sm { padding: 6px 10px; font-size: 12px; border-radius: 4px; }
    </style>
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
            <div class="view-container">
                <h2>User Management</h2>

                <form class="filters-bar" method="GET">
                    <input type="text" name="q" placeholder="Search user/email/name" value="<?php echo htmlspecialchars($search); ?>" style="padding:8px;border:1px solid #0066cc;border-radius:6px;min-width:260px;">
                    <button class="btn btn-primary" type="submit">Search</button>
                    <a class="btn btn-secondary" href="user_management.php">Clear</a>
                </form>

                <div class="table-container">
                    <table class="attendance-table user-table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Department</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr><td colspan="7" class="no-data">No users found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($u['username']); ?></td>
                                        <td><?php echo htmlspecialchars(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: '—'); ?></td>
                                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td><?php echo htmlspecialchars($u['department'] ?? '—'); ?></td>
                                        <td>
                                            <form class="inline-form" method="POST" action="admin_update_user.php">
                                                <input type="hidden" name="action" value="update_role">
                                                <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                                <select name="role" onchange="this.form.submit()" style="padding:6px;border:1px solid #0066cc;border-radius:6px;">
                                                    <?php foreach (['admin','user'] as $role): ?>
                                                        <option value="<?php echo $role; ?>" <?php echo $u['role']===$role?'selected':''; ?>><?php echo ucfirst($role); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </form>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo $u['is_active'] ? 'status-present' : 'status-absent'; ?>">
                                                <?php echo $u['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="actions">
                                                <form class="inline-form" method="POST" action="admin_update_user.php" onsubmit="return confirm('Toggle active status for this user?');">
                                                    <input type="hidden" name="action" value="toggle_active">
                                                    <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                                    <button class="btn btn-secondary btn-sm" type="submit"><?php echo $u['is_active'] ? 'Deactivate' : 'Activate'; ?></button>
                                                </form>
                                                <form class="inline-form" method="POST" action="admin_update_user.php" onsubmit="return confirm('Reset password to temporary value?');">
                                                    <input type="hidden" name="action" value="reset_password">
                                                    <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                                    <button class="btn btn-secondary btn-sm" type="submit">Reset Password</button>
                                                </form>
                                            </div>
                                        </td>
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


