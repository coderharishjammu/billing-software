<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'payments';
$pageTitle = 'Payments';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $invoiceId = (int)$_POST['invoice_id'];
    $stmt = $pdo->prepare('SELECT customer_id, due_amount FROM invoices WHERE id=?');
    $stmt->execute([$invoiceId]);
    $invoice = $stmt->fetch();
    if ($invoice && (float)$_POST['amount'] > 0) {
        $amount = min((float)$_POST['amount'], (float)$invoice['due_amount']);
        if ($amount <= 0) {
            flash('danger', 'This invoice has no pending due amount.');
            redirect('/admin/payments.php');
        }
        $stmt = $pdo->prepare('INSERT INTO payments (invoice_id,customer_id,payment_date,amount,payment_mode,reference_no,notes) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([$invoiceId, $invoice['customer_id'], $_POST['payment_date'], $amount, trim($_POST['payment_mode']), trim($_POST['reference_no']), trim($_POST['notes'])]);
        refresh_invoice_payment($pdo, $invoiceId);
        log_activity($pdo, 'create', 'payment', (int)$pdo->lastInsertId(), 'Payment received');
        flash('success', 'Payment recorded.');
    }
    redirect('/admin/payments.php');
}

$invoices = $pdo->query("SELECT i.*, c.name customer FROM invoices i JOIN customers c ON c.id=i.customer_id WHERE i.payment_status <> 'paid' ORDER BY i.invoice_date DESC")->fetchAll();
$payments = $pdo->query('SELECT p.*, i.invoice_no, c.name customer FROM payments p JOIN invoices i ON i.id=p.invoice_id JOIN customers c ON c.id=p.customer_id ORDER BY p.id DESC')->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4">
    <form class="panel" method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="panel-title">Record Payment</div>
      <select class="form-select mb-3" name="invoice_id" required><option value="">Select pending invoice</option><?php foreach ($invoices as $i): ?><option value="<?= (int)$i['id'] ?>"><?= e($i['invoice_no']) ?> - <?= e($i['customer']) ?> - Due <?= money((float)$i['due_amount']) ?></option><?php endforeach; ?></select>
      <input class="form-control mb-3" type="date" name="payment_date" value="<?= date('Y-m-d') ?>" required>
      <input class="form-control mb-3" type="number" step="0.01" name="amount" placeholder="Amount received" required>
      <select class="form-select mb-3" name="payment_mode" required><option>Cash</option><option>UPI</option><option>Bank Transfer</option><option>Cheque</option><option>Card</option></select>
      <input class="form-control mb-3" name="reference_no" placeholder="Reference / UTR No">
      <textarea class="form-control mb-3" name="notes" rows="3" placeholder="Notes"></textarea>
      <button class="btn btn-gradient w-100">Save Payment</button>
    </form>
  </div>
  <div class="col-lg-8">
    <div class="panel"><div class="panel-title">Payment History</div><div class="table-responsive"><table class="table data-table align-middle">
      <thead><tr><th>Date</th><th>Invoice</th><th>Customer</th><th>Mode</th><th>Reference</th><th>Amount</th></tr></thead><tbody>
      <?php foreach ($payments as $p): ?><tr><td><?= e($p['payment_date']) ?></td><td><?= e($p['invoice_no']) ?></td><td><?= e($p['customer']) ?></td><td><?= e($p['payment_mode']) ?></td><td><?= e($p['reference_no']) ?></td><td><?= money((float)$p['amount']) ?></td></tr><?php endforeach; ?>
      </tbody></table></div></div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
