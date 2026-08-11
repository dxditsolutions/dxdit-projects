<?php
/**
 * Header comun - asteapta ca $pageTitle sa fie definit in pagina care il include
 */
$user = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="ro">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body class="page-loading">
<?php if ($user): ?>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <span class="brand-icon">&#128421;</span>
            <span class="brand-text"><?= e(APP_NAME) ?></span>
        </div>
        <nav class="sidebar-nav">
            <a href="<?= APP_URL ?>/dashboard.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
                <span class="nav-icon">&#128203;</span> Tichete
            </a>
            <a href="<?= APP_URL ?>/ticket_create.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'ticket_create.php' ? 'active' : '' ?>">
                <span class="nav-icon">&#10133;</span> Tichet nou
            </a>
            <?php if (is_admin()): ?>
            <div class="nav-section">Administrare</div>
            <a href="<?= APP_URL ?>/admin/users.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : '' ?>">
                <span class="nav-icon">&#128101;</span> Utilizatori
            </a>
            <a href="<?= APP_URL ?>/admin/categories.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'categories.php' ? 'active' : '' ?>">
                <span class="nav-icon">&#128194;</span> Categorii
            </a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <a href="<?= APP_URL ?>/profile.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>">
                <span class="nav-icon">&#128100;</span> <?= e($user['name']) ?>
            </a>
            <a href="<?= APP_URL ?>/logout.php" class="nav-link nav-logout">
                <span class="nav-icon">&#8618;</span> Delogare
            </a>
        </div>
    </aside>
    <div class="main-area">
        <header class="topbar">
            <button class="sidebar-toggle" id="sidebarToggle" aria-label="Meniu">&#9776;</button>
            <h1 class="page-title"><?= e($pageTitle) ?></h1>
            <span class="role-badge role-<?= e($user['role']) ?>"><?= e(ucfirst($user['role'])) ?></span>
        </header>
        <main class="content fade-in">
<?php endif; ?>
<div id="toast-container" class="toast-container"></div>
<?php foreach (get_flashes() as $flash): ?>
    <div class="toast toast-<?= e($flash['type']) ?> toast-static"><?= e($flash['message']) ?></div>
<?php endforeach; ?>
