<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$currentUser = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $targetId = (int) ($_POST['user_id'] ?? 0);

    if ($action === 'change_role' && $targetId) {
        $role = $_POST['role'] ?? 'user';
        if (in_array($role, ['user', 'tehnician', 'admin'], true)) {
            if ($targetId === $currentUser['id'] && $role !== 'admin') {
                flash('error', 'Nu iti poti schimba propriul rol de administrator.');
            } else {
                $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
                $stmt->execute([$role, $targetId]);
                flash('success', 'Rolul a fost actualizat.');
            }
        }
    }

    if ($action === 'toggle_active' && $targetId) {
        if ($targetId === $currentUser['id']) {
            flash('error', 'Nu iti poti dezactiva propriul cont.');
        } else {
            $stmt = $pdo->prepare('UPDATE users SET is_active = NOT is_active WHERE id = ?');
            $stmt->execute([$targetId]);
            flash('success', 'Statusul contului a fost actualizat.');
        }
    }

    redirect(APP_URL . '/admin/users.php');
}

$users = $pdo->query('SELECT u.*, (SELECT COUNT(*) FROM tickets t WHERE t.user_id = u.id) AS ticket_count
                       FROM users u ORDER BY u.created_at DESC')->fetchAll();

$pageTitle = 'Utilizatori';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="panel fade-in">
    <table class="data-table">
        <thead>
            <tr>
                <th>Nume</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Tichete</th>
                <th>Status</th>
                <th>Inregistrat</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr class="<?= !$u['is_active'] ? 'row-inactive' : '' ?>">
                <td><?= e($u['name']) ?> <?= (int) $u['id'] === $currentUser['id'] ? '<span class="tag-you">tu</span>' : '' ?></td>
                <td><?= e($u['email']) ?></td>
                <td>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="change_role">
                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                        <select name="role" class="select-compact" onchange="this.form.submit()">
                            <?php foreach (['user', 'tehnician', 'admin'] as $r): ?>
                                <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </td>
                <td><?= (int) $u['ticket_count'] ?></td>
                <td>
                    <span class="badge <?= $u['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                        <?= $u['is_active'] ? 'Activ' : 'Inactiv' ?>
                    </span>
                </td>
                <td><?= format_date($u['created_at']) ?></td>
                <td>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_active">
                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                        <button type="submit" class="btn btn-small btn-ghost" <?= (int) $u['id'] === $currentUser['id'] ? 'disabled' : '' ?>>
                            <?= $u['is_active'] ? 'Dezactiveaza' : 'Activeaza' ?>
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
