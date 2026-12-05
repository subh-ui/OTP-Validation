<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/services/OtpService.php';

if (isset($_SESSION['verified_mobile'])) {
    redirect('success.php');
}
$challenge = $_SESSION['otp_challenge'] ?? null;
if (!is_array($challenge) || !isset($challenge['mobile'], $challenge['otp_hash'], $challenge['expires_at'])) {
    set_flash('error', 'There is no active OTP challenge. Request a new OTP.');
    redirect('index.php');
}
if ((int) $challenge['expires_at'] <= time()) {
    unset($_SESSION['otp_challenge']);
    set_flash('error', 'Your OTP has expired. Request a new OTP.');
    redirect('index.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'change') {
        unset($_SESSION['otp_challenge']);
        redirect('index.php');
    }

    if ($action === 'resend') {
        if ((int) ($challenge['resend_available_at'] ?? 0) > time()) {
            set_flash('error', 'Please wait before requesting another OTP.');
            redirect('verify.php');
        }
        try {
            $providerConfig = provider_configuration();
            $pdo = database_connection();
            enforce_send_rate_limit($pdo, (string) $challenge['mobile'], (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            require_once __DIR__ . '/services/IndiaHostService.php';
            $generated = (new OtpService())->createChallenge((string) $challenge['mobile']);
            $result = (new IndiaHostService())->send((string) $challenge['mobile'], $generated['otp'], $providerConfig);
            log_otp_request($pdo, (string) $challenge['mobile'], $result['success'] ? 'sent' : 'failed', $result['code']);
            if (!$result['success']) {
                set_flash('error', $result['message']);
            } else {
                $_SESSION['otp_challenge'] = $generated['challenge'];
                set_flash('success', $result['message']);
            }
        } catch (PDOException $exception) {
            set_flash('error', 'We could not process your request right now. Please try again later.');
        } catch (RuntimeException $exception) {
            set_flash('error', $exception->getMessage());
        }
        redirect('verify.php');
    }

    if ($action === 'verify') {
        $submitted = $_POST['otp'] ?? '';
        $validFormat = is_string($submitted) && preg_match('/^[0-9]{4}$/', $submitted) === 1;
        if (!$validFormat || !password_verify((string) $submitted, (string) $challenge['otp_hash'])) {
            $challenge['attempts'] = (int) ($challenge['attempts'] ?? 0) + 1;
            $remaining = max(0, (new OtpService())->maximumAttempts() - (int) $challenge['attempts']);
            if ($remaining === 0) {
                unset($_SESSION['otp_challenge']);
                set_flash('error', 'invalid otp');
                redirect('index.php');
            }
            $_SESSION['otp_challenge'] = $challenge;
            set_flash('error', 'invalid otp');
            redirect('verify.php');
        }

        $mobile = (string) $challenge['mobile'];
        unset($_SESSION['otp_challenge']);
        try {
            save_verified_mobile(database_connection(), $mobile);
        } catch (RuntimeException $exception) {
            set_flash('error', $exception->getMessage());
            redirect('index.php');
        }
        session_regenerate_id(true);
        $_SESSION['verified_mobile'] = $mobile;
        redirect('success.php');
    }

    http_response_code(400);
    set_flash('error', 'Invalid request. Please try again.');
    redirect('verify.php');
}

$pageTitle = 'Verify OTP';
$remainingAttempts = max(0, (new OtpService())->maximumAttempts() - (int) ($challenge['attempts'] ?? 0));
$maskedMobile = mask_mobile((string) $challenge['mobile']);
$expiresAt = (int) $challenge['expires_at'];
$resendAt = (int) ($challenge['resend_available_at'] ?? 0);
require __DIR__ . '/includes/header.php';
?>
<div class="eyebrow">ONE-TIME PASSWORD</div>
<h1>Enter your OTP</h1>
<p class="intro">Enter the 4-digit code sent to <strong>+91 <?= e($maskedMobile) ?></strong>.</p>
<form method="post" action="verify.php" class="form-stack">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="verify">
    <label for="otp">4-digit OTP</label>
    <input class="otp-input" id="otp" name="otp" type="text" inputmode="numeric" autocomplete="one-time-code"
           pattern="[0-9]{4}" maxlength="4" minlength="4" placeholder="____" aria-describedby="otp-hint" required autofocus>
    <p id="otp-hint" class="field-hint">Expires in <span data-countdown="<?= e((string) $expiresAt) ?>">--:--</span>. The server enforces expiry.</p>
    <p class="field-hint"><?= e((string) $remainingAttempts) ?> verification attempt<?= $remainingAttempts === 1 ? '' : 's' ?> remaining.</p>
    <button class="button button-primary" type="submit">Verify mobile</button>
</form>
<div class="secondary-actions">
    <form method="post" action="verify.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="resend">
        <button class="text-button" type="submit" data-resend-at="<?= e((string) $resendAt) ?>">Resend OTP</button>
        <span class="field-hint" data-resend-countdown="<?= e((string) $resendAt) ?>"></span>
    </form>
    <form method="post" action="verify.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="change">
        <button class="text-button" type="submit">Change mobile number</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
