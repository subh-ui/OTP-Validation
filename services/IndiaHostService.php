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
            return $this->failure(
                'TRANSPORT_ERROR',
                'OTP delivery is temporarily unavailable. Please try again later.',
                $configuration,
                $mobile,
                $otp,
                0,
                0,
                'PHP cURL extension is unavailable.'
            );
        }

        $fields = http_build_query([
            'mobile' => '+91' . $mobile,
            'otp' => $otp,
            'user' => $configuration['user'],
            'key' => $configuration['key'],
        ], '', '&', PHP_QUERY_RFC3986);
        $handle = curl_init($configuration['endpoint']);
        if ($handle === false) {
            return $this->failure(
                'TRANSPORT_ERROR',
                'OTP delivery is temporarily unavailable. Please try again later.',
                $configuration,
                $mobile,
                $otp,
                0,
                0,
                'cURL initialization failed.'
            );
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
        $curlErrorMessage = curl_error($handle);
        $httpStatus = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $contentType = (string) curl_getinfo($handle, CURLINFO_CONTENT_TYPE);
        curl_close($handle);

        if ($body === false || $curlError !== 0) {
            return $this->failure(
                'TRANSPORT_ERROR',
                'We could not reach the SMS provider. Please try again later.',
                $configuration,
                $mobile,
                $otp,
                $httpStatus,
                $curlError,
                $curlErrorMessage,
                $contentType
            );
        }
        if ($httpStatus < 200 || $httpStatus >= 300) {
            return $this->failure(
                'HTTP_ERROR',
                'The SMS provider is temporarily unavailable. Please try again later.',
                $configuration,
                $mobile,
                $otp,
                $httpStatus,
                $curlError,
                $curlErrorMessage,
                $contentType,
                (string) $body
            );
        }

        $response = trim((string) $body);
        $decoded = json_decode($response, true);
        if (is_string($decoded)) {
            $response = trim($decoded);
        }
        $response = preg_replace('/^\xEF\xBB\xBF/', '', $response) ?? $response;
        if ($response === '') {
            return $this->failure(
                'EMPTY_RESPONSE',
                'The SMS provider did not confirm delivery. Please try again later.',
                $configuration,
                $mobile,
                $otp,
                $httpStatus,
                $curlError,
                $curlErrorMessage,
                $contentType,
                (string) $body
            );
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
            return $this->failure(
                $response,
                $errors[$response],
                $configuration,
                $mobile,
                $otp,
                $httpStatus,
                $curlError,
                $curlErrorMessage,
                $contentType,
                (string) $body
            );
        }
        return $this->failure(
            'UNEXPECTED_RESPONSE',
            'The SMS provider returned an unexpected response. Please try again later.',
            $configuration,
            $mobile,
            $otp,
            $httpStatus,
            $curlError,
            $curlErrorMessage,
            $contentType,
            (string) $body
        );
    }

    private function failure(
        string $code,
        string $message,
        array $configuration,
        string $mobile,
        string $otp,
        int $httpStatus,
        int $curlErrorNumber,
        string $curlErrorMessage,
        string $contentType = '',
        string $providerResponse = ''
    ): array {
        $diagnostic = [
            'timestamp_utc' => gmdate(DATE_ATOM),
            'http_status' => $httpStatus,
            'curl_error_number' => $curlErrorNumber,
            'curl_error' => $this->sanitize($curlErrorMessage, $configuration, $mobile, $otp),
            'content_type' => $this->sanitize($contentType, $configuration, $mobile, $otp),
            'provider_response_bytes' => strlen($providerResponse),
            'provider_response' => $this->sanitize($providerResponse, $configuration, $mobile, $otp),
            'mapped_result' => $code,
        ];
        error_log('[IndiaHost OTP] ' . json_encode($diagnostic, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));

        return ['success' => false, 'code' => $code, 'message' => $message];
    }

    private function sanitize(string $value, array $configuration, string $mobile, string $otp): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $sensitiveValues = [
            (string) ($configuration['user'] ?? ''),
            (string) ($configuration['key'] ?? ''),
            rawurlencode((string) ($configuration['user'] ?? '')),
            rawurlencode((string) ($configuration['key'] ?? '')),
            $mobile,
            '+91' . $mobile,
            '91' . $mobile,
            $otp,
        ];
        foreach (array_filter($sensitiveValues, static fn(string $value): bool => $value !== '') as $sensitiveValue) {
            $value = str_ireplace($sensitiveValue, '[redacted]', $value);
        }

        $value = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', ' ', $value) ?? $value;
        $value = strip_tags($value);
        $value = preg_replace('/(?<!\d)(?:\+?91[\s-]?)?[6-9](?:[\s-]?\d){9}(?!\d)/', '[mobile]', $value) ?? $value;
        $value = preg_replace('/(?<!\d)\d{4}(?!\d)/', '[otp]', $value) ?? $value;
        $value = preg_replace('/[\r\n\t ]+/', ' ', $value) ?? $value;
        return substr(trim($value), 0, 320);
    }
}
