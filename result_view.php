<?php
require_once __DIR__ . '/../includes/layout.php';
require_login('student');
$user = current_user();
$pdo = pdo();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT ea.*, e.title AS exam_title, u.full_name, u.username
    FROM exam_attempts ea
    JOIN exams e ON e.id = ea.exam_id
    JOIN users u ON u.id = ea.student_id
    WHERE ea.id=? AND ea.student_id=?
");
$stmt->execute([$id, (int)$user['id']]);
$result = $stmt->fetch();
if (!$result) exit('Result not found.');

$stmt = $pdo->prepare("
    SELECT aa.*, q.question_text, q.correct_option, q.option_a, q.option_b, q.option_c, q.option_d, q.tag
    FROM attempt_answers aa
    JOIN questions q ON q.id = aa.question_id
    WHERE aa.attempt_id=?
    ORDER BY aa.id ASC
");
$stmt->execute([$id]);
$answers = $stmt->fetchAll();

render_layout_start('Result Details', 'results');
?>
<div class="result-card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
      <h4 class="mb-1"><?= e($result['exam_title']) ?></h4>
      <div class="text-muted">Student: <?= e($result['full_name']) ?> (@<?= e($result['username']) ?>)</div>
      <div class="text-muted">Submitted: <?= e(format_dt($result['submitted_at'])) ?></div>
    </div>
    <div class="text-end">
      <div class="display-6 fw-bold text-primary"><?= number_format((float)$result['percent'], 2) ?>%</div>
      <div><?= number_format((float)$result['score'], 2) ?> / <?= number_format((float)$result['total_marks'], 2) ?></div>
      <a href="result_print.php?id=<?= (int)$result['id'] ?>" target="_blank" class="btn btn-outline-secondary mt-2">Print</a>
    </div>
  </div>

  <div class="accordion" id="studentAnswers">
    <?php foreach ($answers as $idx => $a): ?>
      <div class="accordion-item">
        <h2 class="accordion-header">
          <button class="accordion-button <?= $idx ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#s<?= (int)$a['id'] ?>">
            Question <?= $idx + 1 ?> — <?= e($a['tag'] ?? 'General') ?> — <?= $a['is_correct'] ? 'Correct' : 'Wrong' ?>
          </button>
        </h2>
        <div id="s<?= (int)$a['id'] ?>" class="accordion-collapse collapse <?= $idx ? '' : 'show' ?>" data-bs-parent="#studentAnswers">
          <div class="accordion-body">
            <p class="fw-semibold"><?= e($a['question_text']) ?></p>
            <div><strong>Your answer:</strong> <?= e((string)($a['selected_option'] ?? '-')) ?></div>
            <div><strong>Correct answer:</strong> <?= e($a['correct_option']) ?></div>
            <div><strong>Marks earned:</strong> <?= number_format((float)$a['marks_awarded'], 2) ?></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php render_layout_end(); ?>
