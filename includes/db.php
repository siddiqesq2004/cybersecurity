<?php
// Database connection with automatic first-run setup.
require_once __DIR__ . '/../config.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;

    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    try {
        $server = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, $opts);
    } catch (PDOException $e) {
        setup_error('Cannot connect to MySQL', 'Start MySQL from the XAMPP Control Panel, then reload this page. Details: ' . $e->getMessage());
    }
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $server->exec('USE `' . DB_NAME . '`');
    $pdo = $server;

    $hasTables = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
    if (!$hasTables) {
        install_database($pdo);
    }
    return $pdo;
}

function install_database(PDO $pdo): void {
    $sql = file_get_contents(__DIR__ . '/../database/schema.sql');
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        if (preg_match('/^\s*(--.*\n\s*)*$/', $stmt)) continue;
        $pdo->exec($stmt);
    }
    require_once __DIR__ . '/seed.php';
    seed_database($pdo);
}

function setup_error(string $title, string $message): void {
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Setup needed</title>'
       . '<body style="font-family:Segoe UI,sans-serif;background:#141415;color:#ededed;padding:48px">'
       . '<h2 style="font-weight:500">' . htmlspecialchars($title) . '</h2>'
       . '<p style="color:#a1a1a6;max-width:40rem">' . htmlspecialchars($message) . '</p></body>';
    exit;
}

function q(string $sql, array $args = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}
