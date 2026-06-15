<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$stmt = $pdo->prepare('SELECT * FROM invoices WHERE id=?');
$stmt->execute([(int)$_GET['id']]);
$old = $stmt->fetch();
if (!$old) { redirect('/admin/invoices.php'); }
$stmt = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id=?');
$stmt->execute([(int)$old['id']]);
$items = $stmt->fetchAll();
$pdo->beginTransaction();
try {
    foreach ($items as $item) {
        $stock = $pdo->prepare('SELECT stock_qty FROM products WHERE id=? FOR UPDATE');
        $stock->execute([(int)$item['product_id']]);
        if ((float)$stock->fetchColumn() < (float)$item['qty']) {
            throw new RuntimeException('Insufficient stock to duplicate invoice.');
        }
    }
    $stmt = $pdo->prepare('INSERT INTO invoices (invoice_no,customer_id,invoice_date,template,subtotal,cgst,sgst,igst,round_off,grand_total,profit,notes,terms) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([next_invoice_no($pdo), $old['customer_id'], date('Y-m-d'), $old['template'], $old['subtotal'], $old['cgst'], $old['sgst'], $old['igst'], $old['round_off'], $old['grand_total'], $old['profit'], $old['notes'], $old['terms']]);
    $newId = (int)$pdo->lastInsertId();
    $copy = $pdo->prepare('INSERT INTO invoice_items (invoice_id,product_id,product_name,hsn_code,qty,rate,gst_percent,taxable,cgst,sgst,igst,total) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
    $deduct = $pdo->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id=?');
    foreach ($items as $item) {
        $copy->execute([$newId, $item['product_id'], $item['product_name'], $item['hsn_code'], $item['qty'], $item['rate'], $item['gst_percent'], $item['taxable'], $item['cgst'], $item['sgst'], $item['igst'], $item['total']]);
        $deduct->execute([$item['qty'], $item['product_id']]);
    }
    $pdo->commit();
    flash('success', 'Invoice duplicated and stock deducted.');
    redirect('/admin/invoice_view.php?id=' . $newId);
} catch (Throwable $e) {
    $pdo->rollBack();
    flash('danger', $e->getMessage());
    redirect('/admin/invoices.php');
}
