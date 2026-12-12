<?php
require __DIR__ . '/_common.php';
$facultyId = (int) $FACULTY['id'];
$subjects = fsubject_options();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    fcsrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'grade') {
            $submissionId = (int) ($_POST['submission_id'] ?? 0);
            $rawGrade = trim($_POST['marks'] ?? '');
            $feedback = trim($_POST['feedback'] ?? '');
            $grade = $rawGrade === '' ? null : filter_var($rawGrade, FILTER_VALIDATE_INT);

            if ($rawGrade !== '' && ($grade === false || $grade < 0 || $grade > 10)) {
                throw new RuntimeException(
                    'Grade must be a whole number from 0 to 10, or blank to clear.',
                );
            }

            $query = $conn->prepare(
                'UPDATE assignment_submissions submission JOIN assignments assignment ON assignment.id=submission.assignment_id SET submission.marks=?,submission.feedback=? WHERE submission.id=? AND assignment.faculty_id=?',
            );
            $query->bind_param('isii', $grade, $feedback, $submissionId, $facultyId);
            $query->execute();
            fflash('Submission grade saved.');
        } elseif ($action === 'delete') {
            $assignmentId = (int) ($_POST['id'] ?? 0);
            $query = $conn->prepare('DELETE FROM assignments WHERE id=? AND faculty_id=?');
            $query->bind_param('ii', $assignmentId, $facultyId);
            $query->execute();
            fflash('Assignment deleted.');
        } else {
            $subjectId = (int) ($_POST['subject_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $dueDate = str_replace('T', ' ', $_POST['due_date'] ?? '');
            $parsedDueDate = DateTime::createFromFormat('!Y-m-d H:i', $dueDate);

            if (
                !isset($subjects[$subjectId]) ||
                !$title ||
                !$parsedDueDate ||
                $parsedDueDate->format('Y-m-d H:i') !== $dueDate
            ) {
                throw new RuntimeException('Enter a subject, title, and valid due date.');
            }

            if ($parsedDueDate->format('Y-m-d') < date('Y-m-d')) {
                throw new RuntimeException('Due date cannot be before today.');
            }

            $dueDate .= ':00';
            $assignmentId = (int) ($_POST['id'] ?? 0);
            if ($assignmentId) {
                $query = $conn->prepare(
                    'UPDATE assignments SET subject_id=?,title=?,description=?,due_date=? WHERE id=? AND faculty_id=?',
                );
                $query->bind_param(
                    'isssii',
                    $subjectId,
                    $title,
                    $description,
                    $dueDate,
                    $assignmentId,
                    $facultyId,
                );
            } else {
                $query = $conn->prepare(
                    'INSERT INTO assignments(subject_id,faculty_id,title,description,due_date) VALUES(?,?,?,?,?)',
                );
                $query->bind_param('iisss', $subjectId, $facultyId, $title, $description, $dueDate);
            }
            $query->execute();
            fflash('Assignment saved.');
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $assignmentId = (int) $_GET['edit'];
    $query = $conn->prepare('SELECT * FROM assignments WHERE id=? AND faculty_id=?');
    $query->bind_param('ii', $assignmentId, $facultyId);
    $query->execute();
    $edit = $query->get_result()->fetch_assoc();
}

$query = $conn->prepare(
    'SELECT assignment.*,subject.name subject,(SELECT COUNT(*) FROM assignment_submissions submission WHERE submission.assignment_id=assignment.id) submission_count FROM assignments assignment JOIN subjects subject ON subject.id=assignment.subject_id WHERE assignment.faculty_id=? ORDER BY assignment.due_date DESC',
);
$query->bind_param('i', $facultyId);
$query->execute();
$assignments = $query->get_result()->fetch_all(MYSQLI_ASSOC);

$query = $conn->prepare(
    'SELECT submission.id submission_id,submission.marks,submission.feedback,submission.submitted_at,submission.file_path,student.student_id,student.first_name,student.last_name,assignment.title assignment,assignment.due_date,subject.name subject FROM assignment_submissions submission JOIN assignments assignment ON assignment.id=submission.assignment_id JOIN subjects subject ON subject.id=assignment.subject_id JOIN students student ON student.id=submission.student_id WHERE assignment.faculty_id=? ORDER BY submission.submitted_at DESC',
);
$query->bind_param('i', $facultyId);
$query->execute();
$submissions = $query->get_result()->fetch_all(MYSQLI_ASSOC);
faculty_start('Assignments & Grading', 'assignments.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= fh($error) ?></div>
<?php endif; ?>

<div class="card faculty-card">
    <h2><?= $edit ? 'Edit assignment' : 'Create assignment' ?></h2>
    <form method="post" class="faculty-form">
        <input type="hidden" name="csrf" value="<?= fh($_SESSION['faculty_csrf']) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= fh($edit['id'] ?? 0) ?>">
        <?php fselect('Subject', 'subject_id', $subjects, $edit['subject_id'] ?? ''); ?>
        <div class="form-group">
            <label class="form-label" for="title">Title</label>
            <input class="form-input" id="title" name="title" maxlength="200"
                   value="<?= fh($edit['title'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label" for="due_date">Due date and time</label>
            <input class="form-input" type="datetime-local" id="due_date" name="due_date"
                   min="<?= date('Y-m-d\T00:00') ?>"
                   value="<?= fh(
                       isset($edit['due_date'])
                           ? date('Y-m-d\TH:i', strtotime($edit['due_date']))
                           : '',
                   ) ?>"
                   required>
        </div>
        <div class="form-group wide">
            <label class="form-label" for="description">Instructions</label>
            <textarea class="form-textarea" id="description" name="description" rows="4"><?= fh(
                $edit['description'] ?? '',
            ) ?></textarea>
        </div>
        <button class="btn btn-primary">Save assignment</button>
        <?php if ($edit): ?>
            <a class="btn btn-secondary" href="assignments.php">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<div class="card faculty-card">
    <h2>My assignments</h2>
    <div class="ftable-wrap">
        <table class="ftable">
            <thead><tr><th>Title</th><th>Subject</th><th>Due</th><th>Submissions</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($assignments as $assignment): ?>
                    <tr>
                        <td><?= fh($assignment['title']) ?></td>
                        <td><?= fh($assignment['subject']) ?></td>
                        <td><?= fh(faculty_date($assignment['due_date'])) ?></td>
                        <td><?= fh($assignment['submission_count']) ?></td>
                        <td>
                            <a href="?edit=<?= fh($assignment['id']) ?>">Edit</a>
                            <form class="inline-form" method="post"
                                  onsubmit="return confirm('Delete assignment and submissions?')">
                                <input type="hidden" name="csrf" value="<?= fh(
                                    $_SESSION['faculty_csrf'],
                                ) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= fh($assignment['id']) ?>">
                                <button class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$assignments): ?>
                    <tr><td colspan="5">No assignments created.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card faculty-card">
    <h2>Student submissions</h2>
    <p class="fmuted">Grades are whole numbers out of 10.</p>
    <div class="ftable-wrap">
        <table class="ftable">
            <thead>
                <tr><th>Student</th><th>Assignment</th><th>Submitted</th><th>File</th><th>Grade and feedback</th></tr>
            </thead>
            <tbody>
                <?php foreach ($submissions as $submission): ?>
                    <?php
                    $submittedAt = strtotime($submission['submitted_at']);
                    $dueAt = strtotime($submission['due_date']);
                    if ($submittedAt > $dueAt) {
                        $timingLabel = 'Late';
                        $timingClass = 'submission-late';
                    } elseif ($submittedAt === $dueAt) {
                        $timingLabel = 'On time';
                        $timingClass = 'submission-on-time';
                    } else {
                        $timingLabel = 'Early';
                        $timingClass = 'submission-early';
                    }
                    ?>
                    <tr>
                        <td>
                            <?= fh(
                                trim($submission['first_name'] . ' ' . $submission['last_name']),
                            ) ?><br>
                            <span class="fmuted"><?= fh($submission['student_id']) ?></span>
                        </td>
                        <td><?= fh($submission['assignment']) ?><br><?= fh(
    $submission['subject'],
) ?></td>
                        <td>
                            <span class="submission-status <?= fh($timingClass) ?>">
                                <?= fh($timingLabel) ?>
                            </span><br>
                            <?= fh(faculty_date($submission['submitted_at'])) ?>
                        </td>
                        <td>
                            <?php if ($submission['file_path']): ?>
                                <a href="../<?= fh(
                                    ltrim($submission['file_path'], '/'),
                                ) ?>" target="_blank" rel="noopener">Open</a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" class="factions">
                                <input type="hidden" name="csrf" value="<?= fh(
                                    $_SESSION['faculty_csrf'],
                                ) ?>">
                                <input type="hidden" name="action" value="grade">
                                <input type="hidden" name="submission_id" value="<?= fh(
                                    $submission['submission_id'],
                                ) ?>">
                                <input class="form-input" type="number" name="marks" min="0" max="10" step="1"
                                       placeholder="/ 10" value="<?= fh(
                                           $submission['marks'],
                                       ) ?>" style="width: 95px">
                                <input class="form-input" name="feedback" maxlength="1000" placeholder="Feedback"
                                       value="<?= fh(
                                           $submission['feedback'],
                                       ) ?>" style="width: 150px">
                                <button class="btn btn-primary btn-sm">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$submissions): ?>
                    <tr><td colspan="5">No submissions received.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php faculty_end(); ?>
