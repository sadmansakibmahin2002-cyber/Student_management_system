<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    $statement = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
    $statement->execute(['id' => (int) current_user()['id']]);
    $passwordHash = (string) $statement->fetchColumn();

    if (!password_verify($currentPassword, $passwordHash)) {
        $error = 'Your current password is incorrect.';
    } elseif (strlen($newPassword) < 10) {
        $error = 'The new password must contain at least 10 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'The new passwords do not match.';
    } else {
        $update = $pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
        $update->execute(['password_hash' => password_hash($newPassword, PASSWORD_DEFAULT), 'id' => (int) current_user()['id']]);
        session_regenerate_id(true);
        flash('success', 'Your password has been changed.');
        redirect('account.php');
    }
}

$pageTitle = 'Change password';
$activePage = '';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Account security</div><h1>Change password</h1><p>Choose a password with at least 10 characters.</p></div></div>
<section class="panel-card form-panel">
  <?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
  <form method="post" action="account.php">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="current_password">Current password</label><input class="form-control" id="current_password" name="current_password" type="password" required autocomplete="current-password"></div>
    <div class="mb-3"><label class="form-label" for="new_password">New password</label><input class="form-control" id="new_password" name="new_password" type="password" minlength="10" required autocomplete="new-password"></div>
    <div class="mb-4"><label class="form-label" for="confirm_password">Confirm new password</label><input class="form-control" id="confirm_password" name="confirm_password" type="password" minlength="10" required autocomplete="new-password"></div>
    <div class="d-flex justify-content-end gap-2"><a href="dashboard.php" class="btn btn-outline-secondary">Cancel</a><button type="submit" class="btn btn-primary">Update password</button></div>
  </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>