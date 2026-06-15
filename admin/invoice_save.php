<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
verify_csrf();

$pdo->beginTransaction();
try {
    $customerId = (int)$_POST['customer_id'];
    $stmt = $pdo->prepare('SELECT state FROM customers WHERE id=?');
    $stmt->execute([$customerId]);
    $customer = $stmt->fetch();
    $settings = setting($pdo);
    $sameState = strcasecmp((string)($customer['state'] ?? ''), (string)($settings['state'] ?? '')) === 0;
    $taxMode = $_POST['tax_mode'] ?? 'exclusive';
    if (!in_array($taxMode, ['exclusive', 'inclusive', 'none'], true)) {
        $taxMode = 'exclusive';
    }
    $subtotal = $cgst = $sgst = $igst = $profit = 0.0;
    $items = [];
    foreach ($_POST['product_id'] as $idx => $productId) {
        $productId = (int)$productId;
        $qty = (float)$_POST['qty'][$idx];
        $rate = (float)$_POST['rate'][$idx];
        $gst = $taxMode === 'none' ? 0.0 : (float)$_POST['gst_percent'][$idx];
        if ($productId <= 0 || $qty <= 0) {
            continue;
        }
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id=? FOR UPDATE');
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        if (!$product || (float)$product['stock_qty'] < $qty) {
            throw new RuntimeException('Insufficient stock for selected product.');
        }
        $gross = $qty * $rate;
        if ($taxMode === 'inclusive' && $gst > 0) {
            $taxable = $gross / (1 + ($gst / 100));
            $tax = $gross - $taxable;
            $lineTotal = $gross;
        } elseif ($taxMode === 'none') {
            $taxable = $gross;
            $tax = 0.0;
            $lineTotal = $gross;
        } else {
            $taxable = $gross;
            $tax = $taxable * $gst / 100;
            $lineTotal = $taxable + $tax;
        }
        $itemCgst = $sameState ? $tax / 2 : 0;
        $itemSgst = $sameState ? $tax / 2 : 0;
        $itemIgst = $sameState ? 0 : $tax;
        $subtotal += $taxable;
        $cgst += $itemCgst;
        $sgst += $itemSgst;
        $igst += $itemIgst;
        $netRate = $qty > 0 ? $taxable / $qty : $rate;
        $profit += ($netRate - (float)$product['cost_price']) * $qty;
        $items[] = [$productId, $product['name'], $product['hsn_code'], $qty, $rate, $gst, $taxable, $itemCgst, $itemSgst, $itemIgst, $lineTotal];
    }
    if (!$items) {
        throw new RuntimeException('Add at least one invoice item.');
    }
    $totalBeforeRound = $subtotal + $cgst + $sgst + $igst;
    $grand = round($totalBeforeRound);
    $roundOff = $grand - $totalBeforeRound;
    $invoiceNo = $_POST['invoice_no'] ?: next_invoice_no($pdo);
    $stmt = $pdo->prepare('INSERT INTO invoices (invoice_no,customer_id,invoice_date,template,subtotal,cgst,sgst,igst,round_off,grand_total,profit,paid_amount,due_amount,payment_status,notes,terms) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$invoiceNo, $customerId, $_POST['invoice_date'], $_POST['template'], $subtotal, $cgst, $sgst, $igst, $roundOff, $grand, $profit, 0, $grand, 'unpaid', trim($_POST['notes'] ?? ''), trim($_POST['terms'] ?? '')]);
    $invoiceId = (int)$pdo->lastInsertId();
    $itemStmt = $pdo->prepare('INSERT INTO invoice_items (invoice_id,product_id,product_name,hsn_code,qty,rate,gst_percent,taxable,cgst,sgst,igst,total) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
    $stockStmt = $pdo->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id=?');
    foreach ($items as $item) {
        $itemStmt->execute([$invoiceId, ...$item]);
        $stockStmt->execute([$item[3], $item[0]]);
    }
    $pdo->commit();
    log_activity($pdo, 'create', 'invoice', $invoiceId, 'Invoice saved');
    flash('success', 'Invoice saved and stock deducted.');
    redirect('/admin/invoice_view.php?id=' . $invoiceId);
} catch (Throwable $e) {
    $pdo->rollBack();
    flash('danger', $e->getMessage());
    redirect('/admin/invoice_form.php');
}
