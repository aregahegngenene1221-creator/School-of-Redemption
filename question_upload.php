<?php
require_once __DIR__ . '/../includes/layout.php';
require_login('admin');
$pdo = pdo();
$exams = $pdo->query("SELECT id, title FROM exams ORDER BY id DESC")->fetchAll();

if (is_post()) {
    verify_csrf();
    $examId = (int)($_POST['exam_id'] ?? 0);
    if ($examId <= 0) {
        flash('error', 'Select an exam first.');
        redirect('admin/question_upload.php');
    }
    if (!isset($_FILES['file']) || ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        flash('error', 'Please select a valid CSV or Excel file.');
        redirect('admin/question_upload.php');
    }
    $result = bulk_import_questions_from_file($_FILES['file'], $examId);
    flash('success', "Imported {$result['imported']} questions, skipped {$result['skipped']} rows.");
}

render_layout_start('Bulk Upload Questions', 'questions');
?>
<div class="panel-card p-4">
  <h5 class="mb-3">Upload Question Bank</h5>
  <form method="post" enctype="multipart/form-data" class="row g-3">
    <?= csrf_field() ?>
    <div class="col-md-5">
      <label class="form-label">Exam</label>
      <select name="exam_id" class="form-select" required>
        <option value="">Choose exam</option>
        <?php foreach ($exams as $exam): ?>
          <option value="<?= (int)$exam['id'] ?>"><?= e($exam['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-5">
      <label class="form-label">File</label>
      <input type="file" name="file" class="form-control" accept=".csv,.xlsx,.xls" required>
    </div>
    <div class="col-md-2 d-flex align-items-end">
      <button class="btn btn-primary w-100"><i class="bi bi-upload me-1"></i>Import</button>
    </div>
  </form>
  <div class="mt-4 text-muted small">
    Expected columns: subject, topic, tag, question_text, option_a, option_b, option_c, option_d, correct_option, marks
  </div>
</div>
<?php render_layout_end(); ?>
