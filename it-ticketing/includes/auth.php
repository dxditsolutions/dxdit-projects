<?php
/**
 * Functii de autentificare si autorizare
 */

require_once __DIR__ . '/functions.php';

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect(APP_URL . '/login.php');
    }
}

function require_role(array $roles): void
{
    require_login();
    $user = current_user();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        die('Nu ai permisiunea necesara pentru a accesa aceasta pagina.');
    }
}

function is_staff(): bool
{
    $user = current_user();
    return $user && in_array($user['role'], ['tehnician', 'admin'], true);
}

function is_admin(): bool
{
    $user = current_user();
    return $user && $user['role'] === 'admin';
}

function attempt_login(PDO $pdo, string $email, string $password): ?string
{
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return 'Email sau parola incorecta.';
    }

    if (!$user['is_active']) {
        return 'Contul tau a fost dezactivat. Contacteaza un administrator.';
    }

    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'name'  => $user['name'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ];

    return null;
}

function register_user(PDO $pdo, string $name, string $email, string $password): ?string
{
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return 'Exista deja un cont inregistrat cu acest email.';
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $email, $hash, 'user']);

    return null;
}
