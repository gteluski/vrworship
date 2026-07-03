<?php

// Carrega as variáveis do .env (se ainda não carregadas)
$envPath = __DIR__ . '/../.env';
if (file_exists($envPath) && !getenv('DB_HOST')) {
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

// Lê as configurações do arquivo database.php
$config = require_once __DIR__ . '/../config/database.php';

// Instancia o objeto PDO
$dsn = "mysql:host=" . $config['host'] . ";dbname=" . $config['dbname'] . ";charset=" . $config['charset'];

$pdo = new PDO($dsn, $config['user'], $config['password'], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lança exceções em caso de erros SQL
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Retorna resultados como array associativo
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Utiliza prepares reais do MySQL
]);

return $pdo;
