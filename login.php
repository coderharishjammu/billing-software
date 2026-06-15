<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) {
    redirect('/admin/dashboard.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (login_user($pdo, trim($_POST['email'] ?? ''), $_POST['password'] ?? '')) {
        redirect('/admin/dashboard.php');
    }
    flash('danger', 'Invalid email or password.');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login | <?= APP_NAME ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
  <form class="login-card" method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="brand justify-content-center mb-3"><span class="brand-mark">N</span><div><strong>NIVA</strong><small>Billing Suite</small></div></div>
    <h2>Admin Login</h2>
    <?php foreach (pull_flash() as $msg): ?><div class="alert alert-danger"><?= e($msg['message']) ?></div><?php endforeach; ?>
    <label>Email</label>
    <input class="form-control mb-3" type="email" name="email" value="admin@niva.local" required>
    <label>Password</label>
    <input class="form-control mb-4" type="password" name="password" value="admin123" required>
    <button class="btn btn-gradient w-100">Login</button>
  </form>
</body>
</html>
