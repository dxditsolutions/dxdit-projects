<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in() || !is_staff()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Nu ai permisiunea necesara.']);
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

$ticketId = (int) ($_POST['ticket_id'] ?? 0);
$status = $_POST['status'] ?? '';

if ($ticketId <= 0 || !in_array($status, ['deschis', 'in_lucru', 'rezolvat', 'inchis'], true)) {
    echo json_encode(['ok' => false, 'error' => 'Date invalide.']);
    exit;
}

$stmt = $pdo->prepare('UPDATE tickets SET status = ? WHERE id = ?');
$stmt->execute([$status, $ticketId]);

echo json_encode([
    'ok' => true,
    'status' => $status,
    'status_label' => status_label($status),
]);
