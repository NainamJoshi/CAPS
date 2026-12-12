<?php
require __DIR__ . '/_common.php';
$error = '';
$courses = options_for('SELECT id,name FROM courses ORDER BY name');
$facultyMembers = options_for(
    "SELECT f.id,CONCAT(f.first_name,' ',COALESCE(f.last_name,''),' (',f.faculty_id,')') name FROM faculty f ORDER BY f.first_name",
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $subjectId = (int) ($_POST['id'] ?? 0);

    try {
        if ($action === 'delete') {
            $query = $conn->prepare('DELETE FROM subjects WHERE id=?');
            $query->bind_param('i', $subjectId);
            $query->execute();
            flash_set('Subject deleted.');
        } else {
            $courseId = (int) ($_POST['course_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $code = strtoupper(trim($_POST['code'] ?? ''));
            $semester = (int) ($_POST['semester'] ?? 0);
            $credits = (int) ($_POST['credits'] ?? 0);
            $facultyId = ($_POST['faculty_id'] ?? '') !== '' ? (int) $_POST['faculty_id'] : null;

            if (
                !$name ||
                !$code ||
                !isset($courses[$courseId]) ||
                $semester < 1 ||
                $semester > 12 ||
                $credits < 0 ||
                ($facultyId !== null && !isset($facultyMembers[$facultyId]))
            ) {
                throw new RuntimeException('Enter valid subject details.');
            }

            if ($subjectId) {
                $query = $conn->prepare(
                    'UPDATE subjects SET course_id=?,name=?,code=?,semester=?,credits=?,faculty_id=? WHERE id=?',
                );
                $query->bind_param(
                    'issiiii',
                    $courseId,
                    $name,
                    $code,
                    $semester,
                    $credits,
                    $facultyId,
                    $subjectId,
                );
            } else {
                $query = $conn->prepare(
                    'INSERT INTO subjects(course_id,name,code,semester,credits,faculty_id) VALUES(?,?,?,?,?,?)',
                );
                $query->bind_param(
                    'issiii',
                    $courseId,
                    $name,
                    $code,
                    $semester,
                    $credits,
                    $facultyId,
                );
            }
            $query->execute();
            flash_set('Subject saved.');
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $subjectId = (int) $_GET['edit'];
    $query = $conn->prepare('SELECT * FROM subjects WHERE id=?');
    $query->bind_param('i', $subjectId);
    $query->execute();
    $edit = $query->get_result()->fetch_assoc();
}
$subjects = rows(
    'SELECT subject.*,course.name course,CONCAT(COALESCE(faculty.first_name,"")," ",COALESCE(faculty.last_name,"")) teacher FROM subjects subject JOIN courses course ON course.id=subject.course_id LEFT JOIN faculty ON faculty.id=subject.faculty_id ORDER BY course.name,subject.semester,subject.name',
);
page_start('Subjects', 'subjects.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= h($error) ?></div>
<?php endif; ?>

<div class="card admin-card">
    <h2><?= $edit ? 'Edit subject' : 'Add subject' ?></h2>
    <form method="post" class="admin-form">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['admin_csrf']) ?>">
        <input type="hidden" name="id" value="<?= h($edit['id'] ?? 0) ?>">
        <?php select_field('Course', 'course_id', $courses, $edit['course_id'] ?? ''); ?>
        <?php field('Subject name', 'name', $edit['name'] ?? ''); ?>
        <?php field('Subject code', 'code', $edit['code'] ?? ''); ?>
        <?php field(
            'Semester',
            'semester',
            $edit['semester'] ?? 1,
            'number',
            true,
            'min="1" max="12"',
        ); ?>
        <?php field('Credits', 'credits', $edit['credits'] ?? 0, 'number', true, 'min="0"'); ?>
        <?php select_field(
            'Faculty (optional)',
            'faculty_id',
            ['' => 'Unassigned'] + $facultyMembers,
            $edit['faculty_id'] ?? '',
            false,
        ); ?>
        <button class="btn btn-primary">Save subject</button>
    </form>
</div>

<div class="card admin-card">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr><th>Subject</th><th>Code</th><th>Course</th><th>Semester</th><th>Faculty</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $subject): ?>
                    <tr>
                        <td><?= h($subject['name']) ?></td>
                        <td><?= h($subject['code']) ?></td>
                        <td><?= h($subject['course']) ?></td>
                        <td><?= h($subject['semester']) ?></td>
                        <td><?= h(trim($subject['teacher']) ?: 'Unassigned') ?></td>
                        <td>
                            <a class="btn btn-secondary btn-sm" href="?edit=<?= h(
                                $subject['id'],
                            ) ?>">Edit</a>
                            <form class="inline-form" method="post" onsubmit="return confirm('Delete subject and linked records?')">
                                <input type="hidden" name="csrf" value="<?= h(
                                    $_SESSION['admin_csrf'],
                                ) ?>">
                                <input type="hidden" name="id" value="<?= h($subject['id']) ?>">
                                <input type="hidden" name="action" value="delete">
                                <button class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$subjects): ?>
                    <tr><td colspan="6">No subjects yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php page_end(); ?>
