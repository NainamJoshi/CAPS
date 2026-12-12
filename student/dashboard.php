<?php
require __DIR__ . '/_common.php';
$studentId = (int) $STUDENT['id'];

$query = $conn->prepare(
    'SELECT COUNT(DISTINCT subject_id) total FROM student_subjects WHERE student_id=?',
);
$query->bind_param('i', $studentId);
$query->execute();
$subjectCount = (int) $query->get_result()->fetch_assoc()['total'];

$query = $conn->prepare(
    'SELECT COUNT(*) total FROM assignments a JOIN student_subjects ss ON ss.subject_id=a.subject_id AND ss.student_id=? LEFT JOIN assignment_submissions sub ON sub.assignment_id=a.id AND sub.student_id=? WHERE a.due_date>=NOW() AND sub.id IS NULL',
);
$query->bind_param('ii', $studentId, $studentId);
$query->execute();
$pendingCount = (int) $query->get_result()->fetch_assoc()['total'];

$query = $conn->prepare(
    "SELECT COUNT(*) total,COALESCE(SUM(status='Present'),0) present FROM attendance WHERE student_id=?",
);
$query->bind_param('i', $studentId);
$query->execute();
$attendance = $query->get_result()->fetch_assoc();
$attendanceRate = (int) $attendance['total']
    ? round((100 * (int) $attendance['present']) / (int) $attendance['total'])
    : 0;

$query = $conn->prepare(
    'SELECT a.id,a.title,a.due_date,s.name subject,sub.id submission_id,sub.marks FROM assignments a JOIN student_subjects ss ON ss.subject_id=a.subject_id AND ss.student_id=? JOIN subjects s ON s.id=a.subject_id LEFT JOIN assignment_submissions sub ON sub.assignment_id=a.id AND sub.student_id=? ORDER BY a.due_date LIMIT 6',
);
$query->bind_param('ii', $studentId, $studentId);
$query->execute();
$assignments = $query->get_result()->fetch_all(MYSQLI_ASSOC);

$query = $conn->prepare(
    "SELECT n.title,n.content,n.created_at,n.subject_id,s.name subject FROM notices n LEFT JOIN subjects s ON s.id=n.subject_id WHERE n.target_role IN ('all','student') AND (n.subject_id IS NULL OR EXISTS (SELECT 1 FROM student_subjects enrollment WHERE enrollment.student_id=? AND enrollment.subject_id=n.subject_id)) ORDER BY n.created_at DESC LIMIT 4",
);
$query->bind_param('i', $studentId);
$query->execute();
$notices = $query->get_result()->fetch_all(MYSQLI_ASSOC);
student_start('Student Dashboard', 'dashboard.php');
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Welcome, <?= sh($STUDENT['first_name']) ?></h1>
        <p><?= sh($STUDENT['course']) ?> · Semester <?= sh($STUDENT['semester']) ?> · <?= sh(
     $STUDENT['department'],
 ) ?></p>
    </div>
</div>

<div class="summary-grid">
    <div class="summary-card">
        <div class="summary-icon">📚</div>
        <div><span>Enrolled subjects</span><strong><?= $subjectCount ?></strong></div>
    </div>
    <div class="summary-card">
        <div class="summary-icon">📝</div>
        <div><span>Assignments to submit</span><strong><?= $pendingCount ?></strong></div>
    </div>
    <div class="summary-card">
        <div class="summary-icon">📊</div>
        <div><span>Attendance rate</span><strong><?= $attendanceRate ?>%</strong></div>
    </div>
</div>

<div class="card student-card">
    <div class="card-header">
        <div><h2>Assignments</h2><p>Upcoming work in your enrolled subjects.</p></div>
        <a class="btn btn-secondary" href="assignments.php">View assignments</a>
    </div>
    <div class="stable-wrap">
        <table class="stable">
            <thead><tr><th>Assignment</th><th>Subject</th><th>Due</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($assignments as $assignment): ?>
                    <?php $status = $assignment['submission_id']
                        ? ($assignment['marks'] !== null
                            ? 'Graded'
                            : 'Submitted')
                        : 'Not submitted'; ?>
                    <tr>
                        <td><?= sh($assignment['title']) ?></td>
                        <td><?= sh($assignment['subject']) ?></td>
                        <td><?= sh(student_date($assignment['due_date'])) ?></td>
                        <td><?= sh($status) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$assignments): ?>
                    <tr><td colspan="4">No assignments available.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card student-card">
    <div class="card-header">
        <div><h2>Campus notices</h2><p>Announcements for students and the campus community.</p></div>
        <a class="btn btn-secondary" href="notices.php">All notices</a>
    </div>
    <?php foreach ($notices as $notice): ?>
        <article class="notice-item">
            <div>
                <h3><?= sh($notice['title']) ?></h3>
                <p><?= sh($notice['content']) ?></p>
                <span>
                    <?= sh(student_date($notice['created_at'])) ?>
                    <?php if ($notice['subject_id']): ?>
                        · <?= sh($notice['subject']) ?>
                    <?php endif; ?>
                </span>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if (!$notices): ?>
        <p>No notices available.</p>
    <?php endif; ?>
</div>

<?php student_end(); ?>
