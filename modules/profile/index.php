<?php
require_once __DIR__ . '/../../config/config.php';
require_login();
$user = current_user();
$pageTitle = 'Profile Management';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'update_profile';
    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $contact = trim($_POST['contact_number'] ?? '');
        $picture = $user['profile_picture'] ?? null;
        if (!empty($_FILES['profile_picture']['name'])) {
            $uploaded = handle_upload($_FILES['profile_picture'], UPLOAD_PROFILE_DIR, ['jpg','jpeg','png']);
            if ($uploaded) $picture = $uploaded;
        }
        $pdo->prepare('UPDATE users SET full_name=?, email=?, contact_number=?, profile_picture=? WHERE id=?')->execute([$fullName, $email, $contact, $picture, $user['id']]);
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id=?'); $stmt->execute([$user['id']]); $updated = $stmt->fetch(); unset($updated['password']); $_SESSION['user'] = $updated;
        $_SESSION['flash_success'] = 'Profile updated successfully.';
    }
    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $stmt = $pdo->prepare('SELECT password FROM users WHERE id=?'); $stmt->execute([$user['id']]); $hash = $stmt->fetchColumn();
        if (!password_verify($current, $hash)) {
            $_SESSION['flash_error'] = 'Current password is incorrect.';
        } elseif ($new !== $confirm || strlen($new) < 8) {
            $_SESSION['flash_error'] = 'New password validation failed.';
        } else {
            $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            $_SESSION['flash_success'] = 'Password changed successfully.';
        }
    }
    redirect('modules/profile/index.php');
}
include __DIR__ . '/../../includes/header.php';
?>
<section class="grid cols-2">
    <div class="card"><h3>Profile Details</h3><form method="POST" enctype="multipart/form-data" class="form-grid"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="update_profile"><div class="full" style="text-align:center;"><?php if(!empty($user['profile_picture'])): ?><img src="<?= BASE_URL ?>/uploads/profiles/<?= e($user['profile_picture']) ?>" style="width:110px;height:110px;border-radius:50%;object-fit:cover;"><?php else: ?><div class="avatar-fallback" style="margin:auto;width:110px;height:110px;font-size:2rem;"><?= strtoupper(substr($user['full_name'],0,1)) ?></div><?php endif; ?></div><div><label>Full Name</label><input type="text" name="full_name" value="<?= e($user['full_name']) ?>" required></div><div><label>Email</label><input type="email" name="email" value="<?= e($user['email']) ?>" required></div><div><label>Contact Number</label><input type="text" name="contact_number" value="<?= e($user['contact_number']) ?>"></div><div><label>Role</label><input type="text" value="<?= e($user['role']) ?>" readonly></div><div class="full"><label>Profile Picture</label><input type="file" name="profile_picture"></div><div class="full"><button type="submit">Update Profile</button></div></form></div>
    <div class="card"><h3>Change Password</h3><form method="POST" class="form-grid"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="change_password"><div class="full password-wrap"><label>Current Password</label><input type="password" name="current_password" required><button type="button" class="password-toggle">Show</button></div><div class="full password-wrap"><label>New Password</label><input type="password" name="new_password" required data-password-strength="#profileStrength"><button type="button" class="password-toggle">Show</button><div class="strength-meter" id="profileStrength"><span></span></div></div><div class="full password-wrap"><label>Confirm New Password</label><input type="password" name="confirm_password" required><button type="button" class="password-toggle">Show</button></div><div class="full"><button type="submit">Change Password</button></div></form></div>
</section>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
