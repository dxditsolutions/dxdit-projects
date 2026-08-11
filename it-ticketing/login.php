<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(APP_URL . '/dashboard.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Completeaza email si parola.';
    } else {
        $error = attempt_login($pdo, $email, $password);
        if ($error === null) {
            redirect(APP_URL . '/dashboard.php');
        }
    }
}

$pageTitle = 'Autentificare';
?>
<!DOCTYPE html>
<html lang="ro">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body class="auth-body page-loading">
<div class="auth-wrapper fade-in">
    <div class="auth-card">
        <div class="auth-brand">
            <span class="brand-icon">&#128421;</span>
            <span><?= e(APP_NAME) ?></span>
        </div>
        <h1>Autentificare</h1>
        <p class="auth-subtitle">Intra in cont pentru a raporta sau gestiona probleme IT.</p>

        <?php if ($error): ?>
            <div class="alert alert-error shake"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="auth-form" autocomplete="off">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Parola</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Autentificare</button>
        </form>

        <p class="auth-switch">Nu ai cont? <a href="<?= APP_URL ?>/register.php">Inregistreaza-te</a></p>
    </div>
</div>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
