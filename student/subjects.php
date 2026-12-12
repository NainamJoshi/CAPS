<?php
require __DIR__ . '/_common.php';

$query = $conn->prepare(
    'SELECT s.id,s.name,s.code,s.semester,s.credits,c.name course,CONCAT(COALESCE(f.first_name,"")," ",COALESCE(f.last_name,"")) faculty,ss.academic_year FROM student_subjects ss JOIN subjects s ON s.id=ss.subject_id JOIN courses c ON c.id=s.course_id LEFT JOIN faculty f ON f.id=s.faculty_id WHERE ss.student_id=? ORDER BY ss.academic_year DESC,s.semester,s.name',
);
$query->bind_param('i', $STUDENT['id']);
$query->execute();
$subjects = $query->get_result()->fetch_all(MYSQLI_ASSOC);
student_start('My Subjects', 'subjects.php');
?>

<div class="card student-card">
    <h2>Enrolled subjects</h2>
    <div class="stable-wrap">
        <table class="stable">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Code</th>
                    <th>Course</th>
                    <th>Semester</th>
                    <th>Credits</th>
                    <th>Faculty</th>
                    <th>Academic year</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $subject): ?>
                    <tr>
                        <td><?= sh($subject['name']) ?></td>
                        <td><?= sh($subject['code']) ?></td>
                        <td><?= sh($subject['course']) ?></td>
                        <td><?= sh($subject['semester']) ?></td>
                        <td><?= sh($subject['credits']) ?></td>
                        <td><?= sh(trim($subject['faculty']) ?: 'Not assigned') ?></td>
                        <td><?= sh($subject['academic_year']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$subjects): ?>
                    <tr><td colspan="7">No subjects are enrolled.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php student_end(); ?>
