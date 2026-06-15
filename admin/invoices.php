<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'invoices';
$pageTitle = 'Invoices';
$where = [];
$params = [];
if (!empty($_GET['q'])) {
    $where[] = '(i.invoice_no LIKE ? OR c.name LIKE ?)';
    $params[] = '%' . $_GET['q'] . '%';
    $params[] = '%' . $_GET['q'] . '%';
}
if (!empty($_GET['from'])) {
    $where[] = 'i.invoice_date >= ?';
    $params[] = $_GET['from'];
}
if (!empty($_GET['to'])) {
    $where[] = 'i.invoice_date <= ?';
    $params[] = $_GET['to'];
}
$sql = "SELECT i.*, c.name customer FROM invoices i JOIN customers c ON c.id=i.customer_id";
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY i.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<form class="panel mb-4" method="get">
  <div class="row g-3 align-items-end">
    <div class="col-md-5"><label>Search customer/invoice</label><input class="form-control" name="q" value="<?= e($_GET['q'] ?? '') ?>"></div>
    <div class="col-md-2"><label>From</label><input class="form-control" type="date" name="from" value="<?= e($_GET['from'] ?? '') ?>"></div>
    <div class="col-md-2"><label>To</label><input class="form-control" type="date" name="to" value="<?= e($_GET['to'] ?? '') ?>"></div>
    <div class="col-md-3 d-grid"><button class="btn btn-gradient"><i class="bi bi-search"></i> Filter</button></div>
  </div>
</form>
<div class="panel">
  <div class="d-flex justify-content-between align-items-center mb-3"><div class="panel-title mb-0">Invoice History</div><a class="btn btn-gradient" href="invoice_form.php"><i class="bi bi-plus"></i> New</a></div>
  <div class="table-responsive"><table class="table data-table align-middle">
    <thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th>GST</th><th>Total</th><th>Due</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($invoices as $i): ?><tr>
      <td><?= e($i['invoice_no']) ?></td><td><?= e($i['customer']) ?></td><td><?= e($i['invoice_date']) ?></td><td><?= money((float)$i['cgst'] + (float)$i['sgst'] + (float)$i['igst']) ?></td><td><?= money((float)$i['grand_total']) ?></td><td><?= money((float)($i['due_amount'] ?? $i['grand_total'])) ?></td><td><span class="badge text-bg-<?= payment_badge($i['payment_status'] ?? 'unpaid') ?>"><?= e(ucfirst($i['payment_status'] ?? 'unpaid')) ?></span></td>
      <td class="text-end">
        <a class="btn btn-sm btn-outline-primary" href="invoice_view.php?id=<?= (int)$i['id'] ?>"><i class="bi bi-eye"></i></a>
        <a class="btn btn-sm btn-outline-success" href="../pdf/invoice_pdf.php?id=<?= (int)$i['id'] ?>"><i class="bi bi-file-earmark-pdf"></i></a>
        <a class="btn btn-sm btn-outline-secondary" href="invoice_duplicate.php?id=<?= (int)$i['id'] ?>"><i class="bi bi-copy"></i></a>
      </td>
    </tr><?php endforeach; ?>
    </tbody></table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
