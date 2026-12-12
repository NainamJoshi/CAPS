<?php
require __DIR__ . '/_common.php';
$studentId = (int) $STUDENT['id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    scsrf();
    $assignmentId = (int) ($_POST['assignment_id'] ?? 0);

    try {
        $query = $conn->prepare(
            'SELECT a.id,a.due_date,sub.marks FROM assignments a JOIN student_subjects ss ON ss.subject_id=a.subject_id AND ss.student_id=? LEFT JOIN assignment_submissions sub ON sub.assignment_id=a.id AND sub.student_id=? WHERE a.id=?',
        );
        $query->bind_param('iii', $studentId, $studentId, $assignmentId);
        $query->execute();
        $assignment = $query->get_result()->fetch_assoc();

        if (!$assignment) {
            throw new RuntimeException('Assignment is not part of your enrolled subjects.');
        }
        if ($assignment['marks'] !== null) {
            throw new RuntimeException(
                'This assignment has already been graded and cannot be changed.',
            );
        }
        if (strtotime($assignment['due_date']) < time()) {
            throw new RuntimeException('The due date has passed; submissions are closed.');
        }
        if (!isset($_FILES['submission']) || $_FILES['submission']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Choose a file to submit.');
        }

        $file = $_FILES['submission'];
        if ($file['size'] > 10485760) {
            throw new RuntimeException('File must be no larger than 10 MB.');
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExtensions = [
            'pdf',
            'doc',
            'docx',
            'ppt',
            'pptx',
            'xls',
            'xlsx',
            'txt',
            'zip',
            'jpg',
            'jpeg',
            'png',
        ];
        if (!in_array($extension, $allowedExtensions, true)) {
            throw new RuntimeException('That file type is not allowed.');
        }

        $uploadDirectory = __DIR__ . '/uploads';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
            throw new RuntimeException('Could not create the submission folder.');
        }
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . '/' . $fileName)) {
            throw new RuntimeException('Could not store the uploaded file.');
        }

        $filePath = 'student/uploads/' . $fileName;
        $query = $conn->prepare(
            'INSERT INTO assignment_submissions(assignment_id,student_id,file_path,submitted_at,marks,feedback) VALUES(?,?,?,NOW(),NULL,NULL) ON DUPLICATE KEY UPDATE file_path=VALUES(file_path),submitted_at=NOW(),marks=NULL,feedback=NULL',
        );
        $query->bind_param('iis', $assignmentId, $studentId, $filePath);
        $query->execute();

        sflash('Assignment submitted.');
        header('Location: assignments.php');
        exit();
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$query = $conn->prepare(
    'SELECT a.id,a.title,a.description,a.due_date,a.attachment,s.name subject,sub.id submission_id,sub.file_path,sub.submitted_at,sub.marks,sub.feedback FROM student_subjects ss JOIN assignments a ON a.subject_id=ss.subject_id JOIN subjects s ON s.id=a.subject_id LEFT JOIN assignment_submissions sub ON sub.assignment_id=a.id AND sub.student_id=ss.student_id WHERE ss.student_id=? ORDER BY a.due_date',
);
$query->bind_param('i', $studentId);
$query->execute();
$assignments = $query->get_result()->fetch_all(MYSQLI_ASSOC);
student_start('Assignments', 'assignments.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= sh($error) ?></div>
<?php endif; ?>

<?php foreach ($assignments as $assignment): ?>
    <?php
    $isClosed = strtotime($assignment['due_date']) < time();
    $isGraded = $assignment['marks'] !== null;
    $submissionTiming = '';
    $timingClass = '';

    if ($assignment['submission_id']) {
        $submittedAt = strtotime($assignment['submitted_at']);
        $dueAt = strtotime($assignment['due_date']);
        if ($submittedAt > $dueAt) {
            $submissionTiming = 'Submitted late';
            $timingClass = 'submission-late';
        } elseif ($submittedAt === $dueAt) {
            $submissionTiming = 'Submitted on time';
            $timingClass = 'submission-on-time';
        } else {
            $submissionTiming = 'Submitted early';
            $timingClass = 'submission-early';
        }
    }

    if ($isGraded) {
        $status = 'Graded';
    } elseif ($assignment['submission_id']) {
        $status = 'Submitted';
    } else {
        $status = $isClosed ? 'Closed' : 'Open';
    }
    ?>
    <article class="card student-card">
        <div class="card-header">
            <div>
                <h2><?= sh($assignment['title']) ?></h2>
                <p><?= sh($assignment['subject']) ?> · Due <?= sh(student_date($assignment['due_date'])) ?></p>
            </div>
            <span class="status-pill <?= sh($timingClass) ?>">
                <?= sh($status) ?><?= $submissionTiming ? ' · ' . sh($submissionTiming) : '' ?>
            </span>
        </div>

        <p><?= nl2br(sh($assignment['description'])) ?></p>

        <?php if ($assignment['attachment']): ?>
            <p>
                <a href="../<?= sh(
                    ltrim($assignment['attachment'], '/'),
                ) ?>" target="_blank" rel="noopener">
                    Download assignment attachment
                </a>
            </p>
        <?php endif; ?>

        <?php if ($assignment['submission_id']): ?>
            <p class="<?= sh($timingClass) ?>">
                Last submitted: <?= sh(student_date($assignment['submitted_at'])) ?> ·
                <a href="../<?= sh(
                    ltrim($assignment['file_path'], '/'),
                ) ?>" target="_blank" rel="noopener">
                    View submission
                </a>
            </p>
            <?php if ($isGraded): ?>
                <p>
                    <strong>Grade:</strong> <?= sh($assignment['marks']) ?>/10 ·
                    <strong>Feedback:</strong> <?= sh($assignment['feedback']) ?>
                </p>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (!$isClosed && !$isGraded): ?>
            <form method="post" enctype="multipart/form-data" class="student-form">
                <input type="hidden" name="csrf" value="<?= sh($_SESSION['student_csrf']) ?>">
                <input type="hidden" name="assignment_id" value="<?= sh($assignment['id']) ?>">
                <div class="form-group">
                    <label class="form-label" for="submission_<?= sh($assignment['id']) ?>">
                        <?= $assignment['submission_id']
                            ? 'Replace submission'
                            : 'Upload submission' ?>
                        (max 10 MB)
                    </label>
                    <input class="form-input" type="file" id="submission_<?= sh(
                        $assignment['id'],
                    ) ?>"
                           name="submission" required>
                </div>
                <div class="form-group">
                    <button class="btn btn-primary">Submit assignment</button>
                </div>
            </form>
        <?php endif; ?>
    </article>
<?php endforeach; ?>

<?php if (!$assignments): ?>
    <div class="card student-card">No assignments available.</div>
<?php endif; ?>

<?php student_end(); ?>
