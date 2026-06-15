<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'ledger';
$pageTitle = 'Customer Ledger';
$customers = $pdo->query('SELECT * FROM customers ORDER BY name')->fetchAll();
$customerId = (int)($_GET['customer_id'] ?? 0);
$customer = null;
$invoices = $payments = [];
if ($customerId) {
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE id=?');
    $stmt->execute([$customerId]);
    $customer = $stmt->fetch();
    $stmt = $pdo->prepare('SELECT * FROM invoices WHERE customer_id=? ORDER BY invoice_date DESC, id DESC');
    $stmt->execute([$customerId]);
    $invoices = $stmt->fetchAll();
    $stmt = $pdo->prepare('SELECT p.*, i.invoice_no FROM payments p JOIN invoices i ON i.id=p.invoice_id WHERE p.customer_id=? ORDER BY p.payment_date DESC, p.id DESC');
    $stmt->execute([$customerId]);
    $payments = $stmt->fetchAll();
}
$totalSales = array_sum(array_column($invoices, 'grand_total'));
$totalPaid = array_sum(array_column($payments, 'amount'));
$pending = $totalSales - $totalPaid;
include __DIR__ . '/../includes/header.php';
?>
<form class="panel mb-4" method="get"><div class="row g-3 align-items-end">
  <div class="col-md-8"><label>Select Customer</label><select class="form-select" name="customer_id" required><option value="">Choose customer</option><?php foreach ($customers as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $customerId===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?><?= $c['phone'] ? ' - ' . e($c['phone']) : '' ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4 d-grid"><button class="btn btn-gradient">Open Ledger</button></div>
</div></form>
<?php if ($customer): ?>
<section class="stats-grid mb-4">
  <div class="stat-card blue"><span>Total Purchase</span><strong><?= money((float)$totalSales) ?></strong><i class="bi bi-cart-check"></i></div>
  <div class="stat-card green"><span>Total Paid</span><strong><?= money((float)$totalPaid) ?></strong><i class="bi bi-credit-card"></i></div>
  <div class="stat-card amber"><span>Pending Balance</span><strong><?= money((float)$pending) ?></strong><i class="bi bi-hourglass-split"></i></div>
  <div class="stat-card violet"><span>Invoices</span><strong><?= count($invoices) ?></strong><i class="bi bi-receipt"></i></div>
</section>
<div class="row g-4">
  <div class="col-lg-7"><div class="panel"><div class="panel-title"><?= e($customer['name']) ?> - Invoice Ledger</div><div class="table-responsive"><table class="table data-table align-middle">
    <thead><tr><th>Date</th><th>Invoice</th><th>Total</th><th>Paid</th><th>Due</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($invoices as $i): ?><tr><td><?= e($i['invoice_date']) ?></td><td><a href="invoice_view.php?id=<?= (int)$i['id'] ?>"><?= e($i['invoice_no']) ?></a></td><td><?= money((float)$i['grand_total']) ?></td><td><?= money((float)$i['paid_amount']) ?></td><td><?= money((float)$i['due_amount']) ?></td><td><span class="badge text-bg-<?= payment_badge($i['payment_status']) ?>"><?= e(ucfirst($i['payment_status'])) ?></span></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>
  <div class="col-lg-5"><div class="panel"><div class="panel-title">Payments Received</div><div class="table-responsive"><table class="table data-table align-middle">
    <thead><tr><th>Date</th><th>Invoice</th><th>Mode</th><th>Amount</th></tr></thead><tbody>
    <?php foreach ($payments as $p): ?><tr><td><?= e($p['payment_date']) ?></td><td><?= e($p['invoice_no']) ?></td><td><?= e($p['payment_mode']) ?></td><td><?= money((float)$p['amount']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
