<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'products';
$pageTitle = 'Products';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['delete'])) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM invoice_items WHERE product_id=?');
        $stmt->execute([$id]);
        if ((int)$stmt->fetchColumn() > 0) {
            flash('danger', 'This product is already used in invoices, so it cannot be deleted. Set stock to 0 or rename it instead.');
        } else {
            $stmt = $pdo->prepare('DELETE FROM products WHERE id=?');
            $stmt->execute([$id]);
            log_activity($pdo, 'delete', 'product', $id, 'Product deleted');
            flash('success', 'Product deleted.');
        }
    } else {
        $data = [trim($_POST['name']), trim($_POST['hsn_code']), (float)$_POST['gst_percent'], (float)$_POST['price'], (float)$_POST['cost_price'], (int)$_POST['stock_qty']];
        if ($id) {
            $stmt = $pdo->prepare('UPDATE products SET name=?, hsn_code=?, gst_percent=?, price=?, cost_price=?, stock_qty=? WHERE id=?');
            $stmt->execute([...$data, $id]);
            log_activity($pdo, 'update', 'product', $id, 'Product updated');
            flash('success', 'Product updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (name,hsn_code,gst_percent,price,cost_price,stock_qty) VALUES (?,?,?,?,?,?)');
            $stmt->execute($data);
            log_activity($pdo, 'create', 'product', (int)$pdo->lastInsertId(), 'Product added');
            flash('success', 'Product added.');
        }
    }
    redirect('/admin/products.php');
}
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}
$products = $pdo->query('SELECT p.*, (SELECT COUNT(*) FROM invoice_items ii WHERE ii.product_id=p.id) invoice_count FROM products p ORDER BY p.id DESC')->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4">
    <form class="panel" method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="panel-title"><?= $edit ? 'Edit Product' : 'Add Product' ?></div>
      <input class="form-control mb-3" name="name" placeholder="Product name" value="<?= e($edit['name'] ?? '') ?>" required>
      <input class="form-control mb-3" name="hsn_code" placeholder="HSN code" value="<?= e($edit['hsn_code'] ?? '') ?>" required>
      <input class="form-control mb-3" type="number" step="0.01" name="gst_percent" placeholder="GST %" value="<?= e((string)($edit['gst_percent'] ?? '18')) ?>" required>
      <input class="form-control mb-3" type="number" step="0.01" name="price" placeholder="Sale price" value="<?= e((string)($edit['price'] ?? '')) ?>" required>
      <input class="form-control mb-3" type="number" step="0.01" name="cost_price" placeholder="Cost price" value="<?= e((string)($edit['cost_price'] ?? '')) ?>">
      <input class="form-control mb-3" type="number" name="stock_qty" placeholder="Stock quantity" value="<?= e((string)($edit['stock_qty'] ?? '0')) ?>">
      <button class="btn btn-gradient w-100"><?= $edit ? 'Update' : 'Save' ?> Product</button>
    </form>
  </div>
  <div class="col-lg-8"><div class="panel"><div class="panel-title">Product Inventory</div>
    <div class="table-responsive"><table class="table data-table align-middle">
      <thead><tr><th>Name</th><th>HSN</th><th>GST</th><th>Price</th><th>Stock</th><th></th></tr></thead><tbody>
      <?php foreach ($products as $p): ?><tr>
        <td><?= e($p['name']) ?><?php if ((int)$p['invoice_count'] > 0): ?><small class="d-block text-muted">Used in <?= (int)$p['invoice_count'] ?> invoice item(s)</small><?php endif; ?></td><td><?= e($p['hsn_code']) ?></td><td><?= e($p['gst_percent']) ?>%</td><td><?= money((float)$p['price']) ?></td><td><span class="badge text-bg-<?= $p['stock_qty'] < 5 ? 'danger' : 'success' ?>"><?= (int)$p['stock_qty'] ?></span></td>
        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$p['id'] ?>"><i class="bi bi-pencil"></i></a>
          <form class="d-inline" method="post" onsubmit="return confirm('Delete product?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button name="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
        </td>
      </tr><?php endforeach; ?>
      </tbody></table></div>
  </div></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
