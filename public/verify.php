<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/otp.php';
require __DIR__ . '/../src/layout.php';

if (empty($_SESSION['mobile'])) {
    redirect('index.php');
}
$mobile = $_SESSION['mobile'];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $otp = is_string($_POST['otp'] ?? null) ? trim($_POST['otp']) : '';

    if (preg_match('/^[0-9]{4}$/D', $otp) && verify_otp($mobile, $otp)) {
        session_regenerate_id(true);
        unset($_SESSION['mobile']);
        $_SESSION['verified'] = true;
        redirect('success.php');
    }
    $error = 'invalid otp';
}

page_start('Verify OTP');
?>
    <h1>Enter OTP</h1>
    <p>Sent to +91 ******<?= e(substr($mobile, -4)) ?>. It expires in 5 minutes.</p>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label for="otp">4-digit OTP</label>
        <input type="text" id="otp" name="otp" class="otp" inputmode="numeric" pattern="[0-9]{4}"
               maxlength="4" autocomplete="one-time-code" required autofocus>
        <button type="submit">Verify OTP</button>
    </form>
    <p><a href="index.php">Change number or resend</a></p>
<?php page_end(); ?>
