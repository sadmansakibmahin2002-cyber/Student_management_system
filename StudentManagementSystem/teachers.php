<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=(string)($_POST['action'] ?? '');
 if($action==='create'){
  $name=trim((string)($_POST['full_name'] ?? ''));$username=trim((string)($_POST['username'] ?? ''));$password=(string)($_POST['password'] ?? '');
  if($name===''||mb_strlen($name)>120)$error='Enter a teacher name up to 120 characters.';
  elseif(!preg_match('/^[A-Za-z0-9_.-]{3,60}$/',$username))$error='Username must be 3–60 letters, numbers, dot, dash, or underscore.';
  elseif(strlen($password)<10)$error='Password must have at least 10 characters.';
  else{try{$insert=$pdo->prepare("INSERT INTO users(full_name,username,password_hash,role) VALUES(:name,:username,:hash,'teacher')");$insert->execute(['name'=>$name,'username'=>$username,'hash'=>password_hash($password,PASSWORD_DEFAULT)]);flash('success','Teacher login created.');redirect('teachers.php');}catch(PDOException $e){$error=(string)$e->getCode()==='23000'?'That username is already used.':'Could not create teacher account.';}}
 }elseif($action==='toggle'){
  $id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT);
  if($id&&(int)$id!==(int)current_user()['id']){$q=$pdo->prepare("UPDATE users SET is_active=IF(is_active=1,0,1) WHERE id=:id AND role='teacher'");$q->execute(['id'=>$id]);flash('success','Teacher account status updated.');}
  else flash('warning','You cannot deactivate your own account.');
  redirect('teachers.php');
 }
}
$teachers=$pdo->query("SELECT id,full_name,username,is_active,created_at FROM users WHERE role='teacher' ORDER BY full_name")->fetchAll();
$pageTitle='Teachers';$activePage='teachers';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Administration</div><h1>Teachers</h1><p>Create teacher logins and control access.</p></div></div>
<div class="row g-3"><div class="col-lg-5"><section class="panel-card"><div class="panel-heading"><div><h2>Create teacher account</h2><p>Teachers can view routines and take attendance.</p></div></div>
<?php if($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create"><div class="mb-3"><label class="form-label" for="full_name">Full name</label><input class="form-control" id="full_name" name="full_name" maxlength="120" required value="<?= h($_POST['full_name'] ?? '') ?>"></div><div class="mb-3"><label class="form-label" for="username">Username</label><input class="form-control" id="username" name="username" minlength="3" maxlength="60" pattern="[A-Za-z0-9_.-]+" required value="<?= h($_POST['username'] ?? '') ?>"></div><div class="mb-3"><label class="form-label" for="password">Initial password (10+ characters)</label><input class="form-control" id="password" name="password" type="password" minlength="10" required autocomplete="new-password"></div><button class="btn btn-primary">Create teacher</button></form></section></div>
<div class="col-lg-7"><section class="panel-card table-panel"><div class="panel-heading"><div><h2>Teacher accounts</h2><p><?= count($teachers) ?> account<?= count($teachers)===1?'':'s' ?></p></div></div><div class="table-responsive"><table class="table align-middle app-table mb-0"><thead><tr><th>Teacher</th><th>Username</th><th>Status</th><th class="text-end">Access</th></tr></thead><tbody><?php if(!$teachers): ?><tr><td colspan="4"><div class="empty-state"><strong>No teachers yet</strong></div></td></tr><?php endif; ?>
<?php foreach($teachers as $teacher): ?><tr><td><strong><?= h($teacher['full_name']) ?></strong></td><td><?= h($teacher['username']) ?></td><td><span class="status-pill <?= (int)$teacher['is_active']?'active':'inactive' ?>"><?= (int)$teacher['is_active']?'Active':'Inactive' ?></span></td><td class="text-end"><form method="post" class="d-inline" data-confirm="Change this teacher's login access?"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$teacher['id'] ?>"><button class="btn btn-sm <?= (int)$teacher['is_active']?'btn-outline-danger':'btn-outline-success' ?>"><?= (int)$teacher['is_active']?'Deactivate':'Activate' ?></button></form></td></tr><?php endforeach; ?></tbody></table></div></section></div></div>
<?php require __DIR__.'/includes/footer.php'; ?>