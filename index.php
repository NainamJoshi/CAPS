<?php
session_start();
if (!empty($_SESSION['user_id'])) {
    $role = (int) ($_SESSION['role'] ?? -1);
    if ($role === 0) {
        header('Location: admin/dashboard.php');
        exit();
    }
    if ($role === 1) {
        header('Location: faculty/dashboard.php');
        exit();
    }
    if ($role === 2) {
        header('Location: student/dashboard.php');
        exit();
    }
}
header('Location: auth/login.php');
exit();
?>
