<?php
require_once __DIR__ . '/../../config/config.php';
require_roles(['Admin','Dentist','Staff']);
$id = (int)($_GET['id'] ?? 0);
$invoiceStmt = $pdo->prepare("SELECT i.*, CONCAT(p.first_name,' ',p.last_name) AS patient_name, p.contact_number, p.email FROM invoices i LEFT JOIN patients p ON p.id = i.patient_id WHERE i.id = ?");
$invoiceStmt->execute([$id]);
$invoice = $invoiceStmt->fetch();
$itemStmt = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = ?');
$itemStmt->execute([$id]);
$items = $itemStmt->fetchAll();
$paymentStmt = $pdo->prepare('SELECT * FROM payments WHERE invoice_id = ? ORDER BY payment_date DESC');
$paymentStmt->execute([$id]);
$payments = $paymentStmt->fetchAll();
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Receipt #<?= $id ?></title><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css"></head><body style="padding:30px;"><div class="card" style="max-width:860px; margin:auto;"><div class="toolbar"><div><h2>SafeTooth Receipt</h2><p class="muted">Invoice #<?= $id ?></p></div><button onclick="window.print()" class="btn">Print / Download</button></div><p><strong>Patient:</strong> <?= e($invoice['patient_name']) ?></p><p><strong>Contact:</strong> <?= e($invoice['contact_number']) ?> | <?= e($invoice['email']) ?></p><div class="table-wrap"><table><thead><tr><th>Treatment</th><th>Amount</th></tr></thead><tbody><?php foreach($items as $item): ?><tr><td><?= e($item['description']) ?></td><td>₱<?= number_format($item['amount'],2) ?></td></tr><?php endforeach; ?></tbody></table></div><h3>Total: ₱<?= number_format($invoice['total_amount'],2) ?></h3><h4>Payment Status: <?= e($invoice['payment_status']) ?></h4><h4>Payments</h4><ul><?php foreach($payments as $p): ?><li><?= e($p['payment_date']) ?> - ₱<?= number_format($p['amount_paid'],2) ?> (<?= e($p['payment_method']) ?>)</li><?php endforeach; ?></ul></div></body></html>
