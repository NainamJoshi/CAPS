<?php
require __DIR__ . '/_common.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $noticeId = (int) ($_POST['id'] ?? 0);

    try {
        if ($action === 'delete') {
            $query = $conn->prepare('DELETE FROM notices WHERE id=?');
            $query->bind_param('i', $noticeId);
            $query->execute();
            flash_set('Notice deleted.');
        } else {
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $audience = $_POST['target_role'] ?? 'all';
            if (
                !$title ||
                !$content ||
                !in_array($audience, ['all', 'student', 'faculty', 'admin'], true)
            ) {
                throw new RuntimeException('Title and content are required.');
            }

            if ($noticeId) {
                $query = $conn->prepare(
                    'UPDATE notices SET title=?,content=?,target_role=? WHERE id=?',
                );
                $query->bind_param('sssi', $title, $content, $audience, $noticeId);
            } else {
                $creatorId = (int) $_SESSION['user_id'];
                $query = $conn->prepare(
                    'INSERT INTO notices(title,content,target_role,created_by) VALUES(?,?,?,?)',
                );
                $query->bind_param('sssi', $title, $content, $audience, $creatorId);
            }
            $query->execute();
            flash_set('Notice published.');
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $noticeId = (int) $_GET['edit'];
    $query = $conn->prepare('SELECT * FROM notices WHERE id=?');
    $query->bind_param('i', $noticeId);
    $query->execute();
    $edit = $query->get_result()->fetch_assoc();
}
$notices = rows(
    'SELECT notice.*,user.username author,subject.name subject FROM notices notice LEFT JOIN users user ON user.id=notice.created_by LEFT JOIN subjects subject ON subject.id=notice.subject_id ORDER BY notice.created_at DESC',
);
page_start('Notices', 'notices.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= h($error) ?></div>
<?php endif; ?>

<div class="card admin-card">
    <h2><?= $edit ? 'Edit notice' : 'Publish notice' ?></h2>
    <form method="post" class="admin-form">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['admin_csrf']) ?>">
        <input type="hidden" name="id" value="<?= h($edit['id'] ?? 0) ?>">
        <?php field('Title', 'title', $edit['title'] ?? '', 'text', true, 'maxlength="200"'); ?>
        <?php select_field(
            'Audience',
            'target_role',
            [
                'all' => 'Everyone',
                'student' => 'Students',
                'faculty' => 'Faculty',
                'admin' => 'Administrators',
            ],
            $edit['target_role'] ?? 'all',
        ); ?>
        <div class="form-group wide">
            <label class="form-label" for="content">Content</label>
            <textarea class="form-textarea" name="content" id="content" rows="5" required><?= h(
                $edit['content'] ?? '',
            ) ?></textarea>
        </div>
        <button class="btn btn-primary">Publish notice</button>
    </form>
</div>

<div class="card admin-card">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Title</th><th>Audience</th><th>Subject</th><th>Author</th><th>Published</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($notices as $notice): ?>
                    <tr>
                        <td>
                            <?= h($notice['title']) ?><br>
                            <span class="muted"><?= h(
                                mb_strimwidth($notice['content'], 0, 110, '…'),
                            ) ?></span>
                        </td>
                        <td><?= h(ucfirst($notice['target_role'])) ?></td>
                        <td><?= h($notice['subject'] ?? '—') ?></td>
                        <td><?= h($notice['author'] ?? 'Unknown') ?></td>
                        <td><?= h(admin_date($notice['created_at'])) ?></td>
                        <td>
                            <a class="btn btn-secondary btn-sm" href="?edit=<?= h(
                                $notice['id'],
                            ) ?>">Edit</a>
                            <form class="inline-form" method="post" onsubmit="return confirm('Delete this notice?')">
                                <input type="hidden" name="csrf" value="<?= h(
                                    $_SESSION['admin_csrf'],
                                ) ?>">
                                <input type="hidden" name="id" value="<?= h($notice['id']) ?>">
                                <input type="hidden" name="action" value="delete">
                                <button class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$notices): ?>
                    <tr><td colspan="6">No notices published.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php page_end(); ?>
