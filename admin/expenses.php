<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'expenses';
$pageTitle = 'Expenses';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['delete'])) {
        $stmt = $pdo->prepare('DELETE FROM expenses WHERE id=?');
        $stmt->execute([$id]);
        log_activity($pdo, 'delete', 'expense', $id, 'Expense deleted');
        flash('success', 'Expense deleted.');
    } else {
        $data = [$_POST['expense_date'], trim($_POST['category']), trim($_POST['title']), (float)$_POST['amount'], trim($_POST['payment_mode']), trim($_POST['notes'])];
        if ($id) {
            $stmt = $pdo->prepare('UPDATE expenses SET expense_date=?, category=?, title=?, amount=?, payment_mode=?, notes=? WHERE id=?');
            $stmt->execute([...$data, $id]);
            log_activity($pdo, 'update', 'expense', $id, 'Expense updated');
            flash('success', 'Expense updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO expenses (expense_date,category,title,amount,payment_mode,notes) VALUES (?,?,?,?,?,?)');
            $stmt->execute($data);
            log_activity($pdo, 'create', 'expense', (int)$pdo->lastInsertId(), 'Expense added');
            flash('success', 'Expense added.');
        }
    }
    redirect('/admin/expenses.php');
}
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM expenses WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$stmt = $pdo->prepare('SELECT * FROM expenses WHERE expense_date BETWEEN ? AND ? ORDER BY expense_date DESC, id DESC');
$stmt->execute([$from, $to]);
$expenses = $stmt->fetchAll();
$total = array_sum(array_column($expenses, 'amount'));
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4">
    <form class="panel" method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="panel-title"><?= $edit ? 'Edit Expense' : 'Add Expense' ?></div>
      <input class="form-control mb-3" type="date" name="expense_date" value="<?= e($edit['expense_date'] ?? date('Y-m-d')) ?>" required>
      <select class="form-select mb-3" name="category" required>
        <?php foreach (['Rent','Salary','Electricity','Transport','Packing','Marketing','Office','Other'] as $cat): ?><option <?= (($edit['category'] ?? '') === $cat) ? 'selected' : '' ?>><?= e($cat) ?></option><?php endforeach; ?>
      </select>
      <input class="form-control mb-3" name="title" placeholder="Expense title" value="<?= e($edit['title'] ?? '') ?>" required>
      <input class="form-control mb-3" type="number" step="0.01" name="amount" placeholder="Amount" value="<?= e((string)($edit['amount'] ?? '')) ?>" required>
      <input class="form-control mb-3" name="payment_mode" placeholder="Cash / UPI / Bank" value="<?= e($edit['payment_mode'] ?? '') ?>">
      <textarea class="form-control mb-3" name="notes" rows="3" placeholder="Notes"><?= e($edit['notes'] ?? '') ?></textarea>
      <button class="btn btn-gradient w-100"><?= $edit ? 'Update' : 'Save' ?> Expense</button>
    </form>
  </div>
  <div class="col-lg-8">
    <form class="panel mb-4" method="get"><div class="row g-3 align-items-end"><div class="col-md-4"><label>From</label><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div><div class="col-md-4"><label>To</label><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div><div class="col-md-4 d-grid"><button class="btn btn-gradient">Filter</button></div></div></form>
    <div class="panel"><div class="panel-title">Expense List - Total <?= money((float)$total) ?></div>
      <div class="table-responsive"><table class="table data-table align-middle"><thead><tr><th>Date</th><th>Category</th><th>Title</th><th>Mode</th><th>Amount</th><th></th></tr></thead><tbody>
      <?php foreach ($expenses as $x): ?><tr><td><?= e($x['expense_date']) ?></td><td><?= e($x['category']) ?></td><td><?= e($x['title']) ?></td><td><?= e($x['payment_mode']) ?></td><td><?= money((float)$x['amount']) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$x['id'] ?>"><i class="bi bi-pencil"></i></a><form class="d-inline" method="post" onsubmit="return confirm('Delete expense?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button name="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
