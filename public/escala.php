<?php
session_start();
require_once __DIR__ . '/../includes/auth_helper.php';
requireLogin();

require_once __DIR__ . '/../includes/db.php';

// Lê ID do evento da URL
$eventoId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Consulta o evento no banco de dados
$stmt = $pdo->prepare("SELECT * FROM eventos WHERE id = :id");
$stmt->execute(['id' => $eventoId]);
$evento = $stmt->fetch();

if (!$evento) {
    // Redireciona de volta para o calendário se o evento não existir
    header("Location: calendario.php");
    exit;
}

// Garante que as 6 funções padrão existam no banco de dados para evitar erros de FK
$funcoesPadrao = ['Ministro(a)', 'Apoio', 'Violão', 'Teclado', 'Bateria', 'Responsável pelo Setlist'];
foreach ($funcoesPadrao as $func) {
    $chkStmt = $pdo->prepare("SELECT id FROM funcoes WHERE nome = :nome");
    $chkStmt->execute(['nome' => $func]);
    if (!$chkStmt->fetch()) {
        $insStmt = $pdo->prepare("INSERT INTO funcoes (nome) VALUES (:nome)");
        $insStmt->execute(['nome' => $func]);
    }
}

// Garante que haja membros cadastrados (popula com membros do protótipo se estiver vazio)
$checkMembros = $pdo->query("SELECT COUNT(*) FROM membros");
if ($checkMembros->fetchColumn() == 0) {
    $membrosPadrao = ['Matheus', 'Sarah', 'Lucas', 'André', 'Gabriel', 'Daniel'];
    foreach ($membrosPadrao as $mName) {
        $insMemb = $pdo->prepare("INSERT INTO membros (nome, ativo) VALUES (:nome, 1)");
        $insMemb->execute(['nome' => $mName]);
    }
}

// Trata o envio do formulário de escala (Apenas Admin)
$erro = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isAdmin()) {
        header("Location: dashboard.php?erro=acesso_negado");
        exit;
    }

    $escalaInput = $_POST['escala'] ?? []; // Array: [funcao_id => membro_id]
    
    try {
        $pdo->beginTransaction();
        
        // Remove as escalas antigas deste evento
        $delStmt = $pdo->prepare("DELETE FROM escalas WHERE evento_id = :evento_id");
        $delStmt->execute(['evento_id' => $eventoId]);
        
        // Insere as novas escalas associadas
        $insStmt = $pdo->prepare("INSERT INTO escalas (evento_id, funcao_id, membro_id) VALUES (:evento_id, :funcao_id, :membro_id)");
        
        foreach ($escalaInput as $funcaoId => $membroId) {
            $membroIdVal = ($membroId === '') ? null : (int)$membroId;
            $insStmt->execute([
                'evento_id' => $eventoId,
                'funcao_id' => (int)$funcaoId,
                'membro_id' => $membroIdVal
            ]);
        }
        
        $pdo->commit();
        
        // Redireciona para o dia do evento no calendário com mensagem de sucesso
        $diaEvent = (int)date('d', strtotime($evento['data']));
        $mesEvent = (int)date('m', strtotime($evento['data']));
        $anoEvent = (int)date('Y', strtotime($evento['data']));
        header("Location: calendario.php?mes={$mesEvent}&ano={$anoEvent}&dia={$diaEvent}&sucesso=1");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $erro = "Erro ao salvar a escala no banco: " . $e->getMessage();
    }
}

// Consultar todas as 6 funções padrão cadastradas
$funcoesStmt = $pdo->query("SELECT id, nome FROM funcoes WHERE nome IN ('Ministro(a)', 'Apoio', 'Violão', 'Teclado', 'Bateria', 'Responsável pelo Setlist') ORDER BY FIELD(nome, 'Ministro(a)', 'Apoio', 'Violão', 'Teclado', 'Bateria', 'Responsável pelo Setlist')");
$funcoes = $funcoesStmt->fetchAll();

// Consultar todos os membros ativos para exibição nos dropdowns
$membrosStmt = $pdo->query("SELECT id, nome FROM membros WHERE ativo = 1 ORDER BY nome ASC");
$membros = $membrosStmt->fetchAll();

// Consultar escala atual do evento para preenchimento dos dropdowns
$escalaAtualStmt = $pdo->prepare("SELECT funcao_id, membro_id FROM escalas WHERE evento_id = :evento_id");
$escalaAtualStmt->execute(['evento_id' => $eventoId]);
$escalaAtualRaw = $escalaAtualStmt->fetchAll();

$escalaAtual = [];
foreach ($escalaAtualRaw as $row) {
    $escalaAtual[$row['funcao_id']] = $row['membro_id'];
}

$disabledAttr = !isAdmin() ? 'disabled' : '';

$activeTab = 'calendario';
$pageTitle = 'Editar Escala';
$pageSubtitle = htmlspecialchars($evento['tipo']) . ' · ' . htmlspecialchars($evento['local']);
$backActionUrl = 'calendario.php?mes=' . date('m', strtotime($evento['data'])) . '&ano=' . date('Y', strtotime($evento['data'])) . '&dia=' . (int)date('d', strtotime($evento['data']));
include_once __DIR__ . '/../includes/header.php';
?>

<!-- Estilos para a Edição da Escala -->
<style>
    .escala-container {
        display: flex;
        flex-direction: column;
        gap: 16px;
        max-width: 560px;
        margin: 0 auto;
        animation: lv-fadein .3s ease;
    }
    .escala-card {
        background: #2e4e41;
        border: 1px solid rgba(246, 244, 241, 0.1);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.22);
        border-radius: 16px;
        padding: 20px;
    }
    .vaga-row {
        display: flex;
        align-items: center;
        gap: 8px;
        background: #1d3028;
        border: 1px solid rgba(246, 244, 241, 0.05);
        border-radius: 10px;
        padding: 10px 12px;
        margin-bottom: 10px;
    }
    .vaga-row .funcao-label {
        flex: 1;
        font-size: 13px;
        font-weight: 600;
        color: #ccdbcd;
        padding-left: 4px;
    }
    .vaga-row select {
        flex: 1.5;
        min-width: 0;
        background: #2e4e41;
        border: 1px solid rgba(246, 244, 241, 0.14);
        color: #f6f4f1;
        border-radius: 8px;
        padding: 8px 10px;
        font-size: 13px;
        outline: none;
    }
    .vaga-row select:disabled {
        opacity: 0.85;
        color: #ccdbcd;
        cursor: not-allowed;
    }
</style>

<div class="escala-container">
    <?php if ($erro !== null): ?>
        <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #f6f4f1; padding: 12px 16px; border-radius: 10px; font-size: 13.5px; font-weight: 600;">
            <?php echo htmlspecialchars($erro); ?>
        </div>
    <?php endif; ?>

    <div class="escala-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;gap:10px">
            <div style="font-size:15px;font-weight:700;color:#f6f4f1"><?php echo htmlspecialchars($evento['tipo']); ?></div>
            <div style="flex:none;font-size:10.5px;font-weight:700;letter-spacing:0.4px;color:#2C87CD;background:rgba(44,135,205,0.15);padding:3px 8px;border-radius:6px;text-transform:uppercase"><?php echo htmlspecialchars($evento['local']); ?></div>
        </div>
        <div style="font-size:13px;color:#ccdbcd;margin-bottom:20px">
            <?php echo date('d/m/Y', strtotime($evento['data'])); ?> · <?php echo $evento['horario'] ? htmlspecialchars(date('H:i', strtotime($evento['horario']))) : 'Sem horário'; ?>
        </div>
        
        <form id="escala-form" action="" method="POST">
            <div id="vagas-list">
                
                <?php foreach ($funcoes as $func): ?>
                    <?php 
                    $funcaoId = $func['id'];
                    $membroSelecionadoId = isset($escalaAtual[$funcaoId]) ? $escalaAtual[$funcaoId] : null;
                    ?>
                    <div class="vaga-row">
                        <!-- Nome da Função -->
                        <span class="funcao-label"><?php echo htmlspecialchars($func['nome']); ?></span>
                        
                        <!-- Dropdown de Seleção de Membro -->
                        <select name="escala[<?php echo $funcaoId; ?>]" <?php echo $disabledAttr; ?>>
                            <option value="">— Vaga em aberto —</option>
                            <?php foreach ($membros as $membro): ?>
                                <?php 
                                $selected = ($membroSelecionadoId !== null && (int)$membro['id'] === (int)$membroSelecionadoId) ? 'selected' : '';
                                ?>
                                <option value="<?php echo $membro['id']; ?>" <?php echo $selected; ?>>
                                    <?php echo htmlspecialchars($membro['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>

            </div>

            <!-- Controles de Edição Visíveis Apenas para Admin -->
            <?php if (isAdmin()): ?>
                <button type="submit" style="margin-top: 16px; width:100%;background:#f6f4f1;color:#1d3028;border:none;border-radius:11px;padding:14px;font-size:14.5px;font-weight:700;cursor:pointer;text-align:center;transition: opacity 0.2s;">
                    Salvar escala deste evento
                </button>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
