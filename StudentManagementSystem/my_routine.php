<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('student');
$student=student_profile();
$query=$pdo->prepare("SELECT r.*,u.full_name AS teacher_name FROM routines r JOIN users u ON u.id=r.teacher_id WHERE r.class_name=:class ORDER BY FIELD(r.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),r.start_time");
$query->execute(['class'=>$student['class_name']]);$entries=$query->fetchAll();
$pageTitle='Class routine';$activePage='my_routine';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Student portal</div><h1>Class routine</h1><p>Weekly schedule for <?= h($student['class_name']) ?>.</p></div></div>
<section class="panel-card table-panel"><div class="panel-heading"><div><h2><?= h($student['class_name']) ?> weekly schedule</h2><p><?= count($entries) ?> lesson<?= count($entries)===1?'':'s' ?></p></div></div><div class="table-responsive"><table class="table align-middle app-table mb-0"><thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Teacher</th><th>Room</th></tr></thead><tbody><?php if(!$entries): ?><tr><td colspan="5"><div class="empty-state"><strong>No routine is available</strong><span>Ask the school administrator to publish your class schedule.</span></div></td></tr><?php endif; ?><?php foreach($entries as $entry): ?><tr><td class="routine-day"><?= h($entry['day_of_week']) ?></td><td><?= h(substr($entry['start_time'],0,5)) ?>–<?= h(substr($entry['end_time'],0,5)) ?></td><td><strong><?= h($entry['subject']) ?></strong></td><td><?= h($entry['teacher_name']) ?></td><td><?= h($entry['room']?:'—') ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>