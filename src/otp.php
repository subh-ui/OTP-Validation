<?php
declare(strict_types=1);

/** Generate, cache and send an OTP. Returns null on success, otherwise an error message. */
function send_otp(string $mobile): ?string
{
    $db = db();
    $now = time();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $otp = (string) random_int(1000, 9999);

    // The lock stops parallel requests from slipping past the cooldown.
    if ((int) $db->query("SELECT GET_LOCK('otp_send', 5)")->fetchColumn() !== 1) {
        return 'Server is busy. Please try again.';
    }
    try {
        $db->prepare('DELETE FROM otp_cache WHERE expires_at < ?')->execute([$now]);

        $check = $db->prepare('SELECT COUNT(*) FROM otp_cache WHERE (mobile = ? OR ip = ?) AND sent_at > ?');
        $check->execute([$mobile, $ip, $now - OTP_COOLDOWN]);
        if ((int) $check->fetchColumn() > 0) {
            return 'Please wait a minute before requesting another OTP.';
        }

        // Only a hash of the OTP is cached.
        $db->prepare('REPLACE INTO otp_cache (mobile, otp_hash, ip, sent_at, expires_at, attempts)
                      VALUES (?, ?, ?, ?, ?, 0)')
           ->execute([$mobile, password_hash($otp, PASSWORD_DEFAULT), $ip, $now, $now + OTP_TTL]);
    } finally {
        $db->query("SELECT RELEASE_LOCK('otp_send')");
    }

    $deliveryError = deliver_otp($mobile, $otp);
    if ($deliveryError !== null) {
        $db->prepare('DELETE FROM otp_cache WHERE mobile = ?')->execute([$mobile]);
        return $deliveryError;
    }
    return null;
}

/** Call the IndiaHost OTP API (POST keeps the API key out of URLs and access logs). */
function deliver_otp(string $mobile, string $otp): ?string
{
    if (env('OTP_DEMO_MODE') === 'true') {
        error_log("OTP DEMO MODE: OTP for $mobile is $otp");
        return null;
    }

    $ch = curl_init(env('OTP_API_URL', 'https://otp.indiahost.org/send_otp.php'));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_POSTFIELDS     => http_build_query([
            'mobile' => '+91' . $mobile,
            'otp'    => $otp,
            'user'   => env('OTP_API_USER'),
            'key'    => env('OTP_API_KEY'),
        ]),
    ]);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($body === false || $status !== 200 || !is_success_response((string) $body)) {
        $providerResponse = trim((string) $body);
        error_log("OTP API failed: HTTP $status cURL='$error' response='" . substr($providerResponse, 0, 300) . "'");
        $json = json_decode($providerResponse, true);
        if (is_array($json) && is_string($json['message'] ?? null) && trim((string) $json['message']) !== '') {
            return 'OTP provider: ' . trim((string) $json['message']);
        }
        if ($providerResponse !== '') {
            return 'OTP provider: ' . substr($providerResponse, 0, 200);
        }
        return 'Could not send the OTP. Please try again later.';
    }
    return null;
}

/** The API docs say the reply is plain text or JSON, with SUCCESS meaning sent. */
function is_success_response(string $body): bool
{
    $body = trim($body);
    $json = json_decode($body, true);
    if (is_array($json)) {
        $body = (string) ($json['status'] ?? '');
    } elseif (is_string($json)) {
        $body = $json;
    }
    return strcasecmp(trim($body), 'SUCCESS') === 0;
}

/** Match user input against the cached OTP. A correct OTP works only once. */
function verify_otp(string $mobile, string $input): bool
{
    $db = db();

    // Count the attempt first, atomically, so parallel guesses cannot exceed the limit.
    $count = $db->prepare('UPDATE otp_cache SET attempts = attempts + 1
                           WHERE mobile = ? AND expires_at >= ? AND attempts < ?');
    $count->execute([$mobile, time(), OTP_MAX_ATTEMPTS]);
    if ($count->rowCount() !== 1) {
        return false;
    }

    $find = $db->prepare('SELECT otp_hash FROM otp_cache WHERE mobile = ?');
    $find->execute([$mobile]);
    $hash = $find->fetchColumn();
    if (!$hash || !password_verify($input, $hash)) {
        return false;
    }

    // Blank the hash instead of deleting the row, so the send cooldown still applies.
    $used = $db->prepare("UPDATE otp_cache SET otp_hash = '' WHERE mobile = ? AND otp_hash = ?");
    $used->execute([$mobile, $hash]);
    return $used->rowCount() === 1;
}
