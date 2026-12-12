<?php
require __DIR__ . '/_common.php';

$query = $conn->prepare(
    'SELECT r.academic_year,r.semester,r.internal_marks,r.external_marks,r.total_marks,r.grade,s.name subject,s.code FROM results r JOIN subjects s ON s.id=r.subject_id WHERE r.student_id=? ORDER BY r.academic_year DESC,r.semester DESC,s.name',
);
$query->bind_param('i', $STUDENT['id']);
$query->execute();
$results = $query->get_result()->fetch_all(MYSQLI_ASSOC);
$average = null;
if ($results) {
    $scores = array_map(fn($result) => (float) $result['total_marks'], $results);
    $average = round(array_sum($scores) / count($scores), 2);
}
student_start('Results', 'results.php');
?>

<div class="card student-card">
    <div class="card-header">
        <div>
            <h2>Academic results</h2>
            <p>Published subject marks and grades.</p>
        </div>
        <?php if ($average !== null): ?>
            <span class="status-pill">Average: <?= sh($average) ?></span>
        <?php endif; ?>
    </div>
    <div class="stable-wrap">
        <table class="stable">
            <thead>
                <tr>
                    <th>Academic year</th>
                    <th>Semester</th>
                    <th>Subject</th>
                    <th>Internal</th>
                    <th>External</th>
                    <th>Total</th>
                    <th>Grade</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $result): ?>
                    <tr>
                        <td><?= sh($result['academic_year']) ?></td>
                        <td><?= sh($result['semester']) ?></td>
                        <td><?= sh($result['subject']) ?> <span class="smuted"><?= sh(
     $result['code'],
 ) ?></span></td>
                        <td><?= sh($result['internal_marks']) ?></td>
                        <td><?= sh($result['external_marks']) ?></td>
                        <td><?= sh($result['total_marks']) ?></td>
                        <td><?= sh($result['grade']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$results): ?>
                    <tr><td colspan="7">No results have been published.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php student_end(); ?>
