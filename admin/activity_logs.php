<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$active = 'activity';
$pageTitle = 'Activity Logs';
$logs = $pdo->query("SELECT l.*, u.name user_name FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 500")->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="panel">
  <div class="panel-title">Recent System Activity</div>
  <div class="table-responsive"><table class="table data-table align-middle">
    <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th></tr></thead><tbody>
    <?php foreach ($logs as $log): ?><tr><td><?= e($log['created_at']) ?></td><td><?= e($log['user_name'] ?? 'System') ?></td><td><span class="badge text-bg-primary"><?= e($log['action']) ?></span></td><td><?= e($log['entity']) ?> #<?= e((string)$log['entity_id']) ?></td><td><?= e($log['details']) ?></td><td><?= e($log['ip_address']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
