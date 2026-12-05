<?php
declare(strict_types=1);

const OTP_TTL = 300;          // OTP is valid for 5 minutes
const OTP_MAX_ATTEMPTS = 5;   // wrong guesses allowed per OTP
const OTP_COOLDOWN = 60;      // seconds between sends (per number and per IP)

ini_set('display_errors', '0');

/** Read a setting from the real environment first, then from the .env file. */
function env(string $key, string $default = ''): string
{
    static $file = null;
    if ($file === null) {
        $file = [];
        $path = dirname(__DIR__) . '/.env';
        if (is_readable($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                [$name, $value] = explode('=', $line, 2);
                $value = trim($value);
                if (preg_match('/^(["\'])(.*)\1$/', $value, $m)) {
                    $value = $m[2];
                }
                $file[trim($name)] = $value;
            }
        }
    }
    $real = getenv($key);
    return $real !== false ? $real : ($file[$key] ?? $default);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            env('DB_HOST', '127.0.0.1'), env('DB_PORT', '3306'), env('DB_NAME', 'otp_app'));
        $pdo = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

set_exception_handler(function (Throwable $e): void {
    error_log('OTP app error: ' . $e->getMessage());
    http_response_code(500);
    echo 'Something went wrong. Check the PHP error log.';
});

session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Invalid request. Go back and reload the page.');
    }
}

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function redirect(string $page): void
{
    header('Location: ' . $page);
    exit;
}
