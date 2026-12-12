<?php
require __DIR__ . '/_common.php';
$error = '';
$courses = rows('SELECT id,name,code,department_id FROM courses ORDER BY name');
$courseOptions = [];
foreach ($courses as $course) {
    $courseOptions[$course['id']] = $course['name'] . ' (' . $course['code'] . ')';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $studentId = (int) ($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $studentCode = trim($_POST['student_id'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $dateOfBirth = trim($_POST['date_of_birth'] ?? '') ?: null;
    $courseId = (int) ($_POST['course_id'] ?? 0);
    $semester = (int) ($_POST['semester'] ?? 0);
    $admissionYear = (int) ($_POST['admission_year'] ?? 0);

    try {
        if (!$username || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$studentCode || !$firstName || !isset($courseOptions[$courseId]) || $semester < 1 || $semester > 20 || $admissionYear < 2000 || $admissionYear > (int) date('Y') + 1) {
            throw new RuntimeException('Complete the required student and course details.');
        }
        $course = $courses[array_search($courseId, array_column($courses, 'id'))] ?? null;
        if (!$course) {
            throw new RuntimeException('Select a valid course.');
        }

        if ($studentId) {
            $query = $conn->prepare('SELECT user_id FROM students WHERE id=?');
            $query->bind_param('i', $studentId);
            $query->execute();
            $existing = $query->get_result()->fetch_assoc();
            if (!$existing) {
                throw new RuntimeException('Student record not found.');
            }
            $userId = (int) $existing['user_id'];
            if ($password !== '') {
                if (strlen($password) < 8) {
                    throw new RuntimeException('Password must be at least 8 characters.');
                }
                if ($password !== $confirmPassword) {
                    throw new RuntimeException('Password and confirmation do not match.');
                }
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $query = $conn->prepare('UPDATE users SET username=?,email=?,password=?,role=2 WHERE id=?');
                $query->bind_param('sssi', $username, $email, $passwordHash, $userId);
            } else {
                $query = $conn->prepare('UPDATE users SET username=?,email=?,role=2 WHERE id=?');
                $query->bind_param('ssi', $username, $email, $userId);
            }
            $query->execute();
            $query = $conn->prepare('UPDATE students SET student_id=?,first_name=?,last_name=?,phone=?,gender=?,date_of_birth=?,department_id=?,course_id=?,semester=?,admission_year=? WHERE id=?');
            $departmentId = (int) $course['department_id'];
            $query->bind_param('ssssssiiiii', $studentCode, $firstName, $lastName, $phone, $gender, $dateOfBirth, $departmentId, $courseId, $semester, $admissionYear, $studentId);
            $query->execute();
            flash_set('Student updated.');
        } else {
            if (strlen($password) < 8) {
                throw new RuntimeException('New student passwords must be at least 8 characters.');
            }
            if ($password !== $confirmPassword) {
                throw new RuntimeException('Password and confirmation do not match.');
            }
            $conn->begin_transaction();
            try {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $role = 2;
                $status = 1;
                $query = $conn->prepare('INSERT INTO users(username,email,password,role,status) VALUES(?,?,?,?,?)');
                $query->bind_param('sssii', $username, $email, $passwordHash, $role, $status);
                $query->execute();
                $userId = $conn->insert_id;
                $departmentId = (int) $course['department_id'];
                $query = $conn->prepare('INSERT INTO students(user_id,student_id,first_name,last_name,phone,gender,date_of_birth,department_id,course_id,semester,admission_year) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
                $query->bind_param('issssssiiii', $userId, $studentCode, $firstName, $lastName, $phone, $gender, $dateOfBirth, $departmentId, $courseId, $semester, $admissionYear);
                $query->execute();
                $conn->commit();
            } catch (Throwable $exception) {
                $conn->rollback();
                throw $exception;
            }
            flash_set('Student account and profile created.');
        }
        header('Location: students.php');
        exit;
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $query = $conn->prepare('SELECT s.*,u.username,u.email FROM students s JOIN users u ON u.id=s.user_id WHERE s.id=?');
    $query->bind_param('i', $editId);
    $query->execute();
    $edit = $query->get_result()->fetch_assoc();
}
$students = rows('SELECT s.id,s.student_id,s.first_name,s.last_name,s.semester,s.admission_year,u.username,u.email,c.name course,c.code course_code FROM students s JOIN users u ON u.id=s.user_id JOIN courses c ON c.id=s.course_id ORDER BY s.first_name,s.last_name');
page_start('Students', 'students.php');
?>

<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>

<div class="card admin-card">
    <h2><?= $edit ? 'Edit student' : 'Add student' ?></h2>
    <p class="muted">Create the student login and academic profile together.</p>
    <form method="post" class="admin-form">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['admin_csrf']) ?>">
        <input type="hidden" name="id" value="<?= h($edit['id'] ?? 0) ?>">
        <?php field('Username', 'username', $edit['username'] ?? '', 'text', true, 'maxlength="50"'); ?>
        <?php field('Email', 'email', $edit['email'] ?? '', 'email', true, 'maxlength="100"'); ?>
        <?php field('Password' . ($edit ? ' (leave blank to keep current)' : ''), 'password', '', 'password', !$edit, 'minlength="8" autocomplete="new-password"'); ?>
        <?php field('Confirm password', 'confirm_password', '', 'password', !$edit, 'minlength="8" autocomplete="new-password"'); ?>
        <?php field('Student ID', 'student_id', $edit['student_id'] ?? '', 'text', true, 'maxlength="30"'); ?>
        <?php field('First name', 'first_name', $edit['first_name'] ?? '', 'text', true, 'maxlength="50"'); ?>
        <?php field('Last name', 'last_name', $edit['last_name'] ?? '', 'text', false, 'maxlength="50"'); ?>
        <?php field('Phone', 'phone', $edit['phone'] ?? '', 'tel', false, 'maxlength="20"'); ?>
        <?php field('Gender', 'gender', $edit['gender'] ?? '', 'text', false, 'maxlength="20"'); ?>
        <?php field('Date of birth', 'date_of_birth', $edit['date_of_birth'] ?? '', 'date', false); ?>
        <?php select_field('Course', 'course_id', $courseOptions, $edit['course_id'] ?? ''); ?>
        <?php field('Semester', 'semester', $edit['semester'] ?? 1, 'number', true, 'min="1" max="20"'); ?>
        <?php field('Admission year', 'admission_year', $edit['admission_year'] ?? date('Y'), 'number', true, 'min="2000" max="' . ((int) date('Y') + 1) . '"'); ?>
        <div class="wide admin-actions">
            <button class="btn btn-primary" type="submit"><?= $edit ? 'Save student' : 'Add student' ?></button>
            <?php if ($edit): ?><a class="btn btn-secondary" href="students.php">Cancel</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card admin-card">
    <h2>Student records</h2>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Student ID</th><th>Name</th><th>Account</th><th>Course</th><th>Semester</th><th>Admission year</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?= h($student['student_id']) ?></td>
                        <td><?= h(trim($student['first_name'] . ' ' . $student['last_name'])) ?></td>
                        <td><?= h($student['username']) ?><br><span class="muted"><?= h($student['email']) ?></span></td>
                        <td><?= h($student['course']) ?> (<?= h($student['course_code']) ?>)</td>
                        <td><?= h($student['semester']) ?></td>
                        <td><?= h($student['admission_year']) ?></td>
                        <td><a class="btn btn-secondary btn-sm" href="?edit=<?= h($student['id']) ?>">Edit</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$students): ?><tr><td colspan="7">No student records yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php page_end(); ?>
