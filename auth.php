<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $cached = null;
    if (is_array($cached) && ($cached['id'] ?? null) === (int)$_SESSION['user_id']) {
        return $cached;
    }

    $stmt = pdo()->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        return null;
    }
    $cached = $user;
    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['username'] = $user['username'];
}

function attempt_login(string $identifier, string $password): bool
{
    $stmt = pdo()->prepare("SELECT * FROM users WHERE (username=? OR email=?) AND status='active' LIMIT 1");
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return false;
    }

    login_user($user);
    return true;
}

function require_login(?string $role = null): void
{
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    if ($role !== null && ($user['role'] ?? '') !== $role) {
        if (($user['role'] ?? '') === 'admin') {
            redirect('admin/dashboard.php');
        }
        redirect('student/dashboard.php');
    }
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool)$params['secure'], (bool)$params['httponly']);
    }
    session_destroy();
}
