<?php
declare(strict_types=1);

final class IndiaHostService
{
    public function send(string $mobile, string $otp, array $configuration): array
    {
        if (env_value('INDIAHOST_OTP_MOCK', 'false') === 'true') {
            return ['success' => true, 'code' => 'SIMULATED', 'message' => 'Test delivery simulated; no SMS was sent.'];
        }
        if (!function_exists('curl_init')) {
            return ['success' => false, 'code' => 'TRANSPORT_ERROR', 'message' => 'OTP delivery is temporarily unavailable. Please try again later.'];
        }

        $fields = http_build_query([
            'mobile' => '+91' . $mobile,
            'otp' => $otp,
            'user' => $configuration['user'],
            'key' => $configuration['key'],
        ], '', '&', PHP_QUERY_RFC3986);
        $handle = curl_init($configuration['endpoint']);
        if ($handle === false) {
            return ['success' => false, 'code' => 'TRANSPORT_ERROR', 'message' => 'OTP delivery is temporarily unavailable. Please try again later.'];
        }
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $fields,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $body = curl_exec($handle);
        $curlError = curl_errno($handle);
        $httpStatus = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        if ($body === false || $curlError !== 0) {
            return ['success' => false, 'code' => 'TRANSPORT_ERROR', 'message' => 'We could not reach the SMS provider. Please try again later.'];
        }
        if ($httpStatus < 200 || $httpStatus >= 300) {
            return ['success' => false, 'code' => 'HTTP_ERROR', 'message' => 'The SMS provider is temporarily unavailable. Please try again later.'];
        }

        $response = trim((string) $body);
        $decoded = json_decode($response, true);
        if (is_string($decoded)) {
            $response = trim($decoded);
        }
        if ($response === 'SUCCESS') {
            return ['success' => true, 'code' => 'SUCCESS', 'message' => 'OTP sent successfully.'];
        }

        $errors = [
            'INVALID KEY' => 'OTP delivery is not configured correctly. Please contact the site administrator.',
            'LOW BALANCE' => 'OTP delivery is temporarily unavailable. Please try again later.',
            'INVALID MOBILE' => 'Enter a valid Indian mobile number and try again.',
            'MISSING PARAM' => 'OTP delivery is temporarily unavailable. Please try again later.',
        ];
        if (isset($errors[$response])) {
            return ['success' => false, 'code' => $response, 'message' => $errors[$response]];
        }
        return ['success' => false, 'code' => 'UNEXPECTED_RESPONSE', 'message' => 'The SMS provider returned an unexpected response. Please try again later.'];
    }
}
