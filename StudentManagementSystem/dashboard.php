<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$role=current_user()['role'];
$pageTitle='Dashboard';$activePage='dashboard';

if($role==='admin'){
 $total=(int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
 $active=(int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn();
 $teachers=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='teacher' AND is_active=1")->fetchColumn();
 $marks=(int)$pdo->query('SELECT COUNT(*) FROM marks')->fetchColumn();
 $recent=$pdo->query('SELECT student_no,full_name,class_name,status FROM students ORDER BY created_at DESC LIMIT 6')->fetchAll();
}elseif($role==='teacher'){
 $day=date('l');
 $q=$pdo->prepare("SELECT r.*,u.full_name AS teacher_name FROM routines r JOIN users u ON u.id=r.teacher_id WHERE r.teacher_id=:id AND r.day_of_week=:day ORDER BY r.start_time");
 $q->execute(['id'=>(int)current_user()['id'],'day'=>$day]);$todayLessons=$q->fetchAll();

 $countQuery=$pdo->prepare('SELECT COUNT(DISTINCT class_name) FROM routines WHERE teacher_id=:id');$countQuery->execute(['id'=>(int)current_user()['id']]);$classCount=(int)$countQuery->fetchColumn();
}else{
 $profile=student_profile();
 $summary=$pdo->prepare("SELECT COUNT(*) AS total,SUM(status='present') AS present,SUM(status='late') AS late,SUM(status='absent') AS absent FROM attendance WHERE student_id=:id");
 $summary->execute(['id'=>(int)$profile['id']]);$attendanceSummary=$summary->fetch();
 $marksQuery=$pdo->prepare('SELECT COUNT(*) FROM marks WHERE student_id=:id');$marksQuery->execute(['id'=>(int)$profile['id']]);$markCount=(int)$marksQuery->fetchColumn();
 $today=date('l');$routine=$pdo->prepare("SELECT r.*,u.full_name AS teacher_name FROM routines r JOIN users u ON u.id=r.teacher_id WHERE r.class_name=:class AND r.day_of_week=:day ORDER BY r.start_time");$routine->execute(['class'=>$profile['class_name'],'day'=>$today]);$todayLessons=$routine->fetchAll();
}
require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow"><?= $role==='student'?'Student portal':($role==='teacher'?'Teacher portal':'Administration') ?></div><h1>Welcome, <?= h(explode(' ',current_user()['full_name'])[0]) ?></h1><p><?= $role==='student'?'Your school information at a glance.':($role==='teacher'?'Your teaching workspace for today.':'School records and activity at a glance.') ?></p></div>
<?php if($role==='admin'): ?><a class="btn btn-primary" href="students.php?action=create">＋ Add student</a><?php elseif($role==='teacher'): ?><a class="btn btn-primary" href="attendance.php">✓ Take attendance</a><?php else: ?><a class="btn btn-primary" href="my_marks.php">View my marks →</a><?php endif; ?></div>

<?php if($role==='admin'): ?>
<div class="row g-3 mb-4"><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">All students</div><div class="stat-value"><?= $total ?></div></div></div><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Active students</div><div class="stat-value"><?= $active ?></div></div></div><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Active teachers</div><div class="stat-value"><?= $teachers ?></div></div></div><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Mark records</div><div class="stat-value"><?= $marks ?></div></div></div></div>
<div class="row g-3"><div class="col-xl-8"><section class="panel-card table-panel"><div class="panel-heading"><div><h2>Recently added students</h2><p>Latest directory entries</p></div><a class="text-link" href="students.php">Student directory →</a></div><div class="table-responsive"><table class="table app-table mb-0"><thead><tr><th>Student</th><th>Class</th><th>ID</th><th>Status</th></tr></thead><tbody><?php if(!$recent): ?><tr><td colspan="4"><div class="empty-state"><strong>No students yet</strong><span>Add a student to start.</span></div></td></tr><?php endif; ?><?php foreach($recent as $row): ?><tr><td><strong><?= h($row['full_name']) ?></strong></td><td><?= h($row['class_name']) ?></td><td><?= h($row['student_no']) ?></td><td><span class="status-pill <?= h($row['status']) ?>"><?= h(ucfirst($row['status'])) ?></span></td></tr><?php endforeach; ?></tbody></table></div></section></div><div class="col-xl-4"><section class="panel-card"><div class="panel-heading"><div><h2>Admin actions</h2><p>Manage the school portal</p></div></div><div class="d-grid gap-2"><a class="btn btn-outline-primary" href="teachers.php">Manage teacher accounts</a><a class="btn btn-outline-primary" href="routines.php">Set class routines</a><a class="btn btn-outline-primary" href="marks.php">Enter student marks</a></div></section></div></div>

<?php elseif($role==='teacher'): ?>
<div class="row g-3 mb-4"><div class="col-md-4"><div class="stat-card"><div class="stat-label">Today</div><div class="stat-value" style="font-size:22px"><?= h($day) ?></div><div class="stat-note"><?= h(date('F j, Y')) ?></div></div></div><div class="col-md-4"><div class="stat-card"><div class="stat-label">Lessons today</div><div class="stat-value"><?= count($todayLessons) ?></div></div></div><div class="col-md-4"><div class="stat-card"><div class="stat-label">Assigned classes</div><div class="stat-value"><?= $classCount ?></div><div class="stat-note"><a href="routines.php">View weekly routine</a></div></div></div></div>
<section class="panel-card table-panel"><div class="panel-heading"><div><h2>Today's lessons</h2><p>Your assigned classes for <?= h($day) ?></p></div><a class="btn btn-sm btn-primary" href="attendance.php">Take attendance</a></div><div class="table-responsive"><table class="table app-table align-middle mb-0"><thead><tr><th>Time</th><th>Class</th><th>Subject</th><th>Room</th></tr></thead><tbody><?php if(!$todayLessons): ?><tr><td colspan="4"><div class="empty-state"><strong>No lessons scheduled today</strong><span>Check your weekly routine for upcoming classes.</span></div></td></tr><?php endif; ?><?php foreach($todayLessons as $lesson): ?><tr><td><?= h(substr($lesson['start_time'],0,5)) ?>–<?= h(substr($lesson['end_time'],0,5)) ?></td><td><?= h($lesson['class_name']) ?></td><td><strong><?= h($lesson['subject']) ?></strong></td><td><?= h($lesson['room']?:'—') ?></td></tr><?php endforeach; ?></tbody></table></div></section>

<?php else:
$total=(int)$attendanceSummary['total'];$present=(int)$attendanceSummary['present'];$late=(int)$attendanceSummary['late'];$absent=(int)$attendanceSummary['absent'];$rate=$total?round(($present+$late)*100/$total):0;
?>
<div class="row g-3 mb-4"><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">My class</div><div class="stat-value" style="font-size:21px"><?= h($profile['class_name']) ?></div></div></div><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Attendance rate</div><div class="stat-value"><?= $total?$rate.'%':'—' ?></div></div></div><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Days recorded</div><div class="stat-value"><?= $total ?></div></div></div><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Mark records</div><div class="stat-value"><?= $markCount ?></div></div></div></div>
<div class="row g-3"><div class="col-xl-7"><section class="panel-card"><div class="panel-heading"><div><h2>Quick links</h2><p>Your personal school portal</p></div></div><div class="d-grid gap-2"><a class="btn btn-outline-primary text-start" href="my_details.php">View my student details</a><a class="btn btn-outline-primary text-start" href="my_marks.php">View exam marks</a><a class="btn btn-outline-primary text-start" href="my_attendance.php">View attendance history</a><a class="btn btn-outline-primary text-start" href="my_routine.php">View class routine</a></div></section></div><div class="col-xl-5"><section class="panel-card table-panel"><div class="panel-heading"><div><h2>Today's class routine</h2><p><?= h($today) ?> · <?= h($profile['class_name']) ?></p></div></div><div class="table-responsive"><table class="table app-table mb-0"><thead><tr><th>Time</th><th>Subject</th><th>Teacher</th></tr></thead><tbody><?php if(!$todayLessons): ?><tr><td colspan="3"><div class="empty-state"><strong>No classes today</strong></div></td></tr><?php endif; ?><?php foreach($todayLessons as $lesson): ?><tr><td><?= h(substr($lesson['start_time'],0,5)) ?></td><td><?= h($lesson['subject']) ?></td><td><?= h($lesson['teacher_name']) ?></td></tr><?php endforeach; ?></tbody></table></div></section></div></div>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>