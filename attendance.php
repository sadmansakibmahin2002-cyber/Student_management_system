<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin', 'teacher');

$error = '';
$selectedDate = (string) ($_GET['date'] ?? date('Y-m-d'));
if (!valid_date($selectedDate)) $selectedDate = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $selectedDate = trim((string) ($_POST['attendance_date'] ?? ''));
    $marks = $_POST['attendance'] ?? [];
    if (!valid_date($selectedDate)) {
        $error = 'Choose a valid attendance date.';
    } elseif (!is_array($marks)) {
        $error = 'Attendance data was invalid.';
    } else {
        try {
            $pdo->beginTransaction();
            $activeIds = $pdo->query("SELECT id FROM students WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
            $activeIds = array_map('intval', $activeIds);
            $upsert = $pdo->prepare('INSERT INTO attendance (student_id, attendance_date, status, marked_by) VALUES (:student_id, :attendance_date, :status, :marked_by) ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by)');
            $remove = $pdo->prepare('DELETE FROM attendance WHERE student_id = :student_id AND attendance_date = :attendance_date');
            foreach ($activeIds as $studentId) {
                $status = (string) ($marks[(string) $studentId] ?? '');
                if ($status === '') {
                    $remove->execute(['student_id' => $studentId, 'attendance_date' => $selectedDate]);
                } elseif (in_array($status, ['present', 'absent', 'late'], true)) {
                    $upsert->execute([
                        'student_id' => $studentId,
                        'attendance_date' => $selectedDate,
                        'status' => $status,
                        'marked_by' => (int) current_user()['id'],
                    ]);
                } else {
                    throw new RuntimeException('An attendance status was invalid.');
                }
            }
            $pdo->commit();
            flash('success', 'Attendance saved for ' . $selectedDate . '.');
            redirect('attendance.php?date=' . urlencode($selectedDate));
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Could not save attendance. Please refresh and try again.';
        }
    }
}

$query = $pdo->prepare("SELECT s.id, s.student_no, s.full_name, s.class_name, a.status FROM students s LEFT JOIN attendance a ON a.student_id = s.id AND a.attendance_date = :day WHERE s.status = 'active' ORDER BY s.class_name, s.full_name");
$query->execute(['day' => $selectedDate]);
$students = $query->fetchAll();
$totals = ['present' => 0, 'absent' => 0, 'late' => 0, 'unmarked' => 0];
foreach ($students as $student) $totals[$student['status'] ?: 'unmarked']++;

$pageTitle = 'Attendance';
$activePage = 'attendance';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Daily register</div><h1>Attendance</h1><p>Mark attendance for active students. Changes are saved to the shared database.</p></div></div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<div class="attendance-toolbar panel-card">
  <form method="get" action="attendance.php" class="d-flex align-items-center gap-2 flex-wrap"><label for="date" class="form-label mb-0 fw-semibold">Attendance date</label><input class="form-control date-control" id="date" name="date" type="date" value="<?= h($selectedDate) ?>"><button class="btn btn-outline-secondary" type="submit">Load date</button></form>
  <div class="attendance-counts"><span class="count-present"><?= $totals['present'] ?> present</span><span class="count-late"><?= $totals['late'] ?> late</span><span class="count-absent"><?= $totals['absent'] ?> absent</span><span class="count-unmarked"><?= $totals['unmarked'] ?> unmarked</span></div>
</div>
<form method="post" action="attendance.php" id="attendance-form">
  <?= csrf_field() ?><input type="hidden" name="attendance_date" value="<?= h($selectedDate) ?>">
  <section class="panel-card table-panel"><div class="panel-heading"><div><h2>Class register</h2><p><?= count($students) ?> active student<?= count($students) === 1 ? '' : 's' ?></p></div><button class="btn btn-sm btn-outline-primary" type="button" data-mark-all="present">Mark all present</button></div>
    <div class="table-responsive"><table class="table align-middle app-table attendance-table mb-0"><thead><tr><th>Student</th><th>Class</th><th class="text-end">Status</th></tr></thead><tbody>
    <?php if (!$students): ?><tr><td colspan="3"><div class="empty-state"><strong>No active students</strong><span>The administrator must add active student records first.</span></div></td></tr><?php endif; ?>
    <?php foreach ($students as $student): ?><tr><td><strong><?= h($student['full_name']) ?></strong><small class="d-block text-secondary"><?= h($student['student_no']) ?></small></td><td><?= h($student['class_name']) ?></td><td class="text-end"><div class="attendance-options" role="group" aria-label="Attendance for <?= h($student['full_name']) ?>">
      <?php foreach (['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late'] as $value => $label): ?><label class="attendance-option <?= $student['status'] === $value ? 'selected ' . $value : '' ?>"><input type="radio" name="attendance[<?= (int) $student['id'] ?>]" value="<?= h($value) ?>" <?= $student['status'] === $value ? 'checked' : '' ?>><span><?= h($label) ?></span></label><?php endforeach; ?>
      <label class="attendance-option <?= !$student['status'] ? 'selected unmarked' : '' ?>"><input type="radio" name="attendance[<?= (int) $student['id'] ?>]" value="" <?= !$student['status'] ? 'checked' : '' ?>><span>Clear</span></label>
    </div></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </section>
  <?php if ($students): ?><div class="d-flex justify-content-end mt-3"><button class="btn btn-primary" type="submit">Save attendance</button></div><?php endif; ?>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>