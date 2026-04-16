<?php
require_once __DIR__ . '/../config/config.php';
require_login();
$user = current_user();
$unreadNotifications = 0;
if ($user) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0');
    $stmt->execute([$user['id']]);
    $unreadNotifications = (int)$stmt->fetchColumn();
}
