<?php
require_once __DIR__ . '/../includes/layout.php';
require_login('admin');
$pdo = pdo();

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE exams SET is_active=0")->execute();
        $pdo->prepare("UPDATE exams SET is_active=1 WHERE id=?")->execute([$id]);
        $pdo->commit();
        flash('success', 'Active exam updated.');
        redirect('admin/exams.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM exams WHERE id=?")->execute([$id]);
        flash('success', 'Exam deleted.');
        redirect('admin/exams.php');
    }

    $title = trim((string)($_POST['title'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? ''));
    $duration = (int)($_POST['duration_minutes'] ?? 60);
    $instructions = trim((string)($_POST['instructions'] ?? ''));
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $id = (int)($_POST['id'] ?? 0);

    if ($title === '' || $subject === '') {
        flash('error', 'Title and subject are required.');
        redirect('admin/exams.php');
    }

    try {
        $pdo->beginTransaction();
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE exams SET title=?, subject=?, duration_minutes=?, instructions=?, is_active=? WHERE id=?");
            $stmt->execute([$title, $subject, $duration, $instructions, $isActive, $id]);
        } else {
            if ($isActive) {
                $pdo->query("UPDATE exams SET is_active=0");
            }
            $stmt = $pdo->prepare("INSERT INTO exams (title, subject, duration_minutes, instructions, is_active) VALUES (?,?,?,?,?)");
            $stmt->execute([$title, $subject, $duration, $instructions, $isActive]);
        }
        if ($isActive) {
            $lastId = $id > 0 ? $id : (int)$pdo->lastInsertId();
            $stmt = $pdo->prepare("UPDATE exams SET is_active=0 WHERE id <> ?");
            $stmt->execute([$lastId]);
            $pdo->prepare("UPDATE exams SET is_active=1 WHERE id=?")->execute([$lastId]);
        }
        $pdo->commit();
        flash('success', 'Exam saved successfully.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', 'Unable to save exam: ' . $e->getMessage());
    }
    redirect('admin/exams.php');
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM exams WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
$exams = $pdo->query("SELECT * FROM exams ORDER BY id DESC")->fetchAll();

render_layout_start('Manage Exams', 'exams');
?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="panel-card p-3">
      <h5 class="mb-3"><?= $editing ? 'Edit Exam' : 'Create Exam' ?></h5>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e((string)($editing['id'] ?? '')) ?>">
        <div class="mb-3">
          <label class="form-label">Exam Title</label>
          <input type="text" name="title" class="form-control" value="<?= e((string)($editing['title'] ?? '')) ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Subject</label>
          <input type="text" name="subject" class="form-control" value="<?= e((string)($editing['subject'] ?? '')) ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Duration (minutes)</label>
          <input type="number" name="duration_minutes" class="form-control" min="1" value="<?= e((string)($editing['duration_minutes'] ?? '60')) ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Instructions</label>
          <textarea name="instructions" class="form-control" rows="5"><?= e((string)($editing['instructions'] ?? '')) ?></textarea>
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="is_active" id="activeExam" <?= (($editing['is_active'] ?? 0) ? 'checked' : '') ?>>
          <label class="form-check-label" for="activeExam">Set as active exam</label>
        </div>
        <button class="btn btn-primary"><?= $editing ? 'Update' : 'Create' ?></button>
        <?php if ($editing): ?><a class="btn btn-outline-secondary" href="exams.php">Cancel</a><?php endif; ?>
      </form>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="panel-card p-3">
      <h5 class="mb-3">Exam List</h5>
      <div class="table-responsive">
        <table class="table table-hover align-middle" data-datatable>
          <thead>
            <tr>
              <th>#</th><th>Title</th><th>Subject</th><th>Duration</th><th>Status</th><th class="no-print">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($exams as $i => $exam): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><?= e($exam['title']) ?></td>
              <td><?= e($exam['subject']) ?></td>
              <td><?= (int)$exam['duration_minutes'] ?> min</td>
              <td>
                <?php if ($exam['is_active']): ?>
                  <span class="badge bg-success">Active</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Inactive</span>
                <?php endif; ?>
              </td>
              <td class="no-print">
                <a href="?edit=<?= (int)$exam['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete this exam?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$exam['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
                <form method="post" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?= (int)$exam['id'] ?>">
                  <button class="btn btn-sm btn-outline-success">Activate</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php render_layout_end(); ?>
