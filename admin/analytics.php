<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'analytics';
$pageTitle = 'AI Sales Analytics';

$summary = $pdo->query("SELECT COUNT(*) invoices, COALESCE(SUM(grand_total),0) sales, COALESCE(SUM(subtotal),0) net_sales, COALESCE(SUM(cgst+sgst+igst),0) gst, COALESCE(SUM(profit),0) profit FROM invoices")->fetch();
$topProducts = $pdo->query("SELECT ii.product_name, SUM(ii.qty) qty, SUM(ii.total) sales, SUM(ii.taxable) net_sales, SUM(ii.qty*p.cost_price) cost_total FROM invoice_items ii JOIN products p ON p.id=ii.product_id GROUP BY ii.product_name ORDER BY qty DESC LIMIT 8")->fetchAll();
$topCustomers = $pdo->query("SELECT c.id, c.name, c.phone, c.email, COUNT(i.id) invoices, COALESCE(SUM(i.grand_total),0) sales, MAX(i.invoice_date) last_purchase FROM customers c JOIN invoices i ON i.customer_id=c.id GROUP BY c.id, c.name, c.phone, c.email ORDER BY sales DESC LIMIT 8")->fetchAll();
$weakCustomers = $pdo->query("SELECT c.id, c.name, c.phone, c.email, COUNT(i.id) invoices, COALESCE(SUM(i.grand_total),0) sales, MAX(i.invoice_date) last_purchase FROM customers c LEFT JOIN invoices i ON i.customer_id=c.id GROUP BY c.id, c.name, c.phone, c.email HAVING invoices = 0 OR sales < 5000 OR last_purchase < DATE_SUB(CURDATE(), INTERVAL 45 DAY) ORDER BY sales ASC, last_purchase ASC LIMIT 10")->fetchAll();
$slowProducts = $pdo->query("SELECT p.name, p.stock_qty, p.price, COALESCE(SUM(ii.qty),0) sold_qty FROM products p LEFT JOIN invoice_items ii ON ii.product_id=p.id GROUP BY p.id, p.name, p.stock_qty, p.price HAVING sold_qty < 3 ORDER BY p.stock_qty DESC LIMIT 8")->fetchAll();

$bestProduct = $topProducts[0]['product_name'] ?? 'No product yet';
$bestCustomer = $topCustomers[0]['name'] ?? 'No customer yet';
$profitPercent = (float)$summary['net_sales'] > 0 ? ((float)$summary['profit'] / (float)$summary['net_sales']) * 100 : 0;

$recommendations = [];
if ($topProducts) {
    $recommendations[] = "Promote " . $bestProduct . " more aggressively because it is your fastest moving product.";
}
if ($weakCustomers) {
    $recommendations[] = "Follow up with low-purchase customers using a small offer, WhatsApp reminder, or bundle discount.";
}
if ($profitPercent < 15 && (float)$summary['net_sales'] > 0) {
    $recommendations[] = "Your profit percentage is below 15%. Review cost price and selling price for low-margin products.";
} else {
    $recommendations[] = "Profit percentage looks healthy. Focus on repeat orders from your best customers.";
}
if ($slowProducts) {
    $recommendations[] = "Move slow stock with combo offers before buying more inventory.";
}

include __DIR__ . '/../includes/header.php';
?>
<section class="stats-grid mb-4">
  <div class="stat-card blue"><span>Total Sales with GST</span><strong><?= money((float)$summary['sales']) ?></strong><i class="bi bi-graph-up-arrow"></i></div>
  <div class="stat-card green"><span>Net Sales without GST</span><strong><?= money((float)$summary['net_sales']) ?></strong><i class="bi bi-cash-stack"></i></div>
  <div class="stat-card amber"><span>Profit without GST</span><strong><?= money((float)$summary['profit']) ?></strong><i class="bi bi-stars"></i></div>
  <div class="stat-card violet"><span>Profit %</span><strong><?= number_format($profitPercent, 1) ?>%</strong><i class="bi bi-speedometer2"></i></div>
</section>

<div class="panel mb-4">
  <div class="panel-title">AI Growth Suggestions</div>
  <div class="insight-grid">
    <div class="insight-card"><span>Top Product</span><strong><?= e($bestProduct) ?></strong><p>Keep this product visible on quotations, bundles, and repeat customer offers.</p></div>
    <div class="insight-card"><span>Best Customer</span><strong><?= e($bestCustomer) ?></strong><p>Give priority service and ask for repeat monthly orders.</p></div>
    <div class="insight-card"><span>GST Collected</span><strong><?= money((float)$summary['gst']) ?></strong><p>Track this separately from profit because GST is payable tax, not business earning.</p></div>
  </div>
  <ul class="ai-list mt-3">
    <?php foreach ($recommendations as $item): ?><li><i class="bi bi-check2-circle"></i><?= e($item) ?></li><?php endforeach; ?>
  </ul>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="panel h-100">
      <div class="panel-title">Most Selling Products</div>
      <?php foreach ($topProducts as $p): $profit=(float)$p['net_sales']-(float)$p['cost_total']; ?>
        <div class="analytics-row">
          <div><strong><?= e($p['product_name']) ?></strong><span><?= (float)$p['qty'] ?> qty sold | Profit <?= money($profit) ?></span></div>
          <b><?= money((float)$p['sales']) ?></b>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="panel h-100">
      <div class="panel-title">Customers Buying Most</div>
      <?php foreach ($topCustomers as $c): ?>
        <div class="analytics-row">
          <div><strong><?= e($c['name']) ?></strong><span><?= (int)$c['invoices'] ?> invoice(s) | Last: <?= e($c['last_purchase']) ?></span></div>
          <b><?= money((float)$c['sales']) ?></b>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="row g-4 mt-1">
  <div class="col-lg-6">
    <div class="panel h-100">
      <div class="panel-title">Customers to Target</div>
      <p class="text-muted small">These customers are buying less, have no invoices, or have not purchased recently.</p>
      <?php foreach ($weakCustomers as $c): ?>
        <div class="analytics-row warning">
          <div><strong><?= e($c['name']) ?></strong><span><?= e($c['phone'] ?: $c['email'] ?: 'No contact saved') ?> | Sales <?= money((float)$c['sales']) ?></span></div>
          <a class="btn btn-sm btn-outline-primary" href="customers.php?edit=<?= (int)$c['id'] ?>">Open</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="panel h-100">
      <div class="panel-title">Slow Stock / Low Movement</div>
      <p class="text-muted small">Use discounts or bundles for these products before purchasing more stock.</p>
      <?php foreach ($slowProducts as $p): ?>
        <div class="analytics-row warning">
          <div><strong><?= e($p['name']) ?></strong><span>Sold <?= (float)$p['sold_qty'] ?> | Stock <?= (int)$p['stock_qty'] ?></span></div>
          <b><?= money((float)$p['price']) ?></b>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
