<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('student');
$student=student_profile();$pageTitle='My details';$activePage='my_details';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Student portal</div><h1>My details</h1><p>Your student information stored by the school.</p></div></div>
<div class="row g-3"><div class="col-lg-8"><section class="panel-card"><div class="panel-heading"><div><h2>Student profile</h2><p>Contact the school administrator to correct these details.</p></div><span class="status-pill <?= h($student['status']) ?>"><?= h(ucfirst($student['status'])) ?></span></div><div class="row g-3">
<?php $fields=['Student ID'=>$student['student_no'],'Full name'=>$student['full_name'],'Class'=>$student['class_name'],'Gender'=>$student['gender']?:'—','Date of birth'=>$student['date_of_birth']?:'—','Email'=>$student['email']?:'—','Enrollment date'=>$student['enrollment_date']];foreach($fields as $label=>$value): ?><div class="col-sm-6"><div class="detail-label"><?= h($label) ?></div><div class="detail-value"><?= h($value) ?></div></div><?php endforeach; ?>
</div></section></div><div class="col-lg-4"><section class="panel-card"><div class="panel-heading"><div><h2>Guardian details</h2><p>Contact information on file</p></div></div><div class="detail-label">Guardian</div><div class="detail-value mb-3"><?= h($student['guardian_name']?:'—') ?></div><div class="detail-label">Phone</div><div class="detail-value mb-3"><?= h($student['guardian_phone']?:'—') ?></div><div class="detail-label">Address</div><div class="detail-value"><?= nl2br(h($student['address']?:'—')) ?></div></section></div></div>
<?php require __DIR__.'/includes/footer.php'; ?>