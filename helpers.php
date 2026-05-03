<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function base_path(): string
{
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if ($scriptDir === '' || $scriptDir === '.') {
        return '';
    }
    $tail = basename($scriptDir);
    if (in_array($tail, ['admin', 'student'], true)) {
        return rtrim(dirname($scriptDir), '/');
    }
    return $scriptDir;
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    $base = base_path();
    return ($base !== '' ? $base . '/' : '') . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $key, ?string $message = null)
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    if (isset($_SESSION['_flash'][$key])) {
        $value = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $value;
    }
    return null;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['_csrf'] ?? '';
        if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
            http_response_code(419);
            exit('Invalid CSRF token.');
        }
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function get_counts(): array
{
    $pdo = pdo();
    return [
        'students' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn(),
        'admins' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn(),
        'questions' => (int) $pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn(),
        'exams' => (int) $pdo->query("SELECT COUNT(*) FROM exams")->fetchColumn(),
        'active_exam' => (int) $pdo->query("SELECT COUNT(*) FROM exams WHERE is_active=1")->fetchColumn(),
        'results' => (int) $pdo->query("SELECT COUNT(*) FROM exam_attempts WHERE status IN ('submitted','timed_out')")->fetchColumn(),
    ];
}

function format_dt(?string $value): string
{
    if (!$value) return '-';
    return date('d M Y, h:i A', strtotime($value));
}

function active_exam(): ?array
{
    $stmt = pdo()->query("SELECT * FROM exams WHERE is_active=1 ORDER BY id DESC LIMIT 1");
    $exam = $stmt->fetch();
    return $exam ?: null;
}

function active_student_attempt(int $studentId, int $examId): ?array
{
    $stmt = pdo()->prepare("SELECT * FROM exam_attempts WHERE student_id=? AND exam_id=? AND status='ongoing' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$studentId, $examId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function question_rows_for_exam(int $examId): array
{
    $stmt = pdo()->prepare("SELECT * FROM questions WHERE exam_id=? ORDER BY id ASC");
    $stmt->execute([$examId]);
    return $stmt->fetchAll();
}

function student_score_summary(int $studentId): array
{
    $pdo = pdo();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM exam_attempts WHERE student_id=? AND status IN ('submitted','timed_out')");
    $stmt->execute([$studentId]);
    $totalAttempts = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(score),0), COALESCE(SUM(total_marks),0), COALESCE(AVG(percent),0) FROM exam_attempts WHERE student_id=? AND status IN ('submitted','timed_out')");
    $stmt->execute([$studentId]);
    $row = $stmt->fetch(PDO::FETCH_NUM);

    return [
        'attempts' => $totalAttempts,
        'score' => (float)($row[0] ?? 0),
        'total_marks' => (float)($row[1] ?? 0),
        'avg_percent' => round((float)($row[2] ?? 0), 2),
    ];
}

function ensure_valid_role(array $user, string $role): void
{
    if (($user['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('Access denied.');
    }
}

function old(string $key, string $default = ''): string
{
    return e((string)($_POST[$key] ?? $default));
}

function datetime_local_to_mysql(?string $value): ?string
{
    $value = trim((string)$value);
    if ($value === '') return null;
    $ts = strtotime(str_replace('T', ' ', $value));
    return $ts ? date('Y-m-d H:i:s', $ts) : null;
}

function bulk_import_students_from_file(array $file): array
{
    $pdo = pdo();
    $imported = 0;
    $skipped = 0;
    $errors = [];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $rows = [];

    if ($ext === 'csv') {
        $handle = fopen($file['tmp_name'], 'r');
        if (!$handle) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => ['Unable to read CSV file.']];
        }
        $header = fgetcsv($handle);
        if (!$header) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => ['CSV header row is missing.']];
        }
        while (($data = fgetcsv($handle)) !== false) {
            $rows[] = array_combine($header, array_pad($data, count($header), ''));
        }
        fclose($handle);
    } else {
        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => ['XLSX support requires PhpSpreadsheet. Use CSV or install the library.']];
        }
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file['tmp_name']);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();
        $header = array_map(static fn($v) => strtolower(trim((string)$v)), array_shift($rows));
        $rows = array_map(static function ($row) use ($header) {
            return array_combine($header, array_pad($row, count($header), ''));
        }, $rows);
    }

    foreach ($rows as $row) {
        $fullName = trim((string)($row['full_name'] ?? $row['fullname'] ?? $row['name'] ?? ''));
        $username = trim((string)($row['username'] ?? $row['student_id'] ?? ''));
        $email = trim((string)($row['email'] ?? '')) ?: null;
        $className = trim((string)($row['class_name'] ?? $row['class'] ?? '')) ?: null;
        $admissionNo = trim((string)($row['admission_no'] ?? $row['admission'] ?? '')) ?: null;
        $passwordPlain = trim((string)($row['password'] ?? '')) ?: DEFAULT_STUDENT_PASSWORD;

        if ($fullName === '' || $username === '') {
            $skipped++;
            continue;
        }

        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username=? LIMIT 1");
            $stmt->execute([$username]);
            $existing = $stmt->fetchColumn();

            $hash = password_hash($passwordPlain, PASSWORD_DEFAULT);
            if ($existing) {
                $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, class_name=?, admission_no=?, password=?, status='active' WHERE id=?");
                $stmt->execute([$fullName, $email, $className, $admissionNo, $hash, $existing]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO users (full_name, username, email, password, role, admission_no, class_name, status) VALUES (?,?,?,?, 'student', ?, ?, 'active')");
                $stmt->execute([$fullName, $username, $email, $hash, $admissionNo, $className]);
            }
            $imported++;
        } catch (Throwable $e) {
            $errors[] = $username . ': ' . $e->getMessage();
            $skipped++;
        }
    }

    return compact('imported', 'skipped', 'errors');
}

function bulk_import_questions_from_file(array $file, int $examId): array
{
    $pdo = pdo();
    $imported = 0;
    $skipped = 0;
    $errors = [];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $rows = [];

    if ($ext === 'csv') {
        $handle = fopen($file['tmp_name'], 'r');
        if (!$handle) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => ['Unable to read CSV file.']];
        }
        $header = fgetcsv($handle);
        if (!$header) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => ['CSV header row is missing.']];
        }
        while (($data = fgetcsv($handle)) !== false) {
            $rows[] = array_combine($header, array_pad($data, count($header), ''));
        }
        fclose($handle);
    } else {
        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => ['XLSX support requires PhpSpreadsheet. Use CSV or install the library.']];
        }
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file['tmp_name']);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();
        $header = array_map(static fn($v) => strtolower(trim((string)$v)), array_shift($rows));
        $rows = array_map(static function ($row) use ($header) {
            return array_combine($header, array_pad($row, count($header), ''));
        }, $rows);
    }

    foreach ($rows as $row) {
        $subject = trim((string)($row['subject'] ?? ''));
        $topic = trim((string)($row['topic'] ?? '')) ?: null;
        $tag = trim((string)($row['tag'] ?? '')) ?: null;
        $question = trim((string)($row['question_text'] ?? $row['question'] ?? ''));
        $a = trim((string)($row['option_a'] ?? $row['a'] ?? ''));
        $b = trim((string)($row['option_b'] ?? $row['b'] ?? ''));
        $c = trim((string)($row['option_c'] ?? $row['c'] ?? ''));
        $d = trim((string)($row['option_d'] ?? $row['d'] ?? ''));
        $correct = strtoupper(trim((string)($row['correct_option'] ?? $row['answer'] ?? '')));
        $marks = (int)($row['marks'] ?? 1);

        if ($subject === '' || $question === '' || $a === '' || $b === '' || $c === '' || $d === '' || !in_array($correct, ['A','B','C','D'], true)) {
            $skipped++;
            continue;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO questions (exam_id, subject, topic, tag, question_text, option_a, option_b, option_c, option_d, correct_option, marks) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$examId, $subject, $topic, $tag, $question, $a, $b, $c, $d, $correct, $marks]);
            $imported++;
        } catch (Throwable $e) {
            $errors[] = $question . ': ' . $e->getMessage();
            $skipped++;
        }
    }

    return compact('imported', 'skipped', 'errors');
}
