<?php
require_once __DIR__ . '/../../config/config.php';
require_roles(['Admin','Dentist','Staff']);
$user = current_user();
$pageTitle = 'Appointment Management';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['save_appointment','delete_appointment'], true)) {
        if ($action === 'save_appointment') {
            $id = (int)($_POST['id'] ?? 0);
            $patientId = (int)($_POST['patient_id'] ?? 0);
            $dentistId = (int)($_POST['dentist_id'] ?? 0);
            $date = $_POST['appointment_date'] ?? '';
            $time = $_POST['appointment_time'] ?? '';
            $status = $_POST['status'] ?? 'Pending';
            $purpose = trim($_POST['purpose'] ?? '');
            $notes = trim($_POST['notes'] ?? '');

            $conflict = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE dentist_id = ? AND appointment_date = ? AND appointment_time = ? AND status IN ('Pending','Approved','Completed') AND id != ?");
            $conflict->execute([$dentistId, $date, $time, $id]);
            if ($conflict->fetchColumn() > 0) {
                $_SESSION['flash_error'] = 'Conflict detected: this dentist already has an appointment at the selected time.';
                redirect('modules/appointments/index.php');
            }

            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE appointments SET patient_id=?, dentist_id=?, appointment_date=?, appointment_time=?, status=?, purpose=?, notes=? WHERE id=?');
                $stmt->execute([$patientId, $dentistId, $date, $time, $status, $purpose, $notes, $id]);
                $_SESSION['flash_success'] = 'Appointment updated successfully.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO appointments (patient_id, dentist_id, appointment_date, appointment_time, status, purpose, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$patientId, $dentistId, $date, $time, $status, $purpose, $notes, $user['id']]);
                $_SESSION['flash_success'] = 'Appointment scheduled successfully.';
            }
            notify($pdo, $dentistId ?: null, 'Appointment Reminder', 'An appointment has been scheduled or updated for ' . $date . ' ' . $time, 'info');
            redirect('modules/appointments/index.php');
        }
        if ($action === 'delete_appointment') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare('UPDATE appointments SET status = "Cancelled" WHERE id = ?')->execute([$id]);
            $_SESSION['flash_success'] = 'Appointment cancelled.';
            redirect('modules/appointments/index.php');
        }
    }
}

$patients = $pdo->query("SELECT id, CONCAT(first_name, ' ', last_name) AS full_name FROM patients ORDER BY first_name, last_name")->fetchAll();
$dentists = $pdo->query("SELECT id, full_name FROM users WHERE role IN ('Dentist','Admin') AND is_active = 1 ORDER BY full_name")->fetchAll();
$appointments = $pdo->query("SELECT a.*, CONCAT(p.first_name,' ',p.last_name) AS patient_name, u.full_name AS dentist_name FROM appointments a LEFT JOIN patients p ON p.id = a.patient_id LEFT JOIN users u ON u.id = a.dentist_id ORDER BY appointment_date DESC, appointment_time DESC")->fetchAll();

$calendarMonth = (int)($_GET['month'] ?? date('n'));
$calendarYear = (int)($_GET['year'] ?? date('Y'));
$firstDay = strtotime(sprintf('%04d-%02d-01', $calendarYear, $calendarMonth));
$daysInMonth = (int)date('t', $firstDay);
$monthLabel = date('F Y', $firstDay);
$calendarItems = [];
$monthStmt = $pdo->prepare('SELECT appointment_date, appointment_time, status, purpose, CONCAT(p.first_name, " ", p.last_name) AS patient_name FROM appointments a LEFT JOIN patients p ON p.id = a.patient_id WHERE MONTH(appointment_date) = ? AND YEAR(appointment_date) = ? ORDER BY appointment_time');
$monthStmt->execute([$calendarMonth, $calendarYear]);
foreach ($monthStmt->fetchAll() as $item) { $calendarItems[$item['appointment_date']][] = $item; }

include __DIR__ . '/../../includes/header.php';
?>
<section class="card">
    <div class="toolbar"><div><h3>Appointment Scheduling</h3><p class="muted">Create, update, approve, complete, or cancel appointments with conflict detection.</p></div><button class="btn" data-modal-open="appointmentModal">Schedule Appointment</button></div>
    <div class="table-wrap"><table><thead><tr><th>Date</th><th>Time</th><th>Patient</th><th>Dentist</th><th>Purpose</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($appointments as $appointment): ?><tr><td><?= e($appointment['appointment_date']) ?></td><td><?= e(substr($appointment['appointment_time'],0,5)) ?></td><td><?= e($appointment['patient_name']) ?></td><td><?= e($appointment['dentist_name']) ?></td><td><?= e($appointment['purpose']) ?></td><td><span class="status <?= e($appointment['status']) ?>"><?= e($appointment['status']) ?></span></td><td class="flex"><button type="button" class="btn warning" onclick='fillAppointmentForm(<?= json_encode($appointment, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)'>Edit</button><form method="POST" onsubmit="return confirm('Cancel appointment?')"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="delete_appointment"><input type="hidden" name="id" value="<?= $appointment['id'] ?>"><button class="btn danger">Cancel</button></form></td></tr><?php endforeach; ?></tbody></table></div>
</section>

<section class="card" style="margin-top:20px;">
    <div class="toolbar"><h3>Calendar View</h3><div class="inline-form"><a class="btn secondary" href="?month=<?= $calendarMonth == 1 ? 12 : $calendarMonth-1 ?>&year=<?= $calendarMonth == 1 ? $calendarYear-1 : $calendarYear ?>">Previous</a><strong><?= e($monthLabel) ?></strong><a class="btn secondary" href="?month=<?= $calendarMonth == 12 ? 1 : $calendarMonth+1 ?>&year=<?= $calendarMonth == 12 ? $calendarYear+1 : $calendarYear ?>">Next</a></div></div>
    <div class="calendar-grid">
        <?php for($day=1; $day<=$daysInMonth; $day++): $date = sprintf('%04d-%02d-%02d', $calendarYear, $calendarMonth, $day); ?>
            <div class="day-box"><strong><?= $day ?></strong><?php foreach($calendarItems[$date] ?? [] as $item): ?><div class="appt-chip"><?= e(substr($item['appointment_time'],0,5)) ?> • <?= e($item['patient_name']) ?><br><small><?= e($item['status']) ?></small></div><?php endforeach; ?></div>
        <?php endfor; ?>
    </div>
</section>

<div class="modal" id="appointmentModal"><div class="modal-content"><div class="toolbar"><h3>Appointment Form</h3><button class="btn secondary" data-modal-close="appointmentModal">Close</button></div><form method="POST" class="form-grid" id="appointmentForm"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="save_appointment"><input type="hidden" name="id" id="appointment_id"><div><label>Patient</label><select name="patient_id" id="patient_id" required><?php foreach($patients as $patient): ?><option value="<?= $patient['id'] ?>"><?= e($patient['full_name']) ?></option><?php endforeach; ?></select></div><div><label>Dentist</label><select name="dentist_id" id="dentist_id" required><?php foreach($dentists as $dentist): ?><option value="<?= $dentist['id'] ?>"><?= e($dentist['full_name']) ?></option><?php endforeach; ?></select></div><div><label>Date</label><input type="date" name="appointment_date" id="appointment_date" required></div><div><label>Time Slot</label><input type="time" name="appointment_time" id="appointment_time" required></div><div><label>Status</label><select name="status" id="status"><option>Pending</option><option>Approved</option><option>Completed</option><option>Cancelled</option></select></div><div><label>Purpose</label><input type="text" name="purpose" id="purpose" required></div><div class="full"><label>Notes</label><textarea name="notes" id="notes"></textarea></div><div class="full"><button type="submit">Save Appointment</button></div></form></div></div>
<script>
function fillAppointmentForm(data) {
  toggleModal('appointmentModal', true);
  ['id','patient_id','dentist_id','appointment_date','appointment_time','status','purpose','notes'].forEach(key => {
    const el = document.getElementById(key === 'id' ? 'appointment_id' : key);
    if (el) el.value = (key === 'appointment_time' && data[key]) ? data[key].substring(0,5) : (data[key] || '');
  });
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
