<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $statement = $pdo->prepare('SELECT id, full_name, username, password_hash, role, is_active FROM users WHERE username = :username LIMIT 1');
    $statement->execute(['username' => $username]);
    $user = $statement->fetch();

    if ($user && (int) $user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int) $user['id'], 'full_name' => $user['full_name'], 'username' => $user['username'], 'role' => $user['role']];
        redirect('dashboard.php');
    }
    $error = 'The username or password is incorrect, or this account is inactive.';
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in · Student Desk</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous"><link href="assets/css/app.css" rel="stylesheet"></head>
<body class="login-page"><main class="login-card">
  <a class="brand login-brand" href="index.php"><span class="brand-mark">S</span><span>Student Desk</span></a>
  <div class="eyebrow">Welcome back</div><h1>Sign in to your account</h1><p class="text-secondary mb-4">Use your administrator or teacher account.</p>
  <?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
  <?php if ($notice = flash()): ?><div class="alert alert-<?= h($notice['type']) ?>"><?= h($notice['message']) ?></div><?php endif; ?>
  <form method="post" action="login.php"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="username">Username</label><input class="form-control form-control-lg" id="username" name="username" required autocomplete="username" autofocus></div>
    <div class="mb-3"><label class="form-label" for="password">Password</label><input class="form-control form-control-lg" id="password" name="password" type="password" required autocomplete="current-password"></div>
    <button class="btn btn-primary btn-lg w-100 mt-2" type="submit">Sign in</button>
  </form>
  <div class="login-help">First time here? <a href="install.php">Create the first administrator</a></div>
</main></body></html>