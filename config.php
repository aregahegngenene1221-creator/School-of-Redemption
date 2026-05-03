<?php
declare(strict_types=1);

date_default_timezone_set('Africa/Addis_Ababa');

define('APP_NAME', 'School of Redemption Quiz');
define('DEFAULT_STUDENT_PASSWORD', 'Student@123');
define('DB_HOST', 'localhost');
define('DB_NAME', 'school_of_redemption_quiz');
define('DB_USER', 'root');
define('DB_PASS', '');
define('SESSION_NAME', 'sor_quiz_session');

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
