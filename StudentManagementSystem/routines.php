<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin','teacher');
$days=['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
$errors=[];$action=(string)($_GET['action'] ?? 'list');
$routine=['id'=>'','class_name'=>'','day_of_week'=>'Monday','subject'=>'','start_time'=>'','end_time'=>'','room'=>'','teacher_id'=>''];
if(current_user()['role']==='admin' && $_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$postAction=(string)($_POST['action'] ?? '');
 if($postAction==='delete'){
  $id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT);if($id){$q=$pdo->prepare('DELETE FROM routines WHERE id=:id');$q->execute(['id'=>$id]);flash('success','Class routine entry deleted.');}redirect('routines.php');
 }
 if($postAction==='save'){
  $routine=['id'=>(string)($_POST['id'] ?? ''),'class_name'=>trim((string)($_POST['class_name'] ?? '')),'day_of_week'=>trim((string)($_POST['day_of_week'] ?? '')),'subject'=>trim((string)($_POST['subject'] ?? '')),'start_time'=>trim((string)($_POST['start_time'] ?? '')),'end_time'=>trim((string)($_POST['end_time'] ?? '')),'room'=>trim((string)($_POST['room'] ?? '')),'teacher_id'=>trim((string)($_POST['teacher_id'] ?? ''))];
  $id=$routine['id']===''?null:filter_var($routine['id'],FILTER_VALIDATE_INT);$teacherId=filter_var($routine['teacher_id'],FILTER_VALIDATE_INT);
  if($routine['class_name']===''||mb_strlen($routine['class_name'])>80)$errors[]='Enter a class name up to 80 characters.';
  if(!in_array($routine['day_of_week'],$days,true))$errors[]='Choose a valid day.';
  if($routine['subject']===''||mb_strlen($routine['subject'])>100)$errors[]='Enter a subject up to 100 characters.';
  if(!preg_match('/^\d{2}:\d{2}$/',$routine['start_time'])||!preg_match('/^\d{2}:\d{2}$/',$routine['end_time'])||$routine['start_time']>=$routine['end_time'])$errors[]='Enter a valid start and end time.';
  if(!$teacherId)$errors[]='Choose a teacher.';
  elseif(!$errors){$check=$pdo->prepare("SELECT COUNT(*) FROM users WHERE id=:id AND role='teacher' AND is_active=1");$check->execute(['id'=>$teacherId]);if(!(int)$check->fetchColumn())$errors[]='Choose an active teacher account.';}
  if($routine['room']!==''&&mb_strlen($routine['room'])>60)$errors[]='Room can be up to 60 characters.';
  if($routine['id']!==''&&!$id)$errors[]='Invalid routine record.';
  if(!$errors){
   $conflictSql='SELECT COUNT(*) FROM routines WHERE day_of_week=:day AND (teacher_id=:teacher OR class_name=:class_name) AND start_time<:end_time AND end_time>:start_time';
   $conflictParams=['day'=>$routine['day_of_week'],'teacher'=>$teacherId,'class_name'=>$routine['class_name'],'start_time'=>$routine['start_time'],'end_time'=>$routine['end_time']];
   if($id){$conflictSql.=' AND id<>:id';$conflictParams['id']=$id;}
   $conflict=$pdo->prepare($conflictSql);$conflict->execute($conflictParams);
   if((int)$conflict->fetchColumn()>0)$errors[]='This time overlaps another routine for the same teacher or class.';
  }
  if(!$errors){
   try{
    $params=['class_name'=>$routine['class_name'],'day'=>$routine['day_of_week'],'subject'=>$routine['subject'],'start_time'=>$routine['start_time'],'end_time'=>$routine['end_time'],'room'=>$routine['room']?:null,'teacher_id'=>$teacherId];
    if($id){$params['id']=$id;$q=$pdo->prepare('UPDATE routines SET class_name=:class_name,day_of_week=:day,subject=:subject,start_time=:start_time,end_time=:end_time,room=:room,teacher_id=:teacher_id WHERE id=:id');$q->execute($params);flash('success','Routine updated.');}
    else{$q=$pdo->prepare('INSERT INTO routines(class_name,day_of_week,subject,start_time,end_time,room,teacher_id) VALUES(:class_name,:day,:subject,:start_time,:end_time,:room,:teacher_id)');$q->execute($params);flash('success','Routine added.');}
    redirect('routines.php');
   }catch(PDOException $e){$errors[]='Could not save this routine entry.';}
  }
  $action=$id?'edit':'create';
 }
}
if(current_user()['role']==='admin'){
 if($action==='edit'&&$_SERVER['REQUEST_METHOD']!=='POST'){
  $id=filter_var($_GET['id'] ?? null,FILTER_VALIDATE_INT);if(!$id){flash('warning','Choose a valid routine entry.');redirect('routines.php');}
  $q=$pdo->prepare('SELECT * FROM routines WHERE id=:id');$q->execute(['id'=>$id]);$routine=$q->fetch();if(!$routine){flash('warning','Routine entry not found.');redirect('routines.php');}
 }
 $teachers=$pdo->query("SELECT id,full_name FROM users WHERE role='teacher' AND is_active=1 ORDER BY full_name")->fetchAll();
 $entries=$pdo->query("SELECT r.*,u.full_name AS teacher_name FROM routines r JOIN users u ON u.id=r.teacher_id ORDER BY FIELD(r.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),r.start_time,r.class_name")->fetchAll();
}else{
 $q=$pdo->prepare("SELECT r.*,u.full_name AS teacher_name FROM routines r JOIN users u ON u.id=r.teacher_id WHERE r.teacher_id=:teacher_id ORDER BY FIELD(r.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),r.start_time,r.class_name");
 $q->execute(['teacher_id'=>(int)current_user()['id']]);$entries=$q->fetchAll();$teachers=[];
}
$isAdmin=current_user()['role']==='admin';$pageTitle=$isAdmin?'Class routine':'My class routine';$activePage='routines';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow"><?= $isAdmin?'Administration':'Teaching schedule' ?></div><h1><?= h($pageTitle) ?></h1><p><?= $isAdmin?'Assign subjects, classes, days, times, and teachers.':'Your assigned lessons for the week.' ?></p></div><?php if($isAdmin): ?><a class="btn btn-primary" href="routines.php?action=create">＋ Add routine</a><?php endif; ?></div>
<?php if($isAdmin&&in_array($action,['create','edit'],true)): ?>
<?php if($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<section class="panel-card form-panel"><form method="post" action="routines.php"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= h($routine['id']) ?>"><div class="row g-3">
<div class="col-md-4"><label class="form-label" for="class_name">Class *</label><input class="form-control" id="class_name" name="class_name" maxlength="80" required value="<?= h($routine['class_name']) ?>" placeholder="e.g. Grade 8"></div>
<div class="col-md-4"><label class="form-label" for="subject">Subject *</label><input class="form-control" id="subject" name="subject" maxlength="100" required value="<?= h($routine['subject']) ?>"></div>
<div class="col-md-4"><label class="form-label" for="day_of_week">Day *</label><select class="form-select" id="day_of_week" name="day_of_week"><?php foreach($days as $day): ?><option <?= $routine['day_of_week']===$day?'selected':'' ?>><?= h($day) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label" for="start_time">Start time *</label><input class="form-control" id="start_time" name="start_time" type="time" required value="<?= h(substr((string)$routine['start_time'],0,5)) ?>"></div>
<div class="col-md-3"><label class="form-label" for="end_time">End time *</label><input class="form-control" id="end_time" name="end_time" type="time" required value="<?= h(substr((string)$routine['end_time'],0,5)) ?>"></div>
<div class="col-md-3"><label class="form-label" for="room">Room</label><input class="form-control" id="room" name="room" maxlength="60" value="<?= h($routine['room']) ?>"></div>
<div class="col-md-3"><label class="form-label" for="teacher_id">Teacher *</label><select class="form-select" id="teacher_id" name="teacher_id" required><option value="">Choose teacher</option><?php foreach($teachers as $teacher): ?><option value="<?= (int)$teacher['id'] ?>" <?= (string)$routine['teacher_id']===(string)$teacher['id']?'selected':'' ?>><?= h($teacher['full_name']) ?></option><?php endforeach; ?></select></div>
</div><div class="d-flex justify-content-end gap-2 mt-4"><a class="btn btn-outline-secondary" href="routines.php">Cancel</a><button class="btn btn-primary">Save routine</button></div></form></section>
<?php else: ?>
<section class="panel-card table-panel"><div class="panel-heading"><div><h2><?= $isAdmin?'All class routines':'Assigned lessons' ?></h2><p><?= count($entries) ?> schedule entries</p></div></div><div class="table-responsive"><table class="table align-middle app-table mb-0"><thead><tr><th>Day</th><th>Time</th><th>Class</th><th>Subject</th><th>Room</th><th>Teacher</th><?php if($isAdmin): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead><tbody>
<?php if(!$entries): ?><tr><td colspan="<?= $isAdmin?7:6 ?>"><div class="empty-state"><strong>No routine entries</strong><span><?= $isAdmin?'Add lessons to build the class routine.':'Ask the administrator to assign your lessons.' ?></span></div></td></tr><?php endif; ?>
<?php foreach($entries as $entry): ?><tr><td class="routine-day"><?= h($entry['day_of_week']) ?></td><td class="time-range"><?= h(substr($entry['start_time'],0,5)) ?>–<?= h(substr($entry['end_time'],0,5)) ?></td><td><?= h($entry['class_name']) ?></td><td><strong><?= h($entry['subject']) ?></strong></td><td><?= h($entry['room']?:'—') ?></td><td><?= h($entry['teacher_name']) ?></td><?php if($isAdmin): ?><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="routines.php?action=edit&amp;id=<?= (int)$entry['id'] ?>">Edit</a> <form class="d-inline" method="post" data-confirm="Delete this routine entry?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$entry['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td><?php endif; ?></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>