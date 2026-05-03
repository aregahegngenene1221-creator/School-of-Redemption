<?php
require_once __DIR__ . '/../includes/layout.php';
require_login('admin');
$pdo = pdo();

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $pdo->prepare("DELETE FROM questions WHERE id=?")->execute([(int)$_POST['id']]);
        flash('success', 'Question deleted.');
        redirect('admin/questions.php');
    }
}

$exams = $pdo->query("SELECT id, title FROM exams ORDER BY id DESC")->fetchAll();
$examId = (int)($_GET['exam_id'] ?? 0);

$sql = "SELECT q.*, e.title AS exam_title FROM questions q JOIN exams e ON e.id=q.exam_id";
$params = [];
if ($examId > 0) {
    $sql .= " WHERE q.exam_id=?";
    $params[] = $examId;
}
$sql .= " ORDER BY q.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$questions = $stmt->fetchAll();

render_layout_start('Manage Questions', 'questions');
?>
<div class="panel-card p-3 mb-3">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <form method="get" class="d-flex gap-2 align-items-center">
      <select name="exam_id" class="form-select">
        <option value="0">All Exams</option>
        <?php foreach ($exams as $exam): ?>
          <option value="<?= (int)$exam['id'] ?>" <?= $examId === (int)$exam['id'] ? 'selected' : '' ?>>
            <?= e($exam['title']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline-primary">Filter</button>
    </form>
    <div class="d-flex gap-2">
      <a href="question_form.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Add Question</a>
      <a href="question_upload.php" class="btn btn-outline-primary"><i class="bi bi-upload me-1"></i>Bulk Upload</a>
    </div>
  </div>
</div>

<div class="panel-card p-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle" data-datatable>
      <thead>
        <tr>
          <th>#</th><th>Exam</th><th>Subject</th><th>Tag</th><th>Question</th><th>Correct</th><th>Marks</th><th class="no-print">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($questions as $i => $q): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= e($q['exam_title']) ?></td>
          <td><?= e($q['subject']) ?></td>
          <td><span class="badge bg-info text-dark"><?= e($q['tag'] ?? '-') ?></span></td>
          <td><?= e(mb_strimwidth($q['question_text'], 0, 70, '...')) ?></td>
          <td><span class="badge bg-success"><?= e($q['correct_option']) ?></span></td>
          <td><?= (int)$q['marks'] ?></td>
          <td class="no-print">
            <a class="btn btn-sm btn-outline-primary" href="question_form.php?id=<?= (int)$q['id'] ?>">Edit</a>
            <form class="d-inline" method="post" onsubmit="return confirm('Delete this question?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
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
