<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        if ($name !== '') {
            $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
            $stmt->execute([$name]);
            flash('success', 'Categorie adaugata.');
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['category_id'] ?? 0);
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$id]);
            flash('success', 'Categorie stearsa.');
        }
    }

    redirect(APP_URL . '/admin/categories.php');
}

$categories = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM tickets t WHERE t.category_id = c.id) AS ticket_count
                            FROM categories c ORDER BY c.name')->fetchAll();

$pageTitle = 'Categorii';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="panel fade-in">
    <h3>Adauga categorie</h3>
    <form method="post" class="inline-form-row">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="text" name="name" placeholder="Nume categorie" required>
        <button type="submit" class="btn btn-primary">Adauga</button>
    </form>
</div>

<div class="panel fade-in">
    <table class="data-table">
        <thead>
            <tr>
                <th>Categorie</th>
                <th>Tichete</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($categories as $c): ?>
            <tr>
                <td><?= e($c['name']) ?></td>
                <td><?= (int) $c['ticket_count'] ?></td>
                <td>
                    <form method="post" class="inline-form" onsubmit="return confirm('Sigur stergi aceasta categorie?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="category_id" value="<?= (int) $c['id'] ?>">
                        <button type="submit" class="btn btn-small btn-ghost">Sterge</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
