<?php
require __DIR__ . '/_common.php';

$query = $conn->prepare(
    'SELECT m.id,m.title,m.description,m.file_path,m.created_at,s.name subject,s.code,CONCAT(COALESCE(f.first_name,"")," ",COALESCE(f.last_name,"")) faculty FROM student_subjects ss JOIN study_materials m ON m.subject_id=ss.subject_id JOIN subjects s ON s.id=m.subject_id JOIN faculty f ON f.id=m.faculty_id WHERE ss.student_id=? ORDER BY m.created_at DESC',
);
$query->bind_param('i', $STUDENT['id']);
$query->execute();
$materials = $query->get_result()->fetch_all(MYSQLI_ASSOC);
student_start('Study Materials', 'materials.php');
?>

<div class="card student-card">
    <h2>Materials for my subjects</h2>
    <div class="stable-wrap">
        <table class="stable">
            <thead>
                <tr>
                    <th>Material</th>
                    <th>Subject</th>
                    <th>Description</th>
                    <th>Faculty</th>
                    <th>Added</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($materials as $material): ?>
                    <tr>
                        <td><a href="../<?= sh(
                            ltrim($material['file_path'], '/'),
                        ) ?>" target="_blank" rel="noopener"><?= sh($material['title']) ?></a></td>
                        <td><?= sh($material['subject']) ?> <span class="smuted"><?= sh(
     $material['code'],
 ) ?></span></td>
                        <td><?= sh($material['description']) ?></td>
                        <td><?= sh(trim($material['faculty'])) ?></td>
                        <td><?= sh(student_date($material['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$materials): ?>
                    <tr><td colspan="5">No study materials available.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php student_end(); ?>
