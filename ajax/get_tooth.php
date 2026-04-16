<?php
require_once __DIR__ . '/../config/config.php';
require_roles(['Admin','Dentist','Staff']);
header('Content-Type: application/json');
$patientId = (int)($_GET['patient_id'] ?? 0);
if (!empty($_GET['all'])) {
    $stmt = $pdo->prepare('SELECT tooth_number, condition_status, notes FROM tooth_conditions WHERE patient_id = ?');
    $stmt->execute([$patientId]);
    echo json_encode(['items' => $stmt->fetchAll()]);
    exit;
}
$toothNumber = (int)($_GET['tooth_number'] ?? 0);
$currentStmt = $pdo->prepare('SELECT * FROM tooth_conditions WHERE patient_id = ? AND tooth_number = ? LIMIT 1');
$currentStmt->execute([$patientId, $toothNumber]);
$historyStmt = $pdo->prepare('SELECT th.*, u.full_name AS changed_by_name FROM tooth_history th LEFT JOIN users u ON u.id = th.changed_by WHERE th.patient_id = ? AND th.tooth_number = ? ORDER BY th.changed_at DESC');
$historyStmt->execute([$patientId, $toothNumber]);
echo json_encode(['current' => $currentStmt->fetch(), 'history' => $historyStmt->fetchAll()]);
