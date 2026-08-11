<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Trebuie sa fii autentificat.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Metoda invalida.']);
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Token de securitate invalid.']);
    exit;
}

$user = current_user();
$ticketId = (int) ($_POST['ticket_id'] ?? 0);
$comment = trim($_POST['comment'] ?? '');

if ($comment === '' || $ticketId <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Comentariu invalid.']);
    exit;
}

$stmt = $pdo->prepare('SELECT user_id FROM tickets WHERE id = ?');
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Tichetul nu exista.']);
    exit;
}

if (!is_staff() && (int) $ticket['user_id'] !== (int) $user['id']) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Nu ai acces la acest tichet.']);
    exit;
}

$stmt = $pdo->prepare('INSERT INTO ticket_comments (ticket_id, user_id, comment) VALUES (?, ?, ?)');
$stmt->execute([$ticketId, $user['id'], $comment]);

echo json_encode([
    'ok' => true,
    'comment' => [
        'author_name' => $user['name'],
        'author_role' => $user['role'],
        'comment'     => $comment,
        'created_at'  => date('Y-m-d H:i:s'),
        'created_at_formatted' => format_date(date('Y-m-d H:i:s')),
    ],
]);
