<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['verified_mobile'])) {
    redirect('success.php');
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_valid_csrf();
    if (($_POST['action'] ?? '') !== 'send') {
        http_response_code(400);
        set_flash('error', 'Invalid request. Please try again.');
        redirect('index.php');
    }

    $mobileInput = trim((string) ($_POST['mobile'] ?? ''));
    $mobile = normalize_indian_mobile($mobileInput);
    if ($mobile === null) {
        set_flash('error', 'Enter a valid 10-digit Indian mobile number beginning with 6, 7, 8, or 9.');
        redirect('index.php');
    }

    try {
        $providerConfig = provider_configuration();
        $pdo = database_connection();
        enforce_send_rate_limit($pdo, $mobile, (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        require_once __DIR__ . '/services/OtpService.php';
        require_once __DIR__ . '/services/IndiaHostService.php';
        $otpService = new OtpService();
        $generated = $otpService->createChallenge($mobile);
        $result = (new IndiaHostService())->send($mobile, $generated['otp'], $providerConfig);
        log_otp_request($pdo, $mobile, $result['success'] ? 'sent' : 'failed', $result['code']);

        if (!$result['success']) {
            set_flash('error', $result['message']);
            redirect('index.php');
        }

        $_SESSION['otp_challenge'] = $generated['challenge'];
        set_flash('success', $result['message']);
        redirect('verify.php');
    } catch (PDOException $exception) {
        set_flash('error', 'We could not process your request right now. Please try again later.');
        redirect('index.php');
    } catch (RuntimeException $exception) {
        set_flash('error', $exception->getMessage());
        redirect('index.php');
    }
}

$pageTitle = 'Mobile Verification';
require __DIR__ . '/includes/header.php';
?>
<div class="eyebrow">MOBILE VERIFICATION</div>
<h1>Verify your number</h1>
<p class="intro">Enter your Indian mobile number. We will send you a one-time verification code.</p>
<form method="post" action="send-otp.php" class="form-stack" data-loading-form>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="send">
    <label for="mobile">Mobile number</label>
    <div class="phone-field">
        <span class="country-code" aria-hidden="true">+91</span>
        <input id="mobile" name="mobile" type="tel" inputmode="numeric" autocomplete="tel-national"
               pattern="(?:\+?91[\s-]?)?[6-9][0-9\s-]{9,14}" minlength="10" maxlength="16"
               placeholder="98765 43210" aria-describedby="mobile-hint" required>
    </div>
    <p id="mobile-hint" class="field-hint">10 digits, starting with 6, 7, 8, or 9.</p>
    <button class="button button-primary" type="submit" data-loading-label="Sending OTP...">Send OTP <span aria-hidden="true">&rarr;</span></button>
</form>
<?php if (env_value('INDIAHOST_OTP_MOCK', 'false') === 'true' && env_value('APP_ENV', 'local') === 'local' && env_value('APP_DEBUG', 'false') === 'true'): ?>
    <p class="test-note">Local test mode is enabled. No real SMS will be sent.</p>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
