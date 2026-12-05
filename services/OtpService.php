<?php
declare(strict_types=1);

final class OtpService
{
    public function createChallenge(string $mobile): array
    {
        $length = (int) env_value('OTP_LENGTH', '4');
        if ($length !== 4) {
            throw new RuntimeException('OTP_LENGTH must be set to 4.');
        }
        $ttl = max(60, (int) env_value('OTP_TTL_SECONDS', '300'));
        $createdAt = time();
        $otp = (string) random_int(1000, 9999);

        return [
            'otp' => $otp,
            'challenge' => [
                'mobile' => $mobile,
                'otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
                'expires_at' => $createdAt + $ttl,
                'attempts' => 0,
                'created_at' => $createdAt,
                'resend_available_at' => $createdAt + max(1, (int) env_value('OTP_RESEND_COOLDOWN', '60')),
            ],
        ];
    }

    public function maximumAttempts(): int
    {
        return max(1, (int) env_value('OTP_MAX_ATTEMPTS', '5'));
    }

    public function ttl(): int
    {
        return max(60, (int) env_value('OTP_TTL_SECONDS', '300'));
    }
}
