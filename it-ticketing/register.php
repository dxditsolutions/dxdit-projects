<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(APP_URL . '/dashboard.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Completeaza toate campurile.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresa de email nu este valida.';
    } elseif (strlen($password) < 6) {
        $error = 'Parola trebuie sa aiba minim 6 caractere.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Parolele nu coincid.';
    } else {
        $error = register_user($pdo, $name, $email, $password);
        if ($error === null) {
            flash('success', 'Cont creat cu succes! Te poti autentifica acum.');
            redirect(APP_URL . '/login.php');
        }
    }
}

$pageTitle = 'Inregistrare';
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
        <h1>Cont nou</h1>
        <p class="auth-subtitle">Orice angajat poate crea un cont pentru a raporta probleme IT.</p>

        <?php if ($error): ?>
            <div class="alert alert-error shake"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="auth-form" autocomplete="off">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="name">Nume complet</label>
                <input type="text" id="name" name="name" value="<?= e($_POST['name'] ?? '') ?>" required autofocus>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Parola</label>
                <input type="password" id="password" name="password" required minlength="6">
            </div>
            <div class="form-group">
                <label for="password_confirm">Confirma parola</label>
                <input type="password" id="password_confirm" name="password_confirm" required minlength="6">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Creeaza cont</button>
        </form>

        <p class="auth-switch">Ai deja cont? <a href="<?= APP_URL ?>/login.php">Autentifica-te</a></p>
    </div>
</div>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
