<?php
require_once __DIR__ . '/../config/config.php';
require_roles(['Admin','Dentist','Staff']);
header('Content-Type: application/json');
verify_csrf();
$user = current_user();
$patientId = (int)($_POST['patient_id'] ?? 0);
$toothNumber = (int)($_POST['tooth_number'] ?? 0);
$status = trim($_POST['condition_status'] ?? 'healthy');
$notes = trim($_POST['notes'] ?? '');
$date = trim($_POST['condition_date'] ?? date('Y-m-d'));
if (!$patientId || !$toothNumber) {
    echo json_encode(['success' => false, 'message' => 'Patient and tooth are required.']);
    exit;
}
$stmt = $pdo->prepare('SELECT id FROM tooth_conditions WHERE patient_id = ? AND tooth_number = ? LIMIT 1');
$stmt->execute([$patientId, $toothNumber]);
$existing = $stmt->fetch();
if ($existing) {
    $pdo->prepare('UPDATE tooth_conditions SET condition_status = ?, notes = ?, updated_by = ?, updated_at = NOW(), condition_date = ? WHERE id = ?')->execute([$status, $notes, $user['id'], $date, $existing['id']]);
} else {
    $pdo->prepare('INSERT INTO tooth_conditions (patient_id, tooth_number, condition_status, notes, updated_by, condition_date) VALUES (?, ?, ?, ?, ?, ?)')->execute([$patientId, $toothNumber, $status, $notes, $user['id'], $date]);
}
$pdo->prepare('INSERT INTO tooth_history (patient_id, tooth_number, condition_status, notes, changed_by, changed_at) VALUES (?, ?, ?, ?, ?, NOW())')->execute([$patientId, $toothNumber, $status, $notes, $user['id']]);
echo json_encode(['success' => true, 'message' => 'Tooth condition saved successfully.']);
