<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function render_sidebar_links(string $role, string $active): void
{
    $adminLinks = [
        'dashboard' => ['admin/dashboard.php', 'Dashboard', 'bi-speedometer2'],
        'exams' => ['admin/exams.php', 'Exams', 'bi-journal-bookmark'],
        'questions' => ['admin/questions.php', 'Questions', 'bi-question-circle'],
        'students' => ['admin/students.php', 'Students', 'bi-people'],
        'results' => ['admin/results.php', 'Results', 'bi-clipboard-data'],
        'invites' => ['admin/invites.php', 'Invite Codes', 'bi-key'],
    ];
    $studentLinks = [
        'dashboard' => ['student/dashboard.php', 'Dashboard', 'bi-speedometer2'],
        'exam' => ['student/exam.php', 'Take Exam', 'bi-pencil-square'],
        'results' => ['student/results.php', 'My Results', 'bi-clipboard-check'],
    ];
    $links = $role === 'admin' ? $adminLinks : $studentLinks;
    foreach ($links as $key => [$href, $label, $icon]) {
        $class = $active === $key ? 'active' : '';
        echo '<a class="nav-link sidebar-link ' . $class . '" href="' . e(url($href)) . '"><i class="bi ' . e($icon) . ' me-2"></i>' . e($label) . '</a>';
    }
}

function render_layout_start(string $title, string $active = ''): void
{
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    $role = $user['role'];
    $brand = $role === 'admin' ? 'Admin Panel' : 'Student Portal';
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(APP_NAME . ' | ' . $title) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/simple-datatables@9.0.3/dist/style.css" rel="stylesheet">
  <link href="<?= e(url('public/assets/css/style.css')) ?>" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body class="app-body">
<div class="container-fluid">
  <div class="row min-vh-100 g-0">
    <aside class="col-12 col-md-3 col-lg-2 app-sidebar p-3">
      <div class="brand-box mb-4">
        <div class="brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
        <div>
          <div class="brand-title"><?= e(APP_NAME) ?></div>
          <div class="brand-subtitle"><?= e($brand) ?></div>
        </div>
      </div>
      <div class="user-card mb-3">
        <div class="fw-semibold"><?= e((string)$user['full_name']) ?></div>
        <div class="text-muted small">@<?= e((string)$user['username']) ?></div>
      </div>
      <nav class="nav flex-column gap-1">
        <?php render_sidebar_links($role, $active); ?>
      </nav>
    </aside>
    <main class="col-12 col-md-9 col-lg-10 app-main">
      <div class="topbar d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
          <h3 class="mb-0"><?= e($title) ?></h3>
          <div class="text-muted small">National-exam style dashboard and secure quiz management</div>
        </div>
        <div class="d-flex gap-2 align-items-center">
          <a href="<?= e(url($role === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php')) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-house me-1"></i>Home</a>
          <a href="<?= e(url('logout.php')) ?>" class="btn btn-danger btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
        </div>
      </div>
      <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
      <?php if ($msg = flash('error')): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?>
<?php
}

function render_layout_end(): void
{
    ?>
    </main>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/simple-datatables@9.0.3"></script>
<script>
document.querySelectorAll('[data-datatable]').forEach(function(table) {
    if (window.simpleDatatables && table) {
        new simpleDatatables.DataTable(table);
    }
});
</script>
</body>
</html>
<?php
}
