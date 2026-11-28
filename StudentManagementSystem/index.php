<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (!current_user()) redirect('login.php');
switch (current_user()['role']) {
    case 'admin':
    case 'teacher':
    case 'student':
        redirect('dashboard.php');
    default:
        redirect('login.php');
}