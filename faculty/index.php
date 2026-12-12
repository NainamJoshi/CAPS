<?php
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

if ((int) ($_SESSION['role'] ?? -1) !== 1) {
    http_response_code(403);
    exit('Access denied.');
}

header('Location: dashboard.php');
exit();
?>
