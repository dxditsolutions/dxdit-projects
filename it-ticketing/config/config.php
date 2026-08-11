<?php
/**
 * Configurare generala aplicatie + conexiune baza de date (PDO / MySQL - phpMyAdmin)
 * Modifica valorile de mai jos conform mediului tau (XAMPP / WAMP / server).
 */

// --- Setari baza de date ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'it_ticketing');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// --- Setari aplicatie ---
define('APP_NAME', 'IT Helpdesk');
define('APP_URL', 'http://localhost/it-ticketing');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB

date_default_timezone_set('Europe/Bucharest');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die('Eroare la conectarea cu baza de date: ' . $e->getMessage());
}
