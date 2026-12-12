<?php
require __DIR__ . '/_common.php';
$fid = (int) $FACULTY['id'];
$subs = fsubject_options();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    fcsrf();
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? 'save';
    try {
        if ($action === 'delete') {
            $q = $conn->prepare(
                'SELECT file_path FROM study_materials WHERE id=? AND faculty_id=?',
            );
            $q->bind_param('ii', $id, $fid);
            $q->execute();
            $old = $q->get_result()->fetch_assoc();
            if ($old) {
                $q = $conn->prepare('DELETE FROM study_materials WHERE id=? AND faculty_id=?');
                $q->bind_param('ii', $id, $fid);
                $q->execute();
                $file = realpath(__DIR__ . '/../' . ltrim($old['file_path'], '/'));
                $base = realpath(__DIR__ . '/uploads');
                if ($file && $base && str_starts_with($file, $base . DIRECTORY_SEPARATOR)) {
                    @unlink($file);
                }
            }
            fflash('Material removed.');
        } else {
            $subject = (int) ($_POST['subject_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            if (!isset($subs[$subject]) || !$title) {
                throw new RuntimeException('Choose a subject and provide a title.');
            }
            $path = null;
            if (isset($_FILES['material']) && $_FILES['material']['error'] !== UPLOAD_ERR_NO_FILE) {
                $f = $_FILES['material'];
                if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 10485760) {
                    throw new RuntimeException('Upload failed or file is larger than 10 MB.');
                }
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                $allowed = [
                    'pdf',
                    'doc',
                    'docx',
                    'ppt',
                    'pptx',
                    'xls',
                    'xlsx',
                    'txt',
                    'zip',
                    'jpg',
                    'jpeg',
                    'png',
                ];
                if (!in_array($ext, $allowed, true)) {
                    throw new RuntimeException('That file type is not allowed.');
                }
                $dir = __DIR__ . '/uploads';
                if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
                    throw new RuntimeException('Could not create upload folder.');
                }
                $filename = bin2hex(random_bytes(16)) . '.' . $ext;
                if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $filename)) {
                    throw new RuntimeException('Could not store uploaded file.');
                }
                $path = 'faculty/uploads/' . $filename;
            }
            if ($id) {
                if ($path) {
                    $q = $conn->prepare(
                        'SELECT file_path FROM study_materials WHERE id=? AND faculty_id=?',
                    );
                    $q->bind_param('ii', $id, $fid);
                    $q->execute();
                    $old = $q->get_result()->fetch_assoc();
                    if (!$old) {
                        throw new RuntimeException('Material not found.');
                    }
                    $q = $conn->prepare(
                        'UPDATE study_materials SET subject_id=?,title=?,description=?,file_path=? WHERE id=? AND faculty_id=?',
                    );
                    $q->bind_param('isssii', $subject, $title, $description, $path, $id, $fid);
                    if ($old['file_path']) {
                        $p = realpath(__DIR__ . '/../' . ltrim($old['file_path'], '/'));
                        $base = realpath($dir);
                        if ($p && $base && str_starts_with($p, $base . DIRECTORY_SEPARATOR)) {
                            @unlink($p);
                        }
                    }
                } else {
                    $q = $conn->prepare(
                        'UPDATE study_materials SET subject_id=?,title=?,description=? WHERE id=? AND faculty_id=?',
                    );
                    $q->bind_param('issii', $subject, $title, $description, $id, $fid);
                }
            } else {
                if (!$path) {
                    throw new RuntimeException('Choose a file to upload.');
                }
                $q = $conn->prepare(
                    'INSERT INTO study_materials(subject_id,faculty_id,title,description,file_path) VALUES(?,?,?,?,?)',
                );
                $q->bind_param('iisss', $subject, $fid, $title, $description, $path);
            }
            if (!$q->execute()) {
                throw new RuntimeException('Could not save study material.');
            }
            fflash('Study material saved.');
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
$edit = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $q = $conn->prepare('SELECT * FROM study_materials WHERE id=? AND faculty_id=?');
    $q->bind_param('ii', $id, $fid);
    $q->execute();
    $edit = $q->get_result()->fetch_assoc();
}
$q = $conn->prepare(
    'SELECT m.*,s.name subject FROM study_materials m JOIN subjects s ON s.id=m.subject_id WHERE m.faculty_id=? ORDER BY m.created_at DESC',
);
$q->bind_param('i', $fid);
$q->execute();
$data = $q->get_result()->fetch_all(MYSQLI_ASSOC);
faculty_start('Study Materials', 'materials.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= fh($error) ?></div>
<?php endif; ?>

<div class="card faculty-card">
    <h2><?= $edit ? 'Edit material' : 'Upload study material' ?></h2>
    <form method="post" enctype="multipart/form-data" class="faculty-form">
        <input type="hidden" name="csrf" value="<?= fh($_SESSION['faculty_csrf']) ?>">
        <input type="hidden" name="id" value="<?= fh($edit['id'] ?? 0) ?>">
        <?php fselect('Subject', 'subject_id', $subs, $edit['subject_id'] ?? ''); ?>
        <div class="form-group">
            <label class="form-label" for="title">Title</label>
            <input class="form-input" id="title" name="title" maxlength="200"
                   value="<?= fh($edit['title'] ?? '') ?>" required>
        </div>
        <div class="form-group wide">
            <label class="form-label" for="description">Description</label>
            <textarea class="form-textarea" id="description" name="description" rows="3"><?= fh(
                $edit['description'] ?? '',
            ) ?></textarea>
        </div>
        <div class="form-group wide">
            <label class="form-label" for="material">File (maximum 10 MB; PDF, Office, text, ZIP, or image)</label>
            <input class="form-input" type="file" id="material" name="material" <?= !$edit
                ? 'required'
                : '' ?>>
        </div>
        <button class="btn btn-primary">Save material</button>
        <?php if ($edit): ?>
            <a class="btn btn-secondary" href="materials.php">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<div class="card faculty-card">
    <h2>Shared materials</h2>
    <div class="ftable-wrap">
        <table class="ftable">
            <thead><tr><th>Title</th><th>Subject</th><th>Description</th><th>Uploaded</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($data as $material): ?>
                    <tr>
                        <td><a href="../<?= fh(
                            ltrim($material['file_path'], '/'),
                        ) ?>" target="_blank" rel="noopener"><?= fh($material['title']) ?></a></td>
                        <td><?= fh($material['subject']) ?></td>
                        <td><?= fh($material['description']) ?></td>
                        <td><?= fh(faculty_date($material['created_at'])) ?></td>
                        <td>
                            <a href="?edit=<?= fh($material['id']) ?>">Edit</a>
                            <form class="inline-form" method="post" onsubmit="return confirm('Remove this material?')">
                                <input type="hidden" name="csrf" value="<?= fh(
                                    $_SESSION['faculty_csrf'],
                                ) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= fh($material['id']) ?>">
                                <button class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$data): ?>
                    <tr><td colspan="5">No materials uploaded.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php faculty_end(); ?>
?>
 ?>
