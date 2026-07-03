<?php
session_start();
require_once __DIR__ . '/../includes/auth_helper.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

// --- CONTROLADORES POST (AÇÕES ADMINISTRATIVAS) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // 1. AÇÃO: GERAR EVENTOS AUTOMÁTICOS
    if ($action === 'gerar_eventos') {
        require_once __DIR__ . '/../includes/escala_automatica.php';
        $ano = (int) date('Y');
        $mes = (int) date('m');
        $eventosGerados = gerarEventosDoMes($ano, $mes);
        $inseridos = 0;
        $duplicados = 0;

        try {
            foreach ($eventosGerados as $ev) {
                $stmt = $pdo->prepare("SELECT id FROM eventos WHERE data = :data AND local = :local");
                $stmt->execute(['data' => $ev['data'], 'local' => $ev['local']]);
                if ($stmt->fetch()) {
                    $duplicados++;
                    continue;
                }
                $insertStmt = $pdo->prepare("INSERT INTO eventos (data, local, horario, tipo, gerado_automaticamente) VALUES (:data, :local, :horario, :tipo, 1)");
                $insertStmt->execute([
                    'data' => $ev['data'],
                    'local' => $ev['local'],
                    'horario' => $ev['horario'],
                    'tipo' => $ev['tipo']
                ]);
                $inseridos++;
            }
            $_SESSION['msg'] = "Geração concluída! {$inseridos} novos eventos inseridos no banco ({$duplicados} já existiam).";
        } catch (Exception $e) {
            $_SESSION['msg'] = "Erro ao gerar eventos: " . $e->getMessage();
        }
        header("Location: configuracoes.php?tab=lote");
        exit;
    }

    // 2. AÇÃO: SINCRONIZAR PLAYLIST DO YOUTUBE
    if ($action === 'sync_playlist') {
        require_once __DIR__ . '/../includes/sync_youtube.php';
        $playlistId = trim($_POST['playlist_id'] ?? '');
        $apiKey = trim($_POST['api_key'] ?? '');

        if (empty($playlistId) || empty($apiKey)) {
            $_SESSION['msg'] = "Playlist ID e API Key são obrigatórios.";
            header("Location: configuracoes.php?tab=repertorio");
            exit;
        }

        try {
            $importados = syncPlaylist($playlistId, $apiKey, $pdo);
            foreach ($importados as &$imp) {
                $oembedUrl = "https://www.youtube.com/oembed?url=https://youtube.com/watch?v=" . urlencode($imp['video_id']) . "&format=json";
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $oembedUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 3);
                curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                $imp['status'] = ($httpCode === 200) ? 'Sucesso' : 'Falhou, verificar manualmente';
            }
            unset($imp);
            $_SESSION['sync_results'] = $importados;
            $_SESSION['msg'] = "Sincronização de playlist concluída!";
        } catch (Exception $e) {
            $_SESSION['msg'] = "Erro na sincronização: " . $e->getMessage();
        }
        header("Location: configuracoes.php?tab=repertorio");
        exit;
    }

    // 3. AÇÃO: ADICIONAR MÚSICA MANUALMENTE
    if ($action === 'add_song') {
        $titulo = trim($_POST['titulo'] ?? '');
        $artista = trim($_POST['artista'] ?? '');
        $tom = trim($_POST['tom_original'] ?? '');
        $videoId = trim($_POST['video_id'] ?? '');
        $bloco = trim($_POST['bloco'] ?? '');

        if (!empty($titulo) && !empty($tom)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO repertorio (titulo, artista, tom_original, video_id, duracao, bloco) VALUES (:titulo, :artista, :tom, :video_id, '5:00', :bloco)");
                $stmt->execute([
                    'titulo' => $titulo,
                    'artista' => $artista,
                    'tom' => $tom,
                    'video_id' => $videoId,
                    'bloco' => $bloco
                ]);
                $musicaId = $pdo->lastInsertId();

                // Cria uma cifra vazia para manter a integridade
                $cifraStmt = $pdo->prepare("INSERT INTO cifras (musica_id, conteudo_txt) VALUES (:musica_id, :conteudo)");
                $cifraStmt->execute([
                    'musica_id' => $musicaId,
                    'conteudo' => "[INTRO]\n\n[VERSO 1]\nEscreva a cifra aqui..."
                ]);

                $_SESSION['msg'] = "Música \"{$titulo}\" cadastrada com sucesso!";
            } catch (Exception $e) {
                $_SESSION['msg'] = "Erro ao cadastrar música: " . $e->getMessage();
            }
        }
        header("Location: configuracoes.php?tab=repertorio");
        exit;
    }

    // 4. AÇÃO: REMOVER MÚSICA (Exclusão em cascata)
    if ($action === 'delete_song') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM repertorio WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $_SESSION['msg'] = "Música removida do repertório (cifras associadas foram excluídas).";
        } catch (Exception $e) {
            $_SESSION['msg'] = "Erro ao remover música: " . $e->getMessage();
        }
        header("Location: configuracoes.php?tab=repertorio");
        exit;
    }

    // 5. AÇÃO: ADICIONAR EVENTO EXTRA
    if ($action === 'add_event') {
        $tipo = trim($_POST['tipo'] ?? '');
        $local = trim($_POST['local'] ?? '');
        $data = trim($_POST['data'] ?? '');
        $horario = trim($_POST['horario'] ?? '');

        if (!empty($tipo) && !empty($local) && !empty($data)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO eventos (data, local, horario, tipo, gerado_automaticamente) VALUES (:data, :local, :horario, :tipo, 0)");
                $stmt->execute([
                    'data' => $data,
                    'local' => $local,
                    'horario' => $horario ?: null,
                    'tipo' => $tipo
                ]);
                $_SESSION['msg'] = "Evento extra cadastrado com sucesso!";
            } catch (Exception $e) {
                $_SESSION['msg'] = "Erro ao cadastrar evento: " . $e->getMessage();
            }
        }
        header("Location: configuracoes.php?tab=lote");
        exit;
    }

    // 6. AÇÃO: EDITAR EVENTO
    if ($action === 'edit_event') {
        $id = (int)($_POST['id'] ?? 0);
        $tipo = trim($_POST['tipo'] ?? '');
        $local = trim($_POST['local'] ?? '');
        $data = trim($_POST['data'] ?? '');
        $horario = trim($_POST['horario'] ?? '');

        try {
            $stmt = $pdo->prepare("UPDATE eventos SET tipo = :tipo, local = :local, data = :data, horario = :horario WHERE id = :id");
            $stmt->execute([
                'tipo' => $tipo,
                'local' => $local,
                'data' => $data,
                'horario' => $horario ?: null,
                'id' => $id
            ]);
            $_SESSION['msg'] = "Evento atualizado com sucesso!";
        } catch (Exception $e) {
            $_SESSION['msg'] = "Erro ao atualizar evento: " . $e->getMessage();
        }
        header("Location: configuracoes.php?tab=lote");
        exit;
    }

    // 7. AÇÃO: EXCLUIR EVENTO
    if ($action === 'delete_event') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM eventos WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $_SESSION['msg'] = "Evento removido com sucesso.";
        } catch (Exception $e) {
            $_SESSION['msg'] = "Erro ao remover evento: " . $e->getMessage();
        }
        header("Location: configuracoes.php?tab=lote");
        exit;
    }

    // 8. AÇÃO: ADICIONAR MEMBRO
    if ($action === 'add_member') {
        $nome = trim($_POST['nome'] ?? '');
        if (!empty($nome)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO membros (nome, ativo) VALUES (:nome, 1)");
                $stmt->execute(['nome' => $nome]);
                $_SESSION['msg'] = "Membro \"{$nome}\" cadastrado!";
            } catch (Exception $e) {
                $_SESSION['msg'] = "Erro ao cadastrar membro: " . $e->getMessage();
            }
        }
        header("Location: configuracoes.php?tab=membros");
        exit;
    }

    // 9. AÇÃO: EDITAR MEMBRO
    if ($action === 'edit_member') {
        $id = (int)($_POST['id'] ?? 0);
        $nome = trim($_POST['nome'] ?? '');
        $ativo = (int)($_POST['ativo'] ?? 1);

        try {
            $stmt = $pdo->prepare("UPDATE membros SET nome = :nome, ativo = :ativo WHERE id = :id");
            $stmt->execute([
                'nome' => $nome,
                'ativo' => $ativo,
                'id' => $id
            ]);
            $_SESSION['msg'] = "Membro atualizado!";
        } catch (Exception $e) {
            $_SESSION['msg'] = "Erro ao atualizar membro: " . $e->getMessage();
        }
        header("Location: configuracoes.php?tab=membros");
        exit;
    }

    // 10. AÇÃO: EXCLUIR MEMBRO
    if ($action === 'delete_member') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM membros WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $_SESSION['msg'] = "Membro excluído permanentemente.";
        } catch (Exception $e) {
            $_SESSION['msg'] = "Erro ao excluir membro: " . $e->getMessage();
        }
        header("Location: configuracoes.php?tab=membros");
        exit;
    }

    // 11. AÇÃO: ADICIONAR FUNÇÃO
    if ($action === 'add_role') {
        $nome = trim($_POST['nome'] ?? '');
        if (!empty($nome)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO funcoes (nome) VALUES (:nome)");
                $stmt->execute(['nome' => $nome]);
                $_SESSION['msg'] = "Função \"{$nome}\" adicionada!";
            } catch (Exception $e) {
                $_SESSION['msg'] = "Erro ao adicionar função: " . $e->getMessage();
            }
        }
        header("Location: configuracoes.php?tab=membros");
        exit;
    }

    // 12. AÇÃO: EXCLUIR FUNÇÃO
    if ($action === 'delete_role') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM funcoes WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $_SESSION['msg'] = "Função excluída.";
        } catch (Exception $e) {
            $_SESSION['msg'] = "Erro ao excluir função: " . $e->getMessage();
        }
        header("Location: configuracoes.php?tab=membros");
        exit;
    }
}

// --- CONSULTA DADOS DINÂMICOS (GET) ---
$musicas = $pdo->query("SELECT * FROM repertorio ORDER BY titulo ASC")->fetchAll();
$eventos = $pdo->query("SELECT * FROM eventos ORDER BY data DESC, horario DESC")->fetchAll();
$membros = $pdo->query("SELECT * FROM membros ORDER BY nome ASC")->fetchAll();
$funcoes = $pdo->query("SELECT * FROM funcoes ORDER BY nome ASC")->fetchAll();

$activeTab = 'configuracoes';
$pageTitle = 'Configurações';
$pageSubtitle = 'Painel de Administração do Louvor';
include_once __DIR__ . '/../includes/header.php';
?>

<!-- Estilos Completos do Painel Administrativo -->
<style>
    .config-container {
        display: flex;
        flex-direction: column;
        gap: 16px;
        animation: lv-fadein .3s ease;
        padding-bottom: 40px;
    }
    .config-card {
        background: #2e4e41;
        border: 1px solid rgba(246, 244, 241, 0.1);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
        border-radius: 14px;
        padding: 18px;
    }
    .config-menu-item {
        display: flex;
        align-items: center;
        gap: 14px;
        background: #2e4e41;
        border: 1px solid rgba(246, 244, 241, 0.1);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
        border-radius: 14px;
        padding: 18px;
        cursor: pointer;
        transition: transform 0.2s, background 0.2s;
        margin-bottom: 12px;
        user-select: none;
    }
    .config-menu-item:hover {
        transform: translateY(-2px);
        background: rgba(246, 244, 241, 0.05);
    }
    .icon-box {
        width: 38px;
        height: 38px;
        flex: none;
        border-radius: 10px;
        background: rgba(246, 244, 241, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #f6f4f1;
    }
    .btn-back-menu {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #f6f4f1;
        cursor: pointer;
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 16px;
        user-select: none;
    }
    .admin-sub-section {
        display: none;
    }
    .admin-sub-section.active {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .input-field {
        background: #1d3028;
        border: 1px solid rgba(246, 244, 241, 0.14);
        border-radius: 9px;
        padding: 10px 12px;
        color: #f6f4f1;
        font-size: 13.5px;
        outline: none;
        width: 100%;
    }
    .btn-action {
        background: #f6f4f1;
        color: #1d3028;
        border: none;
        border-radius: 9px;
        padding: 11px 18px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: opacity 0.2s;
        text-align: center;
    }
    .btn-action:hover {
        opacity: 0.9;
    }
    .list-item-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 16px;
        border-bottom: 1px solid rgba(246, 244, 241, 0.08);
    }
    .list-item-row:last-child {
        border-bottom: none;
    }
    .list-container {
        background: #2e4e41;
        border: 1px solid rgba(246, 244, 241, 0.1);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
        border-radius: 14px;
        overflow: hidden;
    }
    .action-icon {
        width: 20px;
        height: 20px;
        color: #ccdbcd;
        cursor: pointer;
        transition: color 0.2s;
    }
    .action-icon:hover {
        color: #ef4444;
    }

    /* Modal de Edição */
    .modal-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.6);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .modal-overlay.active {
        display: flex;
    }
    .modal-card {
        background: #2e4e41;
        border: 1px solid rgba(246, 244, 241, 0.14);
        border-radius: 16px;
        padding: 24px;
        width: 100%;
        max-width: 440px;
        box-shadow: 0 12px 36px rgba(0,0,0,0.5);
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
</style>

<div class="config-container">
    
    <!-- Mensagens de Alerta da Sessão -->
    <?php if (isset($_SESSION['msg'])): ?>
        <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981; color: #f6f4f1; padding: 12px 16px; border-radius: 10px; font-size: 13.5px; margin-bottom: 16px; font-weight: 600; animation: lv-fadein .3s ease;">
            <?php 
            echo htmlspecialchars($_SESSION['msg']); 
            unset($_SESSION['msg']);
            ?>
        </div>
    <?php endif; ?>
    
    <!-- 1. MENU PRINCIPAL DE CONFIGURAÇÕES -->
    <div id="sec-menu" class="admin-sub-section active">
        <div onclick="showSection('repertorio')" class="config-menu-item">
            <div class="icon-box">
                <div style="width:18px;height:18px;"><?php echo $svgIcons['list']; ?></div>
            </div>
            <div>
                <div style="font-size:14px;font-weight:700;color:#f6f4f1">Repertório</div>
                <div style="font-size:12px;color:#ccdbcd;margin-top:2px">Adicionar, remover e sincronizar músicas</div>
            </div>
        </div>

        <div onclick="showSection('lote')" class="config-menu-item">
            <div class="icon-box">
                <div style="width:18px;height:18px;"><?php echo $svgIcons['calendar']; ?></div>
            </div>
            <div>
                <div style="font-size:14px;font-weight:700;color:#f6f4f1">Escalas</div>
                <div style="font-size:12px;color:#ccdbcd;margin-top:2px">Gerar escala do mês e gerenciar eventos extras</div>
            </div>
        </div>

        <div onclick="showSection('membros')" class="config-menu-item">
            <div class="icon-box">
                <div style="width:18px;height:18px;"><?php echo $svgIcons['settings']; ?></div>
            </div>
            <div>
                <div style="font-size:14px;font-weight:700;color:#f6f4f1">Membros e Funções</div>
                <div style="font-size:12px;color:#ccdbcd;margin-top:2px">Adicionar, editar ou remover membros e funções</div>
            </div>
        </div>
    </div>

    <!-- 2. SUB-SEÇÃO: REPERTÓRIO ADMIN -->
    <div id="sec-repertorio" class="admin-sub-section">
        <div class="btn-back-menu" onclick="showSection('menu')">
            <div style="width:14px;height:14px;"><?php echo $svgIcons['chevronLeft']; ?></div>
            <span>Voltar ao menu administrativo</span>
        </div>

        <!-- Sincronizar Playlist -->
        <form action="configuracoes.php" method="POST" class="config-card" style="display:flex;flex-direction:column;gap:10px;">
            <input type="hidden" name="action" value="sync_playlist" />
            <div style="font-family:'Jost',sans-serif;font-size:13px;font-weight:700;color:#f6f4f1">Sincronizar playlist do YouTube</div>
            <input type="text" name="playlist_id" class="input-field" placeholder="ID da Playlist do YouTube" required />
            <input type="password" name="api_key" class="input-field" placeholder="API Key do Google Cloud Data v3" required />
            <button type="submit" class="btn-action" style="background:linear-gradient(135deg, #2e4e41, #10b981);color:#f6f4f1;border:1px solid rgba(246,244,241,0.14);">
                Sincronizar Playlist
            </button>
        </form>

        <!-- Resultados da Sincronização -->
        <?php if (isset($_SESSION['sync_results'])): ?>
            <div class="config-card" style="animation: lv-fadein .3s ease;">
                <div style="font-family:'Jost',sans-serif;font-size:13px;font-weight:700;color:#f6f4f1;margin-bottom:10px;">Resultado da Última Sincronização</div>
                <div class="list-container">
                    <?php foreach ($_SESSION['sync_results'] as $res): ?>
                        <?php 
                        $isSuccess = ($res['status'] === 'Sucesso');
                        $corStatus = $isSuccess ? '#10b981' : '#CA3328';
                        $statusText = $isSuccess ? 'Sucesso ✓' : 'Falhou, verificar manualmente';
                        ?>
                        <div class="list-item-row" style="padding: 10px 14px;">
                            <div style="min-width:0;flex:1">
                                <div style="font-size:12.5px;font-weight:600;color:#f6f4f1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?php echo htmlspecialchars($res['titulo']); ?></div>
                                <div style="font-size:10.5px;color:#ccdbcd"><?php echo htmlspecialchars($res['artista']); ?> · ID: <code><?php echo htmlspecialchars($res['video_id']); ?></code></div>
                            </div>
                            <div style="flex:none;font-size:10.5px;font-weight:700;color:<?php echo $corStatus; ?>;text-transform:uppercase;letter-spacing:0.3px;text-align:right;">
                                <?php echo htmlspecialchars($statusText); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php unset($_SESSION['sync_results']); ?>
        <?php endif; ?>

        <!-- Adicionar Música Manulamente -->
        <form action="configuracoes.php" method="POST" class="config-card" style="display:flex;flex-direction:column;gap:10px">
            <input type="hidden" name="action" value="add_song" />
            <div style="font-family:'Jost',sans-serif;font-size:13px;font-weight:700;color:#f6f4f1">Adicionar música manualmente</div>
            <input type="text" name="titulo" class="input-field" placeholder="Título da música" required />
            <input type="text" name="artista" class="input-field" placeholder="Artista" />
            <div style="display:flex;gap:8px">
                <input type="text" name="tom_original" class="input-field" placeholder="Tom original (ex: E)" style="flex:1;" required />
                <input type="text" name="video_id" class="input-field" placeholder="ID de Vídeo do YouTube (video_id)" style="flex:1;" />
            </div>
            <select name="bloco" class="input-field" required>
                <option value="clamor">Clamor / Entrega</option>
                <option value="exaltacao">Exaltação</option>
                <option value="alegre">Adoração / Alegre</option>
                <option value="gratidao">Gratidão / Celebração</option>
                <option value="intimidade">Adoração / Intimidade</option>
            </select>
            <button type="submit" class="btn-action">Cadastrar música</button>
        </form>

        <!-- Listagem de Músicas do Banco -->
        <div style="font-family:'Jost',sans-serif;font-size:13.5px;font-weight:700;color:#f6f4f1;margin-bottom:2px">Músicas no Repertório</div>
        <div class="list-container">
            <?php foreach ($musicas as $mus): ?>
                <div class="list-item-row">
                    <div style="min-width:0;flex:1">
                        <div style="font-size:13px;font-weight:600;color:#f6f4f1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?php echo htmlspecialchars($mus['titulo']); ?></div>
                        <div style="font-size:11px;color:#ccdbcd"><?php echo htmlspecialchars($mus['artista']); ?> · Tom: <?php echo htmlspecialchars($mus['tom_original']); ?> (<?php echo htmlspecialchars($mus['bloco']); ?>)</div>
                    </div>
                    <!-- Form oculto de exclusão de música -->
                    <form action="configuracoes.php" method="POST" onsubmit="return confirm('ATENÇÃO: A exclusão é permanente e removerá em cascata a cifra associada a esta música! Deseja continuar?');" style="display:inline;">
                        <input type="hidden" name="action" value="delete_song" />
                        <input type="hidden" name="id" value="<?php echo $mus['id']; ?>" />
                        <button type="submit" style="background:none;border:none;padding:0;cursor:pointer;" class="action-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7 H19 M9 7 V5 A1 1 0 0 1 10 4 H14 A1 1 0 0 1 15 5 V7 M7 7 L8 19 A1 1 0 0 0 9 20 H15 A1 1 0 0 0 16 19 L17 7"/></svg>
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 3. SUB-SEÇÃO: ESCALAS LOTE / EVENTOS EXTRAS -->
    <div id="sec-lote" class="admin-sub-section">
        <div class="btn-back-menu" onclick="showSection('menu')">
            <div style="width:14px;height:14px;"><?php echo $svgIcons['chevronLeft']; ?></div>
            <span>Voltar ao menu administrativo</span>
        </div>

        <!-- Botão Gerar Eventos do Mês -->
        <form action="configuracoes.php" method="POST">
            <input type="hidden" name="action" value="gerar_eventos" />
            <button type="submit" style="width:100%;background:linear-gradient(135deg, #2e4e41, #10b981);color:#f6f4f1;border:1px solid rgba(246,244,241,0.14);border-radius:11px;padding:14px;font-size:14px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;transition:opacity 0.2s;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                Gerar eventos do mês
            </button>
        </form>

        <!-- Formulário Adicionar Evento Extra -->
        <form action="configuracoes.php" method="POST" class="config-card" style="display:flex;flex-direction:column;gap:10px">
            <input type="hidden" name="action" value="add_event" />
            <div style="font-family:'Jost',sans-serif;font-size:13px;font-weight:700;color:#f6f4f1">Adicionar evento extra</div>
            <input type="text" name="tipo" class="input-field" placeholder="Título do evento (ex: Culto de Jovens)" required />
            <input type="text" name="local" class="input-field" placeholder="Local" required />
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <input type="date" name="data" class="input-field" style="flex:1;min-width:130px;" required />
                <input type="time" name="horario" class="input-field" style="flex:1;min-width:100px;" />
            </div>
            <button type="submit" class="btn-action">Adicionar evento</button>
        </form>

        <!-- Listagem de Eventos e Edição -->
        <div style="font-family:'Jost',sans-serif;font-size:13.5px;font-weight:700;color:#f6f4f1;margin-bottom:2px">Eventos Cadastrados</div>
        <div class="list-container">
            <?php foreach ($eventos as $ev): ?>
                <div class="list-item-row">
                    <div style="min-width:0;flex:1">
                        <div style="font-size:13px;font-weight:600;color:#f6f4f1"><?php echo htmlspecialchars($ev['tipo']); ?></div>
                        <div style="font-size:11px;color:#ccdbcd">
                            <?php echo date('d/m/Y', strtotime($ev['data'])); ?> · <?php echo htmlspecialchars($ev['local']); ?> · <?php echo $ev['horario'] ? htmlspecialchars(date('H:i', strtotime($ev['horario']))) : 'Sem hora'; ?>
                        </div>
                    </div>
                    <div style="display:flex;gap:12px;align-items:center;">
                        <!-- Botão de Editar Evento -->
                        <span onclick="openEditEventModal(<?php echo $ev['id']; ?>, '<?php echo htmlspecialchars($ev['tipo'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($ev['local'], ENT_QUOTES); ?>', '<?php echo $ev['data']; ?>', '<?php echo $ev['horario'] ? htmlspecialchars(date('H:i', strtotime($ev['horario']))) : ''; ?>')" class="action-icon" style="color: #2C87CD;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 20h9M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        </span>
                        <!-- Botão de Excluir Evento -->
                        <form action="configuracoes.php" method="POST" onsubmit="return confirm('Remover o evento apagará permanentemente as escalas associadas. Confirmar?');" style="display:inline;">
                            <input type="hidden" name="action" value="delete_event" />
                            <input type="hidden" name="id" value="<?php echo $ev['id']; ?>" />
                            <button type="submit" style="background:none;border:none;padding:0;cursor:pointer;" class="action-icon">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7 H19 M9 7 V5 A1 1 0 0 1 10 4 H14 A1 1 0 0 1 15 5 V7 M7 7 L8 19 A1 1 0 0 0 9 20 H15 A1 1 0 0 0 16 19 L17 7"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 4. SUB-SEÇÃO: MEMBROS & FUNÇÕES -->
    <div id="sec-membros" class="admin-sub-section">
        <div class="btn-back-menu" onclick="showSection('menu')">
            <div style="width:14px;height:14px;"><?php echo $svgIcons['chevronLeft']; ?></div>
            <span>Voltar ao menu administrativo</span>
        </div>

        <!-- Seção de Membros -->
        <div style="display:flex;flex-direction:column;gap:12px">
            <form action="configuracoes.php" method="POST" class="config-card" style="display:flex;flex-direction:column;gap:10px">
                <input type="hidden" name="action" value="add_member" />
                <div style="font-family:'Jost',sans-serif;font-size:13px;font-weight:700;color:#f6f4f1">Cadastrar novo membro</div>
                <input type="text" name="nome" class="input-field" placeholder="Nome do membro" required />
                <button type="submit" class="btn-action">Cadastrar membro</button>
            </form>

            <div style="font-family:'Jost',sans-serif;font-size:13.5px;font-weight:700;color:#f6f4f1;margin-bottom:2px">Membros</div>
            <div class="list-container">
                <?php foreach ($membros as $mb): ?>
                    <div class="list-item-row">
                        <div style="min-width:0;flex:1;display:flex;align-items:center;gap:12px;">
                            <span style="font-size:13.5px;color:#f6f4f1;font-weight:600"><?php echo htmlspecialchars($mb['nome']); ?></span>
                            <!-- Label ativo/inativo -->
                            <?php if ($mb['ativo']): ?>
                                <span style="font-size:10px;font-weight:700;color:#10b981;background:rgba(16,185,129,0.12);padding:2px 6px;border-radius:5px;text-transform:uppercase;">Ativo</span>
                            <?php else: ?>
                                <span style="font-size:10px;font-weight:700;color:#C9784A;background:rgba(201,120,74,0.12);padding:2px 6px;border-radius:5px;text-transform:uppercase;">Inativo</span>
                            <?php endif; ?>
                        </div>
                        <div style="display:flex;gap:12px;align-items:center;">
                            <!-- Editar status membro -->
                            <span onclick="openEditMemberModal(<?php echo $mb['id']; ?>, '<?php echo htmlspecialchars($mb['nome'], ENT_QUOTES); ?>', <?php echo $mb['ativo']; ?>)" class="action-icon" style="color: #2C87CD;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 20h9M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                            </span>
                            <!-- Excluir Membro -->
                            <form action="configuracoes.php" method="POST" onsubmit="return confirm('Remover membro apaga as escalas associadas a ele. Confirmar?');" style="display:inline;">
                                <input type="hidden" name="action" value="delete_member" />
                                <input type="hidden" name="id" value="<?php echo $mb['id']; ?>" />
                                <button type="submit" style="background:none;border:none;padding:0;cursor:pointer;" class="action-icon">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 L6 18 M18 6 L6 18"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Seção de Funções -->
        <div style="display:flex;flex-direction:column;gap:12px;margin-top:16px">
            <form action="configuracoes.php" method="POST" class="config-card" style="display:flex;flex-direction:column;gap:10px">
                <input type="hidden" name="action" value="add_role" />
                <div style="font-family:'Jost',sans-serif;font-size:13px;font-weight:700;color:#f6f4f1">Cadastrar nova função</div>
                <input type="text" name="nome" class="input-field" placeholder="Ex: Baixo, Vocal..." required />
                <button type="submit" class="btn-action">Cadastrar função</button>
            </form>

            <div style="font-family:'Jost',sans-serif;font-size:13.5px;font-weight:700;color:#f6f4f1;margin-bottom:2px">Funções Instrumentais / Vocais</div>
            <div class="list-container">
                <?php foreach ($funcoes as $ro): ?>
                    <div class="list-item-row">
                        <span style="font-size:13.5px;color:#f6f4f1;font-weight:600"><?php echo htmlspecialchars($ro['nome']); ?></span>
                        <!-- Excluir Função -->
                        <form action="configuracoes.php" method="POST" onsubmit="return confirm('Remover função desvincula escalas ligadas a ela. Confirmar?');" style="display:inline;">
                            <input type="hidden" name="action" value="delete_role" />
                            <input type="hidden" name="id" value="<?php echo $ro['id']; ?>" />
                            <button type="submit" style="background:none;border:none;padding:0;cursor:pointer;" class="action-icon">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 L6 18 M18 6 L6 18"/></svg>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- --- MODAL DE EDIÇÃO DE EVENTO --- -->
<div class="modal-overlay" id="edit-event-modal">
    <div class="modal-card">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <div style="font-family:'Jost',sans-serif;font-size:14px;font-weight:700;color:#f6f4f1">Editar Evento</div>
            <span onclick="closeEditEventModal()" style="cursor:pointer;color:#ccdbcd;font-size:18px;font-weight:700;">&times;</span>
        </div>
        <form action="configuracoes.php" method="POST" style="display:flex;flex-direction:column;gap:12px;">
            <input type="hidden" name="action" value="edit_event" />
            <input type="hidden" name="id" id="edit-event-id" />
            
            <label style="font-size:11.5px;color:#ccdbcd;font-weight:600">Título / Tipo de Culto</label>
            <input type="text" name="tipo" id="edit-event-tipo" class="input-field" required />
            
            <label style="font-size:11.5px;color:#ccdbcd;font-weight:600">Local</label>
            <input type="text" name="local" id="edit-event-local" class="input-field" required />
            
            <div style="display:flex;gap:10px;">
                <div style="flex:1;">
                    <label style="font-size:11.5px;color:#ccdbcd;font-weight:600">Data</label>
                    <input type="date" name="data" id="edit-event-data" class="input-field" required />
                </div>
                <div style="flex:1;">
                    <label style="font-size:11.5px;color:#ccdbcd;font-weight:600">Horário</label>
                    <input type="time" name="horario" id="edit-event-horario" class="input-field" />
                </div>
            </div>
            
            <button type="submit" class="btn-action" style="margin-top:8px;">Salvar alterações</button>
        </form>
    </div>
</div>

<!-- --- MODAL DE EDIÇÃO DE MEMBRO --- -->
<div class="modal-overlay" id="edit-member-modal">
    <div class="modal-card">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <div style="font-family:'Jost',sans-serif;font-size:14px;font-weight:700;color:#f6f4f1">Editar Membro</div>
            <span onclick="closeEditMemberModal()" style="cursor:pointer;color:#ccdbcd;font-size:18px;font-weight:700;">&times;</span>
        </div>
        <form action="configuracoes.php" method="POST" style="display:flex;flex-direction:column;gap:12px;">
            <input type="hidden" name="action" value="edit_member" />
            <input type="hidden" name="id" id="edit-member-id" />
            
            <label style="font-size:11.5px;color:#ccdbcd;font-weight:600">Nome do Membro</label>
            <input type="text" name="nome" id="edit-member-nome" class="input-field" required />
            
            <label style="font-size:11.5px;color:#ccdbcd;font-weight:600">Status</label>
            <select name="ativo" id="edit-member-ativo" class="input-field">
                <option value="1">Ativo</option>
                <option value="0">Inativo</option>
            </select>
            
            <button type="submit" class="btn-action" style="margin-top:8px;">Salvar alterações</button>
        </form>
    </div>
</div>

<!-- Javascript para navegação e modais -->
<script>
    // Gerenciador de navegação entre as seções
    function showSection(sectionId) {
        // Oculta todas as sub-seções
        const sections = document.querySelectorAll('.admin-sub-section');
        sections.forEach(s => s.classList.remove('active'));
        
        // Exibe a sub-seção ativa
        const activeSec = document.getElementById('sec-' + sectionId);
        if (activeSec) {
            activeSec.classList.add('active');
        }
    }

    // Modal de Edição de Evento
    function openEditEventModal(id, tipo, local, data, horario) {
        document.getElementById('edit-event-id').value = id;
        document.getElementById('edit-event-tipo').value = tipo;
        document.getElementById('edit-event-local').value = local;
        document.getElementById('edit-event-data').value = data;
        document.getElementById('edit-event-horario').value = horario;
        document.getElementById('edit-event-modal').classList.add('active');
    }

    function closeEditEventModal() {
        document.getElementById('edit-event-modal').classList.remove('active');
    }

    // Modal de Edição de Membro
    function openEditMemberModal(id, nome, ativo) {
        document.getElementById('edit-member-id').value = id;
        document.getElementById('edit-member-nome').value = nome;
        document.getElementById('edit-member-ativo').value = ativo;
        document.getElementById('edit-member-modal').classList.add('active');
    }

    function closeEditMemberModal() {
        document.getElementById('edit-member-modal').classList.remove('active');
    }

    // Inicialização da aba com base na query string 'tab' da URL
    window.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab');
        if (tab) {
            showSection(tab);
        }
    });
</script>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
