<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');

    if ($name === '') {
        $error = 'Numele nu poate fi gol.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $dbUser = $stmt->fetch();

        if ($newPassword !== '') {
            if (!password_verify($currentPassword, $dbUser['password'])) {
                $error = 'Parola curenta este incorecta.';
            } elseif (strlen($newPassword) < 6) {
                $error = 'Parola noua trebuie sa aiba minim 6 caractere.';
            }
        }

        if (!$error) {
            if ($newPassword !== '') {
                $stmt = $pdo->prepare('UPDATE users SET name = ?, password = ? WHERE id = ?');
                $stmt->execute([$name, password_hash($newPassword, PASSWORD_DEFAULT), $user['id']]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET name = ? WHERE id = ?');
                $stmt->execute([$name, $user['id']]);
            }

            $_SESSION['user']['name'] = $name;
            $success = 'Profilul a fost actualizat cu succes.';
        }
    }
}

$pageTitle = 'Profilul meu';
require_once __DIR__ . '/includes/header.php';
?>

<div class="form-card fade-in">
    <?php if ($error): ?>
        <div class="alert alert-error shake"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="post" class="ticket-form" autocomplete="off">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="name">Nume complet</label>
            <input type="text" id="name" name="name" value="<?= e($user['name']) ?>" required>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="text" value="<?= e($user['email']) ?>" disabled>
        </div>
        <div class="form-group">
            <label>Rol</label>
            <input type="text" value="<?= e(ucfirst($user['role'])) ?>" disabled>
        </div>

        <hr class="divider">
        <p class="form-hint">Lasa campurile goale daca nu vrei sa schimbi parola.</p>

        <div class="form-row">
            <div class="form-group">
                <label for="current_password">Parola curenta</label>
                <input type="password" id="current_password" name="current_password">
            </div>
            <div class="form-group">
                <label for="new_password">Parola noua</label>
                <input type="password" id="new_password" name="new_password" minlength="6">
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Salveaza modificarile</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
