<?php
require_once __DIR__ . '/../config/config.php';
if (is_logged_in()) redirect('dashboard.php');
$roles = ['Admin','Dentist','Staff','Patient'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $contact = trim($_POST['contact_number'] ?? '');
    $role = $_POST['role'] ?? 'Patient';

    if (!$fullName || !$email || !$username || !$password || !$contact || !in_array($role, $roles, true)) {
        $error = 'Please complete all fields correctly.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? OR username = ?');
        $stmt->execute([$email, $username]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'An account with this email or username already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, username, password, contact_number, role, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)');
            $stmt->execute([$fullName, $email, $username, $hash, $contact, $role]);
            $_SESSION['flash_success'] = 'Registration successful. Please log in.';
            redirect('index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | SafeTooth</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-card">
    <section class="auth-aside">
        <div>
            <h1>Create your SafeTooth account</h1>
            <p>Register as Admin, Dentist, Staff, or Patient with secure validation.</p>
        </div>
        <div>
            <ul class="hero-list">
                <li>Password strength indicator</li>
                <li>Duplicate account prevention</li>
                <li>Responsive blue-and-white interface</li>
            </ul>
        </div>
    </section>
    <section class="auth-form-wrap">
        <h2>Registration</h2>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <form method="POST" class="auth-form-grid">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <div class="full"><label>Full Name</label><input type="text" name="full_name" required></div>
            <div><label>Email</label><input type="email" name="email" required></div>
            <div><label>Username</label><input type="text" name="username" required></div>
            <div><label>Contact Number</label><input type="text" name="contact_number" required></div>
            <div><label>Role</label><select name="role" required><?php foreach($roles as $role): ?><option><?= e($role) ?></option><?php endforeach; ?></select></div>
            <div class="password-wrap"><label>Password</label><input type="password" name="password" required data-password-strength="#strength"><button type="button" class="password-toggle">Show</button><div class="strength-meter" id="strength"><span></span></div></div>
            <div class="password-wrap"><label>Confirm Password</label><input type="password" name="confirm_password" required><button type="button" class="password-toggle">Show</button></div>
            <div class="full flex" style="justify-content: space-between; margin-top: 8px;">
                <a href="<?= BASE_URL ?>/index.php">Back to Login</a>
                <button type="submit">Register</button>
            </div>
        </form>
    </section>
</div>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
