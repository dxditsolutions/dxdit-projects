<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$staff = is_staff();

$statusFilter = $_GET['status'] ?? '';
$priorityFilter = $_GET['priority'] ?? '';
$search = trim($_GET['q'] ?? '');

$where = [];
$params = [];

if (!$staff) {
    $where[] = 't.user_id = ?';
    $params[] = $user['id'];
}

if ($statusFilter !== '' && in_array($statusFilter, ['deschis', 'in_lucru', 'rezolvat', 'inchis'], true)) {
    $where[] = 't.status = ?';
    $params[] = $statusFilter;
}

if ($priorityFilter !== '' && in_array($priorityFilter, ['scazuta', 'medie', 'ridicata', 'urgenta'], true)) {
    $where[] = 't.priority = ?';
    $params[] = $priorityFilter;
}

if ($search !== '') {
    $where[] = '(t.subject LIKE ? OR t.description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$sql = 'SELECT t.*, c.name AS category_name, u.name AS reporter_name, a.name AS assignee_name
        FROM tickets t
        LEFT JOIN categories c ON c.id = t.category_id
        LEFT JOIN users u ON u.id = t.user_id
        LEFT JOIN users a ON a.id = t.assigned_to';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY FIELD(t.status, "deschis","in_lucru","rezolvat","inchis"), FIELD(t.priority,"urgenta","ridicata","medie","scazuta"), t.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

$counts = ['deschis' => 0, 'in_lucru' => 0, 'rezolvat' => 0, 'inchis' => 0];
$countSql = 'SELECT status, COUNT(*) AS c FROM tickets t' . (!$staff ? ' WHERE t.user_id = ?' : '') . ' GROUP BY status';
$countStmt = $pdo->prepare($countSql);
$countStmt->execute(!$staff ? [$user['id']] : []);
foreach ($countStmt->fetchAll() as $row) {
    $counts[$row['status']] = (int) $row['c'];
}

$pageTitle = $staff ? 'Toate tichetele' : 'Tichetele mele';
require_once __DIR__ . '/includes/header.php';
?>

<div class="stat-grid">
    <div class="stat-card status-deschis">
        <span class="stat-value"><?= $counts['deschis'] ?></span>
        <span class="stat-label">Deschise</span>
    </div>
    <div class="stat-card status-in_lucru">
        <span class="stat-value"><?= $counts['in_lucru'] ?></span>
        <span class="stat-label">In lucru</span>
    </div>
    <div class="stat-card status-rezolvat">
        <span class="stat-value"><?= $counts['rezolvat'] ?></span>
        <span class="stat-label">Rezolvate</span>
    </div>
    <div class="stat-card status-inchis">
        <span class="stat-value"><?= $counts['inchis'] ?></span>
        <span class="stat-label">Inchise</span>
    </div>
</div>

<div class="toolbar">
    <form method="get" class="filter-form">
        <input type="text" name="q" placeholder="Cauta dupa subiect sau descriere..." value="<?= e($search) ?>">
        <select name="status">
            <option value="">Toate statusurile</option>
            <?php foreach (['deschis', 'in_lucru', 'rezolvat', 'inchis'] as $s): ?>
                <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= status_label($s) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="priority">
            <option value="">Toate prioritatile</option>
            <?php foreach (['scazuta', 'medie', 'ridicata', 'urgenta'] as $p): ?>
                <option value="<?= $p ?>" <?= $priorityFilter === $p ? 'selected' : '' ?>><?= priority_label($p) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-secondary">Filtreaza</button>
        <a href="<?= APP_URL ?>/dashboard.php" class="btn btn-ghost">Reseteaza</a>
    </form>
    <a href="<?= APP_URL ?>/ticket_create.php" class="btn btn-primary">+ Tichet nou</a>
</div>

<div class="ticket-list">
    <?php if (!$tickets): ?>
        <div class="empty-state fade-in">
            <span class="empty-icon">&#128203;</span>
            <p>Nu exista tichete de afisat.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($tickets as $i => $t): ?>
        <a href="<?= APP_URL ?>/ticket_view.php?id=<?= (int) $t['id'] ?>" class="ticket-card fade-in-stagger" style="--delay: <?= min($i, 10) * 0.04 ?>s">
            <div class="ticket-card-main">
                <div class="ticket-card-top">
                    <span class="badge badge-priority priority-<?= e($t['priority']) ?>"><?= priority_label($t['priority']) ?></span>
                    <span class="badge badge-status status-<?= e($t['status']) ?>"><?= status_label($t['status']) ?></span>
                    <?php if ($t['category_name']): ?>
                        <span class="badge badge-category"><?= e($t['category_name']) ?></span>
                    <?php endif; ?>
                </div>
                <h3 class="ticket-subject">#<?= (int) $t['id'] ?> &middot; <?= e($t['subject']) ?></h3>
                <p class="ticket-meta">
                    Raportat de <strong><?= e($t['reporter_name']) ?></strong>
                    &middot; <?= format_date($t['created_at']) ?>
                    <?php if ($t['assignee_name']): ?>
                        &middot; Asignat: <strong><?= e($t['assignee_name']) ?></strong>
                    <?php endif; ?>
                </p>
            </div>
            <span class="ticket-arrow">&rarr;</span>
        </a>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
