<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/otp.php';
require __DIR__ . '/../src/layout.php';

$error = null;
$mobile = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $mobile = is_string($_POST['mobile'] ?? null) ? trim($_POST['mobile']) : '';

    if (!preg_match('/^[6-9][0-9]{9}$/D', $mobile)) {
        $error = 'Enter a valid 10-digit mobile number.';
    } elseif (($error = send_otp($mobile)) === null) {
        unset($_SESSION['verified']);
        $_SESSION['mobile'] = $mobile;
        redirect('verify.php');
    }
}

page_start('Enter mobile number');
?>
    <h1>Mobile verification</h1>
    <p>We will send a 4-digit OTP to your number.</p>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label for="mobile">Mobile number</label>
        <div class="phone">
            <span>+91</span>
            <input type="tel" id="mobile" name="mobile" value="<?= e($mobile) ?>"
                   inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="10"
                   autocomplete="tel-national" required autofocus>
        </div>
        <button type="submit">Send OTP</button>
    </form>
<?php page_end(); ?>
