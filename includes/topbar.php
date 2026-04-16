<header class="topbar">
    <div>
        <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
        <p class="muted">Welcome back, <?= e($user['full_name'] ?? 'User') ?></p>
    </div>
    <div class="topbar-actions">
        <a class="icon-button" href="<?= BASE_URL ?>/modules/notifications/index.php" title="Notifications">🔔<?php if ($unreadNotifications): ?><span class="badge floating"><?= $unreadNotifications ?></span><?php endif; ?></a>
        <div class="profile-chip">
            <?php if (!empty($user['profile_picture'])): ?>
                <img src="<?= BASE_URL ?>/uploads/profiles/<?= e($user['profile_picture']) ?>" alt="Profile">
            <?php else: ?>
                <span class="avatar-fallback"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></span>
            <?php endif; ?>
            <div>
                <strong><?= e($user['full_name']) ?></strong>
                <small><?= e($user['role']) ?></small>
            </div>
        </div>
    </div>
</header>
