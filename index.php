<?php
require_once __DIR__ . '/config/config.php';
if (is_logged_in()) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$identity || !$password) {
        $error = 'Please enter your username/email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE (email = ? OR username = ?) AND is_active = 1 LIMIT 1');
        $stmt->execute([$identity, $identity]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            unset($user['password']);
            $_SESSION['user'] = $user;
            notify($pdo, $user['id'], 'Login Success', 'You logged in successfully.', 'success');
            redirect('dashboard.php');
        } else {
            $error = 'Incorrect credentials. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SafeTooth</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-card">
    <section class="auth-aside">
        <div>
            <h1>SafeTooth</h1>
            <p>Web-Based Dental Clinic Management with 3D Interactive Tooth Visualization</p>
        </div>
        <div>
            <h2>Designed for Admins, Dentists, Staff, and Patients</h2>
            <ul class="hero-list">
                <li>Secure role-based dashboards</li>
                <li>3D interactive tooth charting</li>
                <li>Appointments, billing, reports, and notifications</li>
            </ul>
        </div>
    </section>
    <section class="auth-form-wrap">
        <h2>Welcome back</h2>
        <p class="muted">Sign in to manage your dental clinic operations.</p>
        <?php if ($msg = flash('flash_success')): ?><div class="alert success"><?= e($msg) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <div class="full">
                <label>Username or Email</label>
                <input type="text" name="identity" required>
            </div>
            <div class="password-wrap full">
                <label>Password</label>
                <input type="password" name="password" required>
                <button type="button" class="password-toggle">Show</button>
            </div>
            <div class="flex space-between" style="margin: 14px 0 20px;">
                <a href="<?= BASE_URL ?>/auth/forgot_password.php">Forgot Password</a>
                <a href="<?= BASE_URL ?>/auth/register.php">Create Account</a>
            </div>
            <button type="submit">Login</button>
        </form>
        <footer class="small-note">Demo seed account after setup: admin@safetooth.com / Admin@12345</footer>
    </section>
</div>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
