<?php
require __DIR__ . '/_common.php';
$userId = (int) $_SESSION['user_id'];
$facultyId = (int) $FACULTY['id'];
$subjects = fsubject_options();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    fcsrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'send') {
            $subjectId = (int) ($_POST['subject_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            if (!isset($subjects[$subjectId]) || !$title || !$content) {
                throw new RuntimeException('Choose one of your subjects and enter a title and message.');
            }

            $query = $conn->prepare(
                "INSERT INTO notices(title,content,target_role,created_by,subject_id) VALUES(?,?,'student',?,?)",
            );
            $query->bind_param('ssii', $title, $content, $userId, $subjectId);
            $query->execute();
            fflash('Notice sent to students in ' . $subjects[$subjectId] . '.');
        } elseif ($action === 'read') {
            $noticeId = (int) ($_POST['notice_id'] ?? 0);
            $query = $conn->prepare(
                "INSERT IGNORE INTO notice_reads(notice_id,user_id) SELECT id,? FROM notices WHERE id=? AND target_role IN ('all','faculty')",
            );
            $query->bind_param('ii', $userId, $noticeId);
            $query->execute();
            fflash('Notice marked as read.');
        } else {
            throw new RuntimeException('Choose a valid notice action.');
        }

        header('Location: notices.php');
        exit();
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$query = $conn->prepare(
    "SELECT n.id,n.title,n.content,n.created_at,nr.read_at,n.subject_id,s.name subject FROM notices n LEFT JOIN subjects s ON s.id=n.subject_id LEFT JOIN notice_reads nr ON nr.notice_id=n.id AND nr.user_id=? WHERE (n.target_role IN ('all','faculty') OR n.created_by=?) ORDER BY n.created_at DESC",
);
$query->bind_param('ii', $userId, $userId);
$query->execute();
$notices = $query->get_result()->fetch_all(MYSQLI_ASSOC);
faculty_start('Campus Notices', 'notices.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= fh($error) ?></div>
<?php endif; ?>

<div class="card faculty-card">
    <h2>Send a notice to students</h2>
    <p class="fmuted">Choose one of your subjects. Only students enrolled in that subject will see the notice.</p>
    <form method="post" class="faculty-form">
        <input type="hidden" name="csrf" value="<?= fh($_SESSION['faculty_csrf']) ?>">
        <input type="hidden" name="action" value="send">
        <?php if ($subjects): ?>
            <?php fselect('Subject', 'subject_id', $subjects); ?>
        <?php else: ?>
            <p class="fmuted">No subjects are currently assigned to you.</p>
        <?php endif; ?>
        <div class="form-group">
            <label class="form-label" for="title">Title</label>
            <input class="form-input" id="title" name="title" maxlength="200" required>
        </div>
        <div class="form-group wide">
            <label class="form-label" for="content">Message</label>
            <textarea class="form-textarea" id="content" name="content" rows="4" required></textarea>
        </div>
        <div class="form-group wide">
            <button class="btn btn-primary" type="submit" <?= $subjects ? '' : 'disabled' ?>>Send notice</button>
        </div>
    </form>
</div>

<h2>Campus and sent notices</h2>
<?php foreach ($notices as $notice): ?>
    <article class="card faculty-card">
        <div class="card-header">
            <div>
                <h2><?= fh($notice['title']) ?></h2>
                <p><?= fh(faculty_date($notice['created_at'])) ?></p>
                <?php if ($notice['subject_id']): ?>
                    <span class="status-pill">Sent to <?= fh($notice['subject']) ?> students</span>
                <?php endif; ?>
            </div>
            <?php if (!$notice['subject_id'] && !$notice['read_at']): ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= fh($_SESSION['faculty_csrf']) ?>">
                    <input type="hidden" name="action" value="read">
                    <input type="hidden" name="notice_id" value="<?= fh($notice['id']) ?>">
                    <button class="btn btn-secondary">Mark read</button>
                </form>
            <?php elseif (!$notice['subject_id']): ?>
                <span class="status-pill">Read</span>
            <?php endif; ?>
        </div>
        <div class="fnotice"><?= fh($notice['content']) ?></div>
    </article>
<?php endforeach; ?>

<?php if (!$notices): ?>
    <div class="card faculty-card">No notices are available.</div>
<?php endif; ?>

<?php faculty_end(); ?>
