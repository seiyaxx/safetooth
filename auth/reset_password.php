<?php
require_once __DIR__ . '/../config/config.php';
$token = $_GET['token'] ?? '';
$error = '';
$success = '';
$stmt = $pdo->prepare('SELECT * FROM password_resets WHERE token = ? AND used_at IS NULL AND expires_at >= NOW() ORDER BY id DESC LIMIT 1');
$stmt->execute([$token]);
$reset = $stmt->fetch();
if (!$reset) {
    $error = 'The reset token is invalid or expired.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, $reset['user_id']]);
        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')->execute([$reset['id']]);
        $_SESSION['flash_success'] = 'Password reset successfully. You may log in now.';
        redirect('index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Reset Password | SafeTooth</title><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css"></head>
<body class="auth-body"><div class="auth-card"><section class="auth-aside"><div><h1>Reset Password</h1><p>Create a new secure password to continue.</p></div></section><section class="auth-form-wrap"><h2>Set New Password</h2><?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?><form method="POST"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><div class="password-wrap"><label>New Password</label><input type="password" name="password" required data-password-strength="#strength"><button type="button" class="password-toggle">Show</button><div class="strength-meter" id="strength"><span></span></div></div><div class="password-wrap"><label>Confirm Password</label><input type="password" name="confirm_password" required><button type="button" class="password-toggle">Show</button></div><div class="flex" style="margin-top:18px;"><a class="btn secondary" href="<?= BASE_URL ?>/index.php">Back</a><button type="submit">Update Password</button></div></form></section></div><script src="<?= BASE_URL ?>/assets/js/app.js"></script></body></html>
