<?php
require_once __DIR__ . '/../includes/layout.php';
require_login('student');
$user = current_user();
$pdo = pdo();

$stmt = $pdo->prepare("
    SELECT ea.*, e.title AS exam_title
    FROM exam_attempts ea
    JOIN exams e ON e.id = ea.exam_id
    WHERE ea.student_id=?
    ORDER BY ea.id DESC
");
$stmt->execute([(int)$user['id']]);
$results = $stmt->fetchAll();

render_layout_start('My Results', 'results');
?>
<div class="panel-card p-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle" data-datatable>
      <thead>
        <tr>
          <th>#</th><th>Exam</th><th>Status</th><th>Score</th><th>Total</th><th>Percent</th><th>Started</th><th>Submitted</th><th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($results as $i => $r): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= e($r['exam_title']) ?></td>
          <td><span class="badge bg-<?= $r['status'] === 'submitted' ? 'success' : 'warning' ?>"><?= e($r['status']) ?></span></td>
          <td><?= number_format((float)$r['score'], 2) ?></td>
          <td><?= number_format((float)$r['total_marks'], 2) ?></td>
          <td><strong><?= number_format((float)$r['percent'], 2) ?>%</strong></td>
          <td><?= e(format_dt($r['started_at'])) ?></td>
          <td><?= e(format_dt($r['submitted_at'])) ?></td>
          <td><a href="result_view.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary">View</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_layout_end(); ?>
