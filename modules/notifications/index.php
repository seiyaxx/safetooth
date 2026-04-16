<?php
require_once __DIR__ . '/../../config/config.php';
require_login();
$user = current_user();
$pageTitle = 'Notifications';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? OR user_id IS NULL')->execute([$user['id']]);
    $_SESSION['flash_success'] = 'Notifications marked as read.';
    redirect('modules/notifications/index.php');
}
$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? OR user_id IS NULL ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<section class="card"><div class="toolbar"><div><h3>Notification Center</h3><p class="muted">Internal reminders for appointment schedules, payment alerts, and follow-ups.</p></div><form method="POST"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><button class="btn secondary">Mark all as read</button></form></div><div class="notification-list"><?php foreach($notifications as $notification): ?><div class="notification-item" style="border-left-color: <?= $notification['type']==='warning' ? '#dd8a00' : ($notification['type']==='success' ? '#1f9d66' : '#0f5bd7') ?>;"><strong><?= e($notification['title']) ?></strong><div><?= e($notification['message']) ?></div><small class="muted"><?= e($notification['created_at']) ?> <?= $notification['is_read'] ? '• Read' : '• Unread' ?></small></div><?php endforeach; ?></div></section>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
