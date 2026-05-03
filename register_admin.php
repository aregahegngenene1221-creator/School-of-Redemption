<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('index.php');
}

if (is_post()) {
    verify_csrf();
    $invite = trim((string)($_POST['invite_code'] ?? ''));
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? '')) ?: null;
    $password = (string)($_POST['password'] ?? '');

    if ($invite === '' || $fullName === '' || $username === '' || $password === '') {
        flash('error', 'All required fields must be filled.');
        redirect('register_admin.php');
    }

    $pdo = pdo();
    $stmt = $pdo->prepare("SELECT * FROM admin_invites WHERE code=? LIMIT 1");
    $stmt->execute([$invite]);
    $code = $stmt->fetch();

    if (!$code || (int)$code['is_used'] === 1 || (!empty($code['expires_at']) && strtotime($code['expires_at']) < time())) {
        flash('error', 'Invalid or expired invitation code.');
        redirect('register_admin.php');
    }

    try {
        $pdo->beginTransaction();

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (full_name, username, email, password, role, status) VALUES (?,?,?,?, 'admin', 'active')");
        $stmt->execute([$fullName, $username, $email, $hash]);
        $adminId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare("UPDATE admin_invites SET is_used=1, used_by=? WHERE id=?");
        $stmt->execute([$adminId, $code['id']]);

        $pdo->commit();

        flash('success', 'Admin account created successfully. You can now log in.');
        redirect('login.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Registration failed: ' . $e->getMessage());
        redirect('register_admin.php');
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(APP_NAME) ?> | Admin Registration</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="<?= e(url('public/assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="row justify-content-center align-items-center min-vh-100">
    <div class="col-md-8 col-lg-6">
      <div class="panel-card p-4 p-md-5">
        <h3 class="mb-2"><i class="bi bi-key me-2 text-primary"></i>Admin Registration</h3>
        <p class="text-muted">Use a valid invitation code to create a secure admin account.</p>
        <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
        <?php if ($msg = flash('error')): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?>
        <form method="post">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Invitation Code</label>
            <input type="text" name="invite_code" class="form-control form-control-lg" required>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Full Name</label>
              <input type="text" name="full_name" class="form-control form-control-lg" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Username</label>
              <input type="text" name="username" class="form-control form-control-lg" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Email (optional)</label>
            <input type="email" name="email" class="form-control form-control-lg">
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control form-control-lg" required>
          </div>
          <button class="btn btn-primary btn-lg w-100">Create Admin Account</button>
        </form>
        <div class="text-center mt-3">
          <a href="login.php" class="text-decoration-none">Back to login</a>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
