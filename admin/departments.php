<?php
require __DIR__ . '/_common.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $departmentId = (int) ($_POST['id'] ?? 0);

    try {
        if ($action === 'delete') {
            $query = $conn->prepare('DELETE FROM departments WHERE id=?');
            $query->bind_param('i', $departmentId);
            $query->execute();
            flash_set('Department deleted.');
        } else {
            $name = trim($_POST['name'] ?? '');
            $code = strtoupper(trim($_POST['code'] ?? ''));
            if (!$name || !$code) {
                throw new RuntimeException('Name and code are required.');
            }

            if ($departmentId) {
                $query = $conn->prepare('UPDATE departments SET name=?,code=? WHERE id=?');
                $query->bind_param('ssi', $name, $code, $departmentId);
            } else {
                $query = $conn->prepare('INSERT INTO departments(name,code) VALUES(?,?)');
                $query->bind_param('ss', $name, $code);
            }
            $query->execute();
            flash_set('Department saved.');
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $departmentId = (int) $_GET['edit'];
    $query = $conn->prepare('SELECT * FROM departments WHERE id=?');
    $query->bind_param('i', $departmentId);
    $query->execute();
    $edit = $query->get_result()->fetch_assoc();
}
$departments = rows(
    'SELECT d.*,COUNT(DISTINCT c.id) courses FROM departments d LEFT JOIN courses c ON c.department_id=d.id GROUP BY d.id ORDER BY d.name',
);
page_start('Departments', 'departments.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= h($error) ?></div>
<?php endif; ?>

<div class="card admin-card">
    <h2><?= $edit ? 'Edit department' : 'Add department' ?></h2>
    <form method="post" class="admin-form">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['admin_csrf']) ?>">
        <input type="hidden" name="id" value="<?= h($edit['id'] ?? 0) ?>">
        <?php field('Department name', 'name', $edit['name'] ?? ''); ?>
        <?php field('Code', 'code', $edit['code'] ?? '', 'text', true, 'maxlength="20"'); ?>
        <button class="btn btn-primary">Save department</button>
    </form>
</div>

<div class="card admin-card">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Name</th><th>Code</th><th>Courses</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($departments as $department): ?>
                    <tr>
                        <td><?= h($department['name']) ?></td>
                        <td><?= h($department['code']) ?></td>
                        <td><?= h($department['courses']) ?></td>
                        <td>
                            <a class="btn btn-secondary btn-sm" href="?edit=<?= h(
                                $department['id'],
                            ) ?>">Edit</a>
                            <form class="inline-form" method="post"
                                  onsubmit="return confirm('Delete department? It must have no courses or linked users.')">
                                <input type="hidden" name="csrf" value="<?= h(
                                    $_SESSION['admin_csrf'],
                                ) ?>">
                                <input type="hidden" name="id" value="<?= h($department['id']) ?>">
                                <input type="hidden" name="action" value="delete">
                                <button class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$departments): ?>
                    <tr><td colspan="4">No departments yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php page_end(); ?>
