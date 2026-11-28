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
    $user = current_user();
    if (!$user) {
        flash('warning', 'Please sign in to continue.');
        redirect('login.php');
    }
    $query = $pdo->prepare('SELECT u.id,u.full_name,u.username,u.role,u.is_active,s.status AS student_status FROM users u LEFT JOIN students s ON s.user_id=u.id WHERE u.id=:id LIMIT 1');
    $query->execute(['id'=>(int)$user['id']]);
    $account = $query->fetch();
    if (!$account || (int)$account['is_active'] !== 1 || ($account['role'] === 'student' && $account['student_status'] !== 'active')) {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        flash('warning', 'This account is inactive. Contact the school administrator.');
        redirect('login.php');
    }
    $_SESSION['user'] = ['id'=>(int)$account['id'],'full_name'=>$account['full_name'],'username'=>$account['username'],'role'=>$account['role']];
}
function require_role(string ...$roles): void
{
    require_login();
    if (!in_array((string)current_user()['role'], $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}
function verify_csrf(): void
{
    $submitted = (string)($_POST['csrf_token'] ?? '');
    if ($submitted === '' || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('This form expired. Refresh the page and try again.');
    }
}
function flash(string $type = '', ?string $message = null): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['type'=>$type,'message'=>$message];
        return null;
    }
    $value = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($value) ? $value : null;
}
function valid_date(string $date): bool
{
    $value = DateTime::createFromFormat('!Y-m-d', $date);
    return $value instanceof DateTime && $value->format('Y-m-d') === $date;
}
function student_profile(): ?array
{
    global $pdo;
    $query = $pdo->prepare('SELECT * FROM students WHERE user_id=:user_id LIMIT 1');
    $query->execute(['user_id'=>(int)current_user()['id']]);
    $profile = $query->fetch();
    return $profile ?: null;
}
function active_nav(string $page, string $activePage): string
{
    return $page === $activePage ? 'active' : '';
}