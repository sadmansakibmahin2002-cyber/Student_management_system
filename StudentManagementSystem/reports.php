<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin','teacher');
$from=(string)($_GET['from'] ?? date('Y-m-01'));
$to=(string)($_GET['to'] ?? date('Y-m-d'));
if(!valid_date($from))$from=date('Y-m-01');
if(!valid_date($to))$to=date('Y-m-d');
$error=$from>$to?'Start date must be on or before the end date.':'';
$rows=[];$totals=['present'=>0,'late'=>0,'absent'=>0];
if(!$error){
 $sql='SELECT a.attendance_date,a.status,s.student_no,s.full_name,s.class_name,u.full_name AS marked_by FROM attendance a JOIN students s ON s.id=a.student_id JOIN users u ON u.id=a.marked_by WHERE a.attendance_date BETWEEN :from_date AND :to_date';
 $params=['from_date'=>$from,'to_date'=>$to];
 if(current_user()['role']==='teacher'){
  $sql.=" AND EXISTS (SELECT 1 FROM routines r WHERE r.teacher_id=:teacher_id AND r.class_name=s.class_name AND r.day_of_week=DAYNAME(a.attendance_date))";
  $params['teacher_id']=(int)current_user()['id'];
 }
 $sql.=' ORDER BY a.attendance_date DESC,s.class_name,s.full_name';
 $query=$pdo->prepare($sql);$query->execute($params);$rows=$query->fetchAll();
 foreach($rows as $row)$totals[$row['status']]++;
}
$pageTitle='Attendance reports';$activePage='reports';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">School records</div><h1>Attendance reports</h1><p><?= current_user()['role']==='teacher'?'Attendance for your assigned classes.':'Attendance records across the school.' ?></p></div></div>
<?php if($error): ?><div class="alert alert-warning"><?= h($error) ?></div><?php endif; ?>
<section class="panel-card mb-3"><form method="get" class="d-flex align-items-end gap-3 flex-wrap"><div><label class="form-label" for="from">From</label><input class="form-control" type="date" id="from" name="from" value="<?= h($from) ?>"></div><div><label class="form-label" for="to">To</label><input class="form-control" type="date" id="to" name="to" value="<?= h($to) ?>"></div><button class="btn btn-primary">View report</button></form></section>
<div class="row g-3 mb-3"><div class="col-4"><div class="stat-card"><div class="stat-label">Present</div><div class="stat-value"><?= $totals['present'] ?></div></div></div><div class="col-4"><div class="stat-card"><div class="stat-label">Late</div><div class="stat-value"><?= $totals['late'] ?></div></div></div><div class="col-4"><div class="stat-card"><div class="stat-label">Absent</div><div class="stat-value"><?= $totals['absent'] ?></div></div></div></div>
<section class="panel-card table-panel"><div class="panel-heading"><div><h2>Attendance details</h2><p><?= count($rows) ?> marks · <?= h($from) ?> to <?= h($to) ?></p></div></div><div class="table-responsive"><table class="table align-middle app-table mb-0"><thead><tr><th>Date</th><th>Student</th><th>Class</th><th>Status</th><th>Marked by</th></tr></thead><tbody><?php if(!$rows&& !$error): ?><tr><td colspan="5"><div class="empty-state"><strong>No attendance found</strong><span>Try another date range.</span></div></td></tr><?php endif; ?><?php foreach($rows as $row): ?><tr><td><?= h($row['attendance_date']) ?></td><td><strong><?= h($row['full_name']) ?></strong><small class="d-block text-secondary"><?= h($row['student_no']) ?></small></td><td><?= h($row['class_name']) ?></td><td><span class="status-pill <?= h($row['status']) ?>"><?= h(ucfirst($row['status'])) ?></span></td><td><?= h($row['marked_by']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>