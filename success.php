<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';

if (!isset($_SESSION['verified_mobile']) || !is_string($_SESSION['verified_mobile'])) {
    set_flash('error', 'Verify a mobile number before opening this page.');
    redirect('index.php');
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_valid_csrf();
    if (($_POST['action'] ?? '') === 'another') {
        unset($_SESSION['verified_mobile']);
        redirect('index.php');
    }
}

$pageTitle = 'Verification complete';
require __DIR__ . '/includes/header.php';
?>
<div class="success-icon" role="img" aria-label="Successful verification">&#10003;</div>
<div class="eyebrow">VERIFICATION COMPLETE</div>
<h1 class="success-title">Arigato Osai Mus'</h1>
<p class="intro">Your mobile number has been successfully verified.</p>
<div class="verified-number">
    <span class="field-hint">Verified mobile number</span>
    <strong>+91 <?= e(mask_mobile($_SESSION['verified_mobile'])) ?></strong>
</div>
<form method="post" action="success.php" class="form-stack">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="another">
    <button class="button button-primary" type="submit">Verify another number</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
