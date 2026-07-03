<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/seed_diagramas.php';

try {
    $inserted = 0;
    
    // Inserção do Seed do Violão
    $stmtViolao = $pdo->prepare("INSERT INTO diagramas_acorde (acorde, instrumento, posicoes) VALUES (:acorde, 'violao', :posicoes) ON DUPLICATE KEY UPDATE posicoes = :posicoes");
    foreach ($seedViolao as $acorde => $posicoes) {
        $stmtViolao->execute([
            'acorde' => $acorde,
            'posicoes' => $posicoes
        ]);
        $inserted++;
    }
    
    // Inserção do Seed do Teclado
    $stmtTeclado = $pdo->prepare("INSERT INTO diagramas_acorde (acorde, instrumento, posicoes) VALUES (:acorde, 'teclado', :posicoes) ON DUPLICATE KEY UPDATE posicoes = :posicoes");
    foreach ($seedTeclado as $acorde => $posicoes) {
        $stmtTeclado->execute([
            'acorde' => $acorde,
            'posicoes' => $posicoes
        ]);
        $inserted++;
    }
    
    echo "<h2>Seed de Diagramas Concluído com Sucesso!</h2>";
    echo "<p>{$inserted} acordes foram semeados a partir do arquivo <code>includes/seed_diagramas.php</code> na tabela <code>diagramas_acorde</code>.</p>";
    echo "<p><a href='cifra.php'>Ir para a Visualização de Cifras</a></p>";
} catch (Exception $e) {
    echo "<h2 style='color: red;'>Erro ao executar o Seed!</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
