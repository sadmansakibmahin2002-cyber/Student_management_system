<?php
declare(strict_types=1);

function h(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function require_login(): void
{
    global $pdo;
    $sessionUser = current_user();
    if (!$sessionUser) {
        flash('warning', 'Please sign in to continue.');
        redirect('login.php');
    }

    $statement = $pdo->prepare('SELECT id, full_name, username, role, is_active FROM users WHERE id = :id LIMIT 1');
    $statement->execute(['id' => (int) $sessionUser['id']]);
    $account = $statement->fetch();
    if (!$account || (int) $account['is_active'] !== 1) {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        flash('warning', 'Your account is inactive. Contact an administrator.');
        redirect('login.php');
    }

    $_SESSION['user'] = [
        'id' => (int) $account['id'],
        'full_name' => $account['full_name'],
        'username' => $account['username'],
        'role' => $account['role'],
    ];
}

function require_role(string ...$roles): void
{
    require_login();
    if (!in_array((string) current_user()['role'], $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    if ($submitted === '' || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('This form expired. Go back, refresh the page, and try again.');
    }
}

function flash(string $type = '', ?string $message = null): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        return null;
    }
    $item = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($item) ? $item : null;
}

function valid_date(string $date): bool
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsed instanceof DateTime && $parsed->format('Y-m-d') === $date;
}

function active_nav(string $page, string $activePage): string
{
    return $page === $activePage ? 'active' : '';
}