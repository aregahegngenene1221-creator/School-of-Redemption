<?php
require_once __DIR__ . '/../includes/layout.php';
require_login('admin');
$pdo = pdo();

$id = (int)($_GET['id'] ?? 0);
$student = [
    'full_name' => '',
    'username' => '',
    'email' => '',
    'admission_no' => '',
    'class_name' => '',
    'status' => 'active',
];
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=? AND role='student'");
    $stmt->execute([$id]);
    $student = $stmt->fetch() ?: $student;
}

if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? '')) ?: null;
    $admissionNo = trim((string)($_POST['admission_no'] ?? '')) ?: null;
    $className = trim((string)($_POST['class_name'] ?? '')) ?: null;
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    $password = trim((string)($_POST['password'] ?? ''));

    if ($fullName === '' || $username === '') {
        flash('error', 'Full name and username are required.');
        redirect($id ? "student_form.php?id=$id" : 'student_form.php');
    }

    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE users SET full_name=?, username=?, email=?, admission_no=?, class_name=?, status=? WHERE id=? AND role='student'");
            $stmt->execute([$fullName, $username, $email, $admissionNo, $className, $status, $id]);
            if ($password !== '') {
                $stmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
                $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            flash('success', 'Student updated.');
        } else {
            $hash = password_hash($password !== '' ? $password : DEFAULT_STUDENT_PASSWORD, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, username, email, password, role, admission_no, class_name, status) VALUES (?,?,?,?, 'student', ?, ?, ?)");
            $stmt->execute([$fullName, $username, $email, $hash, $admissionNo, $className, $status]);
            flash('success', 'Student created. Default password applied if none was entered.');
        }
        redirect('admin/students.php');
    } catch (Throwable $e) {
        flash('error', 'Unable to save student: ' . $e->getMessage());
        redirect($id ? "student_form.php?id=$id" : 'student_form.php');
    }
}

render_layout_start($id ? 'Edit Student' : 'Add Student', 'students');
?>
<div class="panel-card p-4">
  <form method="post" class="row g-3">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($student['id'] ?? 0) ?>">
    <div class="col-md-6">
      <label class="form-label">Full Name</label>
      <input type="text" name="full_name" class="form-control" value="<?= e((string)$student['full_name']) ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Username</label>
      <input type="text" name="username" class="form-control" value="<?= e((string)$student['username']) ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" value="<?= e((string)($student['email'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Admission No.</label>
      <input type="text" name="admission_no" class="form-control" value="<?= e((string)($student['admission_no'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Class</label>
      <input type="text" name="class_name" class="form-control" value="<?= e((string)($student['class_name'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Status</label>
      <select name="status" class="form-select">
        <option value="active" <?= (($student['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Active</option>
        <option value="inactive" <?= (($student['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive</option>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Password <?= $id ? '(optional reset)' : '(default applied if blank)' ?></label>
      <input type="password" name="password" class="form-control" placeholder="<?= e(DEFAULT_STUDENT_PASSWORD) ?>">
    </div>
    <div class="col-12">
      <button class="btn btn-primary"><?= $id ? 'Update Student' : 'Create Student' ?></button>
      <a href="students.php" class="btn btn-outline-secondary">Back</a>
    </div>
  </form>
</div>
<?php render_layout_end(); ?>
