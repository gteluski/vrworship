<?php
// Configura o caminho absoluto para incluir a conexão com o banco de dados
$dbPath = __DIR__ . '/../includes/db.php';
$connectionError = null;
$tables = [];

if (file_exists($dbPath)) {
    // Para capturar o erro de forma amigável na página sem interromper com die()
    // vamos redefinir a lógica ou capturar a conexão
    try {
        $pdo = require $dbPath;
        if ($pdo instanceof PDO) {
            // Consulta as tabelas existentes no banco de dados
            $stmt = $pdo->query("SHOW TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }
    } catch (Exception $e) {
        $connectionError = $e->getMessage();
    }
} else {
    $connectionError = "Arquivo de conexão db.php não encontrado em: " . $dbPath;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>App Louvor - Status do Sistema</title>
    <!-- Importa o CSS da pasta assets -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <div class="logo-glow">Ambiente de Desenvolvimento</div>
            <h1>App Louvor</h1>
            <p class="subtitle">Estrutura PHP & Banco de Dados Configurados</p>
        </header>

        <!-- Status da Conexão com o Banco de Dados -->
        <section>
            <h2>Status do Banco de Dados</h2>
            <div class="status-card">
                <?php if ($connectionError === null && isset($pdo)): ?>
                    <div class="status-indicator success"></div>
                    <div class="status-details">
                        <h3>Conectado com sucesso</h3>
                        <p>MySQL PDO conectado ao host e banco configurados.</p>
                    </div>
                <?php else: ?>
                    <div class="status-indicator error"></div>
                    <div class="status-details">
                        <h3>Falha na conexão</h3>
                        <p><?php echo htmlspecialchars($connectionError ?: 'Erro desconhecido'); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Tabelas Encontradas -->
        <section>
            <h2>Tabelas Criadas (schema.sql)</h2>
            <?php if (count($tables) > 0): ?>
                <div class="grid-tables">
                    <?php foreach ($tables as $table): ?>
                        <div class="table-item">
                            <span class="table-name"><?php echo htmlspecialchars($table); ?></span>
                            <span class="table-status">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                Ativa
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="color: var(--text-secondary);">Nenhuma tabela encontrada ou erro de conexão com o banco de dados.</p>
            <?php endif; ?>
        </section>

        <!-- Estrutura de Pastas -->
        <section>
            <h2>Estrutura de Pastas do Projeto</h2>
            <div class="folder-structure">
                applouvor/<br>
                ├── assets/ <span>- Arquivos estáticos (CSS, imagens, JS)</span><br>
                │   └── css/<br>
                │       └── style.css <span>- Folha de estilo visual</span><br>
                ├── config/ <span>- Configurações do sistema</span><br>
                │   └── database.php <span>- Credenciais do MySQL</span><br>
                ├── includes/ <span>- Scripts utilitários e lógicas reutilizáveis</span><br>
                │   └── db.php <span>- Conexão PDO ativa</span><br>
                ├── public/ <span>- Ponto de entrada público do servidor</span><br>
                │   └── index.php <span>- Página de testes (esta tela)</span><br>
                ├── migrate.php <span>- Script CLI para automação de banco</span><br>
                └── schema.sql <span>- Schema limpo do banco de dados</span>
            </div>
        </section>

        <footer>
            <p>Desenvolvido para o projeto <strong>App Louvor</strong>. Verifique o arquivo de configuração em <a href="file:///Users/teluski/Documents/applouvor/config/database.php">config/database.php</a>.</p>
        </footer>
    </div>
</body>
</html>
