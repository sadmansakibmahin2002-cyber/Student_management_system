<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$totalStudents = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$activeStudents = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE status = 'active'")->fetchColumn();
$classes = (int) $pdo->query("SELECT COUNT(DISTINCT class_name) FROM students WHERE status = 'active'")->fetchColumn();
$today = date('Y-m-d');
$summaryQuery = $pdo->prepare("SELECT COUNT(*) AS marked, SUM(status IN ('present', 'late')) AS here, SUM(status = 'absent') AS absent FROM attendance WHERE attendance_date = :today");
$summaryQuery->execute(['today' => $today]);
$summary = $summaryQuery->fetch();
$recent = $pdo->query('SELECT id, student_no, full_name, class_name, status, created_at FROM students ORDER BY created_at DESC, id DESC LIMIT 6')->fetchAll();
$classRows = $pdo->query("SELECT class_name, COUNT(*) AS total FROM students WHERE status = 'active' GROUP BY class_name ORDER BY class_name")->fetchAll();

$pageTitle = 'Overview';
$activePage = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
  <div><div class="eyebrow">School overview</div><h1>Good day, <?= h(explode(' ', current_user()['full_name'])[0]) ?></h1><p>Here is the latest activity in your student system.</p></div>
  <?php if (current_user()['role'] === 'admin'): ?><a class="btn btn-primary" href="students.php?action=create">＋ Add student</a><?php else: ?><a class="btn btn-primary" href="attendance.php">✓ Take attendance</a><?php endif; ?>
</div>
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Total students <span>♙</span></div><div class="stat-value"><?= $totalStudents ?></div><div class="stat-note">In the directory</div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Active students <span>◉</span></div><div class="stat-value"><?= $activeStudents ?></div><div class="stat-note">Currently enrolled</div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Active classes <span>▤</span></div><div class="stat-value"><?= $classes ?></div><div class="stat-note">With enrolled students</div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Today's attendance <span>✓</span></div><div class="stat-value"><?= (int) $summary['marked'] ? round(((int) $summary['here'] / (int) $summary['marked']) * 100) . '%' : '—' ?></div><div class="stat-note"><?= (int) $summary['marked'] ? (int) $summary['here'] . ' present/late · ' . (int) $summary['absent'] . ' absent' : 'No marks recorded today' ?></div></div></div>
</div>
<div class="row g-3">
  <div class="col-xl-8"><section class="panel-card h-100"><div class="panel-heading"><div><h2>Recently added students</h2><p>Latest records in the directory</p></div><?php if (current_user()['role'] === 'admin'): ?><a href="students.php" class="text-link">Student directory →</a><?php endif; ?></div>
    <div class="table-responsive"><table class="table align-middle app-table mb-0"><thead><tr><th>Student</th><th>Class</th><th>Student ID</th><th>Status</th></tr></thead><tbody>
      <?php if (!$recent): ?><tr><td colspan="4"><div class="empty-state"><strong>No students yet</strong><span>Add student records to get started.</span></div></td></tr><?php endif; ?>
      <?php foreach ($recent as $student): ?><tr><td><strong><?= h($student['full_name']) ?></strong></td><td><?= h($student['class_name']) ?></td><td><?= h($student['student_no']) ?></td><td><span class="status-pill <?= h($student['status']) ?>"><?= h(ucfirst($student['status'])) ?></span></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </section></div>
  <div class="col-xl-4"><section class="panel-card h-100"><div class="panel-heading"><div><h2>Students by class</h2><p>Active enrollment</p></div></div>
    <?php if (!$classRows): ?><div class="empty-state"><strong>No class data</strong><span>Classes appear here after students are added.</span></div><?php else: $max = max(array_map(static fn($row) => (int) $row['total'], $classRows)); ?>
      <div class="class-chart"><?php foreach ($classRows as $row): ?><div class="class-row"><span><?= h($row['class_name']) ?></span><div class="progress"><div class="progress-bar" style="width: <?= round((int) $row['total'] / $max * 100) ?>%"></div></div><strong><?= (int) $row['total'] ?></strong></div><?php endforeach; ?></div>
    <?php endif; ?>
  </section></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>