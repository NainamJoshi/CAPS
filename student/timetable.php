<?php
require __DIR__ . '/_common.php';

$query = $conn->prepare(
    "SELECT DISTINCT t.day_of_week,t.start_time,t.end_time,t.room,s.name subject,s.code,c.name course,t.semester,CONCAT(COALESCE(f.first_name,''),' ',COALESCE(f.last_name,'')) faculty FROM student_subjects ss JOIN timetable t ON t.subject_id=ss.subject_id AND t.course_id=? AND t.semester=? JOIN subjects s ON s.id=t.subject_id JOIN courses c ON c.id=t.course_id LEFT JOIN faculty f ON f.id=s.faculty_id WHERE ss.student_id=? ORDER BY FIELD(t.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'),t.start_time",
);
$query->bind_param('iii', $STUDENT['course_id'], $STUDENT['semester'], $STUDENT['id']);
$query->execute();
$classes = $query->get_result()->fetch_all(MYSQLI_ASSOC);
student_start('Timetable', 'timetable.php');
?>

<div class="card student-card">
    <h2>Weekly class schedule</h2>
    <div class="stable-wrap">
        <table class="stable">
            <thead>
                <tr>
                    <th>Day</th>
                    <th>Time</th>
                    <th>Subject</th>
                    <th>Faculty</th>
                    <th>Room</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($classes as $class): ?>
                    <tr>
                        <td><?= sh($class['day_of_week']) ?></td>
                        <td><?= sh(date('h:i A', strtotime($class['start_time']))) ?>–<?= sh(
    date('h:i A', strtotime($class['end_time'])),
) ?></td>
                        <td><?= sh($class['subject']) ?> <span class="smuted"><?= sh(
     $class['code'],
 ) ?></span></td>
                        <td><?= sh(trim($class['faculty']) ?: 'Not assigned') ?></td>
                        <td><?= sh($class['room']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$classes): ?>
                    <tr><td colspan="5">No timetable entries for your current semester.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php student_end(); ?>
