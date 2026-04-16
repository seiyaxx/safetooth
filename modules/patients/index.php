<?php
require_once __DIR__ . '/../../config/config.php';
require_roles(['Admin','Dentist','Staff']);
$user = current_user();
$pageTitle = 'Patient Management';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_patient') {
        $id = (int)($_POST['id'] ?? 0);
        $data = [
            trim($_POST['first_name'] ?? ''), trim($_POST['last_name'] ?? ''), trim($_POST['birth_date'] ?? ''), trim($_POST['gender'] ?? ''),
            trim($_POST['contact_number'] ?? ''), trim($_POST['email'] ?? ''), trim($_POST['address'] ?? ''), trim($_POST['medical_history'] ?? ''),
            trim($_POST['allergies'] ?? ''), trim($_POST['notes'] ?? '')
        ];
        if (!$data[0] || !$data[1]) {
            $_SESSION['flash_error'] = 'First name and last name are required.';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE patients SET first_name=?, last_name=?, birth_date=?, gender=?, contact_number=?, email=?, address=?, medical_history=?, allergies=?, notes=? WHERE id=?');
                $stmt->execute([...$data, $id]);
                $patientId = $id;
                $_SESSION['flash_success'] = 'Patient record updated.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO patients (first_name,last_name,birth_date,gender,contact_number,email,address,medical_history,allergies,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute([...$data, $user['id']]);
                $patientId = (int)$pdo->lastInsertId();
                $_SESSION['flash_success'] = 'Patient record created.';
            }
            if (!empty($_FILES['patient_file']['name'])) {
                $uploaded = handle_upload($_FILES['patient_file'], UPLOAD_PATIENT_DIR);
                if ($uploaded) {
                    $pdo->prepare('INSERT INTO patient_files (patient_id, file_name, original_name, uploaded_by) VALUES (?, ?, ?, ?)')->execute([$patientId, $uploaded, $_FILES['patient_file']['name'], $user['id']]);
                }
            }
        }
        redirect('modules/patients/index.php');
    }

    if ($action === 'delete_patient') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM patients WHERE id = ?')->execute([$id]);
        $_SESSION['flash_success'] = 'Patient deleted successfully.';
        redirect('modules/patients/index.php');
    }
}

$search = trim($_GET['search'] ?? '');
$gender = trim($_GET['gender'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 8;
$offset = ($page - 1) * $limit;
$where = ' WHERE 1=1 ';
$params = [];
if ($search) {
    $where .= ' AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR contact_number LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%", "%$search%");
}
if ($gender) {
    $where .= ' AND gender = ?';
    $params[] = $gender;
}
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM patients $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$stmt = $pdo->prepare("SELECT * FROM patients $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$patients = $stmt->fetchAll();
$selected = null;
$files = [];
$toothSummary = [];
if (!empty($_GET['view'])) {
    $id = (int)$_GET['view'];
    $st = $pdo->prepare('SELECT * FROM patients WHERE id = ?');
    $st->execute([$id]);
    $selected = $st->fetch();
    if ($selected) {
        $f = $pdo->prepare('SELECT * FROM patient_files WHERE patient_id = ? ORDER BY created_at DESC');
        $f->execute([$id]);
        $files = $f->fetchAll();
        $t = $pdo->prepare("SELECT tooth_number, condition_status, notes, updated_at FROM tooth_conditions WHERE patient_id = ? ORDER BY tooth_number ASC");
        $t->execute([$id]);
        $toothSummary = $t->fetchAll();
    }
}
include __DIR__ . '/../../includes/header.php';
?>
<section class="card">
    <div class="toolbar">
        <div>
            <h3>Patient Records</h3>
            <p class="muted">Manage personal information, medical history, allergies, uploads, and dental data.</p>
        </div>
        <button class="btn" data-modal-open="patientModal">Add Patient</button>
    </div>
    <form method="GET" class="inline-form" style="margin-bottom:18px;">
        <input type="text" name="search" placeholder="Search patient..." value="<?= e($search) ?>">
        <select name="gender"><option value="">All Genders</option><option value="Male" <?= $gender==='Male'?'selected':'' ?>>Male</option><option value="Female" <?= $gender==='Female'?'selected':'' ?>>Female</option></select>
        <button type="submit">Filter</button>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Contact</th><th>Gender</th><th>Birth Date</th><th>Medical Notes</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach($patients as $patient): ?>
                <tr>
                    <td><strong><?= e($patient['first_name'].' '.$patient['last_name']) ?></strong><br><small><?= e($patient['email']) ?></small></td>
                    <td><?= e($patient['contact_number']) ?></td>
                    <td><?= e($patient['gender']) ?></td>
                    <td><?= e($patient['birth_date']) ?></td>
                    <td><?= e(substr($patient['medical_history'],0,70)) ?></td>
                    <td class="flex">
                        <a class="btn secondary" href="?view=<?= $patient['id'] ?>">View</a>
                        <button type="button" class="btn warning" onclick='fillPatientForm(<?= json_encode($patient, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>)'>Edit</button>
                        <form method="POST" onsubmit="return confirm('Delete this patient?')">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="delete_patient">
                            <input type="hidden" name="id" value="<?= $patient['id'] ?>">
                            <button class="btn danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="toolbar" style="margin-top:18px;">
        <div class="muted">Showing <?= count($patients) ?> of <?= $total ?> records</div>
        <div class="inline-form">
            <?php for($i=1; $i<=max(1, ceil($total/$limit)); $i++): ?>
                <a class="btn <?= $page===$i?'':'secondary' ?>" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&gender=<?= urlencode($gender) ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    </div>
</section>

<?php if ($selected): ?>
<section class="card" style="margin-top:20px;">
    <div class="toolbar"><h3>Patient Profile: <?= e($selected['first_name'].' '.$selected['last_name']) ?></h3><a class="btn secondary" href="<?= BASE_URL ?>/modules/dental/chart.php?patient_id=<?= $selected['id'] ?>">Open Dental Chart</a></div>
    <div class="grid cols-2">
        <div>
            <p><strong>Address:</strong> <?= e($selected['address']) ?></p>
            <p><strong>Medical History:</strong> <?= nl2br(e($selected['medical_history'])) ?></p>
            <p><strong>Allergies:</strong> <?= nl2br(e($selected['allergies'])) ?></p>
            <p><strong>General Notes:</strong> <?= nl2br(e($selected['notes'])) ?></p>
        </div>
        <div>
            <h4>Uploaded Files</h4>
            <?php foreach($files as $file): ?>
                <p><a href="<?= BASE_URL ?>/uploads/patients/<?= e($file['file_name']) ?>" target="_blank"><?= e($file['original_name']) ?></a></p>
            <?php endforeach; ?>
            <?php if (!$files): ?><p class="muted">No files uploaded yet.</p><?php endif; ?>
            <h4 style="margin-top:20px;">Dental Record Summary</h4>
            <div class="table-wrap"><table><thead><tr><th>Tooth</th><th>Condition</th><th>Notes</th><th>Updated</th></tr></thead><tbody><?php foreach($toothSummary as $tooth): ?><tr><td><?= e($tooth['tooth_number']) ?></td><td><span class="status <?= ucfirst(e($tooth['condition_status'])) ?>"><?= e($tooth['condition_status']) ?></span></td><td><?= e($tooth['notes']) ?></td><td><?= e($tooth['updated_at']) ?></td></tr><?php endforeach; ?><?php if(!$toothSummary): ?><tr><td colspan="4">No tooth conditions saved yet.</td></tr><?php endif; ?></tbody></table></div>
        </div>
    </div>
</section>
<?php endif; ?>

<div class="modal" id="patientModal">
  <div class="modal-content">
    <div class="toolbar"><h3>Patient Form</h3><button class="btn secondary" data-modal-close="patientModal">Close</button></div>
    <form method="POST" enctype="multipart/form-data" class="form-grid" id="patientForm">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="save_patient"><input type="hidden" name="id" id="patient_id">
      <div><label>First Name</label><input type="text" name="first_name" id="first_name" required></div>
      <div><label>Last Name</label><input type="text" name="last_name" id="last_name" required></div>
      <div><label>Birth Date</label><input type="date" name="birth_date" id="birth_date"></div>
      <div><label>Gender</label><select name="gender" id="gender"><option>Male</option><option>Female</option><option>Other</option></select></div>
      <div><label>Contact Number</label><input type="text" name="contact_number" id="contact_number"></div>
      <div><label>Email</label><input type="email" name="email" id="email"></div>
      <div class="full"><label>Address</label><textarea name="address" id="address"></textarea></div>
      <div class="full"><label>Medical History</label><textarea name="medical_history" id="medical_history"></textarea></div>
      <div class="full"><label>Allergies</label><textarea name="allergies" id="allergies"></textarea></div>
      <div class="full"><label>General Notes</label><textarea name="notes" id="notes"></textarea></div>
      <div><label>Upload X-ray / Image / PDF</label><input type="file" name="patient_file"></div>
      <div class="full"><button type="submit">Save Patient</button></div>
    </form>
  </div>
</div>
<script>
function fillPatientForm(data) {
  toggleModal('patientModal', true);
  ['id','first_name','last_name','birth_date','gender','contact_number','email','address','medical_history','allergies','notes'].forEach(key => {
    const el = document.getElementById(key === 'id' ? 'patient_id' : key);
    if (el) el.value = data[key] || '';
  });
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
