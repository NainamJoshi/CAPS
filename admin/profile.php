<?php
require __DIR__ . '/_common.php';
$error = '';
$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $changePassword = ($_POST['change_password'] ?? '') === '1';

    try {
        if (!$username || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Enter a valid username and email.');
        }
        if ($changePassword && strlen($newPassword) < 8) {
            throw new RuntimeException('New password must be at least 8 characters.');
        }
        if ($changePassword && $newPassword !== $confirmPassword) {
            throw new RuntimeException('New password and confirmation do not match.');
        }

        if ($changePassword) {
            $query = $conn->prepare('SELECT password FROM users WHERE id=?');
            $query->bind_param('i', $userId);
            $query->execute();
            $account = $query->get_result()->fetch_assoc();
            if (!$account || !password_verify($currentPassword, $account['password'])) {
                throw new RuntimeException('Current password is incorrect.');
            }
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $query = $conn->prepare('UPDATE users SET username=?,email=?,password=? WHERE id=?');
            $query->bind_param('sssi', $username, $email, $passwordHash, $userId);
        } else {
            $query = $conn->prepare('UPDATE users SET username=?,email=? WHERE id=?');
            $query->bind_param('ssi', $username, $email, $userId);
        }
        $query->execute();

        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        flash_set('Profile updated.');
        header('Location: profile.php');
        exit();
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$query = $conn->prepare('SELECT username,email,created_at FROM users WHERE id=?');
$query->bind_param('i', $userId);
$query->execute();
$user = $query->get_result()->fetch_assoc();
page_start('Admin Profile', 'profile.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= h($error) ?></div>
<?php endif; ?>

<div class="card admin-card">
    <h2>Account details</h2>
    <p class="muted">Administrator account created <?= h(admin_date($user['created_at'] ?? '')) ?>.</p>
    <form method="post" class="admin-form">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['admin_csrf']) ?>">
        <?php field('Username', 'username', $user['username'] ?? ''); ?>
        <?php field('Email', 'email', $user['email'] ?? '', 'email'); ?>
        <div class="wide">
            <button class="btn btn-secondary" type="button" id="toggle-password-fields" aria-expanded="false">Change password</button>
        </div>
        <input type="hidden" name="change_password" id="change_password" value="0">
        <div class="wide" id="password-fields" hidden>
            <div class="admin-form">
                <?php field('Current Password', 'current_password', '', 'password', false, 'autocomplete="current-password"'); ?>
                <?php field('New Password', 'new_password', '', 'password', false, 'minlength="8" autocomplete="new-password"'); ?>
                <?php field('Confirm New Password', 'confirm_password', '', 'password', false, 'minlength="8" autocomplete="new-password"'); ?>
            </div>
        </div>
        <div class="wide"><button class="btn btn-primary">Save profile</button></div>
    </form>
</div>

<script>
    const passwordToggle = document.getElementById('toggle-password-fields');
    const passwordFields = document.getElementById('password-fields');
    const changePasswordInput = document.getElementById('change_password');
    passwordToggle.addEventListener('click', () => {
        const showFields = passwordFields.hidden;
        passwordFields.hidden = !showFields;
        changePasswordInput.value = showFields ? '1' : '0';
        passwordToggle.setAttribute('aria-expanded', showFields ? 'true' : 'false');
    });
    <?php if ($error && ($_POST['change_password'] ?? '') === '1'): ?>
        passwordFields.hidden = false;
        changePasswordInput.value = '1';
        passwordToggle.setAttribute('aria-expanded', 'true');
    <?php endif; ?>
</script>

<?php page_end(); ?>
