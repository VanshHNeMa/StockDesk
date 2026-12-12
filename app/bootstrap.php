<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';

const MIN_PASSWORD_LENGTH = 6;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('stock_system_session');
    session_set_cookie_params([
        'httponly' => true, 'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Lax', 'path' => '/',
    ]);
    session_start();
}

function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $page = 'dashboard'): never { header('Location: index.php?page=' . rawurlencode($page)); exit; }
function current_user(): ?array {
    static $synced = false;
    if (!$synced && !empty($_SESSION['user']['user_id'])) {
        $synced = true;
        global $pdo;
        $stmt = $pdo->prepare('SELECT user_id, full_name, email, role, status FROM users WHERE user_id = ? LIMIT 1');
        $stmt->execute([(int)$_SESSION['user']['user_id']]);
        $fresh = $stmt->fetch();
        if (!$fresh || $fresh['status'] !== 'active') {
            $_SESSION = [];
            return null;
        }
        $_SESSION['user'] = $fresh;
    }
    return $_SESSION['user'] ?? null;
}
function require_login(): void { if (!current_user()) { header('Location: login.php'); exit; } }
function require_api_login(): void {
    if (!current_user()) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required.']);
        exit;
    }
}
function require_role(string ...$roles): void {
    require_login();
    if (!in_array((string)(current_user()['role'] ?? ''), $roles, true)) { http_response_code(403); exit('You do not have permission to perform this action.'); }
}
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void {
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) { http_response_code(419); exit('This form expired. Refresh and try again.'); }
}
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = ['message' => $message, 'type' => $type]; }
function take_flash(): ?array { $value = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $value; }
function post_string(string $key, int $max = 255, bool $required = true): string {
    $value = trim((string)($_POST[$key] ?? ''));
    if ($required && $value === '') throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $key)) . ' is required.');
    if (mb_strlen($value) > $max) throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $key)) . ' is too long.');
    return $value;
}
function post_int(string $key, int $min = 1): int {
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
    if ($value === false || $value < $min) throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $key)) . ' must be at least ' . $min . '.');
    return $value;
}
function post_money(string $key, float $min = 0): string {
    $raw = trim((string)($_POST[$key] ?? ''));
    if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $raw) || (float)$raw < $min) throw new InvalidArgumentException('Enter a valid nonnegative amount for ' . str_replace('_', ' ', $key) . '.');
    return number_format((float)$raw, 2, '.', '');
}
function is_admin(): bool { return (current_user()['role'] ?? '') === 'admin'; }
