<?php

// Verifica se os parâmetros admin e grupo foram enviados via GET.
// Caso contrário, usa as senhas padrão do protótipo ("admin" e "grupo")
$adminPass = isset($_GET['admin']) ? $_GET['admin'] : 'admin';
$groupPass = isset($_GET['grupo']) ? $_GET['grupo'] : 'grupo';

// Gera os hashes reais usando o password_hash do PHP
$adminHash = password_hash($adminPass, PASSWORD_BCRYPT);
$groupHash = password_hash($groupPass, PASSWORD_BCRYPT);

// Prepara o conteúdo do arquivo config/auth.php
$content = "<?php\n";
$content .= "// Arquivo de credenciais gerado automaticamente\n";
$content .= "define('ADMIN_PASSWORD_HASH', '" . $adminHash . "');\n";
$content .= "define('GROUP_PASSWORD_HASH', '" . $groupHash . "');\n";

// Grava o arquivo de credenciais
$authFilePath = __DIR__ . '/../config/auth.php';

if (file_put_contents($authFilePath, $content) !== false) {
    echo "<h2>Chaves de Autenticação Geradas com Sucesso!</h2>";
    echo "<p>Os hashes de senha reais foram calculados e inseridos no arquivo <code>config/auth.php</code>.</p>";
    echo "<ul>";
    echo "<li><strong>Senha do Administrador (admin):</strong> " . htmlspecialchars($adminPass) . "</li>";
    echo "<li><strong>Senha do Grupo (grupo):</strong> " . htmlspecialchars($groupPass) . "</li>";
    echo "</ul>";
    echo "<p style='color: green;'><strong>Segurança:</strong> O arquivo <code>public/gerar_hashes.php</code> se auto-excluiu do servidor para não deixar exposta a lógica de geração.</p>";
    echo "<p><a href='login.php'>Clique aqui para ir para a tela de Login</a></p>";
} else {
    echo "<h2 style='color: red;'>Erro ao gravar o arquivo config/auth.php!</h2>";
    echo "<p>Verifique as permissões de escrita do diretório <code>config/</code>.</p>";
}

// Se autodestrói por segurança
unlink(__FILE__);
