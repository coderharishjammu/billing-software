<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'purchases';
$pageTitle = 'Purchases';
$suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY name')->fetchAll();
$products = $pdo->query('SELECT * FROM products ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pdo->beginTransaction();
    try {
        $subtotal = $gstTotal = $grand = 0.0;
        $items = [];
        foreach ($_POST['product_id'] as $idx => $productId) {
            $productId = (int)$productId;
            $qty = (float)$_POST['qty'][$idx];
            $rate = (float)$_POST['rate'][$idx];
            $gst = (float)$_POST['gst_percent'][$idx];
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $taxable = $qty * $rate;
            $gstAmount = $taxable * $gst / 100;
            $total = $taxable + $gstAmount;
            $subtotal += $taxable;
            $gstTotal += $gstAmount;
            $grand += $total;
            $items[] = [$productId, $qty, $rate, $gst, $taxable, $gstAmount, $total];
        }
        if (!$items) {
            throw new RuntimeException('Add at least one purchase item.');
        }
        $stmt = $pdo->prepare('INSERT INTO purchases (supplier_id,bill_no,purchase_date,subtotal,gst_amount,grand_total,notes) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([(int)$_POST['supplier_id'], trim($_POST['bill_no']), $_POST['purchase_date'], $subtotal, $gstTotal, $grand, trim($_POST['notes'] ?? '')]);
        $purchaseId = (int)$pdo->lastInsertId();
        $itemStmt = $pdo->prepare('INSERT INTO purchase_items (purchase_id,product_id,qty,rate,gst_percent,taxable,gst_amount,total) VALUES (?,?,?,?,?,?,?,?)');
        $stockStmt = $pdo->prepare('UPDATE products SET stock_qty = stock_qty + ?, cost_price=? WHERE id=?');
        foreach ($items as $item) {
            $itemStmt->execute([$purchaseId, ...$item]);
            $stockStmt->execute([$item[1], $item[2], $item[0]]);
        }
        $pdo->commit();
        log_activity($pdo, 'create', 'purchase', $purchaseId, 'Purchase bill saved and stock increased');
        flash('success', 'Purchase saved and stock increased.');
        redirect('/admin/purchases.php');
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash('danger', $e->getMessage());
        redirect('/admin/purchases.php');
    }
}

$purchases = $pdo->query('SELECT p.*, s.name supplier FROM purchases p JOIN suppliers s ON s.id=p.supplier_id ORDER BY p.id DESC')->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<form class="panel pro-form mb-4" method="post">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <div class="row g-3">
    <div class="col-md-3"><label>Supplier</label><select class="form-select" name="supplier_id" required><option value="">Select supplier</option><?php foreach ($suppliers as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label>Bill No</label><input class="form-control" name="bill_no" required></div>
    <div class="col-md-3"><label>Date</label><input class="form-control" type="date" name="purchase_date" value="<?= date('Y-m-d') ?>" required></div>
    <div class="col-md-3"><label>Notes</label><input class="form-control" name="notes"></div>
  </div>
  <div class="table-responsive mt-4"><table class="table invoice-table" id="purchaseItems"><thead><tr><th style="width:35%">Product</th><th>Qty</th><th>Cost Rate</th><th>GST %</th><th>Total</th><th></th></tr></thead><tbody></tbody></table></div>
  <button type="button" class="btn btn-outline-primary" id="addPurchaseItem"><i class="bi bi-plus-circle"></i> Add Item</button>
  <template id="purchaseItemTemplate"><tr>
    <td><select class="form-select purchase-product" name="product_id[]" required><option value="">Choose</option><?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>" data-rate="<?= e((string)$p['cost_price']) ?>" data-gst="<?= e((string)$p['gst_percent']) ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select></td>
    <td><input class="form-control purchase-qty" type="number" step="0.01" min="0.01" name="qty[]" value="1" required></td>
    <td><input class="form-control purchase-rate" type="number" step="0.01" name="rate[]" required></td>
    <td><input class="form-control purchase-gst" type="number" step="0.01" name="gst_percent[]" required></td>
    <td class="purchase-line-total">Rs. 0.00</td>
    <td><button type="button" class="btn btn-sm btn-outline-danger purchase-remove"><i class="bi bi-x"></i></button></td>
  </tr></template>
  <div class="total-box mt-3 ms-auto" style="max-width:420px"><div><span>Subtotal</span><strong id="purchaseSubtotal">Rs. 0.00</strong></div><div><span>GST</span><strong id="purchaseGst">Rs. 0.00</strong></div><div class="grand"><span>Total</span><strong id="purchaseGrand">Rs. 0.00</strong></div></div>
  <button class="btn btn-gradient btn-lg mt-3"><i class="bi bi-check2-circle"></i> Save Purchase</button>
</form>
<script>
window.nivaPurchaseInline = true;
document.addEventListener('DOMContentLoaded', function () {
  const table = document.querySelector('#purchaseItems tbody');
  const template = document.querySelector('#purchaseItemTemplate');
  const addButton = document.querySelector('#addPurchaseItem');
  const subtotalEl = document.querySelector('#purchaseSubtotal');
  const gstEl = document.querySelector('#purchaseGst');
  const grandEl = document.querySelector('#purchaseGrand');
  const money = value => 'Rs. ' + Number(value || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});

  function recalc() {
    let subtotal = 0, gstTotal = 0, grand = 0;
    table.querySelectorAll('tr').forEach(row => {
      const qty = parseFloat(row.querySelector('.purchase-qty')?.value || 0);
      const rate = parseFloat(row.querySelector('.purchase-rate')?.value || 0);
      const gst = parseFloat(row.querySelector('.purchase-gst')?.value || 0);
      const taxable = qty * rate;
      const tax = taxable * gst / 100;
      const total = taxable + tax;
      subtotal += taxable;
      gstTotal += tax;
      grand += total;
      row.querySelector('.purchase-line-total').textContent = money(total);
    });
    subtotalEl.textContent = money(subtotal);
    gstEl.textContent = money(gstTotal);
    grandEl.textContent = money(grand);
  }

  function addRow() {
    table.insertAdjacentHTML('beforeend', template.innerHTML.trim());
    recalc();
  }

  addButton.addEventListener('click', addRow);
  table.addEventListener('change', function (event) {
    if (event.target.classList.contains('purchase-product')) {
      const option = event.target.selectedOptions[0];
      const row = event.target.closest('tr');
      row.querySelector('.purchase-rate').value = option.dataset.rate || 0;
      row.querySelector('.purchase-gst').value = option.dataset.gst || 0;
      recalc();
    }
  });
  table.addEventListener('input', recalc);
  table.addEventListener('click', function (event) {
    const button = event.target.closest('.purchase-remove');
    if (button) {
      button.closest('tr').remove();
      recalc();
    }
  });
  if (!table.children.length) addRow();
});
</script>

<div class="panel"><div class="panel-title">Purchase Bills</div><div class="table-responsive"><table class="table data-table align-middle">
  <thead><tr><th>Date</th><th>Bill No</th><th>Supplier</th><th>GST</th><th>Total</th></tr></thead><tbody>
  <?php foreach ($purchases as $p): ?><tr><td><?= e($p['purchase_date']) ?></td><td><?= e($p['bill_no']) ?></td><td><?= e($p['supplier']) ?></td><td><?= money((float)$p['gst_amount']) ?></td><td><?= money((float)$p['grand_total']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
