<?php
require_once __DIR__ . '/../includes/layout.php';
require_login('student');
$user = current_user();
$pdo = pdo();
$summary = student_score_summary((int)$user['id']);
$exam = active_exam();

$stmt = $pdo->prepare("
    SELECT ea.*, e.title AS exam_title
    FROM exam_attempts ea
    JOIN exams e ON e.id = ea.exam_id
    WHERE ea.student_id=?
    ORDER BY ea.id DESC
    LIMIT 5
");
$stmt->execute([(int)$user['id']]);
$recent = $stmt->fetchAll();

render_layout_start('Student Dashboard', 'dashboard');
?>
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card p-3"><div class="text-muted small">Attempts</div><div class="stat-value"><?= (int)$summary['attempts'] ?></div></div></div>
  <div class="col-md-3"><div class="stat-card p-3"><div class="text-muted small">Total Score</div><div class="stat-value"><?= number_format((float)$summary['score'], 2) ?></div></div></div>
  <div class="col-md-3"><div class="stat-card p-3"><div class="text-muted small">Average %</div><div class="stat-value"><?= number_format((float)$summary['avg_percent'], 2) ?>%</div></div></div>
  <div class="col-md-3"><div class="stat-card p-3"><div class="text-muted small">Active Exam</div><div class="stat-value"><?= $exam ? 1 : 0 ?></div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="panel-card p-3">
      <h5 class="mb-3">Welcome, <?= e($user['full_name']) ?></h5>
      <p class="text-muted">Use the exam area to start the active test. Your answers are scored automatically and stored securely.</p>
      <a href="exam.php" class="btn btn-primary"><i class="bi bi-pencil-square me-1"></i>Take Exam</a>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="panel-card p-3">
      <h5 class="mb-3">Recent Results</h5>
      <div class="list-group list-group-flush">
        <?php foreach ($recent as $r): ?>
          <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="result_view.php?id=<?= (int)$r['id'] ?>">
            <span><?= e($r['exam_title']) ?></span>
            <span class="badge bg-primary"><?= number_format((float)$r['percent'], 2) ?>%</span>
          </a>
        <?php endforeach; ?>
        <?php if (!$recent): ?><div class="text-muted">No result found yet.</div><?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php render_layout_end(); ?>
