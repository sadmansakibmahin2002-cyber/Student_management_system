<?php
require_once __DIR__ . '/includes/bootstrap.php';
if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    flash('info','System already installed. Sign in.');
    redirect('login.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['full_name'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    if ($name === '' || mb_strlen($name)>120) $error='Enter a name up to 120 characters.';
    elseif (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/',$username)) $error='Username must be 3–60 letters, numbers, dot, dash, or underscore.';
    elseif (strlen($password)<10) $error='Password must have at least 10 characters.';
    elseif ($password!==$confirm) $error='Passwords do not match.';
    else {
        $lock=(int)$pdo->query("SELECT GET_LOCK('campus_desk_first_admin',10)")->fetchColumn();
        if ($lock!==1) $error='Could not start setup. Try again.';
        else {
            try {
                if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()>0) {
                    flash('info','System already installed. Sign in.');
                    redirect('login.php');
                }
                $insert=$pdo->prepare("INSERT INTO users(full_name,username,password_hash,role) VALUES(:name,:username,:hash,'admin')");
                $insert->execute(['name'=>$name,'username'=>$username,'hash'=>password_hash($password,PASSWORD_DEFAULT)]);
                flash('success','Administrator created. Sign in to continue.');
                redirect('login.php');
            } catch (PDOException $e) {
                $error='Could not create administrator. Check the username and try again.';
            } finally {
                $pdo->query("SELECT RELEASE_LOCK('campus_desk_first_admin')");
            }
        }
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Install · Campus Desk</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous"><link href="assets/css/app.css" rel="stylesheet"></head>
<body class="login-page"><main class="login-card"><a class="brand login-brand" href="index.php"><span class="brand-mark">S</span><span>Campus Desk</span></a><div class="eyebrow">Initial setup</div><h1>Create administrator</h1><p class="text-secondary mb-4">Only available before the first account is created.</p><?php if($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><div class="mb-3"><label class="form-label" for="full_name">Full name</label><input class="form-control" name="full_name" id="full_name" maxlength="120" required value="<?= h($_POST['full_name'] ?? '') ?>"></div><div class="mb-3"><label class="form-label" for="username">Username</label><input class="form-control" name="username" id="username" minlength="3" maxlength="60" pattern="[A-Za-z0-9_.-]+" required value="<?= h($_POST['username'] ?? '') ?>"></div><div class="mb-3"><label class="form-label" for="password">Password (10+ characters)</label><input class="form-control" type="password" name="password" id="password" minlength="10" required></div><div class="mb-4"><label class="form-label" for="confirm_password">Confirm password</label><input class="form-control" type="password" name="confirm_password" id="confirm_password" minlength="10" required></div><button class="btn btn-primary btn-lg w-100">Create administrator</button></form></main></body></html>