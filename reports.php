<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin', 'teacher');

$from = (string) ($_GET['from'] ?? date('Y-m-01'));
$to = (string) ($_GET['to'] ?? date('Y-m-d'));
if (!valid_date($from)) $from = date('Y-m-01');
if (!valid_date($to)) $to = date('Y-m-d');
$error = $from > $to ? 'The start date must be before or equal to the end date.' : '';

$rows = [];
$totals = ['present' => 0, 'late' => 0, 'absent' => 0];
if ($error === '') {
    $query = $pdo->prepare('SELECT a.attendance_date, a.status, s.student_no, s.full_name, s.class_name, u.full_name AS marked_by_name FROM attendance a JOIN students s ON s.id = a.student_id JOIN users u ON u.id = a.marked_by WHERE a.attendance_date BETWEEN :from_date AND :to_date ORDER BY a.attendance_date DESC, s.class_name, s.full_name');
    $query->execute(['from_date' => $from, 'to_date' => $to]);
    $rows = $query->fetchAll();
    foreach ($rows as $row) $totals[$row['status']]++;
}
$pageTitle = 'Attendance reports';
$activePage = 'reports';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Records</div><h1>Attendance reports</h1><p>Review attendance marks recorded for a date range.</p></div></div>
<?php if ($error !== ''): ?><div class="alert alert-warning"><?= h($error) ?></div><?php endif; ?>
<section class="panel-card report-filter"><form method="get" action="reports.php" class="d-flex gap-3 align-items-end flex-wrap"><div><label class="form-label" for="from">From</label><input class="form-control date-control" id="from" type="date" name="from" value="<?= h($from) ?>"></div><div><label class="form-label" for="to">To</label><input class="form-control date-control" id="to" type="date" name="to" value="<?= h($to) ?>"></div><button class="btn btn-primary" type="submit">View report</button></form></section>
<div class="row g-3 my-1">
  <div class="col-4"><div class="stat-card compact"><div class="stat-label">Present</div><div class="stat-value"><?= $totals['present'] ?></div></div></div>
  <div class="col-4"><div class="stat-card compact"><div class="stat-label">Late</div><div class="stat-value"><?= $totals['late'] ?></div></div></div>
  <div class="col-4"><div class="stat-card compact"><div class="stat-label">Absent</div><div class="stat-value"><?= $totals['absent'] ?></div></div></div>
</div>
<section class="panel-card table-panel mt-3"><div class="panel-heading"><div><h2>Attendance details</h2><p><?= count($rows) ?> attendance mark<?= count($rows) === 1 ? '' : 's' ?> · <?= h($from) ?> to <?= h($to) ?></p></div></div>
  <div class="table-responsive"><table class="table align-middle app-table mb-0"><thead><tr><th>Date</th><th>Student</th><th>Class</th><th>Status</th><th>Marked by</th></tr></thead><tbody>
  <?php if (!$rows && $error === ''): ?><tr><td colspan="5"><div class="empty-state"><strong>No attendance marks in this range</strong><span>Choose another range or record attendance first.</span></div></td></tr><?php endif; ?>
  <?php foreach ($rows as $row): ?><tr><td><?= h($row['attendance_date']) ?></td><td><strong><?= h($row['full_name']) ?></strong><small class="d-block text-secondary"><?= h($row['student_no']) ?></small></td><td><?= h($row['class_name']) ?></td><td><span class="status-pill <?= h($row['status']) ?>"><?= h(ucfirst($row['status'])) ?></span></td><td><?= h($row['marked_by_name']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>