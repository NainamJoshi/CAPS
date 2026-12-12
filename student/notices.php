<?php
require __DIR__ . '/_common.php';
$userId = (int) $_SESSION['user_id'];
$studentId = (int) $STUDENT['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    scsrf();
    $noticeId = (int) ($_POST['notice_id'] ?? 0);
    $query = $conn->prepare(
        "INSERT IGNORE INTO notice_reads(notice_id,user_id) SELECT n.id,? FROM notices n WHERE n.id=? AND n.target_role IN ('all','student') AND (n.subject_id IS NULL OR EXISTS (SELECT 1 FROM student_subjects enrollment WHERE enrollment.student_id=? AND enrollment.subject_id=n.subject_id))",
    );
    $query->bind_param('iii', $userId, $noticeId, $studentId);
    $query->execute();
    sflash('Notice marked as read.');
    header('Location: notices.php');
    exit();
}

$query = $conn->prepare(
    "SELECT n.id,n.title,n.content,n.created_at,n.subject_id,subject.name subject,nr.read_at FROM notices n LEFT JOIN subjects subject ON subject.id=n.subject_id LEFT JOIN notice_reads nr ON nr.notice_id=n.id AND nr.user_id=? WHERE n.target_role IN ('all','student') AND (n.subject_id IS NULL OR EXISTS (SELECT 1 FROM student_subjects enrollment WHERE enrollment.student_id=? AND enrollment.subject_id=n.subject_id)) ORDER BY n.created_at DESC",
);
$query->bind_param('ii', $userId, $studentId);
$query->execute();
$notices = $query->get_result()->fetch_all(MYSQLI_ASSOC);
student_start('Campus Notices', 'notices.php');
?>

<?php foreach ($notices as $notice): ?>
    <article class="card student-card">
        <div class="card-header">
            <div>
                <h2><?= sh($notice['title']) ?></h2>
                <p>
                    <?= sh(student_date($notice['created_at'])) ?>
                    <?php if ($notice['subject_id']): ?>
                        · <?= sh($notice['subject']) ?>
                    <?php endif; ?>
                </p>
            </div>
            <?php if (!$notice['read_at']): ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= sh($_SESSION['student_csrf']) ?>">
                    <input type="hidden" name="notice_id" value="<?= sh($notice['id']) ?>">
                    <button class="btn btn-secondary">Mark read</button>
                </form>
            <?php else: ?>
                <span class="status-pill">Read</span>
            <?php endif; ?>
        </div>
        <div class="snotice"><?= nl2br(sh($notice['content'])) ?></div>
    </article>
<?php endforeach; ?>

<?php if (!$notices): ?>
    <div class="card student-card">No notices are available.</div>
<?php endif; ?>

<?php student_end(); ?>
