<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$staff = is_staff();
$ticketId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT t.*, c.name AS category_name, u.name AS reporter_name, u.email AS reporter_email, a.name AS assignee_name
                        FROM tickets t
                        LEFT JOIN categories c ON c.id = t.category_id
                        LEFT JOIN users u ON u.id = t.user_id
                        LEFT JOIN users a ON a.id = t.assigned_to
                        WHERE t.id = ? LIMIT 1');
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    die('Tichetul nu a fost gasit.');
}

if (!$staff && (int) $ticket['user_id'] !== (int) $user['id']) {
    http_response_code(403);
    die('Nu ai acces la acest tichet.');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'comment') {
        $comment = trim($_POST['comment'] ?? '');
        if ($comment !== '') {
            $stmt = $pdo->prepare('INSERT INTO ticket_comments (ticket_id, user_id, comment) VALUES (?, ?, ?)');
            $stmt->execute([$ticketId, $user['id'], $comment]);
            flash('success', 'Comentariu adaugat.');
        }
        redirect(APP_URL . '/ticket_view.php?id=' . $ticketId);
    }

    if ($action === 'update' && $staff) {
        $status = $_POST['status'] ?? $ticket['status'];
        $priority = $_POST['priority'] ?? $ticket['priority'];
        $assignedTo = $_POST['assigned_to'] ?? '';

        if (!in_array($status, ['deschis', 'in_lucru', 'rezolvat', 'inchis'], true)) {
            $status = $ticket['status'];
        }
        if (!in_array($priority, ['scazuta', 'medie', 'ridicata', 'urgenta'], true)) {
            $priority = $ticket['priority'];
        }

        $stmt = $pdo->prepare('UPDATE tickets SET status = ?, priority = ?, assigned_to = ? WHERE id = ?');
        $stmt->execute([$status, $priority, $assignedTo !== '' ? (int) $assignedTo : null, $ticketId]);

        flash('success', 'Tichetul a fost actualizat.');
        redirect(APP_URL . '/ticket_view.php?id=' . $ticketId);
    }
}

$commentsStmt = $pdo->prepare('SELECT tc.*, u.name AS author_name, u.role AS author_role
                                FROM ticket_comments tc
                                JOIN users u ON u.id = tc.user_id
                                WHERE tc.ticket_id = ?
                                ORDER BY tc.created_at ASC');
$commentsStmt->execute([$ticketId]);
$comments = $commentsStmt->fetchAll();

$technicians = $staff ? $pdo->query("SELECT id, name FROM users WHERE role IN ('tehnician','admin') AND is_active = 1 ORDER BY name")->fetchAll() : [];

$pageTitle = 'Tichet #' . $ticketId;
require_once __DIR__ . '/includes/header.php';
?>

<div class="ticket-detail fade-in">
    <div class="ticket-detail-header">
        <div>
            <div class="ticket-card-top">
                <span class="badge badge-priority priority-<?= e($ticket['priority']) ?>" id="badgePriority"><?= priority_label($ticket['priority']) ?></span>
                <span class="badge badge-status status-<?= e($ticket['status']) ?>" id="badgeStatus"><?= status_label($ticket['status']) ?></span>
                <?php if ($ticket['category_name']): ?>
                    <span class="badge badge-category"><?= e($ticket['category_name']) ?></span>
                <?php endif; ?>
            </div>
            <h2>#<?= (int) $ticket['id'] ?> &middot; <?= e($ticket['subject']) ?></h2>
            <p class="ticket-meta">
                Raportat de <strong><?= e($ticket['reporter_name']) ?></strong> (<?= e($ticket['reporter_email']) ?>)
                &middot; <?= format_date($ticket['created_at']) ?>
                <?php if ($ticket['updated_at'] !== $ticket['created_at']): ?>
                    &middot; actualizat <?= format_date($ticket['updated_at']) ?>
                <?php endif; ?>
            </p>
        </div>
        <a href="<?= APP_URL ?>/dashboard.php" class="btn btn-ghost">&larr; Inapoi</a>
    </div>

    <div class="ticket-detail-body">
        <div class="ticket-detail-main">
            <div class="panel">
                <h3>Descriere</h3>
                <p class="ticket-description"><?= nl2br(e($ticket['description'])) ?></p>
                <?php if ($ticket['attachment']): ?>
                    <a class="attachment-link" href="<?= APP_URL ?>/uploads/<?= e($ticket['attachment']) ?>" target="_blank" rel="noopener">
                        &#128206; Vezi atasamentul
                    </a>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h3>Discutie (<?= count($comments) ?>)</h3>
                <div class="comment-list" id="commentList">
                    <?php foreach ($comments as $c): ?>
                        <div class="comment fade-in">
                            <div class="comment-avatar"><?= e(mb_strtoupper(mb_substr($c['author_name'], 0, 1))) ?></div>
                            <div class="comment-body">
                                <div class="comment-head">
                                    <strong><?= e($c['author_name']) ?></strong>
                                    <?php if ($c['author_role'] !== 'user'): ?>
                                        <span class="tag-staff"><?= e(ucfirst($c['author_role'])) ?></span>
                                    <?php endif; ?>
                                    <span class="comment-date"><?= format_date($c['created_at']) ?></span>
                                </div>
                                <p><?= nl2br(e($c['comment'])) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$comments): ?>
                        <p class="empty-hint">Niciun comentariu inca.</p>
                    <?php endif; ?>
                </div>

                <form method="post" class="comment-form" id="commentForm" data-ticket-id="<?= (int) $ticket['id'] ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="comment">
                    <textarea name="comment" rows="3" placeholder="Scrie un raspuns..." required></textarea>
                    <button type="submit" class="btn btn-primary">Trimite</button>
                </form>
            </div>
        </div>

        <?php if ($staff): ?>
        <div class="ticket-detail-side">
            <div class="panel">
                <h3>Gestionare tichet</h3>
                <form method="post" class="manage-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update">

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="status-select" data-current="<?= e($ticket['status']) ?>">
                            <?php foreach (['deschis', 'in_lucru', 'rezolvat', 'inchis'] as $s): ?>
                                <option value="<?= $s ?>" <?= $ticket['status'] === $s ? 'selected' : '' ?>><?= status_label($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="priority">Prioritate</label>
                        <select id="priority" name="priority">
                            <?php foreach (['scazuta', 'medie', 'ridicata', 'urgenta'] as $p): ?>
                                <option value="<?= $p ?>" <?= $ticket['priority'] === $p ? 'selected' : '' ?>><?= priority_label($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="assigned_to">Asignat catre</label>
                        <select id="assigned_to" name="assigned_to">
                            <option value="">Neasignat</option>
                            <?php foreach ($technicians as $t): ?>
                                <option value="<?= (int) $t['id'] ?>" <?= (int) $ticket['assigned_to'] === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Salveaza modificarile</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
