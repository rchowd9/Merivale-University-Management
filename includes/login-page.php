<?php
$error = $_SESSION['login_error'] ?? '';
$notice = $_SESSION['login_notice'] ?? '';
unset($_SESSION['login_error'], $_SESSION['login_notice']);
$query = $selectedRole !== '' ? '?role=' . rawurlencode($selectedRole) : '';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Merivale University</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/password-visibility.js" defer></script>
</head>
<body>
<header class="topbar"><strong>Merivale University</strong><nav><a href="index.php">Home</a></nav></header>
<main class="content login-panel">
    <h1><?= e($selectedRole !== '' ? $portalRoles[$selectedRole] . ' Login' : 'Login') ?></h1>
    <?php if ($notice !== ''): ?><p class="success-message" role="status"><?= e($notice) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="error-message" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="login.php">
        <input type="hidden" name="role" value="<?= e($selectedRole) ?>">
        <label>University Email or Username <input type="text" name="email" autocomplete="username" required></label>
        <label>Password <input type="password" id="password" name="password" autocomplete="current-password" required></label>
        <label><input type="checkbox" data-password-visibility aria-controls="password"> Show password</label>
        <button type="submit">Sign in</button>
    </form>
    <p><a href="reset-password.php<?= e($query) ?>">Forgot your password?</a></p>
</main>
</body>
</html>
