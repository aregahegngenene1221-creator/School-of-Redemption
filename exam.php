<?php
require_once __DIR__ . '/../includes/layout.php';
require_login('student');
$user = current_user();
$pdo = pdo();
$exam = active_exam();

if (!$exam) {
    render_layout_start('Take Exam', 'exam');
    echo '<div class="panel-card p-4">No active exam is available right now.</div>';
    render_layout_end();
    exit;
}

$attempt = active_student_attempt((int)$user['id'], (int)$exam['id']);

if (is_post() && ($_POST['action'] ?? '') === 'start_exam') {
    verify_csrf();
    if (!$attempt) {
        $stmt = $pdo->prepare("INSERT INTO exam_attempts (exam_id, student_id, started_at, status) VALUES (?,?,NOW(),'ongoing')");
        $stmt->execute([(int)$exam['id'], (int)$user['id']]);
        $attempt = ['id' => (int)$pdo->lastInsertId(), 'exam_id' => (int)$exam['id']];
    }
    $_SESSION['current_attempt_id'] = (int)$attempt['id'];
    $_SESSION['current_exam_id'] = (int)$exam['id'];
}

$attemptId = (int)($_SESSION['current_attempt_id'] ?? 0);
if (!$attemptId && $attempt) {
    $attemptId = (int)$attempt['id'];
    $_SESSION['current_attempt_id'] = $attemptId;
    $_SESSION['current_exam_id'] = (int)$exam['id'];
}

$questions = question_rows_for_exam((int)$exam['id']);

render_layout_start('Take Exam', 'exam');
?>
<div class="panel-card p-4 mb-3">
  <div class="d-flex flex-wrap justify-content-between gap-2 align-items-center">
    <div>
      <h4 class="mb-1"><?= e($exam['title']) ?></h4>
      <div class="text-muted"><?= e($exam['subject']) ?> • <?= (int)$exam['duration_minutes'] ?> minutes</div>
    </div>
    <div class="text-end">
      <div class="small text-muted">Time Remaining</div>
      <div class="fs-4 fw-bold text-danger" id="timer">--:--</div>
    </div>
  </div>
  <hr>
  <div class="text-muted"><?= nl2br(e((string)($exam['instructions'] ?? ''))) ?></div>
  <?php if (!$attemptId): ?>
    <form method="post" class="mt-3">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="start_exam">
      <button class="btn btn-primary btn-lg"><i class="bi bi-play-circle me-1"></i>Start Exam</button>
    </form>
  <?php else: ?>
    <form id="examForm" method="post" action="submit_exam.php" class="mt-4">
      <?= csrf_field() ?>
      <input type="hidden" name="attempt_id" value="<?= (int)$attemptId ?>">
      <input type="hidden" name="answers_json" id="answers_json" value="{}">
      <input type="hidden" name="timed_out" id="timed_out" value="0">

      <div class="row g-3">
        <div class="col-lg-9">
          <div class="exam-box p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div class="badge bg-primary-subtle text-primary">Question <span id="qNum">1</span> of <?= count($questions) ?></div>
              <div class="text-muted small">Choose the best answer</div>
            </div>
            <div id="questionArea"></div>
            <div class="d-flex justify-content-between mt-4">
              <button type="button" class="btn btn-outline-secondary" id="prevBtn">Previous</button>
              <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-primary" id="saveBtn">Save Answer</button>
                <button type="button" class="btn btn-primary" id="nextBtn">Next</button>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-3">
          <div class="exam-box p-3">
            <div class="fw-semibold mb-2">Question Navigator</div>
            <div class="d-flex flex-wrap gap-2 exam-nav" id="navButtons"></div>
            <hr>
            <button type="submit" class="btn btn-success w-100">Submit Exam</button>
          </div>
        </div>
      </div>
    </form>

    <script>
    const questions = <?= json_encode($questions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    let idx = 0;
    let answers = {};
    const durationMinutes = <?= (int)$exam['duration_minutes'] ?>;
    let remaining = durationMinutes * 60;

    const questionArea = document.getElementById('questionArea');
    const timerEl = document.getElementById('timer');
    const navButtons = document.getElementById('navButtons');
    const qNum = document.getElementById('qNum');
    const answerInput = document.getElementById('answers_json');
    const timedOutInput = document.getElementById('timed_out');
    const examForm = document.getElementById('examForm');

    function renderNavigator() {
      navButtons.innerHTML = '';
      questions.forEach((q, i) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-sm ' + (i === idx ? 'btn-primary' : (answers[q.id] ? 'btn-success' : 'btn-outline-secondary'));
        btn.textContent = i + 1;
        btn.onclick = () => { idx = i; renderQuestion(); renderNavigator(); };
        navButtons.appendChild(btn);
      });
    }

    function renderQuestion() {
      const q = questions[idx];
      if (!q) return;
      qNum.textContent = idx + 1;
      const selected = answers[q.id] || '';
      questionArea.innerHTML = `
        <div class="question-card">
          <h5 class="mb-3">${escapeHtml(q.question_text)}</h5>
          <div class="d-grid gap-2">
            ${optionHtml(q.id, 'A', q.option_a, selected)}
            ${optionHtml(q.id, 'B', q.option_b, selected)}
            ${optionHtml(q.id, 'C', q.option_c, selected)}
            ${optionHtml(q.id, 'D', q.option_d, selected)}
          </div>
          <div class="text-muted small mt-3">Tag: ${escapeHtml(q.tag || 'General')} • Marks: ${escapeHtml(String(q.marks))}</div>
        </div>`;
      bindOptions();
    }

    function optionHtml(id, opt, text, selected) {
      const active = selected === opt ? 'selected' : '';
      return `<div class="option-pill ${active}" data-qid="${id}" data-opt="${opt}">
        <strong>${opt}.</strong> ${escapeHtml(text)}
      </div>`;
    }

    function bindOptions() {
      document.querySelectorAll('.option-pill').forEach(el => {
        el.onclick = () => {
          const qid = el.dataset.qid;
          const opt = el.dataset.opt;
          answers[qid] = opt;
          renderQuestion();
          renderNavigator();
          persistAnswers();
        };
      });
    }

    function persistAnswers() {
      answerInput.value = JSON.stringify(answers);
    }

    function escapeHtml(text) {
      return String(text).replace(/[&<>"']/g, s => ({
        '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'
      }[s]));
    }

    document.getElementById('prevBtn').onclick = () => { if (idx > 0) { idx--; renderQuestion(); renderNavigator(); } };
    document.getElementById('nextBtn').onclick = () => { if (idx < questions.length - 1) { idx++; renderQuestion(); renderNavigator(); } };
    document.getElementById('saveBtn').onclick = () => { persistAnswers(); };

    if (questions.length) {
      renderQuestion();
      renderNavigator();
      persistAnswers();
    } else {
      questionArea.innerHTML = '<div class="alert alert-warning">No questions found for this exam.</div>';
    }

    function tick() {
      const m = Math.floor(remaining / 60);
      const s = remaining % 60;
      timerEl.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
      if (remaining <= 0) {
        timedOutInput.value = '1';
        persistAnswers();
        examForm.submit();
        return;
      }
      remaining--;
    }
    tick();
    setInterval(tick, 1000);
    </script>
  <?php endif; ?>
</div>
<?php render_layout_end(); ?>
