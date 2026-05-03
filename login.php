<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('index.php');
}

if (is_post()) {
    verify_csrf();
    $identifier = trim((string)($_POST['identifier'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        flash('error', 'Enter your username/email and password.');
        redirect('login.php');
    }

    if (attempt_login($identifier, $password)) {
        $user = current_user();
        flash('success', 'Welcome back, ' . $user['full_name'] . '.');
        redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
    }

    flash('error', 'Invalid login details or inactive account.');
    redirect('login.php');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(APP_NAME) ?> | Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="<?= e(url('public/assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="row justify-content-center align-items-center min-vh-100">
    <div class="col-md-7 col-lg-5">
      <div class="panel-card p-4 p-md-5">
        <div class="text-center mb-4">
          <div class="display-6 fw-bold"><i class="bi bi-mortarboard-fill text-primary"></i></div>
          <h3 class="mt-2 mb-1"><?= e(APP_NAME) ?></h3>
          <p class="text-muted mb-0">Secure login for admins and students</p>
        </div>
        <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
        <?php if ($msg = flash('error')): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?>
        <form method="post" autocomplete="off">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Username or Email</label>
            <input type="text" name="identifier" class="form-control form-control-lg" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control form-control-lg" required>
          </div>
          <button class="btn btn-primary btn-lg w-100">
            <i class="bi bi-box-arrow-in-right me-1"></i> Login
          </button>
        </form>
        <div class="d-flex justify-content-between mt-4 small">
          <a href="register_admin.php" class="text-decoration-none">Admin registration with invite code</a>
          <span class="text-muted">Students are created by admin</span>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
