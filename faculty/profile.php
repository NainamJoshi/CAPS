<?php
require __DIR__ . '/_common.php';
$userId = (int) $_SESSION['user_id'];
$facultyId = (int) $FACULTY['id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    fcsrf();
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';

    try {
        if (!$firstName || !$username || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('First name, username, and a valid email are required.');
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
        $query = $conn->prepare(
            'UPDATE faculty SET first_name=?,last_name=?,phone=?,designation=? WHERE id=?',
        );
        $query->bind_param('ssssi', $firstName, $lastName, $phone, $designation, $facultyId);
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
        fflash('Profile updated.');
        header('Location: profile.php');
        exit();
    } catch (Throwable $exception) {
        $conn->rollback();
        $error = $exception->getMessage();
    }
}

$query = $conn->prepare(
    'SELECT u.username,u.email,f.faculty_id,f.first_name,f.last_name,f.phone,f.designation,d.name department FROM users u JOIN faculty f ON f.user_id=u.id JOIN departments d ON d.id=f.department_id WHERE u.id=?',
);
$query->bind_param('i', $userId);
$query->execute();
$profile = $query->get_result()->fetch_assoc();
faculty_start('My Profile', 'profile.php');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= fh($error) ?></div>
<?php endif; ?>

<div class="card faculty-card">
    <h2>Faculty account</h2>
    <p>
        Faculty ID: <strong><?= fh($profile['faculty_id']) ?></strong>
        · Department: <?= fh($profile['department']) ?>
    </p>

    <form method="post" class="faculty-form">
        <input type="hidden" name="csrf" value="<?= fh($_SESSION['faculty_csrf']) ?>">
        <?php $fields = [
            'first_name' => ['First name', 'text', true],
            'last_name' => ['Last name', 'text', false],
            'phone' => ['Phone', 'text', false],
            'designation' => ['Designation', 'text', false],
            'username' => ['Username', 'text', true],
            'email' => ['Email', 'email', true],
        ]; ?>
        <?php foreach ($fields as $name => [$label, $type, $required]): ?>
            <div class="form-group">
                <label class="form-label" for="<?= fh($name) ?>"><?= fh($label) ?></label>
                <input class="form-input" id="<?= fh($name) ?>" name="<?= fh($name) ?>"
                       type="<?= fh($type) ?>" value="<?= fh($profile[$name] ?? '') ?>"
                       maxlength="100" <?= $required ? 'required' : '' ?>>
            </div>
        <?php endforeach; ?>

        <div class="form-group">
            <label class="form-label" for="current_password">Current password</label>
            <input class="form-input" type="password" id="current_password" name="current_password"
                   required autocomplete="current-password">
        </div>
        <div class="form-group">
            <label class="form-label" for="new_password">New password (optional)</label>
            <div class="input-wrapper">
                <input class="form-input" type="password" id="new_password" name="new_password"
                       minlength="8" autocomplete="new-password">
                <button class="password-toggle" type="button" id="newPasswordToggle"
                        aria-label="Show new password">Show</button>
            </div>
        </div>
        <div class="wide">
            <button class="btn btn-primary">Save profile</button>
        </div>
    </form>
</div>

<script>
    document.getElementById('newPasswordToggle').addEventListener('click', function () {
        const passwordInput = document.getElementById('new_password');
        const showing = passwordInput.type === 'password';
        passwordInput.type = showing ? 'text' : 'password';
        this.textContent = showing ? 'Hide' : 'Show';
        this.setAttribute('aria-label', showing ? 'Hide new password' : 'Show new password');
    });
</script>

<?php faculty_end(); ?>
