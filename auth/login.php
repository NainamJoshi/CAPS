<?php

require_once '../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$maxAttempts = 5;
$captchaAfter = 3;
$lockoutSeconds = 60;

$error = '';

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

if (!isset($_SESSION['login_lockout'])) {
    $_SESSION['login_lockout'] = 0;
}

$remainingLockout = 0;

if ($_SESSION['login_lockout'] > time()) {
    $remainingLockout = $_SESSION['login_lockout'] - time();
} else {
    $_SESSION['login_lockout'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($remainingLockout > 0) {
        $error =
            'Too many failed attempts. Please try again after ' . $remainingLockout . ' seconds.';
    } else {
        $userInput = trim($_POST['user_input'] ?? '');
        $password = $_POST['password'] ?? '';
        $captchaInput = strtoupper(trim($_POST['captcha'] ?? ''));

        if ($userInput === '' || $password === '') {
            $error = 'Please enter your User ID/Email and password.';
        } else {
            if ($_SESSION['login_attempts'] >= $captchaAfter) {
                $captchaValid = false;

                if (isset($_SESSION['captcha']) && $captchaInput !== '') {
                    $captchaValid = hash_equals($_SESSION['captcha'], $captchaInput);
                }

                if (!$captchaValid) {
                    loginFailed($error, 'Invalid CAPTCHA.', $maxAttempts, $lockoutSeconds);
                } else {
                    unset($_SESSION['captcha']);

                    authenticateUser(
                        $conn,
                        $userInput,
                        $password,
                        $error,
                        $maxAttempts,
                        $lockoutSeconds,
                    );
                }
            } else {
                authenticateUser(
                    $conn,
                    $userInput,
                    $password,
                    $error,
                    $maxAttempts,
                    $lockoutSeconds,
                );
            }
        }
    }
}

function authenticateUser($conn, $userInput, $password, &$error, $maxAttempts, $lockoutSeconds)
{
    $stmt = $conn->prepare(
        "SELECT
            id,
            username,
            email,
            password,
            role,
            status
         FROM users
         WHERE username = ? OR email = ?
         LIMIT 1",
    );

    if (!$stmt) {
        $error = 'Unable to process login request.';
        return;
    }

    $stmt->bind_param('ss', $userInput, $userInput);

    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows !== 1) {
        loginFailed($error, 'Invalid User ID or password.', $maxAttempts, $lockoutSeconds);

        $stmt->close();
        return;
    }

    $user = $result->fetch_assoc();

    if ((int) $user['status'] !== 1) {
        loginFailed($error, 'Invalid User ID or password.', $maxAttempts, $lockoutSeconds);

        $stmt->close();
        return;
    }

    if (!password_verify($password, $user['password'])) {
        loginFailed($error, 'Invalid User ID or password.', $maxAttempts, $lockoutSeconds);

        $stmt->close();
        return;
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = (int) $user['role'];

    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_lockout'] = 0;

    unset($_SESSION['captcha']);

    $stmt->close();

    switch ((int) $user['role']) {
        case 0:
            header('Location: ../admin/dashboard.php');
            exit();

        case 1:
            header('Location: ../faculty/dashboard.php');
            exit();

        case 2:
            header('Location: ../student/dashboard.php');
            exit();

        default:
            session_unset();
            session_destroy();

            $error = 'Invalid account role.';
            return;
    }
}

function loginFailed(&$error, $message, $maxAttempts, $lockoutSeconds)
{
    $error = $message;

    $_SESSION['login_attempts']++;

    if ($_SESSION['login_attempts'] >= $maxAttempts) {
        $_SESSION['login_lockout'] = time() + $lockoutSeconds;
    }
}

$showCaptcha = $_SESSION['login_attempts'] >= $captchaAfter;

$captchaUrl = 'captcha.php?t=' . time();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Login | CAPS
    </title>

    <link
        rel="stylesheet"
        href="../assets/css/style.css">

</head>


<body class="login-page">

    <div class="login-container">

        <section class="login-branding">

            <img
                src="../assets/images/caps-logo.png"
                alt="CAPS Logo"
                class="login-logo">

            <h1>
                CAPS
            </h1>

            <h2>
                Campus Automation &amp; Portal System
            </h2>

            <p>
                A centralized campus portal designed to connect
                students, faculty and administration through one
                simple platform.
            </p>

            <div class="login-tagline">
                One Portal. One Campus.
                Everything Connected.
            </div>

        </section>


        <section class="login-section">

            <div class="login-heading">

                <h2>
                    Welcome Back
                </h2>

                <p>
                    Sign in to continue to your CAPS account.
                </p>

            </div>


            <?php if ($error !== ''): ?>

                <div class="alert alert-danger">

                    <?= htmlspecialchars($error) ?>

                </div>

            <?php endif; ?>


            <form
                method="POST"
                action=""
                autocomplete="off">

                <div class="form-group">

                    <label
                        for="user_input"
                        class="form-label">

                        User ID / Email

                    </label>

                    <input
                        type="text"
                        id="user_input"
                        name="user_input"
                        class="form-input"
                        placeholder="Enter your User ID or Email"
                        maxlength="100"
                        autocomplete="username"
                        value="<?= htmlspecialchars($_POST['user_input'] ?? '') ?>"
                        required>

                </div>


                <div class="form-group">

                    <label
                        for="password"
                        class="form-label">

                        Password

                    </label>

                    <div class="input-wrapper">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input"
                            placeholder="Enter your password"
                            maxlength="255"
                            autocomplete="current-password"
                            required>

                        <button
                            type="button"
                            class="password-toggle"
                            onclick="togglePassword()">

                            Show

                        </button>

                    </div>

                </div>


                <?php if ($showCaptcha): ?>

                    <div class="form-group">

                        <label
                            for="captcha"
                            class="form-label">

                            Security Check

                        </label>

                        <div class="captcha-box">

                            <img
                                id="captchaImage"
                                src="<?= htmlspecialchars($captchaUrl) ?>"
                                alt="CAPTCHA">

                            <button
                                type="button"
                                class="captcha-refresh"
                                onclick="refreshCaptcha()"
                                aria-label="Refresh CAPTCHA"
                                title="Refresh CAPTCHA">

                                ↻

                            </button>

                        </div>

                        <input
                            type="text"
                            id="captcha"
                            name="captcha"
                            class="form-input"
                            placeholder="Enter CAPTCHA"
                            maxlength="6"
                            autocomplete="off"
                            style="margin-top: 10px;">

                    </div>

                <?php endif; ?>


                <div class="remember-row">

                    <label class="remember">

                        <input
                            type="checkbox"
                            name="remember">

                        Remember Me

                    </label>

                </div>


                <button
                    type="submit"
                    class="btn btn-primary btn-lg"
                    <?= $remainingLockout > 0 ? 'disabled' : '' ?>>

                    <?php if ($remainingLockout > 0): ?>

                        Try Again Later

                    <?php else: ?>

                        Login

                    <?php endif; ?>

                </button>

            </form>


            <div class="footer">

                © 2026 CAPS —
                Campus Automation &amp; Portal System

            </div>

        </section>

    </div>


    <script>

        function togglePassword() {

            const password =
                document.getElementById("password");

            const button =
                document.querySelector(".password-toggle");

            if (password.type === "password") {

                password.type = "text";
                button.textContent = "Hide";

            } else {

                password.type = "password";
                button.textContent = "Show";
            }
        }


        function refreshCaptcha() {

            const captcha =
                document.getElementById("captchaImage");

            if (captcha) {

                captcha.src =
                    "captcha.php?t=" +
                    new Date().getTime();
            }
        }

    </script>

</body>

</html>