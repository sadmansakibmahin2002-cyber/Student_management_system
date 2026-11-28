<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin');
$action=(string)($_GET['action'] ?? 'list');
$errors=[];
$student=['id'=>'','user_id'=>'','student_no'=>'','full_name'=>'','class_name'=>'','gender'=>'','date_of_birth'=>'','email'=>'','guardian_name'=>'','guardian_phone'=>'','address'=>'','enrollment_date'=>date('Y-m-d'),'status'=>'active','login_username'=>''];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $postAction=(string)($_POST['action'] ?? '');
    if ($postAction==='delete') {
        $id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT);
        if ($id) {
            try {
                $pdo->beginTransaction();
                $query=$pdo->prepare('SELECT user_id FROM students WHERE id=:id');
                $query->execute(['id'=>$id]);
                $userId=$query->fetchColumn();
                $delete=$pdo->prepare('DELETE FROM students WHERE id=:id');
                $delete->execute(['id'=>$id]);
                if ($userId) {
                    $remove=$pdo->prepare("DELETE FROM users WHERE id=:id AND role='student'");
                    $remove->execute(['id'=>$userId]);
                }
                $pdo->commit();
                flash('success','Student, login account, marks, and attendance history deleted.');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash('danger','Could not delete this student record.');
            }
        }
        redirect('students.php');
    }
    if ($postAction==='save') {
        $student=[
          'id'=>(string)($_POST['id'] ?? ''),'user_id'=>'',
          'student_no'=>trim((string)($_POST['student_no'] ?? '')),
          'full_name'=>trim((string)($_POST['full_name'] ?? '')),
          'class_name'=>trim((string)($_POST['class_name'] ?? '')),
          'gender'=>trim((string)($_POST['gender'] ?? '')),
          'date_of_birth'=>trim((string)($_POST['date_of_birth'] ?? '')),
          'email'=>trim((string)($_POST['email'] ?? '')),
          'guardian_name'=>trim((string)($_POST['guardian_name'] ?? '')),
          'guardian_phone'=>trim((string)($_POST['guardian_phone'] ?? '')),
          'address'=>trim((string)($_POST['address'] ?? '')),
          'enrollment_date'=>trim((string)($_POST['enrollment_date'] ?? '')),
          'status'=>trim((string)($_POST['status'] ?? 'active')),
          'login_username'=>trim((string)($_POST['login_username'] ?? '')),
        ];
        $password=(string)($_POST['new_password'] ?? '');
        $id=$student['id']==='' ? null : filter_var($student['id'],FILTER_VALIDATE_INT);
        if ($student['id']!=='' && !$id) $errors[]='Invalid student record.';
        if ($student['student_no']==='' || mb_strlen($student['student_no'])>40) $errors[]='Enter a student ID up to 40 characters.';
        if ($student['full_name']==='' || mb_strlen($student['full_name'])>120) $errors[]='Enter a student name up to 120 characters.';
        if ($student['class_name']==='' || mb_strlen($student['class_name'])>80) $errors[]='Enter a class up to 80 characters.';
        if ($student['email']!=='' && !filter_var($student['email'],FILTER_VALIDATE_EMAIL)) $errors[]='Enter a valid email address.';
        if (!in_array($student['gender'],['','Female','Male','Other'],true)) $errors[]='Choose a valid gender value.';
        if ($student['date_of_birth']!=='' && !valid_date($student['date_of_birth'])) $errors[]='Enter a valid date of birth.';
        if (!valid_date($student['enrollment_date'])) $errors[]='Enter a valid enrollment date.';
        if (!in_array($student['status'],['active','inactive'],true)) $errors[]='Choose a valid enrollment status.';
        if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/',$student['login_username'])) $errors[]='Student username must be 3–60 letters, numbers, dot, dash, or underscore.';
        if (!$id && strlen($password)<10) $errors[]='New student login password must have at least 10 characters.';
        if ($id && $password!=='' && strlen($password)<10) $errors[]='A new password must have at least 10 characters.';
        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $linkedUserId=null;
                if ($id) {
                    $check=$pdo->prepare('SELECT user_id FROM students WHERE id=:id');
                    $check->execute(['id'=>$id]);
                    $linkedUserId=$check->fetchColumn();
                    if ($linkedUserId===false) throw new RuntimeException('Student record no longer exists.');
                    if ($linkedUserId) {
                        $updateUser=$pdo->prepare('UPDATE users SET full_name=:name, username=:username, is_active=:active WHERE id=:id AND role=\'student\'');
                        $updateUser->execute(['name'=>$student['full_name'],'username'=>$student['login_username'],'active'=>$student['status']==='active'?1:0,'id'=>$linkedUserId]);
                        if ($password!=='') {
                            $updatePassword=$pdo->prepare('UPDATE users SET password_hash=:hash WHERE id=:id');
                            $updatePassword->execute(['hash'=>password_hash($password,PASSWORD_DEFAULT),'id'=>$linkedUserId]);
                        }
                    } else {
                        if (strlen($password)<10) throw new RuntimeException('Set an initial password for this student login.');
                        $newUser=$pdo->prepare("INSERT INTO users(full_name,username,password_hash,role,is_active) VALUES(:name,:username,:hash,'student',:active)");
                        $newUser->execute(['name'=>$student['full_name'],'username'=>$student['login_username'],'hash'=>password_hash($password,PASSWORD_DEFAULT),'active'=>$student['status']==='active'?1:0]);
                        $linkedUserId=(int)$pdo->lastInsertId();
                    }
                    $updateStudent=$pdo->prepare('UPDATE students SET user_id=:user_id,student_no=:student_no,full_name=:name,class_name=:class_name,gender=:gender,date_of_birth=:dob,email=:email,guardian_name=:guardian,guardian_phone=:phone,address=:address,enrollment_date=:enrollment,status=:status WHERE id=:id');
                    $updateStudent->execute(['user_id'=>$linkedUserId,'student_no'=>$student['student_no'],'name'=>$student['full_name'],'class_name'=>$student['class_name'],'gender'=>$student['gender']?:null,'dob'=>$student['date_of_birth']?:null,'email'=>$student['email']?:null,'guardian'=>$student['guardian_name']?:null,'phone'=>$student['guardian_phone']?:null,'address'=>$student['address']?:null,'enrollment'=>$student['enrollment_date'],'status'=>$student['status'],'id'=>$id]);
                } else {
                    $newUser=$pdo->prepare("INSERT INTO users(full_name,username,password_hash,role,is_active) VALUES(:name,:username,:hash,'student',:active)");
                    $newUser->execute(['name'=>$student['full_name'],'username'=>$student['login_username'],'hash'=>password_hash($password,PASSWORD_DEFAULT),'active'=>$student['status']==='active'?1:0]);
                    $linkedUserId=(int)$pdo->lastInsertId();
                    $insert=$pdo->prepare('INSERT INTO students(user_id,student_no,full_name,class_name,gender,date_of_birth,email,guardian_name,guardian_phone,address,enrollment_date,status) VALUES(:user_id,:student_no,:name,:class_name,:gender,:dob,:email,:guardian,:phone,:address,:enrollment,:status)');
                    $insert->execute(['user_id'=>$linkedUserId,'student_no'=>$student['student_no'],'name'=>$student['full_name'],'class_name'=>$student['class_name'],'gender'=>$student['gender']?:null,'dob'=>$student['date_of_birth']?:null,'email'=>$student['email']?:null,'guardian'=>$student['guardian_name']?:null,'phone'=>$student['guardian_phone']?:null,'address'=>$student['address']?:null,'enrollment'=>$student['enrollment_date'],'status'=>$student['status']]);
                }
                $pdo->commit();
                flash('success',$id?'Student details and login updated.':'Student record and login created.');
                redirect('students.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[]=(string)$e->getCode()==='23000'?'Student ID or username is already in use.':'Could not save student details. Check the form and try again.';
            }
        }
        $action=$id?'edit':'create';
    }
}

if ($action==='edit' && $_SERVER['REQUEST_METHOD']!=='POST') {
    $id=filter_var($_GET['id'] ?? null,FILTER_VALIDATE_INT);
    if (!$id) { flash('warning','Choose a valid student.'); redirect('students.php'); }
    $query=$pdo->prepare('SELECT s.*,u.username AS login_username FROM students s LEFT JOIN users u ON u.id=s.user_id WHERE s.id=:id');
    $query->execute(['id'=>$id]);
    $student=$query->fetch();
    if (!$student) { flash('warning','Student not found.'); redirect('students.php'); }
}
$pageTitle=in_array($action,['create','edit'],true)?($action==='edit'?'Edit student':'Add student'):'Students';
$activePage='students';require __DIR__.'/includes/header.php';
if (in_array($action,['create','edit'],true)):
?>
<div class="page-heading"><div><div class="eyebrow">Student records</div><h1><?= $action==='edit'?'Update student':'Add student' ?></h1><p>Each student record is linked to a student portal login.</p></div><a class="btn btn-outline-secondary" href="students.php">← Student list</a></div>
<?php if($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<section class="panel-card form-panel"><form method="post" action="students.php"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= h($student['id']) ?>">
<div class="form-section-title">Student details</div><div class="row g-3">
<div class="col-md-4"><label class="form-label" for="student_no">Student ID *</label><input class="form-control" id="student_no" name="student_no" maxlength="40" required value="<?= h($student['student_no']) ?>"></div>
<div class="col-md-8"><label class="form-label" for="full_name">Full name *</label><input class="form-control" id="full_name" name="full_name" maxlength="120" required value="<?= h($student['full_name']) ?>"></div>
<div class="col-md-4"><label class="form-label" for="class_name">Class *</label><input class="form-control" id="class_name" name="class_name" maxlength="80" required placeholder="e.g. Grade 8" value="<?= h($student['class_name']) ?>"></div>
<div class="col-md-4"><label class="form-label" for="gender">Gender</label><select class="form-select" id="gender" name="gender"><option value="">Not specified</option><?php foreach(['Female','Male','Other'] as $value): ?><option value="<?= h($value) ?>" <?= $student['gender']===$value?'selected':'' ?>><?= h($value) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label" for="date_of_birth">Date of birth</label><input class="form-control" id="date_of_birth" name="date_of_birth" type="date" value="<?= h($student['date_of_birth']) ?>"></div>
<div class="col-md-6"><label class="form-label" for="email">Student email</label><input class="form-control" id="email" name="email" type="email" maxlength="190" value="<?= h($student['email']) ?>"></div>
<div class="col-md-6"><label class="form-label" for="enrollment_date">Enrollment date *</label><input class="form-control" id="enrollment_date" name="enrollment_date" type="date" required value="<?= h($student['enrollment_date']) ?>"></div>
</div><hr class="my-4"><div class="form-section-title">Guardian details</div><div class="row g-3">
<div class="col-md-6"><label class="form-label" for="guardian_name">Guardian name</label><input class="form-control" id="guardian_name" name="guardian_name" maxlength="120" value="<?= h($student['guardian_name']) ?>"></div>
<div class="col-md-6"><label class="form-label" for="guardian_phone">Guardian phone</label><input class="form-control" id="guardian_phone" name="guardian_phone" maxlength="40" value="<?= h($student['guardian_phone']) ?>"></div>
<div class="col-12"><label class="form-label" for="address">Address</label><textarea class="form-control" id="address" name="address" rows="2"><?= h($student['address']) ?></textarea></div>
<div class="col-md-4"><label class="form-label" for="status">Account status</label><select class="form-select" id="status" name="status"><option value="active" <?= $student['status']==='active'?'selected':'' ?>>Active</option><option value="inactive" <?= $student['status']==='inactive'?'selected':'' ?>>Inactive</option></select></div>
</div><hr class="my-4"><div class="form-section-title">Student login</div><div class="row g-3">
<div class="col-md-6"><label class="form-label" for="login_username">Portal username *</label><input class="form-control" id="login_username" name="login_username" maxlength="60" required value="<?= h($student['login_username'] ?? '') ?>"></div>
<div class="col-md-6"><label class="form-label" for="new_password"><?= $action==='edit'?'New password (leave blank to keep current)':'Initial password (10+ characters) *' ?></label><input class="form-control" id="new_password" name="new_password" type="password" <?= $action==='create'?'required minlength="10"':'minlength="10"' ?> autocomplete="new-password"></div>
</div><div class="d-flex justify-content-end gap-2 mt-4"><a href="students.php" class="btn btn-outline-secondary">Cancel</a><button class="btn btn-primary">Save student</button></div></form></section>
<?php else:
$q=trim((string)($_GET['q'] ?? ''));$sql='SELECT s.id,s.student_no,s.full_name,s.class_name,s.guardian_phone,s.enrollment_date,s.status,u.username FROM students s LEFT JOIN users u ON u.id=s.user_id';$params=[];
if($q!==''){$sql.=' WHERE s.student_no LIKE :a OR s.full_name LIKE :b OR s.class_name LIKE :c OR u.username LIKE :d';$like='%'.$q.'%';$params=['a'=>$like,'b'=>$like,'c'=>$like,'d'=>$like];}
$sql.=' ORDER BY s.full_name';$query=$pdo->prepare($sql);$query->execute($params);$students=$query->fetchAll();
?>
<div class="page-heading"><div><div class="eyebrow">Administration</div><h1>Students</h1><p>Manage student details and portal access.</p></div><a class="btn btn-primary" href="students.php?action=create">＋ Add student</a></div>
<form class="toolbar" method="get"><div class="search-field"><span>⌕</span><input class="form-control" type="search" name="q" value="<?= h($q) ?>" placeholder="Search name, ID, class or username"></div><button class="btn btn-outline-secondary">Search</button></form>
<section class="panel-card table-panel"><div class="panel-heading"><div><h2>Student directory</h2><p><?= count($students) ?> student<?= count($students)===1?'':'s' ?></p></div></div><div class="table-responsive"><table class="table align-middle app-table mb-0"><thead><tr><th>Student</th><th>Class</th><th>Portal username</th><th>Guardian phone</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php if(!$students): ?><tr><td colspan="6"><div class="empty-state"><strong>No students found</strong><span>Add a student record to get started.</span></div></td></tr><?php endif; ?>
<?php foreach($students as $row): ?><tr><td><strong><?= h($row['full_name']) ?></strong><small class="d-block text-secondary"><?= h($row['student_no']) ?></small></td><td><?= h($row['class_name']) ?></td><td><?= h($row['username'] ?? 'Login not set') ?></td><td><?= h($row['guardian_phone'] ?: '—') ?></td><td><span class="status-pill <?= h($row['status']) ?>"><?= h(ucfirst($row['status'])) ?></span></td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="students.php?action=edit&amp;id=<?= (int)$row['id'] ?>">Edit</a> <form class="d-inline" method="post" data-confirm="Delete this student account, marks, and attendance?"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php endif;require __DIR__.'/includes/footer.php'; ?>