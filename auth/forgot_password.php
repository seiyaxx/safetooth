<?php
require_once __DIR__ . '/../config/config.php';
$simulatedLink = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user) {
            $token = bin2hex(random_bytes(24));
            $expires = date('Y-m-d H:i:s', time() + 3600);
            $pdo->prepare('INSERT INTO password_resets (user_id, email, token, expires_at) VALUES (?, ?, ?, ?)')->execute([$user['id'], $email, $token, $expires]);
            $simulatedLink = BASE_URL . '/auth/reset_password.php?token=' . $token;
            notify($pdo, $user['id'], 'Password Reset', 'A password reset email was simulated for your account.', 'info');
        } else {
            $error = 'No active account found for that email.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Forgot Password | SafeTooth</title><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css"></head>
<body class="auth-body"><div class="auth-card"><section class="auth-aside"><div><h1>Password Reset</h1><p>SafeTooth simulates password reset email delivery.</p></div></section><section class="auth-form-wrap"><h2>Forgot Password</h2><?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?><?php if ($simulatedLink): ?><div class="alert success">Email simulation successful. Open this reset link: <a href="<?= e($simulatedLink) ?>">Reset Password</a></div><?php endif; ?><form method="POST"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><label>Email</label><input type="email" name="email" required><div class="flex" style="margin-top:18px;"><a class="btn secondary" href="<?= BASE_URL ?>/index.php">Back</a><button type="submit">Send Reset Link</button></div></form></section></div><script src="<?= BASE_URL ?>/assets/js/app.js"></script></body></html>
