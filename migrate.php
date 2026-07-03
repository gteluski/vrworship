<?php

// Verifica se o script está sendo rodado via CLI
if (php_sapi_name() !== 'cli') {
    die("Este script só pode ser executado via linha de comando (CLI).\n");
}

$config = require __DIR__ . '/config/database.php';
$schemaFile = __DIR__ . '/schema.sql';

if (!file_exists($schemaFile)) {
    die("Erro: O arquivo schema.sql não foi encontrado em: {$schemaFile}\n");
}

try {
    // 1. Conecta ao MySQL sem especificar o banco de dados (para criá-lo se não existir)
    echo "Conectando ao MySQL em {$config['host']}...\n";
    $dsnNoDb = "mysql:host={$config['host']};charset={$config['charset']}";
    $pdo = new PDO($dsnNoDb, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // 2. Cria o banco de dados se não existir
    echo "Garantindo a existência do banco de dados `{$config['dbname']}`...\n";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['dbname']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    echo "Banco de dados `{$config['dbname']}` pronto.\n";

    // 3. Seleciona o banco de dados recém-criado/existente
    $pdo->exec("USE `{$config['dbname']}`;");

    // 4. Lê e executa o schema.sql
    echo "Lendo o arquivo schema.sql...\n";
    $sql = file_get_contents($schemaFile);
    
    if (empty(trim($sql))) {
        die("Erro: O arquivo schema.sql está vazio.\n");
    }

    echo "Executando o schema.sql para criar as tabelas...\n";
    // Executa as instruções SQL em lote
    $pdo->exec($sql);
    echo "Tabelas criadas com sucesso!\n";

} catch (PDOException $e) {
    die("Erro durante a migração: " . $e->getMessage() . "\n");
}
