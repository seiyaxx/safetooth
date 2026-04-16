<?php
require_once __DIR__ . '/../../config/config.php';
require_roles(['Admin','Dentist','Staff']);
$pageTitle = 'Reports';
$dailyAppointments = $pdo->query("SELECT appointment_date, COUNT(*) AS total FROM appointments GROUP BY appointment_date ORDER BY appointment_date DESC LIMIT 10")->fetchAll();
$monthlyRevenue = $pdo->query("SELECT DATE_FORMAT(payment_date, '%Y-%m') AS month_label, SUM(amount_paid) AS total FROM payments GROUP BY DATE_FORMAT(payment_date, '%Y-%m') ORDER BY month_label DESC LIMIT 12")->fetchAll();
$commonTreatments = $pdo->query("SELECT ii.description, COUNT(*) AS total FROM invoice_items ii GROUP BY ii.description ORDER BY total DESC LIMIT 8")->fetchAll();
$patientStats = [
    'total' => (int)$pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn(),
    'male' => (int)$pdo->query("SELECT COUNT(*) FROM patients WHERE gender='Male'")->fetchColumn(),
    'female' => (int)$pdo->query("SELECT COUNT(*) FROM patients WHERE gender='Female'")->fetchColumn(),
    'with_allergies' => (int)$pdo->query("SELECT COUNT(*) FROM patients WHERE allergies IS NOT NULL AND allergies != ''")->fetchColumn(),
];
include __DIR__ . '/../../includes/header.php';
?>
<section class="grid cols-2">
    <div class="card"><h3>Daily Appointments</h3><canvas id="dailyAppointmentsChart"></canvas><div class="table-wrap" style="margin-top:16px;"><table><thead><tr><th>Date</th><th>Total</th></tr></thead><tbody><?php foreach($dailyAppointments as $row): ?><tr><td><?= e($row['appointment_date']) ?></td><td><?= e($row['total']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
    <div class="card"><h3>Monthly Revenue</h3><canvas id="monthlyRevenueChart"></canvas><div class="table-wrap" style="margin-top:16px;"><table><thead><tr><th>Month</th><th>Total</th></tr></thead><tbody><?php foreach($monthlyRevenue as $row): ?><tr><td><?= e($row['month_label']) ?></td><td>₱<?= number_format($row['total'],2) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
</section>
<section class="grid cols-2" style="margin-top:20px;">
    <div class="card"><h3>Most Common Treatments</h3><canvas id="commonTreatmentsChart"></canvas><div class="table-wrap" style="margin-top:16px;"><table><thead><tr><th>Treatment</th><th>Total</th></tr></thead><tbody><?php foreach($commonTreatments as $row): ?><tr><td><?= e($row['description']) ?></td><td><?= e($row['total']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
    <div class="card"><h3>Patient Statistics</h3><div class="grid cols-2"><div class="card stat-card"><p class="muted">Total Patients</p><div class="value"><?= $patientStats['total'] ?></div></div><div class="card stat-card"><p class="muted">Male</p><div class="value"><?= $patientStats['male'] ?></div></div><div class="card stat-card"><p class="muted">Female</p><div class="value"><?= $patientStats['female'] ?></div></div><div class="card stat-card"><p class="muted">With Allergies</p><div class="value"><?= $patientStats['with_allergies'] ?></div></div></div></div>
</section>
<script>
new Chart(document.getElementById('dailyAppointmentsChart'), {type:'bar',data:{labels:<?= json_encode(array_column(array_reverse($dailyAppointments),'appointment_date')) ?>,datasets:[{label:'Appointments',data:<?= json_encode(array_map('intval', array_column(array_reverse($dailyAppointments),'total'))) ?>,backgroundColor:'#0f5bd7'}]}});
new Chart(document.getElementById('monthlyRevenueChart'), {type:'line',data:{labels:<?= json_encode(array_column(array_reverse($monthlyRevenue),'month_label')) ?>,datasets:[{label:'Revenue',data:<?= json_encode(array_map('floatval', array_column(array_reverse($monthlyRevenue),'total'))) ?>,borderColor:'#1f9d66',backgroundColor:'rgba(31,157,102,.18)',fill:true}]}});
new Chart(document.getElementById('commonTreatmentsChart'), {type:'doughnut',data:{labels:<?= json_encode(array_column($commonTreatments,'description')) ?>,datasets:[{data:<?= json_encode(array_map('intval', array_column($commonTreatments,'total'))) ?>,backgroundColor:['#0f5bd7','#4c92ff','#8ab5ff','#1f9d66','#ffb347','#ff6b6b','#7a8cff','#20c4cb']}]}});
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
