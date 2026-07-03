<?php
// Carrega as variáveis do .env
$envPath = __DIR__ . '/../.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            putenv(trim($key) . '=' . trim($value));
        }
    }
}

$adminPass = getenv('ADMIN_PASSWORD') ?: 'admin';
$groupPass = getenv('GROUP_PASSWORD') ?: 'grupo';

define('ADMIN_PASSWORD_HASH', password_hash($adminPass, PASSWORD_BCRYPT));
define('GROUP_PASSWORD_HASH', password_hash($groupPass, PASSWORD_BCRYPT));
