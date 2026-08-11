<?php
/**
 * Functii ajutatoare generale
 */

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function priority_label(string $priority): string
{
    $labels = [
        'scazuta'  => 'Scazuta',
        'medie'    => 'Medie',
        'ridicata' => 'Ridicata',
        'urgenta'  => 'Urgenta',
    ];
    return $labels[$priority] ?? $priority;
}

function status_label(string $status): string
{
    $labels = [
        'deschis'   => 'Deschis',
        'in_lucru'  => 'In lucru',
        'rezolvat'  => 'Rezolvat',
        'inchis'    => 'Inchis',
    ];
    return $labels[$status] ?? $status;
}

function format_date(string $datetime): string
{
    $ts = strtotime($datetime);
    return $ts ? date('d.m.Y H:i', $ts) : $datetime;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Token de securitate invalid. Reincarca pagina si incearca din nou.');
    }
}
