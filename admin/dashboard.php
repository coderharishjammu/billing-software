<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'dashboard';
$pageTitle = 'Dashboard';

$totals = $pdo->query("SELECT COUNT(*) invoices, COALESCE(SUM(grand_total),0) sales, COALESCE(SUM(cgst+sgst+igst),0) gst, COALESCE(SUM(profit),0) profit FROM invoices")->fetch();
$month = $pdo->query("SELECT COALESCE(SUM(grand_total),0) total FROM invoices WHERE DATE_FORMAT(invoice_date,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')")->fetchColumn();
$todaySales = $pdo->query("SELECT COALESCE(SUM(grand_total),0) FROM invoices WHERE invoice_date=CURDATE()")->fetchColumn();
$pendingDue = $pdo->query("SELECT COALESCE(SUM(due_amount),0) FROM invoices WHERE payment_status <> 'paid'")->fetchColumn();
$lowStock = $pdo->query("SELECT COUNT(*) FROM products WHERE stock_qty <= 5")->fetchColumn();
$settings = setting($pdo);
$monthlyTarget = (float)($settings['monthly_target'] ?? 0);
$targetPercent = $monthlyTarget > 0 ? min(100, ((float)$month / $monthlyTarget) * 100) : 0;
$recent = $pdo->query("SELECT i.*, c.name customer FROM invoices i JOIN customers c ON c.id=i.customer_id ORDER BY i.id DESC LIMIT 8")->fetchAll();
$chartRows = $pdo->query("SELECT DATE_FORMAT(invoice_date,'%Y-%m') ym, DATE_FORMAT(invoice_date,'%b') m, SUM(grand_total) t FROM invoices WHERE invoice_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) GROUP BY YEAR(invoice_date), MONTH(invoice_date) ORDER BY MIN(invoice_date)")->fetchAll();
$chartMap = [];
foreach ($chartRows as $row) {
    $chartMap[$row['ym']] = (float)$row['t'];
}
$chartLabels = [];
$chartValues = [];
for ($i = 5; $i >= 0; $i--) {
    $time = strtotime("-$i months");
    $key = date('Y-m', $time);
    $chartLabels[] = date('M', $time);
    $chartValues[] = $chartMap[$key] ?? 0;
}
$topProducts = $pdo->query("SELECT product_name, SUM(qty) qty FROM invoice_items GROUP BY product_name ORDER BY qty DESC LIMIT 5")->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<section class="stats-grid">
  <div class="stat-card blue"><span>Total Sales</span><strong><?= money((float)$totals['sales']) ?></strong><i class="bi bi-currency-rupee"></i></div>
  <div class="stat-card green"><span>Total GST</span><strong><?= money((float)$totals['gst']) ?></strong><i class="bi bi-percent"></i></div>
  <div class="stat-card violet"><span>Total Invoices</span><strong><?= (int)$totals['invoices'] ?></strong><i class="bi bi-receipt"></i></div>
  <div class="stat-card amber"><span>Monthly Revenue</span><strong><?= money((float)$month) ?></strong><i class="bi bi-calendar-check"></i></div>
</section>
<section class="stats-grid mt-4">
  <div class="stat-card green"><span>Today Sales</span><strong><?= money((float)$todaySales) ?></strong><i class="bi bi-calendar-day"></i></div>
  <div class="stat-card amber"><span>Pending Payments</span><strong><?= money((float)$pendingDue) ?></strong><i class="bi bi-hourglass-split"></i></div>
  <div class="stat-card violet"><span>Low Stock Alerts</span><strong><?= (int)$lowStock ?></strong><i class="bi bi-exclamation-triangle"></i></div>
  <div class="stat-card blue"><span>Monthly Target</span><strong><?= number_format($targetPercent, 1) ?>%</strong><i class="bi bi-bullseye"></i></div>
</section>

<div class="row g-4 mt-1">
  <div class="col-lg-8">
    <div class="panel">
      <div class="panel-title">Revenue Trend</div>
      <div class="chart-wrap">
        <canvas id="revenueChart" data-labels='<?= e(json_encode($chartLabels)) ?>' data-values='<?= e(json_encode($chartValues)) ?>'></canvas>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="panel">
      <div class="panel-title">AI Profit Analytics</div>
      <div class="ai-box">
        <strong><?= money((float)$totals['profit']) ?></strong>
        <p>Estimated profit based on product cost price and invoiced quantity. Keep stock cost updated for sharper insights.</p>
      </div>
      <div class="panel-title mt-3">Most Selling Products</div>
      <?php foreach ($topProducts as $p): ?>
        <div class="rank-row"><span><?= e($p['product_name']) ?></span><b><?= (float)$p['qty'] ?></b></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="panel mt-4">
  <div class="panel-title">Recent Invoices</div>
  <div class="table-responsive">
    <table class="table align-middle data-table">
      <thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th>Amount</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($recent as $row): ?>
        <tr>
          <td><?= e($row['invoice_no']) ?></td><td><?= e($row['customer']) ?></td><td><?= e($row['invoice_date']) ?></td><td><?= money((float)$row['grand_total']) ?></td>
          <td><a class="btn btn-sm btn-outline-primary" href="invoice_view.php?id=<?= (int)$row['id'] ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
