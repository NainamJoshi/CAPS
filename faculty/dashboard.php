<?php
require __DIR__ . '/_common.php';
$facultyId = (int) $FACULTY['id'];

$subjects = frows(
    "SELECT s.id,s.name,s.code,c.name course,s.semester,COUNT(DISTINCT ss.student_id) students FROM subjects s JOIN courses c ON c.id=s.course_id LEFT JOIN student_subjects ss ON ss.subject_id=s.id WHERE s.faculty_id=$facultyId GROUP BY s.id ORDER BY c.name,s.semester",
);
$result = $conn->query(
    "SELECT COUNT(*) total FROM assignments WHERE faculty_id=$facultyId AND due_date>=NOW()",
);
$upcomingCount = (int) $result->fetch_assoc()['total'];
$result = $conn->query(
    "SELECT COUNT(*) total FROM assignment_submissions sub JOIN assignments a ON a.id=sub.assignment_id WHERE a.faculty_id=$facultyId AND sub.marks IS NULL",
);
$pendingCount = (int) $result->fetch_assoc()['total'];
$notices = frows(
    "SELECT id,title,content,created_at FROM notices WHERE target_role IN ('all','faculty') ORDER BY created_at DESC LIMIT 4",
);
$assignments = frows(
    "SELECT a.title,a.due_date,s.name subject FROM assignments a JOIN subjects s ON s.id=a.subject_id WHERE a.faculty_id=$facultyId ORDER BY a.due_date LIMIT 5",
);
faculty_start('Faculty Dashboard', 'dashboard.php');
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Welcome, <?= fh($FACULTY['first_name']) ?></h1>
    </div>
</div>

<div class="summary-grid">
    <div class="summary-card">
        <div class="summary-icon">📚</div>
        <div><span>Assigned subjects</span><strong><?= count($subjects) ?></strong></div>
    </div>
    <div class="summary-card">
        <div class="summary-icon">📝</div>
        <div><span>Upcoming assignments</span><strong><?= $upcomingCount ?></strong></div>
    </div>
    <div class="summary-card">
        <div class="summary-icon">⏳</div>
        <div><span>Submissions to grade</span><strong><?= $pendingCount ?></strong></div>
    </div>
</div>

<div class="card faculty-card">
    <div class="card-header">
        <div><h2>My Subjects</h2><p>Students enrolled in your assigned subjects.</p></div>
        <a class="btn btn-secondary" href="attendance.php">Take attendance</a>
    </div>
    <div class="ftable-wrap">
        <table class="ftable">
            <thead><tr><th>Subject</th><th>Course</th><th>Semester</th><th>Students</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($subjects as $subject): ?>
                    <tr>
                        <td><?= fh($subject['name']) ?> <span class="fmuted"><?= fh(
     $subject['code'],
 ) ?></span></td>
                        <td><?= fh($subject['course']) ?></td>
                        <td><?= fh($subject['semester']) ?></td>
                        <td><?= fh($subject['students']) ?></td>
                        <td>
                            <a href="attendance.php?subject_id=<?= fh($subject['id']) ?>">Attendance</a><br>
                            <a href="results.php?subject_id=<?= fh($subject['id']) ?>">Manage results</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$subjects): ?>
                    <tr><td colspan="5">No subjects assigned yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card faculty-card">
    <div class="card-header">
        <div><h2>Upcoming Assignments</h2><p>Deadlines for your classes.</p></div>
        <a class="btn btn-secondary" href="assignments.php">Manage assignments</a>
    </div>
    <div class="ftable-wrap">
        <table class="ftable">
            <thead><tr><th>Assignment</th><th>Subject</th><th>Due</th></tr></thead>
            <tbody>
                <?php foreach ($assignments as $assignment): ?>
                    <tr>
                        <td><?= fh($assignment['title']) ?></td>
                        <td><?= fh($assignment['subject']) ?></td>
                        <td><?= fh(faculty_date($assignment['due_date'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$assignments): ?>
                    <tr><td colspan="3">No assignments yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card faculty-card">
    <h2>Campus Notices</h2>
    <?php foreach ($notices as $notice): ?>
        <article class="notice-item">
            <div>
                <h3><?= fh($notice['title']) ?></h3>
                <p><?= fh($notice['content']) ?></p>
                <span><?= fh(faculty_date($notice['created_at'])) ?></span>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if (!$notices): ?>
        <p>No notices available.</p>
    <?php endif; ?>
</div>

<?php faculty_end(); ?>
