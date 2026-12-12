<?php
require __DIR__ . '/_common.php';
$facultyId = (int) $FACULTY['id'];
$subjects = fsubject_options();
$selectedSubject = (int) ($_REQUEST['subject_id'] ?? (array_key_first($subjects) ?? 0));
$attendanceDate = $_REQUEST['attendance_date'] ?? date('Y-m-d');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    fcsrf();

    if (!isset($subjects[$selectedSubject])) {
        $error = 'Select one of your assigned subjects.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendanceDate)) {
        $error = 'Choose a valid date.';
    } else {
        try {
            $conn->begin_transaction();
            $query = $conn->prepare(
                'SELECT st.id FROM students st JOIN student_subjects ss ON ss.student_id=st.id WHERE ss.subject_id=?',
            );
            $query->bind_param('i', $selectedSubject);
            $query->execute();
            $studentIds = array_column($query->get_result()->fetch_all(MYSQLI_ASSOC), 'id');

            $saveAttendance = $conn->prepare(
                'INSERT INTO attendance(student_id,subject_id,attendance_date,status,marked_by) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status),marked_by=VALUES(marked_by)',
            );
            foreach ($studentIds as $studentId) {
                $status =
                    ($_POST['attendance'][$studentId] ?? '') === 'Absent' ? 'Absent' : 'Present';
                $saveAttendance->bind_param(
                    'iissi',
                    $studentId,
                    $selectedSubject,
                    $attendanceDate,
                    $status,
                    $facultyId,
                );
                $saveAttendance->execute();
            }

            $conn->commit();
            fflash('Attendance saved for ' . count($studentIds) . ' students.');
        } catch (Throwable $exception) {
            $conn->rollback();
            $error = 'Could not save attendance: ' . $exception->getMessage();
        }
    }
}

$students = [];
if (isset($subjects[$selectedSubject])) {
    $query = $conn->prepare(
        'SELECT st.id,st.student_id,st.first_name,st.last_name,a.status FROM students st JOIN student_subjects enrollment ON enrollment.student_id=st.id LEFT JOIN attendance a ON a.student_id=st.id AND a.subject_id=enrollment.subject_id AND a.attendance_date=? WHERE enrollment.subject_id=? ORDER BY st.first_name,st.last_name',
    );
    $query->bind_param('si', $attendanceDate, $selectedSubject);
    $query->execute();
    $students = $query->get_result()->fetch_all(MYSQLI_ASSOC);
}
faculty_start('Attendance', 'attendance.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= fh($error) ?></div>
<?php endif; ?>

<div class="card faculty-card">
    <h2>Mark attendance</h2>
    <form method="get" class="faculty-form">
        <?php fselect('Subject', 'subject_id', $subjects, $selectedSubject); ?>
        <div class="form-group">
            <label class="form-label" for="attendance_date">Class date</label>
            <input class="form-input" type="date" name="attendance_date" id="attendance_date"
                   value="<?= fh($attendanceDate) ?>" required>
        </div>
        <button class="btn btn-secondary">Load class</button>
    </form>
</div>

<div class="card faculty-card">
    <form method="post">
        <input type="hidden" name="csrf" value="<?= fh($_SESSION['faculty_csrf']) ?>">
        <input type="hidden" name="subject_id" value="<?= fh($selectedSubject) ?>">
        <input type="hidden" name="attendance_date" value="<?= fh($attendanceDate) ?>">

        <?php if ($students): ?>
            <p class="fmuted">Students default to Present.</p>
            <div class="ftable-wrap">
                <table class="ftable">
                    <thead><tr><th>Student</th><th>Student ID</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <?php $status = $student['status'] ?? 'Present'; ?>
                            <tr>
                                <td><?= fh(
                                    trim($student['first_name'] . ' ' . $student['last_name']),
                                ) ?></td>
                                <td><?= fh($student['student_id']) ?></td>
                                <td>
                                    <select class="form-select" name="attendance[<?= fh(
                                        $student['id'],
                                    ) ?>]">
                                        <option value="Present" <?= $status === 'Present'
                                            ? 'selected'
                                            : '' ?>>Present</option>
                                        <option value="Absent" <?= $status === 'Absent'
                                            ? 'selected'
                                            : '' ?>>Absent</option>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button class="btn btn-primary">Save attendance</button>
        <?php else: ?>
            <p>No students are enrolled in this subject.</p>
        <?php endif; ?>
    </form>
</div>

<?php faculty_end(); ?>
