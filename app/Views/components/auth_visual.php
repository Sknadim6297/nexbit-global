<?php
$appName = $appName ?? config('Platform')->appName;
$mode    = $mode ?? 'member'; // member|admin|register|forgot
$copy    = [
    'member' => [
        'title' => 'Member Access',
        'text'  => 'Sign in to your membership dashboard with your Member ID.',
    ],
    'admin' => [
        'title' => 'Admin Access',
        'text'  => 'Secure administrator console for inventory, pricing, and member management.',
    ],
    'register' => [
        'title' => 'Join NEXBIT GLOBAL',
        'text'  => 'Create your free membership. Accounts stay inactive until the first approved coin purchase.',
    ],
    'forgot' => [
        'title' => 'Reset Access',
        'text'  => 'Recover your account securely with a time-limited password reset link.',
    ],
];
$panel = $copy[$mode] ?? $copy['member'];
?>
<aside class="auth-visual">
    <?= view('components/brand_lockup') ?>

    <div class="auth-copy">
        <h1><?= esc($panel['title']) ?></h1>
        <p><?= esc($panel['text']) ?></p>
    </div>
</aside>
