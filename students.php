<?php
require_once __DIR__ . '/../includes/layout.php';
require_login('admin');
$pdo = pdo();

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM users WHERE id=? AND role='student'")->execute([$id]);
        flash('success', 'Student deleted.');
        redirect('admin/students.php');
    }

    if ($action === 'reset_password') {
        $id = (int)($_POST['id'] ?? 0);
        $hash = password_hash(DEFAULT_STUDENT_PASSWORD, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password=? WHERE id=? AND role='student'")->execute([$hash, $id]);
        flash('success', 'Password reset to the default password.');
        redirect('admin/students.php');
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$params = [];
$sql = "SELECT * FROM users WHERE role='student'";
if ($q !== '') {
    $sql .= " AND (full_name LIKE ? OR username LIKE ? OR admission_no LIKE ? OR class_name LIKE ?)";
    $like = "%$q%";
    $params = [$like, $like, $like, $like];
}
$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

render_layout_start('Manage Students', 'students');
?>
<div class="panel-card p-3 mb-3">
  <div class="d-flex flex-wrap justify-content-between gap-2 align-items-center">
    <form class="d-flex gap-2" method="get">
      <input type="text" name="q" class="form-control" placeholder="Search students..." value="<?= e($q) ?>">
      <button class="btn btn-outline-primary">Search</button>
    </form>
    <div class="d-flex gap-2">
      <a href="student_form.php" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Add Student</a>
      <a href="students_upload.php" class="btn btn-outline-primary"><i class="bi bi-upload me-1"></i>Bulk Upload</a>
    </div>
  </div>
</div>

<div class="panel-card p-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle" data-datatable>
      <thead>
        <tr>
          <th>#</th><th>Name</th><th>Username</th><th>Admission No.</th><th>Class</th><th>Status</th><th class="no-print">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($students as $i => $student): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= e($student['full_name']) ?></td>
          <td><?= e($student['username']) ?></td>
          <td><?= e($student['admission_no'] ?? '-') ?></td>
          <td><?= e($student['class_name'] ?? '-') ?></td>
          <td><span class="badge bg-<?= $student['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e($student['status']) ?></span></td>
          <td class="no-print">
            <a class="btn btn-sm btn-outline-primary" href="student_form.php?id=<?= (int)$student['id'] ?>">Edit</a>
            <form class="d-inline" method="post" onsubmit="return confirm('Reset to default password?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="reset_password">
              <input type="hidden" name="id" value="<?= (int)$student['id'] ?>">
              <button class="btn btn-sm btn-outline-warning">Reset</button>
            </form>
            <form class="d-inline" method="post" onsubmit="return confirm('Delete this student?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$student['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_layout_end(); ?>
