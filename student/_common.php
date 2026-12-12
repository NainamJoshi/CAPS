<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}
if ((int) ($_SESSION['role'] ?? -1) !== 2) {
    http_response_code(403);
    exit('Access denied.');
}

$query = $conn->prepare(
    'SELECT s.id,s.user_id,s.student_id,s.first_name,s.last_name,s.phone,s.gender,s.date_of_birth,s.department_id,s.course_id,s.semester,s.admission_year,c.name course,d.name department FROM students s JOIN courses c ON c.id=s.course_id JOIN departments d ON d.id=s.department_id WHERE s.user_id=?',
);
$query->bind_param('i', $_SESSION['user_id']);
$query->execute();
$STUDENT = $query->get_result()->fetch_assoc();
if (!$STUDENT) {
    http_response_code(403);
    exit('Student profile is not configured. Contact an administrator.');
}
if (empty($_SESSION['student_csrf'])) {
    $_SESSION['student_csrf'] = bin2hex(random_bytes(32));
}

function sh($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function student_date($value)
{
    $value = (string) $value;
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return $value;
    }
    return date(str_contains($value, ':') ? 'd/m/Y h:i A' : 'd/m/Y', $timestamp);
}
function scsrf()
{
    if (!hash_equals($_SESSION['student_csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid request token. Refresh and try again.');
    }
}
function sflash($message)
{
    $_SESSION['student_flash'] = $message;
}
function ssubject_ids()
{
    global $conn, $STUDENT;
    $query = $conn->prepare('SELECT DISTINCT subject_id FROM student_subjects WHERE student_id=?');
    $query->bind_param('i', $STUDENT['id']);
    $query->execute();
    return array_map(
        'intval',
        array_column($query->get_result()->fetch_all(MYSQLI_ASSOC), 'subject_id'),
    );
}

function student_start($title, $active)
{
    global $STUDENT;
    $links = [
        'dashboard.php' => 'Dashboard',
        'subjects.php' => 'My Subjects',
        'attendance.php' => 'Attendance',
        'assignments.php' => 'Assignments',
        'materials.php' => 'Study Materials',
        'timetable.php' => 'Timetable',
        'results.php' => 'Results',
        'notices.php' => 'Notices',
        'profile.php' => 'My Profile',
    ];
    $flash = $_SESSION['student_flash'] ?? null;
    unset($_SESSION['student_flash']);
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= sh($title) ?> | CAPS Student</title>
        <link rel="stylesheet" href="../assets/css/style.css">
        <style>
            .student-wrap { max-width: 1200px; margin: auto; }
            .student-card { padding: 24px; margin-bottom: 22px; }
            .student-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
            .student-form .wide { grid-column: 1 / -1; }
            .stable-wrap { overflow: auto; }
            .stable { width: 100%; border-collapse: collapse; }
            .stable th, .stable td { padding: 12px 10px; text-align: left; border-bottom: 1px solid #eee; vertical-align: middle; }
            .stable th { text-transform: uppercase; font-size: 12px; letter-spacing: .04em; }
            .smuted { color: #777; }
            .submission-late { color: #b42318; }
            .submission-on-time { color: #8a6100; }
            .submission-early { color: #18794e; }
            .status-pill.submission-late { background: #fee4e2; }
            .status-pill.submission-on-time { background: #fff2cc; }
            .status-pill.submission-early { background: #dcfae6; }
            .snotice { white-space: pre-wrap; }
            .student-wrap .form-select { max-width: 100%; }
            @media (max-width: 650px) {
                .student-form { grid-template-columns: 1fr; }
                .student-form .wide { grid-column: auto; }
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
                        <a class="nav-link <?= $active === $url ? 'active' : '' ?>" href="<?= sh(
    $url,
) ?>">
                            <?= sh($label) ?>
                        </a>
                    <?php endforeach; ?>
                    <div class="nav-divider"></div>
                    <a class="nav-link" href="../auth/logout.php">Logout</a>
                </nav>
            </aside>
            <main class="main-content">
                <header class="topbar">
                    <div><strong><?= sh($title) ?></strong></div>
                    <div class="topbar-actions">
                        <button class="icon-button" id="themeToggle" title="Toggle theme">☾</button>
                        <div class="profile-button">
                            <div class="avatar"><?= sh(
                                strtoupper(substr($STUDENT['first_name'], 0, 1)),
                            ) ?></div>
                            <div class="profile-info">
                                <strong><?= sh(
                                    trim($STUDENT['first_name'] . ' ' . $STUDENT['last_name']),
                                ) ?></strong>
                                <span><?= sh($STUDENT['student_id']) ?></span>
                            </div>
                        </div>
                    </div>
                </header>
                <section class="page-content student-wrap">
                    <?php if ($flash): ?>
                        <div class="alert alert-success"><?= sh($flash) ?></div>
                    <?php endif; ?>
    <?php
}

function student_end()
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

function srows($sql)
{
    global $conn;
    $result = $conn->query($sql);
    if (!$result) {
        throw new RuntimeException($conn->error);
    }
    return $result->fetch_all(MYSQLI_ASSOC);
}
?>
