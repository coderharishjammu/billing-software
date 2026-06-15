<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'invoices';
$pageTitle = 'Create GST Invoice';
$customers = $pdo->query('SELECT * FROM customers ORDER BY name')->fetchAll();
$products = $pdo->query('SELECT * FROM products ORDER BY name')->fetchAll();
$settings = setting($pdo);
include __DIR__ . '/../includes/header.php';
?>
<form class="panel invoice-builder pro-form" method="post" action="invoice_save.php">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <div class="row g-3">
    <div class="col-md-3"><label>Invoice No</label><input class="form-control" name="invoice_no" value="<?= e(next_invoice_no($pdo)) ?>" readonly></div>
    <div class="col-md-3"><label>Date</label><input class="form-control" type="date" name="invoice_date" value="<?= date('Y-m-d') ?>" required></div>
    <div class="col-md-3"><label>Customer</label><select class="form-select" name="customer_id" id="customerSelect" required><option value="">Select customer</option><?php foreach ($customers as $c): ?><option value="<?= (int)$c['id'] ?>" data-state="<?= e($c['state']) ?>"><?= e($c['name']) ?><?= $c['gst_number'] ? ' - ' . e($c['gst_number']) : '' ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label>Template</label><select class="form-select" name="template"><?php foreach (invoice_template_options() as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label>GST Price Mode</label><select class="form-select" name="tax_mode" id="taxMode">
      <option value="exclusive">GST Extra / Excluded</option>
      <option value="inclusive">GST Included in Price</option>
      <option value="none">No GST Applicable</option>
    </select></div>
  </div>
  <div class="smart-strip mt-3"><i class="bi bi-stars"></i> Select GST mode above. <b>GST Extra</b> adds GST on rate, <b>GST Included</b> extracts GST from rate, and <b>No GST</b> creates a non-tax invoice. State is still used for CGST/SGST or IGST.</div>
  <div class="table-responsive mt-4">
    <table class="table invoice-table" id="invoiceItems">
      <thead><tr><th style="width:28%">Product</th><th>HSN</th><th>Qty</th><th>Rate</th><th>GST %</th><th>Total</th><th></th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
  <button type="button" class="btn btn-outline-primary" id="addItem"><i class="bi bi-plus-circle"></i> Add Product</button>
  <template id="itemTemplate">
    <tr>
      <td><select name="product_id[]" class="form-select product-select" required><option value="">Choose</option><?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>" data-name="<?= e($p['name']) ?>" data-hsn="<?= e($p['hsn_code']) ?>" data-rate="<?= e((string)$p['price']) ?>" data-gst="<?= e((string)$p['gst_percent']) ?>" data-stock="<?= (int)$p['stock_qty'] ?>"><?= e($p['name']) ?> (Stock <?= (int)$p['stock_qty'] ?>)</option><?php endforeach; ?></select></td>
      <td><input name="hsn_code[]" class="form-control hsn" readonly></td>
      <td><input name="qty[]" class="form-control qty" type="number" min="0.01" step="0.01" value="1" required></td>
      <td><input name="rate[]" class="form-control rate" type="number" step="0.01" required></td>
      <td><input name="gst_percent[]" class="form-control gst" type="number" step="0.01" required></td>
      <td class="line-total">Rs. 0.00</td>
      <td><button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-x"></i></button></td>
    </tr>
  </template>
  <div class="row g-4 mt-3">
    <div class="col-lg-7">
      <label>Notes</label><textarea class="form-control mb-3" name="notes" rows="3" placeholder="Auto summary can be edited after invoice creation."></textarea>
      <label>Terms & Conditions</label><textarea class="form-control" name="terms" rows="3"><?= e($settings['terms'] ?? '') ?></textarea>
    </div>
    <div class="col-lg-5">
      <div class="total-box">
        <div><span>Subtotal</span><strong id="subtotal">Rs. 0.00</strong></div>
        <div><span>CGST</span><strong id="cgst">Rs. 0.00</strong></div>
        <div><span>SGST</span><strong id="sgst">Rs. 0.00</strong></div>
        <div><span>IGST</span><strong id="igst">Rs. 0.00</strong></div>
        <div><span>Round Off</span><strong id="roundOff">Rs. 0.00</strong></div>
        <div class="grand"><span>Grand Total</span><strong id="grandTotal">Rs. 0.00</strong></div>
      </div>
    </div>
  </div>
  <button class="btn btn-gradient btn-lg mt-4"><i class="bi bi-check2-circle"></i> Save Invoice</button>
</form>
<script>window.companyState = <?= json_encode($settings['state'] ?? 'Maharashtra') ?>;</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
