<?php
require_once __DIR__ . '/auth.php';
$active = $active ?? '';
$pageTitle = $pageTitle ?? APP_NAME;
$settings = setting($pdo);
$flashes = pull_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand">
      <span class="brand-mark">N</span>
      <div><strong>NIVA</strong><small>Billing Suite</small></div>
    </div>
    <?php $nav = [
      'dashboard' => ['Dashboard', 'bi-grid-1x2-fill', '/admin/dashboard.php'],
      'customers' => ['Customers', 'bi-people-fill', '/admin/customers.php'],
      'products' => ['Products', 'bi-box-seam-fill', '/admin/products.php'],
      'suppliers' => ['Suppliers', 'bi-truck', '/admin/suppliers.php'],
      'purchases' => ['Purchases', 'bi-bag-check-fill', '/admin/purchases.php'],
      'invoices' => ['Invoices', 'bi-receipt-cutoff', '/admin/invoices.php'],
      'payments' => ['Payments', 'bi-credit-card-fill', '/admin/payments.php'],
      'expenses' => ['Expenses', 'bi-wallet2', '/admin/expenses.php'],
      'ledger' => ['Ledger', 'bi-journal-text', '/admin/customer_ledger.php'],
      'reports' => ['Reports', 'bi-bar-chart-fill', '/admin/reports.php'],
      'analytics' => ['AI Analytics', 'bi-stars', '/admin/analytics.php'],
      'activity' => ['Activity', 'bi-clock-history', '/admin/activity_logs.php'],
      'settings' => ['Settings', 'bi-gear-fill', '/admin/settings.php'],
    ]; ?>
    <nav>
      <?php foreach ($nav as $key => $item): ?>
        <a class="<?= $active === $key ? 'active' : '' ?>" href="<?= BASE_URL . $item[2] ?>"><i class="bi <?= $item[1] ?>"></i><span><?= $item[0] ?></span></a>
      <?php endforeach; ?>
    </nav>
    <button class="theme-toggle" id="themeToggle" title="Toggle dark mode"><i class="bi bi-moon-stars"></i><span>Dark mode</span></button>
  </aside>
  <main class="content">
    <header class="topbar">
      <button class="btn icon-btn d-lg-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
      <div>
        <h1><?= e($pageTitle) ?></h1>
        <p><?= e($settings['company_name'] ?? 'NIVA ENTERPRISES') ?></p>
      </div>
      <div class="ms-auto d-flex align-items-center gap-2">
        <a class="btn btn-gradient" href="<?= BASE_URL ?>/admin/invoice_form.php"><i class="bi bi-plus-circle"></i> New Invoice</a>
        <a class="btn btn-light border" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right"></i></a>
      </div>
    </header>
    <?php foreach ($flashes as $msg): ?>
      <div class="toast-notice <?= e($msg['type']) ?>"><?= e($msg['message']) ?></div>
    <?php endforeach; ?>
