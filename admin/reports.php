<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'reports';
$pageTitle = 'Reports';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$stmt = $pdo->prepare("SELECT i.*, c.name customer FROM invoices i JOIN customers c ON c.id=i.customer_id WHERE i.invoice_date BETWEEN ? AND ? ORDER BY i.invoice_date DESC");
$stmt->execute([$from, $to]);
$rows = $stmt->fetchAll();
$sales = array_sum(array_column($rows, 'grand_total'));
$netSales = array_sum(array_column($rows, 'subtotal'));
$gst = array_sum(array_map(fn($r) => (float)$r['cgst'] + (float)$r['sgst'] + (float)$r['igst'], $rows));
$costStmt = $pdo->prepare("SELECT COALESCE(SUM(ii.qty * p.cost_price),0) cost_total FROM invoice_items ii JOIN products p ON p.id=ii.product_id JOIN invoices i ON i.id=ii.invoice_id WHERE i.invoice_date BETWEEN ? AND ?");
$costStmt->execute([$from, $to]);
$totalSpend = (float)$costStmt->fetchColumn();
$expenseStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?');
$expenseStmt->execute([$from, $to]);
$expenseTotal = (float)$expenseStmt->fetchColumn();
$purchaseStmt = $pdo->prepare('SELECT COALESCE(SUM(grand_total),0) FROM purchases WHERE purchase_date BETWEEN ? AND ?');
$purchaseStmt->execute([$from, $to]);
$purchaseTotal = (float)$purchaseStmt->fetchColumn();
$businessSpend = $totalSpend + $expenseTotal;
$profitWithoutGst = $netSales - $businessSpend;
$marginWithGst = $sales - $businessSpend;
$productStmt = $pdo->prepare("SELECT ii.product_name, SUM(ii.qty) qty, SUM(ii.taxable) net_sales, SUM(ii.total) gross_sales, SUM(ii.qty*p.cost_price) cost_total FROM invoice_items ii JOIN products p ON p.id=ii.product_id JOIN invoices i ON i.id=ii.invoice_id WHERE i.invoice_date BETWEEN ? AND ? GROUP BY ii.product_name ORDER BY gross_sales DESC");
$productStmt->execute([$from, $to]);
$productRows = $productStmt->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<form class="panel mb-4" method="get"><div class="row g-3 align-items-end">
  <div class="col-md-3"><label>From</label><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div>
  <div class="col-md-3"><label>To</label><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div>
  <div class="col-md-3 d-grid"><button class="btn btn-gradient">Generate</button></div>
  <div class="col-md-3 d-grid"><a class="btn btn-outline-success" href="report_export.php?from=<?= e($from) ?>&to=<?= e($to) ?>"><i class="bi bi-download"></i> Export CSV/Excel</a></div>
</div></form>
<section class="stats-grid mb-4">
  <div class="stat-card blue"><span>Total Sales with GST</span><strong><?= money((float)$sales) ?></strong><i class="bi bi-graph-up"></i></div>
  <div class="stat-card green"><span>Net Sales without GST</span><strong><?= money((float)$netSales) ?></strong><i class="bi bi-cash-stack"></i></div>
  <div class="stat-card amber"><span>Total Spend / Cost</span><strong><?= money((float)$totalSpend) ?></strong><i class="bi bi-wallet2"></i></div>
  <div class="stat-card violet"><span>GST Collected</span><strong><?= money((float)$gst) ?></strong><i class="bi bi-percent"></i></div>
  <div class="stat-card green"><span>Profit without GST</span><strong><?= money((float)$profitWithoutGst) ?></strong><i class="bi bi-stars"></i></div>
  <div class="stat-card blue"><span>Margin with GST</span><strong><?= money((float)$marginWithGst) ?></strong><i class="bi bi-lightning-charge"></i></div>
  <div class="stat-card amber"><span>Expenses</span><strong><?= money((float)$expenseTotal) ?></strong><i class="bi bi-receipt"></i></div>
  <div class="stat-card green"><span>Purchase Bills</span><strong><?= money((float)$purchaseTotal) ?></strong><i class="bi bi-bag-check"></i></div>
  <div class="stat-card violet"><span>Invoices</span><strong><?= count($rows) ?></strong><i class="bi bi-receipt"></i></div>
</section>
<div class="panel mb-4">
  <div class="panel-title">Invoice Profit Report</div>
  <div class="table-responsive"><table class="table data-table align-middle">
  <thead><tr><th>Date</th><th>Invoice</th><th>Customer</th><th>Net Sale</th><th>GST</th><th>Total</th><th>Profit without GST</th><th>Margin with GST</th></tr></thead><tbody>
  <?php foreach ($rows as $r): $rowGst=(float)$r['cgst']+(float)$r['sgst']+(float)$r['igst']; ?><tr><td><?= e($r['invoice_date']) ?></td><td><?= e($r['invoice_no']) ?></td><td><?= e($r['customer']) ?></td><td><?= money((float)$r['subtotal']) ?></td><td><?= money($rowGst) ?></td><td><?= money((float)$r['grand_total']) ?></td><td><?= money((float)$r['profit']) ?></td><td><?= money((float)$r['profit'] + $rowGst) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
<div class="panel">
  <div class="panel-title">Product Spend and Profit</div>
  <p class="text-muted small">Cost is calculated from current product cost price. Keep product cost updated for accurate reports.</p>
  <div class="table-responsive"><table class="table data-table align-middle">
  <thead><tr><th>Product</th><th>Qty Sold</th><th>Net Sales</th><th>Sales with GST</th><th>Total Spend</th><th>Profit without GST</th><th>Margin with GST</th></tr></thead><tbody>
  <?php foreach ($productRows as $p): ?><tr><td><?= e($p['product_name']) ?></td><td><?= (float)$p['qty'] ?></td><td><?= money((float)$p['net_sales']) ?></td><td><?= money((float)$p['gross_sales']) ?></td><td><?= money((float)$p['cost_total']) ?></td><td><?= money((float)$p['net_sales'] - (float)$p['cost_total']) ?></td><td><?= money((float)$p['gross_sales'] - (float)$p['cost_total']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
