<?php
require_once __DIR__ . '/../includes/layout.php';
require_login('student');
$user = current_user();
$pdo = pdo();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT ea.*, u.full_name, u.username, e.title AS exam_title
    FROM exam_attempts ea
    JOIN users u ON u.id = ea.student_id
    JOIN exams e ON e.id = ea.exam_id
    WHERE ea.id=? AND ea.student_id=?
");
$stmt->execute([$id, (int)$user['id']]);
$result = $stmt->fetch();
if (!$result) exit('Result not found.');

$stmt = $pdo->prepare("
    SELECT aa.*, q.question_text, q.correct_option
    FROM attempt_answers aa
    JOIN questions q ON q.id = aa.question_id
    WHERE aa.attempt_id=?
    ORDER BY aa.id ASC
");
$stmt->execute([$id]);
$answers = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Print Result</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { padding: 24px; font-family: Arial, sans-serif; }
    .print-card { border: 1px solid #ddd; border-radius: 10px; padding: 18px; }
    @media print { .no-print { display: none !important; } body { padding: 0; } .print-card { border: 0; } }
  </style>
</head>
<body>
<div class="no-print mb-3">
  <button class="btn btn-primary" onclick="window.print()">Print Now</button>
</div>
<div class="print-card">
  <h3 class="mb-1"><?= e($result['exam_title']) ?></h3>
  <div>Student: <strong><?= e($result['full_name']) ?></strong> (@<?= e($result['username']) ?>)</div>
  <div class="mb-3">Score: <?= number_format((float)$result['score'], 2) ?> / <?= number_format((float)$result['total_marks'], 2) ?> (<?= number_format((float)$result['percent'], 2) ?>%)</div>
  <table class="table table-bordered">
    <thead><tr><th>#</th><th>Question</th><th>Selected</th><th>Correct</th><th>Marks</th></tr></thead>
    <tbody>
      <?php foreach ($answers as $i => $a): ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($a['question_text']) ?></td>
        <td><?= e((string)($a['selected_option'] ?? '-')) ?></td>
        <td><?= e($a['correct_option']) ?></td>
        <td><?= (int)$a['marks_awarded'] ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
</body>
</html>
