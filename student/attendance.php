<?php
require __DIR__ . '/_common.php';

$query = $conn->prepare(
    "SELECT s.id,s.name subject,s.code,COUNT(a.id) classes,COALESCE(SUM(a.status='Present'),0) present,COALESCE(SUM(a.status='Absent'),0) absent,ROUND(100*COALESCE(SUM(a.status='Present'),0)/NULLIF(COUNT(a.id),0),1) rate FROM student_subjects ss JOIN subjects s ON s.id=ss.subject_id LEFT JOIN attendance a ON a.subject_id=s.id AND a.student_id=ss.student_id WHERE ss.student_id=? GROUP BY s.id ORDER BY s.name",
);
$query->bind_param('i', $STUDENT['id']);
$query->execute();
$summary = $query->get_result()->fetch_all(MYSQLI_ASSOC);

$query = $conn->prepare(
    'SELECT a.attendance_date,s.name subject,s.code,a.status,CONCAT(COALESCE(f.first_name,"")," ",COALESCE(f.last_name,"")) faculty FROM attendance a JOIN subjects s ON s.id=a.subject_id LEFT JOIN faculty f ON f.id=a.marked_by WHERE a.student_id=? ORDER BY a.attendance_date DESC LIMIT 100',
);
$query->bind_param('i', $STUDENT['id']);
$query->execute();
$records = $query->get_result()->fetch_all(MYSQLI_ASSOC);
student_start('Attendance', 'attendance.php');
?>

<div class="card student-card">
    <h2>Attendance by subject</h2>
    <div class="stable-wrap">
        <table class="stable">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Classes</th>
                    <th>Present</th>
                    <th>Absent</th>
                    <th>Attendance</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($summary as $subject): ?>
                    <tr>
                        <td><?= sh($subject['subject']) ?> <span class="smuted"><?= sh(
     $subject['code'],
 ) ?></span></td>
                        <td><?= sh($subject['classes']) ?></td>
                        <td><?= sh($subject['present']) ?></td>
                        <td><?= sh($subject['absent']) ?></td>
                        <td><?= $subject['rate'] === null ? '—' : sh($subject['rate']) . '%' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$summary): ?>
                    <tr><td colspan="5">No attendance data available.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card student-card">
    <h2>Recent attendance records</h2>
    <div class="stable-wrap">
        <table class="stable">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Subject</th>
                    <th>Status</th>
                    <th>Marked by</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <td><?= sh(student_date($record['attendance_date'])) ?></td>
                        <td><?= sh($record['subject']) ?> <span class="smuted"><?= sh(
     $record['code'],
 ) ?></span></td>
                        <td><?= sh($record['status']) ?></td>
                        <td><?= sh(trim($record['faculty']) ?: 'Faculty') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$records): ?>
                    <tr><td colspan="4">No attendance records yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php student_end(); ?>
