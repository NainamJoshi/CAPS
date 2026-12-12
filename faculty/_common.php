<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}
if ((int) ($_SESSION['role'] ?? -1) !== 1) {
    http_response_code(403);
    exit('Access denied.');
}

$stmt = $conn->prepare(
    'SELECT id,faculty_id,first_name,last_name,department_id,designation FROM faculty WHERE user_id=?',
);
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$FACULTY = $stmt->get_result()->fetch_assoc();
if (!$FACULTY) {
    http_response_code(403);
    exit('Faculty profile is not configured. Contact an administrator.');
}
if (empty($_SESSION['faculty_csrf'])) {
    $_SESSION['faculty_csrf'] = bin2hex(random_bytes(32));
}

function fh($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function faculty_date($value)
{
    $value = (string) $value;
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return $value;
    }
    return date(str_contains($value, ':') ? 'd/m/Y h:i A' : 'd/m/Y', $timestamp);
}
function fcsrf()
{
    if (!hash_equals($_SESSION['faculty_csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid request token. Refresh and try again.');
    }
}
function fflash($message)
{
    $_SESSION['faculty_flash'] = $message;
}
function frows($sql)
{
    global $conn;
    $result = $conn->query($sql);
    if (!$result) {
        throw new RuntimeException($conn->error);
    }
    return $result->fetch_all(MYSQLI_ASSOC);
}
function fsubject_options()
{
    global $conn, $FACULTY;
    $query = $conn->prepare('SELECT id,name,code FROM subjects WHERE faculty_id=? ORDER BY name');
    $query->bind_param('i', $FACULTY['id']);
    $query->execute();

    $options = [];
    foreach ($query->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $options[$row['id']] = $row['name'] . ' (' . $row['code'] . ')';
    }
    return $options;
}

function faculty_start($title, $active)
{
    global $FACULTY;
    $links = [
        'dashboard.php' => 'Dashboard',
        'attendance.php' => 'Attendance',
        'assignments.php' => 'Assignments & Grading',
        'results.php' => 'Results',
        'materials.php' => 'Study Materials',
        'timetable.php' => 'Timetable',
        'notices.php' => 'Notices',
        'profile.php' => 'My Profile',
    ];
    $flash = $_SESSION['faculty_flash'] ?? null;
    unset($_SESSION['faculty_flash']);
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= fh($title) ?> | CAPS Faculty</title>
        <link rel="stylesheet" href="../assets/css/style.css">
        <style>
            .faculty-wrap { max-width: 1200px; margin: auto; }
            .faculty-card { padding: 24px; margin-bottom: 22px; }
            .faculty-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
            .faculty-form .wide { grid-column: 1 / -1; }
            .ftable-wrap { overflow: auto; }
            .ftable { width: 100%; border-collapse: collapse; }
            .ftable th, .ftable td { padding: 12px 10px; text-align: left; border-bottom: 1px solid #eee; vertical-align: middle; }
            .ftable th { text-transform: uppercase; font-size: 12px; letter-spacing: .04em; }
            .factions { display: flex; gap: 8px; align-items: center; }
            .factions form { margin: 0; }
            .fmuted { color: #777; }
            .submission-status { display: inline-block; margin-bottom: 5px; padding: 3px 9px; border-radius: 999px; font-size: 12px; font-weight: 700; }
            .submission-late { color: #b42318; background: #fee4e2; }
            .submission-on-time { color: #8a6100; background: #fff2cc; }
            .submission-early { color: #18794e; background: #dcfae6; }
            .fnotice { white-space: pre-wrap; }
            .faculty-wrap .form-select { max-width: 100%; }
            @media (max-width: 650px) {
                .faculty-form { grid-template-columns: 1fr; }
                .faculty-form .wide { grid-column: auto; }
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
                    <?php foreach ($links as $url => $label): ?>
                        <a class="nav-link <?= $active === $url ? 'active' : '' ?>" href="<?= fh(
    $url,
) ?>">
                            <?= fh($label) ?>
                        </a>
                    <?php endforeach; ?>
                    <div class="nav-divider"></div>
                    <a class="nav-link" href="../auth/logout.php">Logout</a>
                </nav>
            </aside>
            <main class="main-content">
                <header class="topbar">
                    <div><strong><?= fh($title) ?></strong></div>
                    <div class="topbar-actions">
                        <button class="icon-button" id="themeToggle" title="Toggle theme">☾</button>
                        <div class="profile-button">
                            <div class="avatar"><?= fh(
                                strtoupper(substr($FACULTY['first_name'], 0, 1)),
                            ) ?></div>
                            <div class="profile-info">
                                <strong><?= fh(
                                    trim($FACULTY['first_name'] . ' ' . $FACULTY['last_name']),
                                ) ?></strong>
                                <span>Faculty</span>
                            </div>
                        </div>
                    </div>
                </header>
                <section class="page-content faculty-wrap">
                    <?php if ($flash): ?>
                        <div class="alert alert-success"><?= fh($flash) ?></div>
                    <?php endif; ?>
    <?php
}

function faculty_end()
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

function fselect($label, $name, $options, $selected = null, $required = true)
{
    ?>
    <div class="form-group">
        <label class="form-label" for="<?= fh($name) ?>"><?= fh($label) ?></label>
        <select class="form-select" id="<?= fh($name) ?>" name="<?= fh($name) ?>"
                <?= $required ? 'required' : '' ?>>
            <option value="">Choose <?= fh($label) ?></option>
            <?php foreach ($options as $value => $text): ?>
                <option value="<?= fh($value) ?>" <?= (string) $value === (string) $selected
    ? 'selected'
    : '' ?>>
                    <?= fh($text) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php
}
?>
