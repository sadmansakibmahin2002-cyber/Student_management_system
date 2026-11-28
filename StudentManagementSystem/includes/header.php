<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? '';
$user = current_user();
$notice = flash();
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle) ?> · Student Management System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
<link href="assets/css/app.css" rel="stylesheet"></head><body>
<div class="app-shell">
<aside class="sidebar" id="sidebar"><a class="brand" href="dashboard.php"><span class="brand-mark">S</span><span>Campus Desk</span></a>
<div class="nav-caption"><?= h(ucfirst($user['role'] ?? '')) ?> workspace</div><nav class="nav flex-column gap-1" aria-label="Main navigation">
<a class="nav-link <?= active_nav('dashboard',$activePage) ?>" href="dashboard.php"><span>▦</span>Dashboard</a>
<?php if (($user['role'] ?? '') === 'admin'): ?>
<a class="nav-link <?= active_nav('students',$activePage) ?>" href="students.php"><span>♙</span>Students</a>
<a class="nav-link <?= active_nav('teachers',$activePage) ?>" href="teachers.php"><span>♧</span>Teachers</a>
<a class="nav-link <?= active_nav('routines',$activePage) ?>" href="routines.php"><span>▦</span>Class routine</a>
<a class="nav-link <?= active_nav('marks',$activePage) ?>" href="marks.php"><span>✎</span>Manage marks</a>
<a class="nav-link <?= active_nav('attendance',$activePage) ?>" href="attendance.php"><span>✓</span>Attendance</a>
<a class="nav-link <?= active_nav('reports',$activePage) ?>" href="reports.php"><span>▤</span>Reports</a>
<?php elseif (($user['role'] ?? '') === 'teacher'): ?>
<a class="nav-link <?= active_nav('routines',$activePage) ?>" href="routines.php"><span>▦</span>My class routine</a>
<a class="nav-link <?= active_nav('attendance',$activePage) ?>" href="attendance.php"><span>✓</span>Take attendance</a>
<a class="nav-link <?= active_nav('reports',$activePage) ?>" href="reports.php"><span>▤</span>Attendance reports</a>
<?php else: ?>
<a class="nav-link <?= active_nav('my_details',$activePage) ?>" href="my_details.php"><span>♙</span>My details</a>
<a class="nav-link <?= active_nav('my_marks',$activePage) ?>" href="my_marks.php"><span>✎</span>My marks</a>
<a class="nav-link <?= active_nav('my_attendance',$activePage) ?>" href="my_attendance.php"><span>✓</span>My attendance</a>
<a class="nav-link <?= active_nav('my_routine',$activePage) ?>" href="my_routine.php"><span>▦</span>Class routine</a>
<?php endif; ?>
</nav><div class="sidebar-note"><strong>Campus Desk</strong>School records for admins, teachers, and students.</div></aside>
<main class="main-area"><header class="topbar"><div class="topbar-left"><button class="btn menu-toggle" type="button" data-sidebar-toggle aria-label="Toggle menu">☰</button><div class="breadcrumb-label">Campus / <b><?= h($pageTitle) ?></b></div></div>
<div class="account-area"><div class="account-avatar"><?= h(strtoupper(substr((string)($user['full_name'] ?? 'U'),0,1))) ?></div><div class="account-copy"><strong><?= h($user['full_name'] ?? '') ?></strong><small><?= h(ucfirst($user['role'] ?? '')) ?></small></div><a class="btn btn-sm btn-outline-secondary" href="account.php">Password</a><form action="logout.php" method="post" class="ms-1"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" type="submit">Sign out</button></form></div></header>
<div class="content-area"><?php if ($notice): ?><div class="alert alert-<?= h($notice['type']) ?> alert-dismissible fade show" role="alert"><?= h($notice['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>