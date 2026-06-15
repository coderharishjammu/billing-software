<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$stmt = $pdo->prepare("SELECT i.invoice_date,i.invoice_no,c.name customer,i.subtotal,i.cgst,i.sgst,i.igst,i.round_off,i.grand_total,i.profit,(SELECT COALESCE(SUM(ii.qty*p.cost_price),0) FROM invoice_items ii JOIN products p ON p.id=ii.product_id WHERE ii.invoice_id=i.id) cost_total FROM invoices i JOIN customers c ON c.id=i.customer_id WHERE i.invoice_date BETWEEN ? AND ? ORDER BY i.invoice_date DESC");
$stmt->execute([$from, $to]);
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="niva-report-' . $from . '-to-' . $to . '.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Date','Invoice No','Customer','Net Sales without GST','CGST','SGST','IGST','Round Off','Grand Total with GST','Total Spend','Profit without GST','Margin with GST']);
foreach ($stmt as $row) {
    $gst = (float)$row['cgst'] + (float)$row['sgst'] + (float)$row['igst'];
    fputcsv($out, [$row['invoice_date'], $row['invoice_no'], $row['customer'], $row['subtotal'], $row['cgst'], $row['sgst'], $row['igst'], $row['round_off'], $row['grand_total'], $row['cost_total'], $row['profit'], (float)$row['profit'] + $gst]);
}
fclose($out);
