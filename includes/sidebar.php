<?php $role = $user['role'] ?? ''; ?>
<aside class="sidebar">
    <div class="brand">
        <div class="brand-logo">🦷</div>
        <div>
            <h2>SafeTooth</h2>
            <small>Dental Clinic Management</small>
        </div>
    </div>
    <nav>
        <a href="<?= BASE_URL ?>/dashboard.php" class="nav-link">Dashboard</a>
        <?php if (in_array($role, ['Admin','Dentist','Staff'], true)): ?>
            <a href="<?= BASE_URL ?>/modules/patients/index.php" class="nav-link">Patients</a>
            <a href="<?= BASE_URL ?>/modules/appointments/index.php" class="nav-link">Appointments</a>
            <a href="<?= BASE_URL ?>/modules/dental/chart.php" class="nav-link">Dental Charting</a>
            <a href="<?= BASE_URL ?>/modules/billing/index.php" class="nav-link">Billing & Payments</a>
            <a href="<?= BASE_URL ?>/modules/reports/index.php" class="nav-link">Reports</a>
        <?php endif; ?>
        <?php if ($role === 'Admin'): ?>
            <a href="<?= BASE_URL ?>/modules/users/index.php" class="nav-link">User Management</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/modules/notifications/index.php" class="nav-link">Notifications<?= $unreadNotifications ? ' <span class="badge">'.$unreadNotifications.'</span>' : '' ?></a>
        <a href="<?= BASE_URL ?>/modules/profile/index.php" class="nav-link">Profile</a>
        <a href="<?= BASE_URL ?>/logout.php" class="nav-link danger-link">Logout</a>
    </nav>
</aside>
