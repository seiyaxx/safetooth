<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
$stats = fetch_stats($pdo);
$activities = get_recent_activities($pdo);
$appointments = $pdo->query("SELECT a.*, CONCAT(p.first_name,' ',p.last_name) AS patient_name, u.full_name AS dentist_name FROM appointments a LEFT JOIN patients p ON p.id = a.patient_id LEFT JOIN users u ON u.id = a.dentist_id ORDER BY appointment_date ASC, appointment_time ASC LIMIT 6")->fetchAll();
?>
<div class="grid cols-4">
    <div class="card stat-card"><p class="muted">Total Patients</p><div class="value"><?= $stats['total_patients'] ?></div><small>Clinic patient records</small></div>
    <div class="card stat-card"><p class="muted">Appointments Today</p><div class="value"><?= $stats['appointments_today'] ?></div><small>Scheduled for today</small></div>
    <div class="card stat-card"><p class="muted">Pending Payments</p><div class="value"><?= $stats['pending_payments'] ?></div><small>Invoices awaiting completion</small></div>
    <div class="card stat-card"><p class="muted">Monthly Revenue</p><div class="value">₱<?= number_format($stats['monthly_revenue'], 2) ?></div><small>Collected this month</small></div>
</div>
<div class="grid cols-2" style="margin-top:20px;">
    <section class="card">
        <div class="toolbar"><h3>Recent Activities</h3></div>
        <div class="notification-list">
            <?php foreach($activities as $item): ?>
                <div class="notification-item"><strong><?= e($item['source']) ?></strong><div><?= e($item['activity']) ?></div><small class="muted"><?= e($item['created_at']) ?></small></div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="card">
        <div class="toolbar"><h3>Upcoming Appointments</h3><a class="btn secondary" href="<?= BASE_URL ?>/modules/appointments/index.php">Manage</a></div>
        <div class="table-wrap"><table><thead><tr><th>Date</th><th>Patient</th><th>Dentist</th><th>Status</th></tr></thead><tbody><?php foreach($appointments as $appt): ?><tr><td><?= e($appt['appointment_date']) ?><br><small><?= e(substr($appt['appointment_time'],0,5)) ?></small></td><td><?= e($appt['patient_name']) ?></td><td><?= e($appt['dentist_name']) ?></td><td><span class="status <?= e($appt['status']) ?>"><?= e($appt['status']) ?></span></td></tr><?php endforeach; ?></tbody></table></div>
    </section>
</div>
<div class="grid cols-3" style="margin-top:20px;">
    <section class="card"><h3>Role Dashboard</h3><p class="muted">Signed in as <?= e($user['role']) ?>. Access is controlled through role-based navigation and server-side checks.</p></section>
    <section class="card"><h3>Notification Center</h3><p class="muted">Appointment reminders, payment alerts, and follow-up notices are simulated and listed inside the system.</p></section>
    <section class="card"><h3>3D Dental Charting</h3><p class="muted">Open the Dental Charting module to inspect tooth conditions and update patient records with interactive visualization.</p></section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
