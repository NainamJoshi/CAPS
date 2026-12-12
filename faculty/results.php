<?php
require __DIR__ . '/_common.php';
$facultyId = (int) $FACULTY['id'];
$subjects = fsubject_options();
$currentYear = (int) date('Y');
$defaultAcademicYear = $currentYear . '-' . ($currentYear + 1);
$selectedSubjectId = (int) ($_GET['subject_id'] ?? 0);
$academicYear = trim($_GET['academic_year'] ?? $defaultAcademicYear);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    fcsrf();
    $selectedSubjectId = (int) ($_POST['subject_id'] ?? 0);
    $studentId = (int) ($_POST['student_id'] ?? 0);
    $academicYear = trim($_POST['academic_year'] ?? '');

    try {
        if (!isset($subjects[$selectedSubjectId])) {
            throw new RuntimeException('Choose one of your assigned subjects.');
        }
        if (
            !preg_match('/^(\d{4})-(\d{4})$/', $academicYear, $yearParts) ||
            (int) $yearParts[2] !== (int) $yearParts[1] + 1
        ) {
            throw new RuntimeException('Enter the academic year in YYYY-YYYY format, such as 2026-2027.');
        }

        $query = $conn->prepare('SELECT semester FROM subjects WHERE id=? AND faculty_id=?');
        $query->bind_param('ii', $selectedSubjectId, $facultyId);
        $query->execute();
        $subject = $query->get_result()->fetch_assoc();
        if (!$subject) {
            throw new RuntimeException('You cannot publish results for that subject.');
        }

        $query = $conn->prepare(
            'SELECT st.id FROM students st JOIN student_subjects enrollment ON enrollment.student_id=st.id WHERE st.id=? AND enrollment.subject_id=?',
        );
        $query->bind_param('ii', $studentId, $selectedSubjectId);
        $query->execute();
        if (!$query->get_result()->fetch_assoc()) {
            throw new RuntimeException('That student is not enrolled in this subject.');
        }

        $rawInternal = trim($_POST['internal_marks'] ?? '');
        $rawExternal = trim($_POST['external_marks'] ?? '');
        if (!is_numeric($rawInternal) || !is_numeric($rawExternal)) {
            throw new RuntimeException('Enter both internal and external marks.');
        }
        $internalMarks = (float) $rawInternal;
        $externalMarks = (float) $rawExternal;
        if (
            !is_finite($internalMarks) || !is_finite($externalMarks) ||
            $internalMarks < 0 || $internalMarks > 50 ||
            $externalMarks < 0 || $externalMarks > 50
        ) {
            throw new RuntimeException('Each mark must be between 0 and 50.');
        }

        $totalMarks = round($internalMarks + $externalMarks, 2);
        if ($totalMarks >= 90) {
            $grade = 'A+';
        } elseif ($totalMarks >= 80) {
            $grade = 'A';
        } elseif ($totalMarks >= 70) {
            $grade = 'B+';
        } elseif ($totalMarks >= 60) {
            $grade = 'B';
        } elseif ($totalMarks >= 50) {
            $grade = 'C';
        } else {
            $grade = 'F';
        }

        $semester = (int) $subject['semester'];
        $query = $conn->prepare(
            'INSERT INTO results(student_id,subject_id,academic_year,semester,internal_marks,external_marks,total_marks,grade) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE internal_marks=VALUES(internal_marks),external_marks=VALUES(external_marks),total_marks=VALUES(total_marks),grade=VALUES(grade)',
        );
        $query->bind_param(
            'iisiddds',
            $studentId,
            $selectedSubjectId,
            $academicYear,
            $semester,
            $internalMarks,
            $externalMarks,
            $totalMarks,
            $grade,
        );
        $query->execute();

        fflash('Result saved for ' . $subjects[$selectedSubjectId] . '.');
        header(
            'Location: results.php?subject_id=' . $selectedSubjectId . '&academic_year=' . urlencode($academicYear),
        );
        exit();
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$students = [];
if (isset($subjects[$selectedSubjectId])) {
    $query = $conn->prepare(
        'SELECT st.id,st.student_id,st.first_name,st.last_name,r.internal_marks,r.external_marks,r.total_marks,r.grade FROM student_subjects enrollment JOIN students st ON st.id=enrollment.student_id JOIN subjects subject ON subject.id=enrollment.subject_id LEFT JOIN results r ON r.student_id=st.id AND r.subject_id=subject.id AND r.academic_year=? AND r.semester=subject.semester WHERE enrollment.subject_id=? AND subject.faculty_id=? ORDER BY st.first_name,st.last_name',
    );
    $query->bind_param('sii', $academicYear, $selectedSubjectId, $facultyId);
    $query->execute();
    $students = $query->get_result()->fetch_all(MYSQLI_ASSOC);
}

faculty_start('Manage Results', 'results.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= fh($error) ?></div>
<?php endif; ?>

<div class="card faculty-card">
    <h2>Choose a subject and academic year</h2>
    <form method="get" class="faculty-form">
        <?php fselect('Subject', 'subject_id', $subjects, $selectedSubjectId); ?>
        <div class="form-group">
            <label class="form-label" for="academic_year">Academic year</label>
            <input class="form-input" id="academic_year" name="academic_year" value="<?= fh($academicYear) ?>"
                   pattern="[0-9]{4}-[0-9]{4}" placeholder="2026-2027" required>
        </div>
        <div class="form-group wide">
            <button class="btn btn-primary" type="submit" <?= $subjects ? '' : 'disabled' ?>>Load students</button>
        </div>
    </form>
    <p class="fmuted">Enter internal and external marks out of 50 each. Total and grade are calculated automatically.</p>
</div>

<?php if (isset($subjects[$selectedSubjectId])): ?>
    <div class="card faculty-card">
        <h2>Results: <?= fh($subjects[$selectedSubjectId]) ?> · <?= fh($academicYear) ?></h2>
        <div class="ftable-wrap">
            <table class="ftable">
                <thead>
                    <tr><th>Student</th><th>Internal / 50</th><th>External / 50</th><th>Total</th><th>Grade</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <?php $formId = 'result-' . (int) $student['id']; ?>
                        <tr>
                            <td>
                                <form id="<?= fh($formId) ?>" method="post">
                                    <input type="hidden" name="csrf" value="<?= fh($_SESSION['faculty_csrf']) ?>">
                                    <input type="hidden" name="action" value="save">
                                    <input type="hidden" name="subject_id" value="<?= fh($selectedSubjectId) ?>">
                                    <input type="hidden" name="student_id" value="<?= fh($student['id']) ?>">
                                    <input type="hidden" name="academic_year" value="<?= fh($academicYear) ?>">
                                </form>
                                <?= fh(trim($student['first_name'] . ' ' . $student['last_name'])) ?><br>
                                <span class="fmuted"><?= fh($student['student_id']) ?></span>
                            </td>
                            <td>
                                <input class="form-input" form="<?= fh($formId) ?>" type="number" name="internal_marks"
                                       min="0" max="50" step="0.01" value="<?= fh($student['internal_marks'] ?? '') ?>" required>
                            </td>
                            <td>
                                <input class="form-input" form="<?= fh($formId) ?>" type="number" name="external_marks"
                                       min="0" max="50" step="0.01" value="<?= fh($student['external_marks'] ?? '') ?>" required>
                            </td>
                            <td><?= $student['total_marks'] === null ? '—' : fh($student['total_marks']) ?></td>
                            <td><?= fh($student['grade'] ?? '—') ?></td>
                            <td><button class="btn btn-primary btn-sm" type="submit" form="<?= fh($formId) ?>">Save</button></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$students): ?>
                        <tr><td colspan="6">No students are enrolled in this subject.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php faculty_end(); ?>
