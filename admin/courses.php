<?php
require __DIR__ . '/_common.php';
$error = '';
$departments = options_for('SELECT id,name FROM departments ORDER BY name');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $courseId = (int) ($_POST['id'] ?? 0);

    try {
        if ($action === 'delete') {
            $query = $conn->prepare('DELETE FROM courses WHERE id=?');
            $query->bind_param('i', $courseId);
            $query->execute();
            flash_set('Course deleted.');
        } else {
            $departmentId = (int) ($_POST['department_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $code = strtoupper(trim($_POST['code'] ?? ''));
            $duration = (int) ($_POST['duration_years'] ?? 0);
            if (
                !$name ||
                !$code ||
                !isset($departments[$departmentId]) ||
                $duration < 1 ||
                $duration > 10
            ) {
                throw new RuntimeException('Enter valid course details.');
            }

            if ($courseId) {
                $query = $conn->prepare(
                    'UPDATE courses SET department_id=?,name=?,code=?,duration_years=? WHERE id=?',
                );
                $query->bind_param('issii', $departmentId, $name, $code, $duration, $courseId);
            } else {
                $query = $conn->prepare(
                    'INSERT INTO courses(department_id,name,code,duration_years) VALUES(?,?,?,?)',
                );
                $query->bind_param('issi', $departmentId, $name, $code, $duration);
            }
            $query->execute();
            flash_set('Course saved.');
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $courseId = (int) $_GET['edit'];
    $query = $conn->prepare('SELECT * FROM courses WHERE id=?');
    $query->bind_param('i', $courseId);
    $query->execute();
    $edit = $query->get_result()->fetch_assoc();
}
$courses = rows(
    'SELECT c.*,d.name department FROM courses c JOIN departments d ON d.id=c.department_id ORDER BY d.name,c.name',
);
page_start('Courses', 'courses.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= h($error) ?></div>
<?php endif; ?>

<div class="card admin-card">
    <h2><?= $edit ? 'Edit course' : 'Add course' ?></h2>
    <form method="post" class="admin-form">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['admin_csrf']) ?>">
        <input type="hidden" name="id" value="<?= h($edit['id'] ?? 0) ?>">
        <?php select_field(
            'Department',
            'department_id',
            $departments,
            $edit['department_id'] ?? '',
        ); ?>
        <?php field('Course name', 'name', $edit['name'] ?? ''); ?>
        <?php field('Code', 'code', $edit['code'] ?? '', 'text', true, 'maxlength="20"'); ?>
        <?php field(
            'Duration (years)',
            'duration_years',
            $edit['duration_years'] ?? 2,
            'number',
            true,
            'min="1" max="10"',
        ); ?>
        <button class="btn btn-primary">Save course</button>
    </form>
</div>

<div class="card admin-card">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Course</th><th>Code</th><th>Department</th><th>Duration</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($courses as $course): ?>
                    <tr>
                        <td><?= h($course['name']) ?></td>
                        <td><?= h($course['code']) ?></td>
                        <td><?= h($course['department']) ?></td>
                        <td><?= h($course['duration_years']) ?> years</td>
                        <td>
                            <a class="btn btn-secondary btn-sm" href="?edit=<?= h(
                                $course['id'],
                            ) ?>">Edit</a>
                            <form class="inline-form" method="post"
                                  onsubmit="return confirm('Delete course and related course data?')">
                                <input type="hidden" name="csrf" value="<?= h(
                                    $_SESSION['admin_csrf'],
                                ) ?>">
                                <input type="hidden" name="id" value="<?= h($course['id']) ?>">
                                <input type="hidden" name="action" value="delete">
                                <button class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$courses): ?>
                    <tr><td colspan="5">No courses yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php page_end(); ?>
