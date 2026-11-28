<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? '';
$user = current_user();
$notice = flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#17243b">
  <title><?= h($pageTitle) ?> · Student Desk</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
  <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="dashboard.php"><span class="brand-mark">S</span><span>Student Desk</span></a>
    <div class="nav-caption">Workspace</div>
    <nav class="nav flex-column gap-1" aria-label="Main navigation">
      <a class="nav-link <?= active_nav('dashboard', $activePage) ?>" href="dashboard.php"><span class="nav-glyph">▦</span>Overview</a>
      <?php if ($user && $user['role'] === 'admin'): ?>
      <a class="nav-link <?= active_nav('students', $activePage) ?>" href="students.php"><span class="nav-glyph">♙</span>Students</a>
      <a class="nav-link <?= active_nav('teachers', $activePage) ?>" href="teachers.php"><span class="nav-glyph">♧</span>Teachers</a>
      <?php endif; ?>
      <a class="nav-link <?= active_nav('attendance', $activePage) ?>" href="attendance.php"><span class="nav-glyph">✓</span>Attendance</a>
      <a class="nav-link <?= active_nav('reports', $activePage) ?>" href="reports.php"><span class="nav-glyph">▤</span>Reports</a>
    </nav>
    <div class="sidebar-note"><strong>Student Desk</strong>Student records and daily attendance.</div>
  </aside>
  <main class="main-area">
    <header class="topbar">
      <div class="topbar-left">
        <button class="btn menu-toggle" type="button" data-sidebar-toggle aria-label="Toggle navigation">☰</button>
        <div class="breadcrumb-label">Workspace <span>/</span> <b><?= h($pageTitle) ?></b></div>
      </div>
      <div class="account-area">
        <div class="account-avatar"><?= h(strtoupper(substr((string) ($user['full_name'] ?? 'U'), 0, 1))) ?></div>
        <div class="account-copy"><strong><?= h($user['full_name'] ?? '') ?></strong><small><?= h(ucfirst($user['role'] ?? '')) ?></small></div>
        <a class="btn btn-sm btn-outline-secondary" href="account.php">Password</a>
        <form action="logout.php" method="post" class="ms-1"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" type="submit">Sign out</button></form>
      </div>
    </header>
    <div class="content-area">
      <?php if ($notice): ?><div class="alert alert-<?= h($notice['type']) ?> alert-dismissible fade show" role="alert"><?= h($notice['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>