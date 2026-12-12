<?php

session_start();

require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

// Only Admin can access this page
if ($_SESSION['role'] !== 0) {
    header('Location: ../auth/login.php');
    exit();
}

// Get dashboard counts

$studentCount = 0;
$facultyCount = 0;
$subjectCount = 0;
$noticeCount = 0;

// Students
$result = $conn->query('SELECT COUNT(*) AS total FROM students');

if ($result) {
    $row = $result->fetch_assoc();
    $studentCount = $row['total'];
}

// Faculty
$result = $conn->query('SELECT COUNT(*) AS total FROM faculty');

if ($result) {
    $row = $result->fetch_assoc();
    $facultyCount = $row['total'];
}

// Subjects
$result = $conn->query('SELECT COUNT(*) AS total FROM subjects');

if ($result) {
    $row = $result->fetch_assoc();
    $subjectCount = $row['total'];
}

// Notices
$result = $conn->query('SELECT COUNT(*) AS total FROM notices');

if ($result) {
    $row = $result->fetch_assoc();
    $noticeCount = $row['total'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | CAPS</title>

    <link rel="stylesheet"
        href="../assets/css/style.css">

</head>


<body>

    <div class="app-layout">


        <!-- =====================================================
         SIDEBAR
         ===================================================== -->

        <aside class="sidebar">

            <div class="sidebar-logo">

                <img src="../assets/images/caps-logo.png"
                    alt="CAPS Logo">

                <div>
                    <strong>CAPS</strong>
                    <span>Campus Portal</span>
                </div>

            </div>


            <nav class="sidebar-nav">

                <a href="dashboard.php"
                    class="nav-link active">

                    <span>▣</span>
                    Dashboard

                </a>


                <a href="manage-users.php"
                    class="nav-link">

                    <span>♙</span>
                    Manage Users

                </a>


                <a href="students.php"
                    class="nav-link">

                    <span>♟</span>
                    Students

                </a>


                <a href="departments.php"
                    class="nav-link">

                    <span>▤</span>
                    Departments

                </a>


                <a href="courses.php"
                    class="nav-link">

                    <span>▱</span>
                    Courses

                </a>


                <a href="subjects.php"
                    class="nav-link">

                    <span>▦</span>
                    Subjects

                </a>


                <a href="notices.php"
                    class="nav-link">

                    <span>▰</span>
                    Notices

                </a>


                <div class="nav-divider"></div>


                <a href="profile.php"
                    class="nav-link">

                    <span>◯</span>
                    Profile

                </a>


                <div class="nav-divider"></div>


                <a href="../auth/logout.php"
                    class="nav-link">

                    <span>↪</span>
                    Logout

                </a>

            </nav>

        </aside>



        <!-- =====================================================
         MAIN CONTENT
         ===================================================== -->

        <main class="main-content">


            <!-- TOPBAR -->

            <header class="topbar">


                <div class="topbar-search" style="width: 360px; height: 42px; padding: 0; border: none; background: transparent;">

                    <input
                        type="text"
                        placeholder="Search..."
                        style="
            display: block;
            width: 360px;
            height: 42px;
            margin: 0;
            padding: 0 14px;
            box-sizing: border-box;
            border: 1px solid #d7ccc8;
            border-radius: 10px;
            background: #ffffff;
            color: #3e2723;
            font-size: 14px;
            font-family: inherit;
            outline: none;
        ">

                </div>


                <div class="topbar-actions"
                    style="
        display: flex;
        align-items: center;
        gap: 15px;
     ">
                    <button class="icon-button"
                        id="themeToggle"
                        title="Toggle theme">

                        🌙

                    </button>


                    <div class="profile-button">

                        <div class="avatar">

                            <?= htmlspecialchars(
                                strtoupper(substr($_SESSION['username'], 0, 1)),
                                ENT_QUOTES,
                                'UTF-8',
                            ) ?>

                        </div>


                        <div class="profile-info">

                            <strong>
                                <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>
                            </strong>

                            <span>Administrator</span>

                        </div>

                    </div>

                </div>

            </header>



            <!-- PAGE CONTENT -->

            <section class="page-content">


                <div class="page-header">

                    <div>

                        <h1 class="page-title">
                            Good Evening, Admin 👋
                        </h1>

                        <p>
                            Here's what's happening in CAPS today.
                        </p>

                    </div>

                </div>



                <!-- SUMMARY CARDS -->

                <div class="summary-grid">


                    <div class="summary-card">

                        <div class="summary-icon">
                            👨‍🎓
                        </div>

                        <div>

                            <span>
                                Students
                            </span>

                            <strong>
                                <?= $studentCount ?>
                            </strong>

                        </div>

                    </div>



                    <div class="summary-card">

                        <div class="summary-icon">
                            👨‍🏫
                        </div>

                        <div>

                            <span>
                                Faculty
                            </span>

                            <strong>
                                <?= $facultyCount ?>
                            </strong>

                        </div>

                    </div>



                    <div class="summary-card">

                        <div class="summary-icon">
                            📚
                        </div>

                        <div>

                            <span>
                                Subjects
                            </span>

                            <strong>
                                <?= $subjectCount ?>
                            </strong>

                        </div>

                    </div>



                    <div class="summary-card">

                        <div class="summary-icon">
                            📢
                        </div>

                        <div>

                            <span>
                                Notices
                            </span>

                            <strong>
                                <?= $noticeCount ?>
                            </strong>

                        </div>

                    </div>


                </div>



                <!-- RECENT NOTICES -->

                <div class="card">


                    <div class="card-header">

                        <div>

                            <h2>
                                Recent Notices
                            </h2>

                            <p>
                                Latest announcements published in CAPS.
                            </p>

                        </div>


                        <a href="notices.php"
                            class="btn btn-secondary">

                            View All

                        </a>

                    </div>



                    <?php $noticeResult = $conn->query(
                        "SELECT title, created_at
                     FROM notices
                     ORDER BY created_at DESC
                     LIMIT 5",
                    ); ?>


                    <?php if ($noticeResult && $noticeResult->num_rows > 0): ?>


                        <div class="notice-list">


                            <?php while ($notice = $noticeResult->fetch_assoc()): ?>

                                <div class="notice-item">

                                    <div>

                                        <h3>
                                            <?= htmlspecialchars(
                                                $notice['title'],
                                                ENT_QUOTES,
                                                'UTF-8',
                                            ) ?>
                                        </h3>

                                        <span>
                                            <?= htmlspecialchars(
                                                date('d/m/Y h:i A', strtotime($notice['created_at'])),
                                                ENT_QUOTES,
                                                'UTF-8',
                                            ) ?>
                                        </span>

                                    </div>

                                </div>

                            <?php endwhile; ?>


                        </div>


                    <?php else: ?>


                        <div class="empty-state">

                            <div class="empty-icon">
                                📢
                            </div>

                            <h3>
                                No notices available
                            </h3>

                            <p>
                                Notices published by the administrator
                                will appear here.
                            </p>

                        </div>


                    <?php endif; ?>


                </div>


            </section>



            <!-- FOOTER -->

            <footer class="footer">

                © 2026 CAPS — Campus Automation & Portal System.

            </footer>


        </main>

    </div>


    <script src="../assets/js/script.js"></script>

</body>

</html>
