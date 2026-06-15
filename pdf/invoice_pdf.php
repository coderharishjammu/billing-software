<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$stmt = $pdo->prepare('SELECT i.*, c.name customer, c.gst_number customer_gst, c.address customer_address, c.phone customer_phone, c.state customer_state FROM invoices i JOIN customers c ON c.id=i.customer_id WHERE i.id=?');
$stmt->execute([(int)$_GET['id']]);
$invoice = $stmt->fetch();
if (!$invoice) { exit('Invoice not found'); }
$stmt = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id=?');
$stmt->execute([(int)$invoice['id']]);
$items = $stmt->fetchAll();
$settings = setting($pdo);

ob_start();
?>
<!doctype html><html><head><meta charset="utf-8"><style>
@page{margin:18px}body{font-family:DejaVu Sans,Arial,sans-serif;font-size:11px;color:#111827}.invoice-page{border:1px solid #e5e7eb}.invoice-ribbon{height:8px;background:#1d4ed8}.premium-gold .invoice-ribbon{background:#b88a22}.modern-dark{background:#111827;color:#f9fafb}.modern-dark .invoice-ribbon{background:#38bdf8}.invoice-top{padding:22px 24px 16px;background:#f8fafc}.company-block{width:58%;float:left}.invoice-title-block{width:38%;float:right;text-align:right}.invoice-top:after,.invoice-info-grid:after,.invoice-bottom:after{content:"";display:block;clear:both}.invoice-logo{max-height:62px;max-width:145px;margin-bottom:8px}.invoice-logo-placeholder{width:54px;height:54px;background:#1d4ed8;color:#fff;text-align:center;line-height:54px;font-size:25px;font-weight:bold;margin-bottom:8px}.invoice-top h2{font-size:22px;margin:0 0 6px}.invoice-top p{margin:2px 0}.invoice-title-block span{background:#1d4ed8;color:#fff;padding:5px 8px;border-radius:14px;font-size:9px;font-weight:bold}.premium-gold .invoice-title-block span,.premium-gold .invoice-logo-placeholder{background:#b88a22}.modern-dark .invoice-title-block span,.modern-dark .invoice-logo-placeholder{background:#38bdf8;color:#111827}.invoice-title-block h1{font-size:26px;margin:10px 0 3px}.invoice-title-block p{font-size:16px;font-weight:bold}.barcode{display:inline-block;margin-top:7px;font-family:monospace;letter-spacing:2px;border-top:20px repeating-linear-gradient(90deg,#111 0 2px,#fff 2px 4px);padding-top:4px;font-size:9px}.invoice-info-grid{padding:16px 24px}.info-box{float:left;width:31%;min-height:118px;border:1px solid #e5e7eb;padding:10px;margin-right:2%;background:#fff}.modern-dark .info-box{background:#172033;border-color:#334155}.info-box span{display:block;color:#1d4ed8;font-weight:bold;font-size:10px;text-transform:uppercase;margin-bottom:5px}.premium-gold .info-box span{color:#b88a22}.modern-dark .info-box span{color:#38bdf8}.info-box h3{font-size:15px;margin:0 0 6px}.info-box p{margin:2px 0}.meta-row{border-bottom:1px dashed #d8dee8;padding:5px 0}.meta-row b{font-weight:normal}.meta-row strong{float:right}.qr-code{width:58px;height:58px;border:3px solid #1d4ed8;text-align:center;line-height:58px;font-weight:bold}.premium-gold .qr-code{border-color:#b88a22}.modern-dark .qr-code{border-color:#38bdf8}.qr-code i{display:none}.invoice-lines{width:calc(100% - 48px);margin:0 24px;border-collapse:collapse}.invoice-lines th{background:#1d4ed8;color:#fff;font-size:10px}.premium-gold .invoice-lines th{background:#b88a22}.modern-dark .invoice-lines th{background:#38bdf8;color:#111827}.invoice-lines th,.invoice-lines td{border:1px solid #d1d5db;padding:7px;text-align:left}.invoice-bottom{padding:16px 24px}.invoice-notes{float:left;width:57%;border:1px solid #e5e7eb;padding:10px}.invoice-notes h4{font-size:11px;margin:9px 0 4px;color:#1d4ed8}.premium-gold .invoice-notes h4{color:#b88a22}.modern-dark .invoice-notes h4{color:#38bdf8}.invoice-notes p{margin:0}.invoice-totals{float:right;width:36%;border:1px solid #e5e7eb}.invoice-totals div{padding:7px 9px;border-bottom:1px solid #e5e7eb}.invoice-totals span{display:inline-block;width:48%}.invoice-totals b{float:right}.invoice-totals .grand{background:#1d4ed8;color:#fff;font-size:14px}.premium-gold .invoice-totals .grand{background:#b88a22}.modern-dark .invoice-totals .grand{background:#38bdf8;color:#111827}.invoice-footer{margin:8px 24px 24px;padding-top:30px}.invoice-footer span{color:#64748b}.invoice-footer strong{float:right;border-top:1px solid currentColor;padding-top:8px;width:170px;text-align:center}
</style></head><body>
<?php include __DIR__ . '/../templates/invoice_template.php'; ?>
</body></html>
<?php
$html = ob_get_clean();
$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    header('Content-Type: text/html');
    echo $html . '<p style="color:red">Install DomPDF first: composer install</p>';
    exit;
}
require $autoload;
$dompdf = new Dompdf\Dompdf(['isRemoteEnabled' => true]);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream($invoice['invoice_no'] . '.pdf', ['Attachment' => true]);
