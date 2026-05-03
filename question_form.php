<?php
require_once __DIR__ . '/../includes/layout.php';
require_login('admin');
$pdo = pdo();
$exams = $pdo->query("SELECT * FROM exams ORDER BY id DESC")->fetchAll();

$id = (int)($_GET['id'] ?? 0);
$q = [
    'exam_id' => $exams[0]['id'] ?? 0,
    'subject' => '',
    'topic' => '',
    'tag' => '',
    'question_text' => '',
    'option_a' => '',
    'option_b' => '',
    'option_c' => '',
    'option_d' => '',
    'correct_option' => 'A',
    'marks' => 1,
];
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM questions WHERE id=?");
    $stmt->execute([$id]);
    $q = $stmt->fetch() ?: $q;
}

if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $examId = (int)($_POST['exam_id'] ?? 0);
    $subject = trim((string)($_POST['subject'] ?? ''));
    $topic = trim((string)($_POST['topic'] ?? '')) ?: null;
    $tag = trim((string)($_POST['tag'] ?? '')) ?: null;
    $question = trim((string)($_POST['question_text'] ?? ''));
    $a = trim((string)($_POST['option_a'] ?? ''));
    $b = trim((string)($_POST['option_b'] ?? ''));
    $c = trim((string)($_POST['option_c'] ?? ''));
    $d = trim((string)($_POST['option_d'] ?? ''));
    $correct = strtoupper(trim((string)($_POST['correct_option'] ?? 'A')));
    $marks = max(1, (int)($_POST['marks'] ?? 1));

    if ($examId <= 0 || $subject === '' || $question === '') {
        flash('error', 'Exam, subject, and question text are required.');
        redirect($id ? "question_form.php?id=$id" : 'question_form.php');
    }

    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE questions SET exam_id=?, subject=?, topic=?, tag=?, question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, marks=? WHERE id=?");
            $stmt->execute([$examId, $subject, $topic, $tag, $question, $a, $b, $c, $d, $correct, $marks, $id]);
            flash('success', 'Question updated.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO questions (exam_id, subject, topic, tag, question_text, option_a, option_b, option_c, option_d, correct_option, marks) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$examId, $subject, $topic, $tag, $question, $a, $b, $c, $d, $correct, $marks]);
            flash('success', 'Question created.');
        }
        redirect('admin/questions.php');
    } catch (Throwable $e) {
        flash('error', 'Unable to save question: ' . $e->getMessage());
        redirect($id ? "question_form.php?id=$id" : 'question_form.php');
    }
}

render_layout_start($id ? 'Edit Question' : 'Add Question', 'questions');
?>
<div class="panel-card p-4">
  <form method="post" class="row g-3">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($q['id'] ?? 0) ?>">
    <div class="col-md-6">
      <label class="form-label">Exam</label>
      <select name="exam_id" class="form-select" required>
        <?php foreach ($exams as $exam): ?>
          <option value="<?= (int)$exam['id'] ?>" <?= ((int)($q['exam_id'] ?? 0) === (int)$exam['id']) ? 'selected' : '' ?>>
            <?= e($exam['title']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Subject</label>
      <input type="text" name="subject" class="form-control" value="<?= e((string)$q['subject']) ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Topic</label>
      <input type="text" name="topic" class="form-control" value="<?= e((string)($q['topic'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Tag</label>
      <input type="text" name="tag" class="form-control" value="<?= e((string)($q['tag'] ?? '')) ?>">
    </div>
    <div class="col-12">
      <label class="form-label">Question</label>
      <textarea name="question_text" class="form-control" rows="4" required><?= e((string)$q['question_text']) ?></textarea>
    </div>
    <div class="col-md-6"><label class="form-label">Option A</label><input type="text" name="option_a" class="form-control" value="<?= e((string)$q['option_a']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Option B</label><input type="text" name="option_b" class="form-control" value="<?= e((string)$q['option_b']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Option C</label><input type="text" name="option_c" class="form-control" value="<?= e((string)$q['option_c']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Option D</label><input type="text" name="option_d" class="form-control" value="<?= e((string)$q['option_d']) ?>" required></div>
    <div class="col-md-4">
      <label class="form-label">Correct Answer</label>
      <select name="correct_option" class="form-select" required>
        <?php foreach (['A','B','C','D'] as $opt): ?>
          <option value="<?= $opt ?>" <?= (($q['correct_option'] ?? 'A') === $opt) ? 'selected' : '' ?>><?= $opt ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Marks</label>
      <input type="number" min="1" name="marks" class="form-control" value="<?= (int)($q['marks'] ?? 1) ?>">
    </div>
    <div class="col-12">
      <button class="btn btn-primary"><?= $id ? 'Update Question' : 'Create Question' ?></button>
      <a href="questions.php" class="btn btn-outline-secondary">Back</a>
    </div>
  </form>
</div>
<?php render_layout_end(); ?>
