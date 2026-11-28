<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $current=(string)($_POST['current_password'] ?? '');
    $new=(string)($_POST['new_password'] ?? '');
    $confirm=(string)($_POST['confirm_password'] ?? '');
    $query=$pdo->prepare('SELECT password_hash FROM users WHERE id=:id');
    $query->execute(['id'=>(int)current_user()['id']]);
    if (!password_verify($current,(string)$query->fetchColumn())) $error='Current password is incorrect.';
    elseif (strlen($new)<10) $error='New password must have at least 10 characters.';
    elseif ($new!==$confirm) $error='New passwords do not match.';
    else {
        $update=$pdo->prepare('UPDATE users SET password_hash=:hash WHERE id=:id');
        $update->execute(['hash'=>password_hash($new,PASSWORD_DEFAULT),'id'=>(int)current_user()['id']]);
        session_regenerate_id(true);
        flash('success','Password changed.');
        redirect('account.php');
    }
}
$pageTitle='Change password';$activePage='';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Account security</div><h1>Change password</h1><p>Use at least 10 characters.</p></div></div><section class="panel-card form-panel"><?php if($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?><form method="post"><?= csrf_field() ?><div class="mb-3"><label class="form-label" for="current_password">Current password</label><input class="form-control" type="password" id="current_password" name="current_password" required autocomplete="current-password"></div><div class="mb-3"><label class="form-label" for="new_password">New password</label><input class="form-control" type="password" id="new_password" name="new_password" minlength="10" required autocomplete="new-password"></div><div class="mb-4"><label class="form-label" for="confirm_password">Confirm new password</label><input class="form-control" type="password" id="confirm_password" name="confirm_password" minlength="10" required autocomplete="new-password"></div><div class="d-flex justify-content-end gap-2"><a class="btn btn-outline-secondary" href="dashboard.php">Cancel</a><button class="btn btn-primary">Update password</button></div></form></section>
<?php require __DIR__.'/includes/footer.php'; ?>