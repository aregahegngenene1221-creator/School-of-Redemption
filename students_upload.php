<?php
require_once __DIR__ . '/../includes/layout.php';
require_login('admin');

if (is_post()) {
    verify_csrf();
    if (!isset($_FILES['file']) || ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        flash('error', 'Please select a valid CSV or Excel file.');
        redirect('admin/students_upload.php');
    }
    $result = bulk_import_students_from_file($_FILES['file']);
    flash('success', "Imported {$result['imported']} students, skipped {$result['skipped']} rows.");
}

render_layout_start('Bulk Upload Students', 'students');
?>
<div class="panel-card p-4">
  <h5 class="mb-3">Import Students</h5>
  <p class="text-muted">Upload CSV now, or XLSX if PhpSpreadsheet is installed. Columns may include: full_name, username, email, admission_no, class_name, password.</p>
  <form method="post" enctype="multipart/form-data" class="row g-3">
    <?= csrf_field() ?>
    <div class="col-md-8">
      <input type="file" name="file" class="form-control" accept=".csv,.xlsx,.xls" required>
    </div>
    <div class="col-md-4">
      <button class="btn btn-primary w-100"><i class="bi bi-upload me-1"></i>Upload File</button>
    </div>
  </form>
  <div class="mt-4">
    <a href="students.php" class="btn btn-outline-secondary">Back to students</a>
  </div>
</div>
<?php render_layout_end(); ?>
