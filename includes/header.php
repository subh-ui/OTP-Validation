<?php
declare(strict_types=1);
$pageTitle = isset($pageTitle) ? (string) $pageTitle : 'Mobile Verification';
$flashError = take_flash('error');
$flashSuccess = take_flash('success');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1020">
    <title><?= e($pageTitle) ?> | IndiaHost OTP Portal</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="page-shell">
    <header class="brand">
        <div class="brand-mark" aria-hidden="true">O</div>
        <div>
            <p class="brand-name">IndiaHost OTP Portal</p>
            <p class="brand-caption">Secure mobile verification</p>
        </div>
    </header>
    <section class="card">
        <?php if ($flashError !== null): ?>
            <div class="notice notice-error" role="alert"><?= e($flashError) ?></div>
        <?php endif; ?>
        <?php if ($flashSuccess !== null): ?>
            <div class="notice notice-success" role="status"><?= e($flashSuccess) ?></div>
        <?php endif; ?>
