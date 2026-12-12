<?php
require __DIR__ . '/_common.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $userId = (int) ($_POST['id'] ?? 0);
    try {
        if ($action === 'delete') {
            if ($userId === (int) $_SESSION['user_id']) {
                throw new RuntimeException('You cannot delete your own account.');
            }
            $query = $conn->prepare('DELETE FROM users WHERE id=?');
            $query->bind_param('i', $userId);
            $query->execute();
            flash_set('User deleted.');
        } elseif ($action === 'status') {
            if ($userId === (int) $_SESSION['user_id']) {
                throw new RuntimeException('You cannot deactivate your own account.');
            }
            $status = (int) ($_POST['status'] ?? 0);
            $query = $conn->prepare('UPDATE users SET status=? WHERE id=?');
            $query->bind_param('ii', $status, $userId);
            $query->execute();
            flash_set('User status updated.');
        } elseif ($action === 'save') {
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role = (int) ($_POST['role'] ?? 1);
            $status = (int) ($_POST['status'] ?? 1);
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            $roleAllowed = in_array($role, [0, 1], true);
            if ($userId) {
                $roleQuery = $conn->prepare('SELECT role FROM users WHERE id=?');
                $roleQuery->bind_param('i', $userId);
                $roleQuery->execute();
                $existingRole = $roleQuery->get_result()->fetch_column();
                $roleAllowed = $existingRole !== false && ((int) $existingRole === 2
                    ? $role === 2
                    : in_array($role, [0, 1], true));
            }
            if (
                !$username ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                !$roleAllowed
            ) {
                throw new RuntimeException('Enter a valid username, email, and role.');
            }
            if ($userId === (int) $_SESSION['user_id'] && ($role !== 0 || $status !== 1)) {
                throw new RuntimeException(
                    'Your administrator account must stay active with administrator access.',
                );
            }

            if ($password !== '' && $password !== $confirmPassword) {
                throw new RuntimeException('Password and confirmation password do not match.');
            }
            if ($password === '' && $confirmPassword !== '') {
                throw new RuntimeException('Enter a password to confirm.');
            }

            if ($userId) {
                if ($password !== '') {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $query = $conn->prepare(
                        'UPDATE users SET username=?,email=?,role=?,status=?,password=? WHERE id=?',
                    );
                    $query->bind_param(
                        'ssiisi',
                        $username,
                        $email,
                        $role,
                        $status,
                        $passwordHash,
                        $userId,
                    );
                } else {
                    $query = $conn->prepare(
                        'UPDATE users SET username=?,email=?,role=?,status=? WHERE id=?',
                    );
                    $query->bind_param('ssiii', $username, $email, $role, $status, $userId);
                }
            } else {
                if (strlen($password) < 8) {
                    throw new RuntimeException(
                        'New account passwords must be at least 8 characters.',
                    );
                }
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $query = $conn->prepare(
                    'INSERT INTO users(username,email,password,role,status) VALUES(?,?,?,?,?)',
                );
                $query->bind_param('sssii', $username, $email, $passwordHash, $role, $status);
            }
            $query->execute();
            flash_set($userId ? 'User updated.' : 'User created.');
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $userId = (int) $_GET['edit'];
    $query = $conn->prepare('SELECT id,username,email,role,status FROM users WHERE id=?');
    $query->bind_param('i', $userId);
    $query->execute();
    $edit = $query->get_result()->fetch_assoc();
}
$users = rows(
    'SELECT user.id,user.username,user.email,user.role,user.status,user.created_at,COALESCE(NULLIF(TRIM(CONCAT(student.first_name," ",COALESCE(student.last_name,""))),""),NULLIF(TRIM(CONCAT(faculty.first_name," ",COALESCE(faculty.last_name,""))),""),user.username) display_name FROM users user LEFT JOIN students student ON student.user_id=user.id LEFT JOIN faculty faculty ON faculty.user_id=user.id ORDER BY user.created_at DESC',
);
page_start('Manage Users', 'manage-users.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= h($error) ?></div>
<?php endif; ?>

<div class="card admin-card">
    <h2><?= $edit ? 'Edit user' : 'Add user' ?></h2>
    <form method="post" class="admin-form">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['admin_csrf']) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= h($edit['id'] ?? 0) ?>">
        <?php field(
            'Username',
            'username',
            $edit['username'] ?? '',
            'text',
            true,
            'maxlength="50"',
        ); ?>
        <?php field('Email', 'email', $edit['email'] ?? '', 'email', true, 'maxlength="100"'); ?>
        <?php
        $passwordHint = $edit ? 'Leave blank to keep current' : 'At least 8 characters';
        field(
            'Password',
            'password',
            '',
            'password',
            !$edit,
            'minlength="8" placeholder="' . $passwordHint . '"',
        );
        field(
            'Confirm password',
            'confirm_password',
            '',
            'password',
            !$edit,
            'minlength="8" placeholder="' . ($edit ? 'Enter the new password again' : 'Re-enter password') . '"',
        );
        ?>
        <?php if ($edit && (int) $edit['role'] === 2): ?>
            <div class="form-group">
                <label class="form-label">Role</label>
                <input class="form-input" value="Student (manage on Students page)" disabled>
                <input type="hidden" name="role" value="2">
            </div>
        <?php else: ?>
            <?php select_field('Role', 'role', [0 => 'Administrator', 1 => 'Faculty'], $edit['role'] ?? 1); ?>
        <?php endif; ?>
        <?php select_field(
            'Status',
            'status',
            [1 => 'Active', 0 => 'Inactive'],
            $edit['status'] ?? 1,
        ); ?>
        <div class="admin-actions">
            <button class="btn btn-primary" type="submit">Save user</button>
            <?php if ($edit): ?>
                <a class="btn btn-secondary" href="manage-users.php">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card admin-card">
    <h2>Accounts</h2>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <?php $roleName =
                        ['Administrator', 'Faculty', 'Student'][(int) $user['role']] ??
                        'Unknown'; ?>
                    <tr>
                        <td><?= h($user['display_name']) ?></td>
                        <td><?= h($user['username']) ?></td>
                        <td><?= h($user['email']) ?></td>
                        <td><?= h($roleName) ?></td>
                        <td><?= $user['status'] ? 'Active' : 'Inactive' ?></td>
                        <td><?= h(admin_date($user['created_at'])) ?></td>
                        <td>
                            <div class="admin-actions">
                                <a class="btn btn-secondary btn-sm" href="?edit=<?= h(
                                    $user['id'],
                                ) ?>">Edit</a>
                                <form method="post">
                                    <input type="hidden" name="csrf" value="<?= h(
                                        $_SESSION['admin_csrf'],
                                    ) ?>">
                                    <input type="hidden" name="id" value="<?= h($user['id']) ?>">
                                    <input type="hidden" name="action" value="status">
                                    <input type="hidden" name="status" value="<?= $user['status']
                                        ? 0
                                        : 1 ?>">
                                    <button class="btn btn-secondary btn-sm">
                                        <?= $user['status'] ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                                <form method="post" onsubmit="return confirm('Delete this account? Linked profile records may also be deleted.')">
                                    <input type="hidden" name="csrf" value="<?= h(
                                        $_SESSION['admin_csrf'],
                                    ) ?>">
                                    <input type="hidden" name="id" value="<?= h($user['id']) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$users): ?>
                    <tr><td colspan="7">No accounts found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php page_end(); ?>
