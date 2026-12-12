<?php
require __DIR__ . '/_common.php';
$userId = (int) $_SESSION['user_id'];
$studentId = (int) $STUDENT['id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    scsrf();
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';

    try {
        if (!$username || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Enter a valid username and email address.');
        }
        if ($newPassword !== '' && strlen($newPassword) < 8) {
            throw new RuntimeException('New password must be at least 8 characters.');
        }

        $query = $conn->prepare('SELECT password FROM users WHERE id=?');
        $query->bind_param('i', $userId);
        $query->execute();
        $account = $query->get_result()->fetch_assoc();
        if (!$account || !password_verify($currentPassword, $account['password'])) {
            throw new RuntimeException('Current password is incorrect.');
        }

        $conn->begin_transaction();
        $query = $conn->prepare('UPDATE students SET phone=? WHERE id=?');
        $query->bind_param('si', $phone, $studentId);
        $query->execute();

        if ($newPassword !== '') {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $query = $conn->prepare('UPDATE users SET username=?,email=?,password=? WHERE id=?');
            $query->bind_param('sssi', $username, $email, $passwordHash, $userId);
        } else {
            $query = $conn->prepare('UPDATE users SET username=?,email=? WHERE id=?');
            $query->bind_param('ssi', $username, $email, $userId);
        }
        $query->execute();
        $conn->commit();

        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        sflash('Profile updated.');
        header('Location: profile.php');
        exit();
    } catch (Throwable $exception) {
        $conn->rollback();
        $error = $exception->getMessage();
    }
}

$query = $conn->prepare('SELECT username,email FROM users WHERE id=?');
$query->bind_param('i', $userId);
$query->execute();
$account = $query->get_result()->fetch_assoc();
student_start('My Profile', 'profile.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= sh($error) ?></div>
<?php endif; ?>

<div class="card student-card">
    <h2>Student profile</h2>
    <p>
        <strong><?= sh($STUDENT['first_name'] . ' ' . $STUDENT['last_name']) ?></strong>
        · <?= sh($STUDENT['student_id']) ?><br>
        <?= sh($STUDENT['course']) ?>, semester <?= sh($STUDENT['semester']) ?>
        · <?= sh($STUDENT['department']) ?>
    </p>

    <form method="post" class="student-form">
        <input type="hidden" name="csrf" value="<?= sh($_SESSION['student_csrf']) ?>">

        <div class="form-group">
            <label class="form-label" for="username">Username</label>
            <input class="form-input" id="username" name="username" maxlength="50"
                   value="<?= sh($account['username']) ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label" for="email">Email</label>
            <input class="form-input" type="email" id="email" name="email" maxlength="100"
                   value="<?= sh($account['email']) ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label" for="phone">Phone</label>
            <input class="form-input" id="phone" name="phone" maxlength="20"
                   value="<?= sh($STUDENT['phone']) ?>">
        </div>
        <div class="form-group">
            <label class="form-label" for="current_password">Current password</label>
            <input class="form-input" type="password" id="current_password" name="current_password"
                   autocomplete="current-password" required>
        </div>
        <div class="form-group">
            <label class="form-label" for="new_password">New password (optional)</label>
            <div class="input-wrapper">
                <input class="form-input" type="password" id="new_password" name="new_password"
                       minlength="8" autocomplete="new-password">
                <button type="button" class="password-toggle" id="studentPasswordToggle">Show</button>
            </div>
        </div>
        <div class="wide">
            <button class="btn btn-primary">Save profile</button>
        </div>
    </form>
</div>

<script>
    document.getElementById('studentPasswordToggle').addEventListener('click', function () {
        const input = document.getElementById('new_password');
        const showing = input.type === 'password';
        input.type = showing ? 'text' : 'password';
        this.textContent = showing ? 'Hide' : 'Show';
    });
</script>

<?php student_end(); ?>
