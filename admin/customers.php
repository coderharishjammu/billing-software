<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'customers';
$pageTitle = 'Customers';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['delete'])) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM invoices WHERE customer_id=?');
        $stmt->execute([$id]);
        if ((int)$stmt->fetchColumn() > 0) {
            flash('danger', 'This customer has invoice history, so it cannot be deleted. Edit the details if needed.');
        } else {
            $stmt = $pdo->prepare('DELETE FROM customers WHERE id=?');
            $stmt->execute([$id]);
            log_activity($pdo, 'delete', 'customer', $id, 'Customer deleted');
            flash('success', 'Customer deleted.');
        }
    } else {
        $data = [trim($_POST['name']), trim($_POST['gst_number']), trim($_POST['phone']), trim($_POST['email']), trim($_POST['address']), trim($_POST['state'])];
        if ($id) {
            $stmt = $pdo->prepare('UPDATE customers SET name=?, gst_number=?, phone=?, email=?, address=?, state=? WHERE id=?');
            $stmt->execute([...$data, $id]);
            log_activity($pdo, 'update', 'customer', $id, 'Customer updated');
            flash('success', 'Customer updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO customers (name,gst_number,phone,email,address,state) VALUES (?,?,?,?,?,?)');
            $stmt->execute($data);
            log_activity($pdo, 'create', 'customer', (int)$pdo->lastInsertId(), 'Customer added');
            flash('success', 'Customer added.');
        }
    }
    redirect('/admin/customers.php');
}
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}
$customers = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM invoices i WHERE i.customer_id=c.id) invoice_count FROM customers c ORDER BY c.id DESC')->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4">
    <form class="panel" method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="panel-title"><?= $edit ? 'Edit Customer' : 'Add Customer' ?></div>
      <input class="form-control mb-3" name="name" placeholder="Customer name" value="<?= e($edit['name'] ?? '') ?>" required>
      <input class="form-control mb-3" name="gst_number" placeholder="GST number" value="<?= e($edit['gst_number'] ?? '') ?>">
      <input class="form-control mb-3" name="phone" placeholder="Phone" value="<?= e($edit['phone'] ?? '') ?>">
      <input class="form-control mb-3" type="email" name="email" placeholder="Email" value="<?= e($edit['email'] ?? '') ?>">
      <input class="form-control mb-3" name="state" placeholder="State" value="<?= e($edit['state'] ?? 'Maharashtra') ?>">
      <textarea class="form-control mb-3" name="address" placeholder="Address" rows="4"><?= e($edit['address'] ?? '') ?></textarea>
      <button class="btn btn-gradient w-100"><?= $edit ? 'Update' : 'Save' ?> Customer</button>
    </form>
  </div>
  <div class="col-lg-8">
    <div class="panel">
      <div class="panel-title">Customer Records</div>
      <div class="table-responsive">
        <table class="table data-table align-middle">
          <thead><tr><th>Name</th><th>GST</th><th>Phone</th><th>State</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($customers as $c): ?>
            <tr>
              <td><?= e($c['name']) ?><?php if ((int)$c['invoice_count'] > 0): ?><small class="d-block text-muted"><?= (int)$c['invoice_count'] ?> invoice(s)</small><?php endif; ?></td><td><?= e($c['gst_number']) ?></td><td><?= e($c['phone']) ?></td><td><?= e($c['state']) ?></td>
              <td class="text-end">
                <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$c['id'] ?>"><i class="bi bi-pencil"></i></a>
                <form class="d-inline" method="post" onsubmit="return confirm('Delete customer?')">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button name="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
