<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Invalid CSRF token');
    }
}

function money(float $value): string
{
    return 'Rs. ' . number_format($value, 2);
}

function redirect(string $path): never
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function setting(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM settings ORDER BY id LIMIT 1')->fetch() ?: [];
}

function next_invoice_no(PDO $pdo): string
{
    $year = date('Y');
    $stmt = $pdo->prepare("SELECT invoice_no FROM invoices WHERE invoice_no LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute(["NIVA-$year-%"]);
    $last = $stmt->fetchColumn();
    $num = $last ? ((int)substr((string)$last, -3) + 1) : 1;
    return 'NIVA-' . $year . '-' . str_pad((string)$num, 3, '0', STR_PAD_LEFT);
}

function invoice_summary(array $invoice, array $items): string
{
    $names = array_slice(array_column($items, 'product_name'), 0, 3);
    return 'Invoice ' . $invoice['invoice_no'] . ' includes ' . count($items) . ' item(s): ' . implode(', ', $names) . '. Grand total ' . money((float)$invoice['grand_total']) . '.';
}

function ensure_upload_dir(): void
{
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }
}

function invoice_template_options(): array
{
    return [
        'corporate-blue' => 'Corporate Blue',
        'minimal-white' => 'Minimal White',
        'modern-dark' => 'Modern Dark',
        'premium-gold' => 'Premium Gold',
    ];
}

function log_activity(PDO $pdo, string $action, string $entity, int $entityId = 0, string $details = ''): void
{
    try {
        $user = current_user();
        $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, entity, entity_id, details, ip_address) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$user['id'] ?? null, $action, $entity, $entityId ?: null, $details, $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Throwable $e) {
        // Activity logging must never block billing work.
    }
}

function refresh_invoice_payment(PDO $pdo, int $invoiceId): void
{
    $stmt = $pdo->prepare('SELECT grand_total FROM invoices WHERE id=?');
    $stmt->execute([$invoiceId]);
    $grand = (float)$stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM payments WHERE invoice_id=?');
    $stmt->execute([$invoiceId]);
    $paid = (float)$stmt->fetchColumn();
    $due = max(0, $grand - $paid);
    $status = $paid <= 0 ? 'unpaid' : ($due > 0 ? 'partial' : 'paid');
    $stmt = $pdo->prepare('UPDATE invoices SET paid_amount=?, due_amount=?, payment_status=? WHERE id=?');
    $stmt->execute([$paid, $due, $status, $invoiceId]);
}

function payment_badge(string $status): string
{
    return ['paid' => 'success', 'partial' => 'warning', 'unpaid' => 'danger'][$status] ?? 'secondary';
}
