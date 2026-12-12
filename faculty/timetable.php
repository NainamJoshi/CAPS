<?php
require __DIR__ . '/_common.php';
$facultyId = (int) $FACULTY['id'];
$schedule = frows(
    "SELECT t.day_of_week,t.start_time,t.end_time,t.room,s.name subject,s.code,c.name course,t.semester FROM timetable t JOIN subjects s ON s.id=t.subject_id JOIN courses c ON c.id=t.course_id WHERE s.faculty_id=$facultyId ORDER BY FIELD(t.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'),t.start_time",
);
faculty_start('Teaching Timetable', 'timetable.php');
?>

<div class="card faculty-card">
    <h2>My weekly schedule</h2>
    <div class="ftable-wrap">
        <table class="ftable">
            <thead>
                <tr>
                    <th>Day</th>
                    <th>Time</th>
                    <th>Subject</th>
                    <th>Course</th>
                    <th>Semester</th>
                    <th>Room</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($schedule as $class): ?>
                    <tr>
                        <td><?= fh($class['day_of_week']) ?></td>
                        <td><?= fh(date('h:i A', strtotime($class['start_time']))) ?>–<?= fh(
    date('h:i A', strtotime($class['end_time'])),
) ?></td>
                        <td><?= fh($class['subject']) ?> <span class="fmuted"><?= fh(
     $class['code'],
 ) ?></span></td>
                        <td><?= fh($class['course']) ?></td>
                        <td><?= fh($class['semester']) ?></td>
                        <td><?= fh($class['room']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$schedule): ?>
                    <tr><td colspan="6">No timetable entries for your subjects.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php faculty_end(); ?>
