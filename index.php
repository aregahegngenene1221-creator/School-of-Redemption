<?php
require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user) {
    if ($user['role'] === 'admin') {
        redirect('admin/dashboard.php');
    }
    redirect('student/dashboard.php');
}
redirect('login.php');
