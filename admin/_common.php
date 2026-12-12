<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

if ((int) ($_SESSION['role'] ?? -1) !== 0) {
    http_response_code(403);
    exit('Access denied.');
}

if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function admin_date($value)
{
    $value = (string) $value;
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return $value;
    }
    return date(str_contains($value, ':') ? 'd/m/Y h:i A' : 'd/m/Y', $timestamp);
}

function csrf_check()
{
    if (!hash_equals($_SESSION['admin_csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid request token. Refresh and try again.');
    }
}

function flash_set($message, $type = 'success')
{
    $_SESSION['admin_flash'] = [$message, $type];
}

function page_start($title, $active = '')
{
    $items = [
        'dashboard.php' => ['Dashboard', '▦'],
        'manage-users.php' => ['Manage Users', '♙'],
        'students.php' => ['Students', '♟'],
        'departments.php' => ['Departments', '▤'],
        'courses.php' => ['Courses', '◫'],
        'subjects.php' => ['Subjects', '▧'],
        'notices.php' => ['Notices', '▰'],
        'profile.php' => ['Profile', '◉'],
    ];
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> | CAPS Admin</title>
        <link rel="stylesheet" href="../assets/css/style.css">
        <style>
            .admin-wrap { max-width: 1200px; margin: auto; }
            .admin-card { padding: 24px; margin-bottom: 22px; }
            .admin-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
            .admin-form .wide { grid-column: 1 / -1; }
            .admin-actions { display: flex; gap: 8px; align-items: center; }
            .admin-actions form { margin: 0; }
            .admin-table { width: 100%; border-collapse: collapse; }
            .admin-table th, .admin-table td { padding: 12px 10px; text-align: left; border-bottom: 1px solid #eee; vertical-align: top; }
            .admin-table th { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
            .admin-table-wrap { overflow-x: auto; }
            .inline-form { display: inline; }
            .muted { color: #777; }
            .search-box { max-width: 320px; }
            .status-pill { padding: 4px 9px; border-radius: 20px; background: #e8f5e9; }
            .danger-text { color: #b3261e; }
            @media (max-width: 650px) {
                .admin-form { grid-template-columns: 1fr; }
                .admin-form .wide { grid-column: auto; }
            }
        </style>
    </head>
    <body>
        <div class="app-layout">
            <aside class="sidebar">
                <div class="sidebar-logo">
                    <img src="../assets/images/caps-logo.png" alt="CAPS">
                    <div><strong>CAPS</strong><span>Campus Portal</span></div>
                </div>
                <nav class="sidebar-nav">
                    <?php foreach ($items as $url => [$label, $icon]): ?>
                        <a class="nav-link <?= $active === $url ? 'active' : '' ?>" href="<?= h(
    $url,
) ?>">
                            <span class="nav-icon" aria-hidden="true"><?= h($icon) ?></span>
                            <?= h($label) ?>
                        </a>
                    <?php endforeach; ?>
                    <div class="nav-divider"></div>
                    <a class="nav-link" href="../auth/logout.php"><span class="nav-icon" aria-hidden="true">↪</span> Logout</a>
                </nav>
            </aside>
            <main class="main-content">
                <header class="topbar">
                    <div><strong><?= h($title) ?></strong></div>
                    <div class="topbar-actions">
                        <button class="icon-button" id="themeToggle" title="Toggle theme">☾</button>
                        <div class="profile-button">
                            <div class="avatar"><?= h(
                                strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)),
                            ) ?></div>
                            <div class="profile-info">
                                <strong><?= h($_SESSION['username'] ?? 'Admin') ?></strong>
                                <span>Administrator</span>
                            </div>
                        </div>
                    </div>
                </header>
                <section class="page-content admin-wrap">
                    <?php if ($flash): ?>
                        <div class="alert alert-<?= h($flash[1]) ?>"><?= h($flash[0]) ?></div>
                    <?php endif; ?>
    <?php
}

function page_end()
{
    ?>
                </section>
                <footer class="footer">
                    &copy; <?= date('Y') ?> CAPS &mdash; Campus Automation &amp; Portal System.
                </footer>
            </main>
        </div>
        <script src="../assets/js/script.js"></script>
    </body>
    </html>
    <?php
}

function field($label, $name, $value = '', $type = 'text', $required = true, $extra = '')
{
    ?>
    <div class="form-group">
        <label class="form-label" for="<?= h($name) ?>"><?= h($label) ?></label>
        <input class="form-input" id="<?= h($name) ?>" name="<?= h($name) ?>"
               type="<?= h($type) ?>" value="<?= h($value) ?>"
               <?= $required ? 'required' : '' ?> <?= $extra ?>>
    </div>
    <?php
}

function select_field($label, $name, $options, $value = null, $required = true)
{
    ?>
    <div class="form-group">
        <label class="form-label" for="<?= h($name) ?>"><?= h($label) ?></label>
        <select class="form-select" id="<?= h($name) ?>" name="<?= h($name) ?>"
                <?= $required ? 'required' : '' ?>>
            <option value="">Select <?= h($label) ?></option>
            <?php foreach ($options as $id => $text): ?>
                <option value="<?= h($id) ?>" <?= (string) $id === (string) $value
    ? 'selected'
    : '' ?>>
                    <?= h($text) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php
}

function rows($sql)
{
    global $conn;
    $result = $conn->query($sql);
    if (!$result) {
        throw new RuntimeException($conn->error);
    }
    return $result->fetch_all(MYSQLI_ASSOC);
}

function options_for($sql, $key = 'id', $label = 'name')
{
    $options = [];
    foreach (rows($sql) as $row) {
        $options[$row[$key]] = $row[$label];
    }
    return $options;
}
?>
