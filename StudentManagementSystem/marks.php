<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin');
$action=(string)($_GET['action'] ?? 'list');$errors=[];
$mark=['id'=>'','student_id'=>'','subject'=>'','exam_name'=>'','obtained_marks'=>'','total_marks'=>''];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$postAction=(string)($_POST['action'] ?? '');
 if($postAction==='delete'){$id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT);if($id){$q=$pdo->prepare('DELETE FROM marks WHERE id=:id');$q->execute(['id'=>$id]);flash('success','Mark record deleted.');}redirect('marks.php');}
 if($postAction==='save'){
  $mark=['id'=>(string)($_POST['id'] ?? ''),'student_id'=>(string)($_POST['student_id'] ?? ''),'subject'=>trim((string)($_POST['subject'] ?? '')),'exam_name'=>trim((string)($_POST['exam_name'] ?? '')),'obtained_marks'=>trim((string)($_POST['obtained_marks'] ?? '')),'total_marks'=>trim((string)($_POST['total_marks'] ?? ''))];
  $id=$mark['id']===''?null:filter_var($mark['id'],FILTER_VALIDATE_INT);$studentId=filter_var($mark['student_id'],FILTER_VALIDATE_INT);
  if($mark['id']!==''&&!$id)$errors[]='Invalid mark record.';
  if(!$studentId)$errors[]='Choose a student.';
  if($mark['subject']===''||mb_strlen($mark['subject'])>100)$errors[]='Enter a subject up to 100 characters.';
  if($mark['exam_name']===''||mb_strlen($mark['exam_name'])>100)$errors[]='Enter an exam name up to 100 characters.';
  $scorePattern='/^\d{1,6}(?:\.\d{1,2})?$/D';
  $validObtained=preg_match($scorePattern,$mark['obtained_marks'])===1;
  $validTotal=preg_match($scorePattern,$mark['total_marks'])===1;
  $obtainedCents=$validObtained?(int)round((float)$mark['obtained_marks']*100):0;
  $totalCents=$validTotal?(int)round((float)$mark['total_marks']*100):0;
  if(!$validObtained||!$validTotal||$totalCents<=0||$obtainedCents>$totalCents)$errors[]='Use up to two decimal places; obtained marks must be between zero and the total (maximum 999,999.99).';
  if($studentId){$check=$pdo->prepare('SELECT COUNT(*) FROM students WHERE id=:id');$check->execute(['id'=>$studentId]);if(!(int)$check->fetchColumn())$errors[]='Selected student was not found.';}
  if(!$errors){
   try{$values=['student_id'=>$studentId,'subject'=>$mark['subject'],'exam_name'=>$mark['exam_name'],'obtained'=>$mark['obtained_marks'],'total'=>$mark['total_marks'],'entered_by'=>(int)current_user()['id']];
    if($id){$values['id']=$id;$q=$pdo->prepare('UPDATE marks SET student_id=:student_id,subject=:subject,exam_name=:exam_name,obtained_marks=:obtained,total_marks=:total WHERE id=:id');$q->execute($values);flash('success','Marks updated.');}
    else{$q=$pdo->prepare('INSERT INTO marks(student_id,subject,exam_name,obtained_marks,total_marks,entered_by) VALUES(:student_id,:subject,:exam_name,:obtained,:total,:entered_by)');$q->execute($values);flash('success','Marks added.');}
    redirect('marks.php');
   }catch(PDOException $e){$errors[]='Could not save this mark record.';}
  }
  $action=$id?'edit':'create';
 }
}
$students=$pdo->query('SELECT id,student_no,full_name,class_name FROM students ORDER BY class_name,full_name')->fetchAll();
if($action==='edit'&&$_SERVER['REQUEST_METHOD']!=='POST'){$id=filter_var($_GET['id'] ?? null,FILTER_VALIDATE_INT);if(!$id){flash('warning','Choose a valid marks record.');redirect('marks.php');}$q=$pdo->prepare('SELECT * FROM marks WHERE id=:id');$q->execute(['id'=>$id]);$mark=$q->fetch();if(!$mark){flash('warning','Marks record not found.');redirect('marks.php');}}
$records=$pdo->query('SELECT m.*,s.student_no,s.full_name,s.class_name FROM marks m JOIN students s ON s.id=m.student_id ORDER BY m.entered_at DESC,m.id DESC')->fetchAll();
$pageTitle='Manage marks';$activePage='marks';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Academic records</div><h1>Manage marks</h1><p>Add exam results that students can see in their portal.</p></div></div>
<?php if($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<section class="panel-card mb-3"><div class="panel-heading"><div><h2><?= in_array($action,['create','edit'],true)?($action==='edit'?'Update marks':'Add marks'):'Add exam marks' ?></h2><p>Marks are visible to the linked student after saving.</p></div></div><form method="post" action="marks.php"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= h($mark['id']) ?>"><div class="row g-3">
<div class="col-lg-4"><label class="form-label" for="student_id">Student *</label><select class="form-select" id="student_id" name="student_id" required><option value="">Choose student</option><?php foreach($students as $student): ?><option value="<?= (int)$student['id'] ?>" <?= (string)$mark['student_id']===(string)$student['id']?'selected':'' ?>><?= h($student['full_name'].' · '.$student['student_no'].' · '.$student['class_name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4 col-lg-2"><label class="form-label" for="subject">Subject *</label><input class="form-control" id="subject" name="subject" maxlength="100" required value="<?= h($mark['subject']) ?>"></div>
<div class="col-md-4 col-lg-2"><label class="form-label" for="exam_name">Exam *</label><input class="form-control" id="exam_name" name="exam_name" maxlength="100" required placeholder="e.g. Midterm" value="<?= h($mark['exam_name']) ?>"></div>
<div class="col-6 col-lg-2"><label class="form-label" for="obtained_marks">Score *</label><input class="form-control" id="obtained_marks" name="obtained_marks" type="number" min="0" step="0.01" required value="<?= h($mark['obtained_marks']) ?>"></div>
<div class="col-6 col-lg-2"><label class="form-label" for="total_marks">Out of *</label><input class="form-control" id="total_marks" name="total_marks" type="number" min="0.01" step="0.01" required value="<?= h($mark['total_marks']) ?>"></div>
</div><div class="d-flex justify-content-end mt-3"><button class="btn btn-primary"><?= in_array($action,['create','edit'],true)?'Save marks':'Add marks' ?></button></div></form></section>
<section class="panel-card table-panel"><div class="panel-heading"><div><h2>Recorded marks</h2><p><?= count($records) ?> result<?= count($records)===1?'':'s' ?></p></div></div><div class="table-responsive"><table class="table align-middle app-table mb-0"><thead><tr><th>Student</th><th>Class</th><th>Exam</th><th>Subject</th><th>Score</th><th>Percent</th><th class="text-end">Actions</th></tr></thead><tbody><?php if(!$records): ?><tr><td colspan="7"><div class="empty-state"><strong>No marks recorded</strong><span>Add a result using the form above.</span></div></td></tr><?php endif; ?>
<?php foreach($records as $row): ?><tr><td><strong><?= h($row['full_name']) ?></strong><small class="d-block text-secondary"><?= h($row['student_no']) ?></small></td><td><?= h($row['class_name']) ?></td><td><?= h($row['exam_name']) ?></td><td><?= h($row['subject']) ?></td><td><?= h($row['obtained_marks']) ?> / <?= h($row['total_marks']) ?></td><td><?= round(((float)$row['obtained_marks']/(float)$row['total_marks'])*100,1) ?>%</td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="marks.php?action=edit&amp;id=<?= (int)$row['id'] ?>">Edit</a> <form class="d-inline" method="post" data-confirm="Delete this marks record?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>