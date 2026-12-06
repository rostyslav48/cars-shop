<?php

/*
 * Tests run on MySQL (filters rely on its behaviour) in the separate database
 * `cars_shop_testing`. The app user can't create databases, so this connects
 * as MySQL root (DB_ROOT_PASSWORD, `root` in docker-compose.yml), creates it
 * if missing and grants the app user access. Needs the dev DB container up.
 */

require __DIR__.'/../vendor/autoload.php';

$env = [];
if (is_file(__DIR__.'/../.env')) {
    foreach (file(__DIR__.'/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (! str_starts_with(trim($line), '#') && str_contains($line, '=')) {
            [$k, $v] = explode('=', $line, 2);
            $env[trim($k)] = trim($v, " \t\"'");
        }
    }
}
$get = fn (string $key, string $default) => getenv($key) ?: ($env[$key] ?? $default);

$host = $get('DB_HOST', '127.0.0.1');
$port = $get('DB_PORT', '3307');
$user = $get('DB_USERNAME', 'cars_shop');
$database = 'cars_shop_testing';

try {
    $pdo = new PDO("mysql:host=$host;port=$port", 'root', $get('DB_ROOT_PASSWORD', 'root'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database`");
    $pdo->exec("GRANT ALL ON `$database`.* TO '$user'@'%'");
} catch (PDOException $e) {
    fwrite(STDERR, "Could not prepare the test database: {$e->getMessage()}\n");
}
