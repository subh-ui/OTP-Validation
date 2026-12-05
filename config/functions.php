<?php
declare(strict_types=1);

function load_environment(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        throw new RuntimeException('Unable to read environment configuration.');
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }

        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        if (strpos($name, 'export ') === 0) {
            $name = trim(substr($name, 7));
        }
        if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $name)) {
            continue;
        }
        if (strlen($value) >= 2 && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) {
            $value = substr($value, 1, -1);
        } else {
            $value = preg_replace('/\s+#.*$/', '', $value) ?? $value;
        }

        if (getenv($name) === false) {
            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
        }
    }
}

function env_value(string $name, ?string $default = null): ?string
{
    $value = getenv($name);
    return $value === false ? $default : $value;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $location): void
{
    header('Location: ' . $location, true, 303);
    exit;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function require_valid_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submitted)) {
        http_response_code(400);
        $_SESSION['flash_error'] = 'Your session expired. Please try again.';
        redirect('index.php');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_' . $type] = $message;
}

function take_flash(string $type): ?string
{
    $key = 'flash_' . $type;
    if (!isset($_SESSION[$key]) || !is_string($_SESSION[$key])) {
        return null;
    }
    $message = $_SESSION[$key];
    unset($_SESSION[$key]);
    return $message;
}

function normalize_indian_mobile(string $input): ?string
{
    $input = trim($input);
    if ($input === '' || !preg_match('/^[+0-9\s()-]+$/', $input)) {
        return null;
    }
    if (substr_count($input, '+') > 1 || (strpos($input, '+') !== false && $input[0] !== '+')) {
        return null;
    }
    $digits = preg_replace('/\D+/', '', $input);
    if (!is_string($digits)) {
        return null;
    }
    if (strlen($digits) === 12 && substr($digits, 0, 2) === '91') {
        $digits = substr($digits, 2);
    } elseif (strlen($digits) === 11 && $digits[0] === '0') {
        $digits = substr($digits, 1);
    }
    return preg_match('/^[6-9][0-9]{9}$/', $digits) ? $digits : null;
}

function mask_mobile(string $mobile): string
{
    return substr($mobile, 0, 2) . '******' . substr($mobile, -2);
}

function provider_configuration(): array
{
    $mockEnabled = env_value('INDIAHOST_OTP_MOCK', 'false') === 'true';
    if ($mockEnabled
        && (env_value('APP_ENV', 'local') !== 'local' || env_value('APP_DEBUG', 'false') !== 'true')) {
        throw new RuntimeException('Simulated OTP delivery is permitted only in local debug mode.');
    }

    $user = trim((string) env_value('INDIAHOST_OTP_USER', ''));
    $key = trim((string) env_value('INDIAHOST_OTP_KEY', ''));
    $endpoint = trim((string) env_value('INDIAHOST_OTP_ENDPOINT', 'https://otp.indiahost.org/send_otp.php'));

    $parts = parse_url($endpoint);
    if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
        throw new RuntimeException('IndiaHost endpoint configuration must use HTTPS.');
    }
    if ($mockEnabled) {
        return ['user' => '', 'key' => '', 'endpoint' => $endpoint];
    }
    if ($user === '' || $key === '') {
        throw new RuntimeException('OTP delivery is not configured. Add your IndiaHost account email and API key to the .env file.');
    }
    if (filter_var($user, FILTER_VALIDATE_EMAIL) === false) {
        throw new RuntimeException('IndiaHost account email configuration is invalid.');
    }

    return ['user' => $user, 'key' => $key, 'endpoint' => $endpoint];
}
