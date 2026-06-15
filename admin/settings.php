<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'settings';
$pageTitle = 'Settings';
$settings = setting($pdo);
if (isset($_GET['backup'])) {
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="niva-backup-' . date('Ymd-His') . '.sql"');
    foreach (['customers','products','suppliers','purchases','purchase_items','expenses','payments','invoices','invoice_items','settings','activity_logs','users'] as $table) {
        echo "-- $table\n";
        foreach ($pdo->query("SELECT * FROM `$table`") as $row) {
            $cols = array_map(fn($c) => "`$c`", array_keys($row));
            $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($row));
            echo "INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n";
        }
    }
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    ensure_upload_dir();
    $logo = $settings['logo'] ?? null;
    if (!empty($_FILES['logo']['name']) && is_uploaded_file($_FILES['logo']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['png','jpg','jpeg','webp'], true)) {
            $logo = 'logo-' . time() . '.' . $ext;
            move_uploaded_file($_FILES['logo']['tmp_name'], UPLOAD_DIR . $logo);
        }
    }
    $stmt = $pdo->prepare('UPDATE settings SET company_name=?, gst_number=?, address=?, phone=?, email=?, state=?, logo=?, terms=?, bank_details=?, upi_id=?, monthly_target=? WHERE id=?');
    $stmt->execute([$_POST['company_name'], $_POST['gst_number'], $_POST['address'], $_POST['phone'], $_POST['email'], $_POST['state'], $logo, $_POST['terms'], $_POST['bank_details'], trim($_POST['upi_id'] ?? ''), (float)($_POST['monthly_target'] ?? 0), $settings['id']]);
    log_activity($pdo, 'update', 'settings', (int)$settings['id'], 'Company settings updated');
    flash('success', 'Settings updated.');
    redirect('/admin/settings.php');
}
include __DIR__ . '/../includes/header.php';
?>
<form class="panel" method="post" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <div class="row g-3">
    <div class="col-md-6"><label>Company Name</label><input class="form-control" name="company_name" value="<?= e($settings['company_name'] ?? '') ?>" required></div>
    <div class="col-md-3"><label>GST Number</label><input class="form-control" name="gst_number" value="<?= e($settings['gst_number'] ?? '') ?>" required></div>
    <div class="col-md-3"><label>State</label><input class="form-control" name="state" value="<?= e($settings['state'] ?? '') ?>" required></div>
    <div class="col-md-4"><label>Phone</label><input class="form-control" name="phone" value="<?= e($settings['phone'] ?? '') ?>"></div>
    <div class="col-md-4"><label>Email</label><input class="form-control" type="email" name="email" value="<?= e($settings['email'] ?? '') ?>"></div>
    <div class="col-md-4"><label>Logo</label><input class="form-control" type="file" name="logo" accept="image/*"></div>
    <div class="col-md-6"><label>UPI ID for Invoice QR</label><input class="form-control" name="upi_id" placeholder="example@upi" value="<?= e($settings['upi_id'] ?? '') ?>"></div>
    <div class="col-md-6"><label>Monthly Sales Target</label><input class="form-control" type="number" step="0.01" name="monthly_target" value="<?= e((string)($settings['monthly_target'] ?? '0')) ?>"></div>
    <div class="col-12"><label>Address</label><textarea class="form-control" name="address" rows="3"><?= e($settings['address'] ?? '') ?></textarea></div>
    <div class="col-md-6"><label>Terms</label><textarea class="form-control" name="terms" rows="5"><?= e($settings['terms'] ?? '') ?></textarea></div>
    <div class="col-md-6"><label>Bank Details</label><textarea class="form-control" name="bank_details" rows="5"><?= e($settings['bank_details'] ?? '') ?></textarea></div>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-gradient">Save Settings</button><a class="btn btn-outline-secondary" href="?backup=1"><i class="bi bi-database-down"></i> Backup Database</a></div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
