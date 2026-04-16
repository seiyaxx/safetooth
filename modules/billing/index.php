<?php
require_once __DIR__ . '/../../config/config.php';
require_roles(['Admin','Dentist','Staff']);
$user = current_user();
$pageTitle = 'Billing & Payments';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'save_invoice') {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $selectedTreatments = $_POST['treatments'] ?? [];
        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        if (!$patientId || empty($selectedTreatments)) {
            $_SESSION['flash_error'] = 'Please choose a patient and at least one treatment.';
            redirect('modules/billing/index.php');
        }
        $placeholders = implode(',', array_fill(0, count($selectedTreatments), '?'));
        $stmt = $pdo->prepare("SELECT id, treatment_name, price FROM treatments WHERE id IN ($placeholders)");
        $stmt->execute($selectedTreatments);
        $items = $stmt->fetchAll();
        $total = array_sum(array_column($items, 'price'));
        if ($invoiceId > 0) {
            $pdo->prepare('UPDATE invoices SET patient_id=?, total_amount=?, notes=? WHERE id=?')->execute([$patientId, $total, trim($_POST['notes'] ?? ''), $invoiceId]);
            $pdo->prepare('DELETE FROM invoice_items WHERE invoice_id=?')->execute([$invoiceId]);
        } else {
            $pdo->prepare('INSERT INTO invoices (patient_id, total_amount, payment_status, notes, created_by) VALUES (?, ?, "Unpaid", ?, ?)')->execute([$patientId, $total, trim($_POST['notes'] ?? ''), $user['id']]);
            $invoiceId = (int)$pdo->lastInsertId();
        }
        $itemStmt = $pdo->prepare('INSERT INTO invoice_items (invoice_id, treatment_id, description, amount) VALUES (?, ?, ?, ?)');
        foreach ($items as $item) {
            $itemStmt->execute([$invoiceId, $item['id'], $item['treatment_name'], $item['price']]);
        }
        notify($pdo, null, 'Payment Alert', 'Invoice #' . $invoiceId . ' generated and awaiting payment.', 'warning');
        $_SESSION['flash_success'] = 'Invoice saved successfully.';
        redirect('modules/billing/index.php');
    }
    if ($action === 'record_payment') {
        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        $amount = (float)($_POST['amount_paid'] ?? 0);
        $method = trim($_POST['payment_method'] ?? 'Cash');
        if ($invoiceId && $amount > 0) {
            $pdo->prepare('INSERT INTO payments (invoice_id, amount_paid, payment_method, received_by) VALUES (?, ?, ?, ?)')->execute([$invoiceId, $amount, $method, $user['id']]);
            $paidStmt = $pdo->prepare('SELECT COALESCE(SUM(amount_paid),0) FROM payments WHERE invoice_id=?');
            $paidStmt->execute([$invoiceId]);
            $paid = (float)$paidStmt->fetchColumn();
            $totalStmt = $pdo->prepare('SELECT total_amount FROM invoices WHERE id=?');
            $totalStmt->execute([$invoiceId]);
            $total = (float)$totalStmt->fetchColumn();
            $status = $paid >= $total ? 'Paid' : 'Partial';
            $pdo->prepare('UPDATE invoices SET payment_status=? WHERE id=?')->execute([$status, $invoiceId]);
            $_SESSION['flash_success'] = 'Payment recorded successfully.';
        }
        redirect('modules/billing/index.php');
    }
}

$patients = $pdo->query("SELECT id, CONCAT(first_name,' ',last_name) AS full_name FROM patients ORDER BY first_name, last_name")->fetchAll();
$treatments = $pdo->query('SELECT * FROM treatments ORDER BY treatment_name')->fetchAll();
$invoices = $pdo->query("SELECT i.*, CONCAT(p.first_name,' ',p.last_name) AS patient_name, COALESCE((SELECT SUM(amount_paid) FROM payments WHERE invoice_id = i.id),0) AS paid_amount FROM invoices i LEFT JOIN patients p ON p.id = i.patient_id ORDER BY i.created_at DESC")->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<section class="card">
    <div class="toolbar"><div><h3>Invoices and Payments</h3><p class="muted">Create invoices from treatment selections, calculate totals automatically, and record payments.</p></div><button class="btn" data-modal-open="invoiceModal">Create Invoice</button></div>
    <div class="table-wrap"><table><thead><tr><th>Invoice</th><th>Patient</th><th>Total</th><th>Paid</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($invoices as $invoice): ?><tr><td>#<?= $invoice['id'] ?><br><small><?= e($invoice['created_at']) ?></small></td><td><?= e($invoice['patient_name']) ?></td><td>₱<?= number_format($invoice['total_amount'],2) ?></td><td>₱<?= number_format($invoice['paid_amount'],2) ?></td><td><span class="status <?= e($invoice['payment_status']) ?>"><?= e($invoice['payment_status']) ?></span></td><td class="flex"><button type="button" class="btn success" onclick="openPaymentModal(<?= $invoice['id'] ?>)">Pay</button><a class="btn secondary" href="<?= BASE_URL ?>/modules/billing/receipt.php?id=<?= $invoice['id'] ?>" target="_blank">Receipt</a></td></tr><?php endforeach; ?></tbody></table></div>
</section>
<div class="modal" id="invoiceModal"><div class="modal-content"><div class="toolbar"><h3>Invoice Builder</h3><button class="btn secondary" data-modal-close="invoiceModal">Close</button></div><form method="POST" class="form-grid" id="invoiceForm"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="save_invoice"><input type="hidden" name="invoice_id" value="0"><div><label>Patient</label><select name="patient_id" required><?php foreach($patients as $patient): ?><option value="<?= $patient['id'] ?>"><?= e($patient['full_name']) ?></option><?php endforeach; ?></select></div><div><label>Estimated Total</label><input type="text" id="invoice_total" value="0.00" readonly></div><div class="full"><label>Treatments</label><div class="grid cols-3"><?php foreach($treatments as $treatment): ?><label class="card" style="padding:12px;"><input type="checkbox" name="treatments[]" value="<?= $treatment['id'] ?>" data-price="<?= $treatment['price'] ?>" class="treatment-checkbox"> <strong><?= e($treatment['treatment_name']) ?></strong><br><small>₱<?= number_format($treatment['price'],2) ?></small></label><?php endforeach; ?></div></div><div class="full"><label>Notes</label><textarea name="notes"></textarea></div><div class="full"><button type="submit">Save Invoice</button></div></form></div></div>
<div class="modal" id="paymentModal"><div class="modal-content"><div class="toolbar"><h3>Record Payment</h3><button class="btn secondary" data-modal-close="paymentModal">Close</button></div><form method="POST" class="form-grid"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="record_payment"><input type="hidden" name="invoice_id" id="payment_invoice_id"><div><label>Amount Paid</label><input type="number" step="0.01" min="0" name="amount_paid" required></div><div><label>Payment Method</label><select name="payment_method"><option>Cash</option><option>Card</option><option>GCash</option><option>Bank Transfer</option></select></div><div class="full"><button type="submit">Save Payment</button></div></form></div></div>
<script>
function openPaymentModal(id){ document.getElementById('payment_invoice_id').value = id; toggleModal('paymentModal', true); }
const treatmentBoxes = document.querySelectorAll('.treatment-checkbox');
function updateInvoiceTotal() {
  let total = 0;
  treatmentBoxes.forEach(box => { if (box.checked) total += parseFloat(box.dataset.price || 0); });
  document.getElementById('invoice_total').value = total.toFixed(2);
}
treatmentBoxes.forEach(box => box.addEventListener('change', updateInvoiceTotal));
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
