<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin');

$action = (string) ($_GET['action'] ?? 'list');
$errors = [];
$student = [
    'id' => '', 'student_no' => '', 'full_name' => '', 'class_name' => '', 'gender' => '',
    'date_of_birth' => '', 'email' => '', 'guardian_name' => '', 'guardian_phone' => '',
    'address' => '', 'enrollment_date' => date('Y-m-d'), 'status' => 'active',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $postAction = (string) ($_POST['action'] ?? '');
    if ($postAction === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id) {
            $delete = $pdo->prepare('DELETE FROM students WHERE id = :id');
            $delete->execute(['id' => $id]);
            flash('success', $delete->rowCount() ? 'Student and their attendance records were deleted.' : 'Student record was not found.');
        }
        redirect('students.php');
    }

    if ($postAction === 'save') {
        $student = [
            'id' => (string) ($_POST['id'] ?? ''),
            'student_no' => trim((string) ($_POST['student_no'] ?? '')),
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'class_name' => trim((string) ($_POST['class_name'] ?? '')),
            'gender' => trim((string) ($_POST['gender'] ?? '')),
            'date_of_birth' => trim((string) ($_POST['date_of_birth'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'guardian_name' => trim((string) ($_POST['guardian_name'] ?? '')),
            'guardian_phone' => trim((string) ($_POST['guardian_phone'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'enrollment_date' => trim((string) ($_POST['enrollment_date'] ?? '')),
            'status' => trim((string) ($_POST['status'] ?? 'active')),
        ];

        if ($student['student_no'] === '' || mb_strlen($student['student_no']) > 40) $errors[] = 'Enter a student ID (up to 40 characters).';
        if ($student['full_name'] === '' || mb_strlen($student['full_name']) > 120) $errors[] = 'Enter the student’s name (up to 120 characters).';
        if ($student['class_name'] === '' || mb_strlen($student['class_name']) > 80) $errors[] = 'Enter a class (up to 80 characters).';
        if ($student['email'] !== '' && !filter_var($student['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if (!in_array($student['gender'], ['', 'Female', 'Male', 'Other'], true)) $errors[] = 'Select a valid gender option.';
        if ($student['date_of_birth'] !== '' && !valid_date($student['date_of_birth'])) $errors[] = 'Enter a valid date of birth.';
        if (!valid_date($student['enrollment_date'])) $errors[] = 'Enter a valid enrollment date.';
        if (!in_array($student['status'], ['active', 'inactive'], true)) $errors[] = 'Select a valid student status.';

        $id = $student['id'] === '' ? null : filter_var($student['id'], FILTER_VALIDATE_INT);
        if ($student['id'] !== '' && !$id) $errors[] = 'Invalid student record.';
        if (!$errors) {
            $values = [
                'student_no' => $student['student_no'],
                'full_name' => $student['full_name'],
                'class_name' => $student['class_name'],
                'gender' => $student['gender'] === '' ? null : $student['gender'],
                'date_of_birth' => $student['date_of_birth'] === '' ? null : $student['date_of_birth'],
                'email' => $student['email'] === '' ? null : $student['email'],
                'guardian_name' => $student['guardian_name'] === '' ? null : $student['guardian_name'],
                'guardian_phone' => $student['guardian_phone'] === '' ? null : $student['guardian_phone'],
                'address' => $student['address'] === '' ? null : $student['address'],
                'enrollment_date' => $student['enrollment_date'],
                'status' => $student['status'],
            ];
            try {
                if ($id) {
                    $values['id'] = $id;
                    $statement = $pdo->prepare('UPDATE students SET student_no=:student_no, full_name=:full_name, class_name=:class_name, gender=:gender, date_of_birth=:date_of_birth, email=:email, guardian_name=:guardian_name, guardian_phone=:guardian_phone, address=:address, enrollment_date=:enrollment_date, status=:status WHERE id=:id');
                    $statement->execute($values);
                    flash('success', 'Student details updated.');
                } else {
                    $statement = $pdo->prepare('INSERT INTO students (student_no, full_name, class_name, gender, date_of_birth, email, guardian_name, guardian_phone, address, enrollment_date, status) VALUES (:student_no, :full_name, :class_name, :gender, :date_of_birth, :email, :guardian_name, :guardian_phone, :address, :enrollment_date, :status)');
                    $statement->execute($values);
                    flash('success', 'Student added to the directory.');
                }
                redirect('students.php');
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() === '23000') $errors[] = 'That student ID is already in use.';
                else $errors[] = 'Could not save the student. Check the submitted details and try again.';
            }
        }
        $action = $id ? 'edit' : 'create';
    }
}

if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id) { flash('warning', 'Choose a valid student record.'); redirect('students.php'); }
    $query = $pdo->prepare('SELECT * FROM students WHERE id = :id');
    $query->execute(['id' => $id]);
    $student = $query->fetch();
    if (!$student) { flash('warning', 'Student record not found.'); redirect('students.php'); }
}

$pageTitle = in_array($action, ['create', 'edit'], true) ? ($action === 'edit' ? 'Edit student' : 'Add student') : 'Students';
$activePage = 'students';
require __DIR__ . '/includes/header.php';

if (in_array($action, ['create', 'edit'], true)):
?>
<div class="page-heading"><div><div class="eyebrow">Student directory</div><h1><?= $action === 'edit' ? 'Edit student' : 'Add student' ?></h1><p>Enter the student’s enrollment and contact details.</p></div><a class="btn btn-outline-secondary" href="students.php">← Back to students</a></div>
<?php if ($errors): ?><div class="alert alert-danger"><strong>Please fix the following:</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<section class="panel-card form-panel"><form method="post" action="students.php">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= h($student['id']) ?>">
  <div class="form-section-title">Student details</div>
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label" for="student_no">Student ID <span class="text-danger">*</span></label><input class="form-control" id="student_no" name="student_no" maxlength="40" required value="<?= h($student['student_no']) ?>"></div>
    <div class="col-md-8"><label class="form-label" for="full_name">Full name <span class="text-danger">*</span></label><input class="form-control" id="full_name" name="full_name" maxlength="120" required value="<?= h($student['full_name']) ?>"></div>
    <div class="col-md-4"><label class="form-label" for="class_name">Class <span class="text-danger">*</span></label><input class="form-control" id="class_name" name="class_name" maxlength="80" required value="<?= h($student['class_name']) ?>" placeholder="e.g. Grade 8"></div>
    <div class="col-md-4"><label class="form-label" for="gender">Gender</label><select class="form-select" id="gender" name="gender"><option value="">Not specified</option><?php foreach (['Female','Male','Other'] as $option): ?><option value="<?= h($option) ?>" <?= $student['gender'] === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label" for="date_of_birth">Date of birth</label><input class="form-control" id="date_of_birth" name="date_of_birth" type="date" value="<?= h($student['date_of_birth']) ?>"></div>
    <div class="col-md-6"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" maxlength="190" value="<?= h($student['email']) ?>"></div>
    <div class="col-md-6"><label class="form-label" for="enrollment_date">Enrollment date <span class="text-danger">*</span></label><input class="form-control" id="enrollment_date" name="enrollment_date" type="date" required value="<?= h($student['enrollment_date']) ?>"></div>
  </div>
  <hr class="my-4"><div class="form-section-title">Guardian and contact details</div>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="guardian_name">Guardian name</label><input class="form-control" id="guardian_name" name="guardian_name" maxlength="120" value="<?= h($student['guardian_name']) ?>"></div>
    <div class="col-md-6"><label class="form-label" for="guardian_phone">Guardian phone</label><input class="form-control" id="guardian_phone" name="guardian_phone" maxlength="40" value="<?= h($student['guardian_phone']) ?>"></div>
    <div class="col-12"><label class="form-label" for="address">Address</label><textarea class="form-control" id="address" name="address" rows="3"><?= h($student['address']) ?></textarea></div>
    <div class="col-md-4"><label class="form-label" for="status">Enrollment status</label><select class="form-select" id="status" name="status"><option value="active" <?= $student['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $student['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
  </div>
  <div class="d-flex justify-content-end gap-2 mt-4"><a class="btn btn-outline-secondary" href="students.php">Cancel</a><button class="btn btn-primary" type="submit">Save student</button></div>
</form></section>
<?php
else:
$q = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT id, student_no, full_name, class_name, guardian_phone, enrollment_date, status FROM students';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE student_no LIKE :q1 OR full_name LIKE :q2 OR class_name LIKE :q3 OR guardian_phone LIKE :q4';
    $like = '%' . $q . '%';
    $params = ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
}
$sql .= ' ORDER BY full_name, student_no';
$query = $pdo->prepare($sql);
$query->execute($params);
$students = $query->fetchAll();
?>
<div class="page-heading"><div><div class="eyebrow">Directory</div><h1>Students</h1><p>Add, update, search, or remove student records.</p></div><a class="btn btn-primary" href="students.php?action=create">＋ Add student</a></div>
<form class="toolbar" method="get" action="students.php"><div class="search-field"><span>⌕</span><input class="form-control" type="search" name="q" value="<?= h($q) ?>" placeholder="Search name, ID, class, or phone…" aria-label="Search students"></div><button class="btn btn-outline-secondary" type="submit">Search</button><?php if ($q !== ''): ?><a class="btn btn-light" href="students.php">Clear</a><?php endif; ?></form>
<section class="panel-card table-panel"><div class="panel-heading"><div><h2>Student directory</h2><p><?= count($students) ?> record<?= count($students) === 1 ? '' : 's' ?></p></div></div>
  <div class="table-responsive"><table class="table align-middle app-table mb-0"><thead><tr><th>Student</th><th>Class</th><th>Guardian phone</th><th>Enrolled</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php if (!$students): ?><tr><td colspan="6"><div class="empty-state"><strong><?= $q !== '' ? 'No matching students' : 'Your directory is empty' ?></strong><span><?= $q !== '' ? 'Try a different search.' : 'Add a student to start the directory.' ?></span></div></td></tr><?php endif; ?>
  <?php foreach ($students as $row): ?><tr><td><strong><?= h($row['full_name']) ?></strong><small class="d-block text-secondary"><?= h($row['student_no']) ?></small></td><td><?= h($row['class_name']) ?></td><td><?= h($row['guardian_phone'] ?: '—') ?></td><td><?= h($row['enrollment_date']) ?></td><td><span class="status-pill <?= h($row['status']) ?>"><?= h(ucfirst($row['status'])) ?></span></td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="students.php?action=edit&amp;id=<?= (int) $row['id'] ?>">Edit</a> <form class="d-inline" method="post" action="students.php" data-confirm="Delete this student and their attendance history?"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php endif; require __DIR__ . '/includes/footer.php'; ?>