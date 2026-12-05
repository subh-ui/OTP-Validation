<?php
declare(strict_types=1);

function database_connection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = (string) env_value('DB_HOST', '127.0.0.1');
    $port = (int) env_value('DB_PORT', '3306');
    $name = (string) env_value('DB_NAME', 'otp_portal');
    $user = (string) env_value('DB_USER', 'root');
    $password = (string) env_value('DB_PASS', '');
    if ($port < 1 || $port > 65535 || !preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        throw new RuntimeException('Database configuration is invalid.');
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);
    try {
        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $exception) {
        throw new RuntimeException('The database is unavailable. Check that MySQL is running and the .env database settings are correct.');
    }
    return $pdo;
}

function enforce_send_rate_limit(PDO $pdo, string $mobile, string $ip): void
{
    $now = time();
    $windowStart = $now - ($now % 3600);
    $limits = [
        ['mobile', hash('sha256', $mobile), 5],
        ['ip', hash('sha256', $ip), 20],
    ];
    $upsert = $pdo->prepare(
        'INSERT INTO otp_rate_limits (scope, subject_hash, window_started_at, request_count)
         VALUES (:scope, :subject_hash, :window_started_at, 1)
         ON DUPLICATE KEY UPDATE
           request_count = IF(window_started_at < VALUES(window_started_at), 1, request_count + 1),
           window_started_at = IF(window_started_at < VALUES(window_started_at), VALUES(window_started_at), window_started_at)'
    );
    $select = $pdo->prepare('SELECT request_count FROM otp_rate_limits WHERE scope = :scope AND subject_hash = :subject_hash');
    foreach ($limits as [$scope, $hash, $limit]) {
        $upsert->execute(['scope' => $scope, 'subject_hash' => $hash, 'window_started_at' => $windowStart]);
        $select->execute(['scope' => $scope, 'subject_hash' => $hash]);
        if ((int) $select->fetchColumn() > $limit) {
            throw new RuntimeException('Too many OTP requests. Please try again later.');
        }
    }
}

function log_otp_request(PDO $pdo, string $mobile, string $status, string $providerCode, int $attempts = 0): void
{
    $statement = $pdo->prepare(
        'INSERT INTO otp_logs (mobile, status, provider_response_code, attempts)
         VALUES (:mobile, :status, :provider_response_code, :attempts)'
    );
    $statement->execute([
        'mobile' => $mobile,
        'status' => $status,
        'provider_response_code' => substr($providerCode, 0, 64),
        'attempts' => max(0, $attempts),
    ]);
}

function save_verified_mobile(PDO $pdo, string $mobile): void
{
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare(
            'INSERT INTO verified_numbers (mobile, verified_at)
             VALUES (:mobile, CURRENT_TIMESTAMP)
             ON DUPLICATE KEY UPDATE verified_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP'
        );
        $statement->execute(['mobile' => $mobile]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw new RuntimeException('Verification completed, but the result could not be saved. Please contact the site administrator.');
    }
}
