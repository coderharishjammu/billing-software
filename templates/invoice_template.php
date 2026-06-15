<?php
$settings = $settings ?? setting($pdo);
$tpl = $invoice['template'] ?? 'corporate-blue';
$themes = [
    'corporate-blue' => ['#1d4ed8', '#e0f2fe', 'CORPORATE BLUE'],
    'minimal-white' => ['#111827', '#f8fafc', 'MINIMAL WHITE'],
    'modern-dark' => ['#38bdf8', '#111827', 'MODERN DARK'],
    'premium-gold' => ['#b88a22', '#fff7ed', 'PREMIUM GOLD'],
];
[$accent, $soft, $templateName] = $themes[$tpl] ?? $themes['corporate-blue'];
$taxTotal = (float)$invoice['cgst'] + (float)$invoice['sgst'] + (float)$invoice['igst'];
$upiId = trim((string)($settings['upi_id'] ?? ''));
$dueAmount = (float)($invoice['due_amount'] ?? $invoice['grand_total']);
$upiUrl = $upiId !== '' ? 'upi://pay?pa=' . rawurlencode($upiId) . '&pn=' . rawurlencode($settings['company_name'] ?? 'NIVA ENTERPRISES') . '&am=' . rawurlencode((string)$dueAmount) . '&cu=INR&tn=' . rawurlencode($invoice['invoice_no']) : '';
$qrUrl = $upiUrl !== '' ? 'https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=' . rawurlencode($upiUrl) : '';
?>
<section class="invoice-page <?= e($tpl) ?>">
  <div class="invoice-ribbon"></div>
  <div class="invoice-top">
    <div class="company-block">
      <?php if (!empty($settings['logo'])): ?>
        <img class="invoice-logo" src="<?= e(BASE_URL . '/uploads/' . $settings['logo']) ?>" alt="Logo">
      <?php else: ?>
        <div class="invoice-logo-placeholder">N</div>
      <?php endif; ?>
      <div>
        <h2><?= e($settings['company_name'] ?? 'NIVA ENTERPRISES') ?></h2>
        <p><?= nl2br(e($settings['address'] ?? '')) ?></p>
        <p class="mini-line">GSTIN <?= e($settings['gst_number'] ?? '') ?> | <?= e($settings['phone'] ?? '') ?> | <?= e($settings['email'] ?? '') ?></p>
      </div>
    </div>
    <div class="invoice-title-block">
      <span><?= e($templateName) ?></span>
      <h1>TAX INVOICE</h1>
      <p><?= e($invoice['invoice_no']) ?></p>
      <div class="barcode"><?= e($invoice['invoice_no']) ?></div>
    </div>
  </div>

  <div class="invoice-info-grid">
    <div class="info-box">
      <span>Bill To</span>
      <h3><?= e($invoice['customer']) ?></h3>
      <p><?= nl2br(e($invoice['customer_address'] ?? '')) ?></p>
      <p>GSTIN: <?= e($invoice['customer_gst'] ?? 'Unregistered') ?></p>
      <p>Phone: <?= e($invoice['customer_phone'] ?? '') ?></p>
    </div>
    <div class="info-box">
      <span>Invoice Details</span>
      <div class="meta-row"><b>Date</b><strong><?= e($invoice['invoice_date']) ?></strong></div>
      <div class="meta-row"><b>Place of Supply</b><strong><?= e($invoice['customer_state'] ?? '') ?></strong></div>
      <div class="meta-row"><b>Total GST</b><strong><?= money($taxTotal) ?></strong></div>
      <div class="meta-row"><b>Amount Due</b><strong><?= money($dueAmount) ?></strong></div>
    </div>
    <div class="info-box qr-box">
      <span>Quick Pay / Verify</span>
      <?php if ($qrUrl): ?>
        <img class="upi-qr" src="<?= e($qrUrl) ?>" alt="UPI QR">
        <p>Scan to pay <?= money($dueAmount) ?> to <?= e($upiId) ?></p>
      <?php else: ?>
        <div class="qr-code"><i></i><i></i><i></i><i></i><strong><?= e(substr($invoice['invoice_no'], -7)) ?></strong></div>
        <p><?= e(invoice_summary($invoice, $items)) ?></p>
      <?php endif; ?>
    </div>
  </div>

  <table class="invoice-lines">
    <thead>
      <tr><th>#</th><th>Product / Service</th><th>HSN</th><th>Qty</th><th>Rate</th><th>GST</th><th>Taxable</th><th>Total</th></tr>
    </thead>
    <tbody>
    <?php foreach ($items as $idx => $item): ?>
      <tr>
        <td><?= $idx + 1 ?></td>
        <td><strong><?= e($item['product_name']) ?></strong></td>
        <td><?= e($item['hsn_code']) ?></td>
        <td><?= (float)$item['qty'] ?></td>
        <td><?= money((float)$item['rate']) ?></td>
        <td><?= (float)$item['gst_percent'] ?>%</td>
        <td><?= money((float)$item['taxable']) ?></td>
        <td><strong><?= money((float)$item['total']) ?></strong></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="invoice-bottom">
    <div class="invoice-notes">
      <h4>Notes</h4>
      <p><?= nl2br(e($invoice['notes'] ?: 'Thank you for your business.')) ?></p>
      <h4>Terms & Conditions</h4>
      <p><?= nl2br(e($invoice['terms'] ?? '')) ?></p>
      <h4>Bank Details</h4>
      <p><?= nl2br(e($settings['bank_details'] ?? '')) ?></p>
    </div>
    <div class="invoice-totals">
      <div><span>Subtotal</span><b><?= money((float)$invoice['subtotal']) ?></b></div>
      <div><span>CGST</span><b><?= money((float)$invoice['cgst']) ?></b></div>
      <div><span>SGST</span><b><?= money((float)$invoice['sgst']) ?></b></div>
      <div><span>IGST</span><b><?= money((float)$invoice['igst']) ?></b></div>
      <div><span>Round Off</span><b><?= money((float)$invoice['round_off']) ?></b></div>
      <div class="grand"><span>Grand Total</span><b><?= money((float)$invoice['grand_total']) ?></b></div>
      <div><span>Paid</span><b><?= money((float)($invoice['paid_amount'] ?? 0)) ?></b></div>
      <div><span>Due</span><b><?= money($dueAmount) ?></b></div>
    </div>
  </div>

  <div class="invoice-footer">
    <span>Computer generated invoice</span>
    <strong>Authorized Signatory</strong>
  </div>
</section>
<style>.invoice-page{--accent:<?= $accent ?>;--soft:<?= $soft ?>;}</style>
