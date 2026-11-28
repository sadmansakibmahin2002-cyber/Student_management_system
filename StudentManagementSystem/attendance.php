<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin','teacher');

$days=['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
$getClasses=static function(string $date) use ($pdo): array {
    $user=current_user();
    if($user['role']==='admin'){
        return $pdo->query("SELECT DISTINCT class_name FROM students WHERE status='active' ORDER BY class_name")->fetchAll(PDO::FETCH_COLUMN);
    }
    $day=date('l',strtotime($date));
    $query=$pdo->prepare("SELECT DISTINCT r.class_name FROM routines r JOIN students s ON s.class_name=r.class_name AND s.status='active' WHERE r.teacher_id=:teacher AND r.day_of_week=:day ORDER BY r.class_name");
    $query->execute(['teacher'=>(int)$user['id'],'day'=>$day]);
    return $query->fetchAll(PDO::FETCH_COLUMN);
};
$error='';
$selectedDate=(string)($_GET['date'] ?? date('Y-m-d'));
if(!valid_date($selectedDate))$selectedDate=date('Y-m-d');
$classes=$getClasses($selectedDate);
$selectedClass=trim((string)($_GET['class'] ?? ($classes[0] ?? '')));

if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $selectedDate=trim((string)($_POST['attendance_date'] ?? ''));
    $selectedClass=trim((string)($_POST['class_name'] ?? ''));
    if(!valid_date($selectedDate)){
        $error='Choose a valid attendance date.';
        $selectedDate=date('Y-m-d');
    }
    $classes=$getClasses($selectedDate);
    $marks=$_POST['attendance'] ?? [];
    if(!$error&&!in_array($selectedClass,$classes,true))$error='You are not assigned to take attendance for this class on that date.';
    elseif(!$error&&!is_array($marks))$error='Attendance data is invalid.';
    if(!$error){
        try{
            $studentsQuery=$pdo->prepare("SELECT id FROM students WHERE class_name=:class AND status='active'");
            $studentsQuery->execute(['class'=>$selectedClass]);
            $studentIds=array_map('intval',$studentsQuery->fetchAll(PDO::FETCH_COLUMN));
            $pdo->beginTransaction();
            $save=$pdo->prepare('INSERT INTO attendance(student_id,attendance_date,status,marked_by) VALUES(:student_id,:day,:status,:marker) ON DUPLICATE KEY UPDATE status=VALUES(status),marked_by=VALUES(marked_by)');
            $clear=$pdo->prepare('DELETE FROM attendance WHERE student_id=:student_id AND attendance_date=:day');
            foreach($studentIds as $studentId){
                $status=$marks[(string)$studentId] ?? '';
                if(!is_string($status))throw new RuntimeException('Invalid attendance value.');
                if($status==='')$clear->execute(['student_id'=>$studentId,'day'=>$selectedDate]);
                elseif(in_array($status,['present','absent','late'],true))$save->execute(['student_id'=>$studentId,'day'=>$selectedDate,'status'=>$status,'marker'=>(int)current_user()['id']]);
                else throw new RuntimeException('Invalid attendance value.');
            }
            $pdo->commit();
            flash('success','Attendance saved for '.$selectedClass.' on '.$selectedDate.'.');
            redirect('attendance.php?date='.urlencode($selectedDate).'&class='.urlencode($selectedClass));
        }catch(Throwable $exception){
            if($pdo->inTransaction())$pdo->rollBack();
            $error='Could not save attendance. Refresh and try again.';
        }
    }
}

$classes=$getClasses($selectedDate);
if(!in_array($selectedClass,$classes,true))$selectedClass=(string)($classes[0] ?? '');
$students=[];
if($selectedClass!==''){
    $query=$pdo->prepare("SELECT s.id,s.student_no,s.full_name,s.class_name,a.status FROM students s LEFT JOIN attendance a ON a.student_id=s.id AND a.attendance_date=:day WHERE s.status='active' AND s.class_name=:class ORDER BY s.full_name");
    $query->execute(['day'=>$selectedDate,'class'=>$selectedClass]);
    $students=$query->fetchAll();
}
$totals=['present'=>0,'absent'=>0,'late'=>0,'unmarked'=>0];
foreach($students as $student)$totals[$student['status']?:'unmarked']++;
$pageTitle='Attendance';$activePage='attendance';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow"><?= current_user()['role']==='admin'?'Administration':'Teacher workspace' ?></div><h1><?= current_user()['role']==='admin'?'Attendance':'Take attendance' ?></h1><p><?= current_user()['role']==='admin'?'Record or update attendance by class.':'You can mark classes assigned to you on the selected day.' ?></p></div></div>
<?php if($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<section class="panel-card mb-3"><form method="get" action="attendance.php" class="d-flex align-items-end gap-3 flex-wrap"><div><label class="form-label" for="date">Date</label><input class="form-control" type="date" id="date" name="date" required value="<?= h($selectedDate) ?>"></div><div><label class="form-label" for="class">Class</label><select class="form-select" id="class" name="class" <?= !$classes?'disabled':'' ?>><?php foreach($classes as $class): ?><option value="<?= h($class) ?>" <?= $selectedClass===$class?'selected':'' ?>><?= h($class) ?></option><?php endforeach; ?></select></div><button class="btn btn-outline-secondary">Load class</button><div class="attendance-counts ms-auto"><span class="count-present"><?= $totals['present'] ?> present</span><span class="count-late"><?= $totals['late'] ?> late</span><span class="count-absent"><?= $totals['absent'] ?> absent</span><span class="count-unmarked"><?= $totals['unmarked'] ?> unmarked</span></div></form></section>
<?php if(current_user()['role']==='teacher'&&!$classes): ?><div class="alert alert-info">You have no active class scheduled for <?= h(date('l',strtotime($selectedDate))) ?>. Choose a date when one of your classes meets or ask the administrator to update your routine.</div><?php endif; ?>
<?php if($selectedClass!==''): ?>
<form method="post" action="attendance.php" id="attendance-form"><?= csrf_field() ?><input type="hidden" name="attendance_date" value="<?= h($selectedDate) ?>"><input type="hidden" name="class_name" value="<?= h($selectedClass) ?>">
<section class="panel-card table-panel"><div class="panel-heading"><div><h2><?= h($selectedClass) ?> register</h2><p><?= count($students) ?> active student<?= count($students)===1?'':'s' ?> · <?= h(date('l',strtotime($selectedDate))) ?>, <?= h($selectedDate) ?></p></div><button type="button" class="btn btn-sm btn-outline-primary" data-mark-all="present">Mark all present</button></div><div class="table-responsive"><table class="table align-middle app-table attendance-table mb-0"><thead><tr><th>Student</th><th>Student ID</th><th class="text-end">Attendance</th></tr></thead><tbody>
<?php if(!$students): ?><tr><td colspan="3"><div class="empty-state"><strong>No active students in this class</strong><span>Update the student directory first.</span></div></td></tr><?php endif; ?>
<?php foreach($students as $student): ?><tr><td><strong><?= h($student['full_name']) ?></strong></td><td><?= h($student['student_no']) ?></td><td class="text-end"><div class="attendance-options" role="group" aria-label="Attendance for <?= h($student['full_name']) ?>"><?php foreach(['present'=>'Present','absent'=>'Absent','late'=>'Late'] as $value=>$label): ?><label class="attendance-option <?= $student['status']===$value?'selected '.$value:'' ?>"><input type="radio" name="attendance[<?= (int)$student['id'] ?>]" value="<?= h($value) ?>" <?= $student['status']===$value?'checked':'' ?>><span><?= h($label) ?></span></label><?php endforeach; ?><label class="attendance-option <?= !$student['status']?'selected unmarked':'' ?>"><input type="radio" name="attendance[<?= (int)$student['id'] ?>]" value="" <?= !$student['status']?'checked':'' ?>><span>Clear</span></label></div></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php if($students): ?><div class="d-flex justify-content-end mt-3"><button class="btn btn-primary">Save attendance</button></div><?php endif; ?></form>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>