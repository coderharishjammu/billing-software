<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'invoices';
$pageTitle = 'Invoice Details';
$stmt = $pdo->prepare('SELECT i.*, c.name customer, c.gst_number customer_gst, c.address customer_address, c.phone customer_phone, c.state customer_state FROM invoices i JOIN customers c ON c.id=i.customer_id WHERE i.id=?');
$stmt->execute([(int)$_GET['id']]);
$invoice = $stmt->fetch();
if (!$invoice) { redirect('/admin/invoices.php'); }
$stmt = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id=?');
$stmt->execute([(int)$invoice['id']]);
$items = $stmt->fetchAll();
$settings = setting($pdo);
$pdfUrl = BASE_URL . '/pdf/invoice_pdf.php?id=' . (int)$invoice['id'];
$whatsAppText = rawurlencode('Hello ' . $invoice['customer'] . ', your invoice ' . $invoice['invoice_no'] . ' amount is ' . money((float)$invoice['grand_total']) . '. Download/print from: http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $pdfUrl);
$phone = preg_replace('/\D+/', '', (string)($invoice['customer_phone'] ?? ''));
include __DIR__ . '/../includes/header.php';
?>
<div class="panel invoice-actions">
  <a class="btn btn-gradient" href="../pdf/invoice_pdf.php?id=<?= (int)$invoice['id'] ?>"><i class="bi bi-download"></i> Download PDF</a>
  <button class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
  <a class="btn btn-outline-success" target="_blank" href="https://wa.me/<?= e($phone) ?>?text=<?= $whatsAppText ?>"><i class="bi bi-whatsapp"></i> WhatsApp</a>
  <a class="btn btn-outline-warning" href="payments.php"><i class="bi bi-credit-card"></i> Record Payment</a>
  <a class="btn btn-outline-secondary" href="invoice_duplicate.php?id=<?= (int)$invoice['id'] ?>"><i class="bi bi-copy"></i> Duplicate</a>
</div>
<?php include __DIR__ . '/../templates/invoice_template.php'; ?>
<div class="panel mt-4"><div class="panel-title">AI Invoice Summary</div><p class="mb-0"><?= e(invoice_summary($invoice, $items)) ?></p></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
