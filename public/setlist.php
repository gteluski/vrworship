<?php
session_start();
require_once __DIR__ . '/../includes/auth_helper.php';
requireLogin();

require_once __DIR__ . '/../includes/db.php';

// --- CONTROLADOR POST: SALVAR SETLIST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_setlist') {
    $eventoId = (int)($_POST['evento_id'] ?? 0);
    
    if ($eventoId > 0) {
        try {
            $pdo->beginTransaction();

            // Deleta músicas antigas do setlist do evento
            $delStmt = $pdo->prepare("DELETE FROM setlist_musicas WHERE evento_id = :evento_id");
            $delStmt->execute(['evento_id' => $eventoId]);

            // Recupera todos os slots cadastrados no template
            $slots = $pdo->query("SELECT id, nome, condicional FROM setlist_template ORDER BY ordem ASC")->fetchAll();

            foreach ($slots as $slot) {
                $slotId = $slot['id'];
                $musicaIdKey = "musica_id_" . $slotId;
                $tomKey = "tom_escolhido_" . $slotId;
                $capoKey = "usar_capotraste_" . $slotId;

                $musicaId = isset($_POST[$musicaIdKey]) && $_POST[$musicaIdKey] !== '' ? (int)$_POST[$musicaIdKey] : null;
                $tomEscolhido = trim($_POST[$tomKey] ?? '');
                $usarCapo = isset($_POST[$capoKey]) ? 1 : 0;

                // Se houver música selecionada para o slot, insere no banco
                if ($musicaId !== null && $musicaId > 0) {
                    $insStmt = $pdo->prepare("INSERT INTO setlist_musicas (evento_id, slot_id, musica_id, tom_escolhido, usar_capotraste) VALUES (:evento_id, :slot_id, :musica_id, :tom_escolhido, :usar_capotraste)");
                    $insStmt->execute([
                        'evento_id' => $eventoId,
                        'slot_id' => $slotId,
                        'musica_id' => $musicaId,
                        'tom_escolhido' => $tomEscolhido,
                        'usar_capotraste' => $usarCapo
                    ]);
                }
            }

            $pdo->commit();
            $_SESSION['msg'] = "Setlist salvo com sucesso!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['msg'] = "Erro ao salvar setlist: " . $e->getMessage();
        }
    }
    header("Location: setlist.php?evento_id=" . $eventoId);
    exit;
}

// --- CONSULTAS GET ---
$eventoId = isset($_GET['evento_id']) ? (int)$_GET['evento_id'] : 0;
$eventoSelecionado = null;
$setlistMusicas = [];

if ($eventoId > 0) {
    // Busca informações do evento
    $evStmt = $pdo->prepare("
        SELECT e.*, m.nome AS responsavel_nome 
        FROM eventos e
        LEFT JOIN escalas esc ON esc.evento_id = e.id AND esc.funcao_id = (SELECT id FROM funcoes WHERE nome = 'Responsável pelo Setlist' LIMIT 1)
        LEFT JOIN membros m ON esc.membro_id = m.id
        WHERE e.id = :id
    ");
    $evStmt->execute(['id' => $eventoId]);
    $eventoSelecionado = $evStmt->fetch();

    if ($eventoSelecionado) {
        // Carrega músicas já salvas no setlist deste evento
        $smStmt = $pdo->prepare("
            SELECT sm.*, r.titulo, r.artista, r.tom_original, r.video_id 
            FROM setlist_musicas sm
            JOIN repertorio r ON sm.musica_id = r.id
            WHERE sm.evento_id = :evento_id
        ");
        $smStmt->execute(['evento_id' => $eventoId]);
        $rows = $smStmt->fetchAll();
        
        foreach ($rows as $r) {
            $setlistMusicas[$r['slot_id']] = $r;
        }
    }
}

// Busca a lista de eventos futuros (hoje ou posterior)
$eventosFuturos = $pdo->query("
    SELECT e.*, m.nome AS responsavel_nome 
    FROM eventos e
    LEFT JOIN escalas esc ON esc.evento_id = e.id AND esc.funcao_id = (SELECT id FROM funcoes WHERE nome = 'Responsável pelo Setlist' LIMIT 1)
    LEFT JOIN membros m ON esc.membro_id = m.id
    WHERE e.data >= CURDATE()
    ORDER BY e.data ASC
")->fetchAll();

// Busca todo o repertório de músicas para o autocomplete
$repertorio = $pdo->query("SELECT id, titulo, artista, tom_original, video_id FROM repertorio ORDER BY titulo ASC")->fetchAll();

// Busca o template de slots
$slotsTemplate = $pdo->query("SELECT * FROM setlist_template ORDER BY ordem ASC")->fetchAll();

$activeTab = 'setlist';
$pageTitle = $eventoSelecionado ? 'Montar Setlist' : 'Setlists dos Eventos';
$pageSubtitle = $eventoSelecionado ? htmlspecialchars($eventoSelecionado['tipo']) . ' · ' . date('d/m/Y', strtotime($eventoSelecionado['data'])) : 'Selecione um evento futuro para montar o setlist';
include_once __DIR__ . '/../includes/header.php';
?>

<!-- Estilos e Comportamentos da Tela de Setlist -->
<style>
    .setlist-container {
        display: flex;
        flex-direction: column;
        gap: 16px;
        animation: lv-fadein .3s ease;
        padding-bottom: 40px;
    }
    .event-card {
        background: #2e4e41;
        border: 1px solid rgba(246, 244, 241, 0.1);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
        border-radius: 14px;
        padding: 16px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        transition: transform 0.2s, background 0.2s;
        text-decoration: none;
    }
    .event-card:hover {
        transform: translateY(-2px);
        background: rgba(246, 244, 241, 0.05);
    }
    .slot-card {
        background: #2e4e41;
        border: 1px solid rgba(246, 244, 241, 0.1);
        border-radius: 14px;
        padding: 16px;
        margin-bottom: 12px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .slot-header {
        font-family: 'Jost', sans-serif;
        font-size: 13.5px;
        font-weight: 700;
        color: #f6f4f1;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .search-wrapper {
        position: relative;
    }
    .autocomplete-results {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: #1d3028;
        border: 1px solid rgba(246, 244, 241, 0.14);
        border-radius: 9px;
        z-index: 10;
        max-height: 200px;
        overflow-y: auto;
        display: none;
        box-shadow: 0 8px 24px rgba(0,0,0,0.4);
    }
    .autocomplete-item {
        padding: 8px 12px;
        cursor: pointer;
        border-bottom: 1px solid rgba(255,255,255,0.05);
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .autocomplete-item:hover {
        background: rgba(246, 244, 241, 0.05);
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
        padding: 12px;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        transition: opacity 0.2s;
        text-align: center;
        text-decoration: none;
        display: block;
    }
    .btn-action:hover {
        opacity: 0.9;
    }
    .btn-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #f6f4f1;
        cursor: pointer;
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 16px;
        text-decoration: none;
    }

    /* Switch toggle */
    .switch {
        position: relative;
        display: inline-block;
        width: 42px;
        height: 22px;
    }
    .switch input { 
        opacity: 0;
        width: 0;
        height: 0;
    }
    .slider {
        position: absolute;
        cursor: pointer;
        top: 0; left: 0; right: 0; bottom: 0;
        background-color: rgba(255,255,255,0.15);
        transition: .3s;
        border-radius: 34px;
    }
    .slider:before {
        position: absolute;
        content: "";
        height: 16px; width: 16px;
        left: 3px; bottom: 3px;
        background-color: white;
        transition: .3s;
        border-radius: 50%;
    }
    input:checked + .slider {
        background-color: #10b981;
    }
    input:checked + .slider:before {
        transform: translateX(20px);
    }
</style>

<div class="setlist-container">
    
    <!-- Mensagens de Alerta -->
    <?php if (isset($_SESSION['msg'])): ?>
        <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981; color: #f6f4f1; padding: 12px 16px; border-radius: 10px; font-size: 13.5px; margin-bottom: 16px; font-weight: 600; animation: lv-fadein .3s ease;">
            <?php 
            echo htmlspecialchars($_SESSION['msg']); 
            unset($_SESSION['msg']);
            ?>
        </div>
    <?php endif; ?>

    <?php if (!$eventoSelecionado): ?>
        <!-- --- VISTA 1: LISTAGEM DE EVENTOS FUTUROS --- -->
        <div style="font-family:'Jost',sans-serif;font-size:13.5px;font-weight:700;color:#f6f4f1;margin-bottom:4px">Selecione um Evento Futuro</div>
        <div style="display:flex;flex-direction:column;gap:12px">
            <?php if (empty($eventosFuturos)): ?>
                <div class="event-card" style="cursor:default;">
                    <div style="color:#ccdbcd;font-size:13px;">Nenhum evento futuro cadastrado no calendário.</div>
                </div>
            <?php endif; ?>
            <?php foreach ($eventosFuturos as $ev): ?>
                <a href="setlist.php?evento_id=<?php echo $ev['id']; ?>" class="event-card">
                    <div style="min-width:0;flex:1">
                        <div style="font-size:14px;font-weight:700;color:#f6f4f1"><?php echo htmlspecialchars($ev['tipo']); ?></div>
                        <div style="font-size:11.5px;color:#ccdbcd;margin-top:2px">
                            <?php echo date('d/m/Y', strtotime($ev['data'])); ?> · <?php echo htmlspecialchars($ev['local']); ?>
                        </div>
                    </div>
                    <div style="text-align:right;flex:none;">
                        <div style="font-size:10px;color:#ccdbcd;text-transform:uppercase;letter-spacing:0.3px;">Responsável</div>
                        <div style="font-size:12px;font-weight:700;color:#f6f4f1;margin-top:2px">
                            <?php echo $ev['responsavel_nome'] ? htmlspecialchars($ev['responsavel_nome']) : 'Sem escala'; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <!-- --- VISTA 2: FORMULÁRIO DE MONTAGEM DO SETLIST --- -->
        <a href="setlist.php" class="btn-back">
            <div style="width:14px;height:14px;"><?php echo $svgIcons['chevronLeft']; ?></div>
            <span>Voltar para a lista de eventos</span>
        </a>

        <form action="setlist.php" method="POST" id="setlist-form" style="display:flex;flex-direction:column;gap:16px;">
            <input type="hidden" name="action" value="save_setlist" />
            <input type="hidden" name="evento_id" value="<?php echo $eventoSelecionado['id']; ?>" />

            <!-- Checkbox de Apelo Opcional (se já tiver música cadastrada no slot 6, inicia marcado) -->
            <?php 
            $possuiApelo = isset($setlistMusicas[6]); 
            ?>
            <div class="event-card" style="cursor:default;margin-bottom:4px;">
                <div style="font-family:'Jost',sans-serif;font-size:13.5px;font-weight:700;color:#f6f4f1">Incluir Apelo no Setlist?</div>
                <label class="switch">
                    <input type="checkbox" id="toggle-apelo" onchange="toggleApeloSlot()" <?php echo $possuiApelo ? 'checked' : ''; ?> />
                    <span class="slider"></span>
                </label>
            </div>

            <!-- Loop de Renderização dos Slots -->
            <div id="slots-container">
                <?php 
                $grupoAberto = false; 
                $eventoContemSantaCeia = (stripos($eventoSelecionado['tipo'], 'santa ceia') !== false);
                ?>
                
                <?php foreach ($slotsTemplate as $slot): ?>
                    <?php
                    // Lógica condicional de Santa Ceia
                    if ($slot['condicional'] === 'evento_tipo_contem_santa_ceia' && !$eventoContemSantaCeia) {
                        continue; // Oculta o slot se o evento não contiver Santa Ceia
                    }

                    // Se for do grupo visual "Louvor" e ainda não abriu o contêiner visual de agrupamento
                    if ($slot['grupo_visual'] === 'Louvor' && !$grupoAberto) {
                        echo '<div style="border-left: 3px solid #2C87CD; padding-left: 12px; margin-bottom: 16px;">';
                        echo '<div style="font-family:\'Jost\',sans-serif;font-size:12px;font-weight:700;color:#2C87CD;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px;">Grupo: Louvor</div>';
                        $grupoAberto = true;
                    }

                    // Fecha agrupamento de Louvor caso saia dele
                    if ($slot['grupo_visual'] !== 'Louvor' && $grupoAberto) {
                        echo '</div>';
                        $grupoAberto = false;
                    }

                    $slotId = $slot['id'];
                    $musicaSalva = $setlistMusicas[$slotId] ?? null;

                    // O slot de Apelo inicia oculto via style se o checkbox não estiver marcado
                    $estiloApelo = ($slotId == 6 && !$possuiApelo) ? 'display:none;' : '';
                    ?>

                    <div class="slot-card" id="slot-card-<?php echo $slotId; ?>" style="<?php echo $estiloApelo; ?>">
                        <div class="slot-header">
                            <span>Slot <?php echo htmlspecialchars($slot['nome']); ?> <?php echo $slot['obrigatorio'] ? '<span style="color:#ef4444">*</span>' : '(Opcional)'; ?></span>
                            <?php if ($musicaSalva): ?>
                                <span style="font-size:11px;color:#ccdbcd;font-weight:normal;cursor:pointer;" onclick="clearSlot(<?php echo $slotId; ?>)">Limpar slot</span>
                            <?php endif; ?>
                        </div>

                        <!-- Campo de busca / Autocomplete -->
                        <div class="search-wrapper">
                            <input type="text" 
                                   id="search_input_<?php echo $slotId; ?>" 
                                   class="input-field" 
                                   placeholder="Buscar música no repertório..." 
                                   value="<?php echo $musicaSalva ? htmlspecialchars($musicaSalva['titulo'] . ' - ' . $musicaSalva['artista']) : ''; ?>"
                                   oninput="searchRepertorio(this, <?php echo $slotId; ?>)" 
                                   onfocus="searchRepertorio(this, <?php echo $slotId; ?>)" />
                            
                            <input type="hidden" 
                                   name="musica_id_<?php echo $slotId; ?>" 
                                   id="musica_id_<?php echo $slotId; ?>" 
                                   value="<?php echo $musicaSalva ? $musicaSalva['musica_id'] : ''; ?>" />
                            
                            <div class="autocomplete-results" id="results_<?php echo $slotId; ?>"></div>
                        </div>

                        <!-- Detalhes do Acorde Escolhido (Tom / Capotraste) -->
                        <div id="details_<?php echo $slotId; ?>" style="<?php echo $musicaSalva ? 'display:flex;' : 'display:none;'; ?> align-items:center;justify-content:between;gap:16px;background:rgba(255,255,255,0.03);border-radius:10px;padding:10px 14px;">
                            <!-- Capa e info -->
                            <div style="display:flex;align-items:center;gap:10px;min-width:0;flex:1">
                                <img id="cover_img_<?php echo $slotId; ?>" src="<?php echo $musicaSalva ? 'https://img.youtube.com/vi/' . htmlspecialchars($musicaSalva['video_id']) . '/hqdefault.jpg' : ''; ?>" style="width:36px;height:36px;border-radius:6px;object-fit:cover;flex:none;" />
                                <div style="min-width:0">
                                    <div id="lbl_title_<?php echo $slotId; ?>" style="font-size:12px;font-weight:700;color:#f6f4f1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?php echo $musicaSalva ? htmlspecialchars($musicaSalva['titulo']) : ''; ?></div>
                                    <div style="font-size:10px;color:#ccdbcd">Tom Original: <span id="lbl_orig_tone_<?php echo $slotId; ?>"><?php echo $musicaSalva ? htmlspecialchars($musicaSalva['tom_original']) : ''; ?></span></div>
                                </div>
                            </div>

                            <!-- Tom Escolhido (Transposição) -->
                            <div style="display:flex;align-items:center;gap:6px;flex:none;">
                                <span style="font-size:10.5px;color:#ccdbcd;">Tom:</span>
                                <div style="display:flex;align-items:center;background:#1d3028;border:1px solid rgba(246,244,241,0.14);border-radius:8px;padding:2px 6px;">
                                    <button type="button" onclick="changeSlotTone(<?php echo $slotId; ?>, -1)" style="background:none;border:none;color:#ccdbcd;font-size:13px;padding:0 5px;cursor:pointer;">-</button>
                                    <input type="text" 
                                           name="tom_escolhido_<?php echo $slotId; ?>" 
                                           id="tom_escolhido_<?php echo $slotId; ?>" 
                                           value="<?php echo $musicaSalva ? htmlspecialchars($musicaSalva['tom_escolhido']) : ''; ?>" 
                                           readonly 
                                           style="background:none;border:none;color:#f6f4f1;font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:700;width:32px;text-align:center;outline:none;" />
                                    <button type="button" onclick="changeSlotTone(<?php echo $slotId; ?>, 1)" style="background:none;border:none;color:#ccdbcd;font-size:13px;padding:0 5px;cursor:pointer;">+</button>
                                </div>
                            </div>

                            <!-- Capotraste Toggle -->
                            <div style="display:flex;align-items:center;gap:6px;flex:none;">
                                <span style="font-size:10.5px;color:#ccdbcd;">Capo:</span>
                                <label class="switch">
                                    <input type="checkbox" 
                                           name="usar_capotraste_<?php echo $slotId; ?>" 
                                           id="usar_capotraste_<?php echo $slotId; ?>" 
                                           <?php echo ($musicaSalva && $musicaSalva['usar_capotraste']) ? 'checked' : ''; ?> />
                                    <span class="slider"></span>
                                </label>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if ($grupoAberto) { echo '</div>'; } ?>
            </div>

            <!-- Botão Salvar -->
            <button type="submit" class="btn-action">Salvar Setlist</button>
        </form>
    <?php endif; ?>
</div>

<script>
    // Dicionário de transposição cromática
    const notesChromatic = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];

    // Injeta a base do repertório no JS para o autocomplete
    const repertorio = <?php echo json_encode($repertorio); ?>;

    // Controla visibilidade do slot de Apelo (slot_id = 6)
    function toggleApeloSlot() {
        const toggle = document.getElementById('toggle-apelo');
        const card = document.getElementById('slot-card-6');
        if (toggle.checked) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
            clearSlot(6);
        }
    }

    // Busca músicas no repertório local
    function searchRepertorio(input, slotId) {
        const query = input.value.toLowerCase().trim();
        const resultsBox = document.getElementById(`results_${slotId}`);
        resultsBox.innerHTML = '';

        if (query.length === 0) {
            resultsBox.style.display = 'none';
            return;
        }

        // Filtra músicas que contêm o termo no título ou artista
        const matches = repertorio.filter(m => 
            m.titulo.toLowerCase().includes(query) || 
            m.artista.toLowerCase().includes(query)
        );

        if (matches.length === 0) {
            resultsBox.innerHTML = '<div class="autocomplete-item" style="color:#ccdbcd;cursor:default;">Nenhuma música encontrada</div>';
            resultsBox.style.display = 'block';
            return;
        }

        matches.forEach(m => {
            const item = document.createElement('div');
            item.className = 'autocomplete-item';
            item.innerHTML = `
                <img src="https://img.youtube.com/vi/${m.video_id}/hqdefault.jpg" style="width:28px;height:28px;border-radius:4px;object-fit:cover;" />
                <div style="min-width:0;flex:1">
                    <div style="font-size:12px;font-weight:700;color:#f6f4f1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${m.titulo}</div>
                    <div style="font-size:10px;color:#ccdbcd">${m.artista}</div>
                </div>
                <span style="font-size:11px;font-family:'JetBrains Mono',monospace;color:#f6f4f1;background:#1d3028;padding:2px 6px;border-radius:4px;flex:none;">${m.tom_original}</span>
            `;
            item.onclick = () => selectSongForSlot(slotId, m);
            resultsBox.appendChild(item);
        });

        resultsBox.style.display = 'block';
    }

    // Seleciona a música e atualiza os inputs do slot
    function selectSongForSlot(slotId, song) {
        document.getElementById(`musica_id_${slotId}`).value = song.id;
        document.getElementById(`search_input_${slotId}`).value = `${song.titulo} - ${song.artista}`;
        
        // Atualiza campos de detalhe
        document.getElementById(`cover_img_${slotId}`).src = `https://img.youtube.com/vi/${song.video_id}/hqdefault.jpg`;
        document.getElementById(`lbl_title_${slotId}`).innerText = song.titulo;
        document.getElementById(`lbl_orig_tone_${slotId}`).innerText = song.tom_original;
        document.getElementById(`tom_escolhido_${slotId}`).value = song.tom_original;
        
        // Exibe o painel de detalhes
        document.getElementById(`details_${slotId}`).style.display = 'flex';
        
        // Oculta autocomplete
        document.getElementById(`results_${slotId}`).style.display = 'none';
    }

    // Limpa um slot
    function clearSlot(slotId) {
        document.getElementById(`musica_id_${slotId}`).value = '';
        document.getElementById(`search_input_${slotId}`).value = '';
        document.getElementById(`details_${slotId}`).style.display = 'none';
    }

    // Altera o tom escolhido do slot
    function changeSlotTone(slotId, semitones) {
        const input = document.getElementById(`tom_escolhido_${slotId}`);
        let currentTone = input.value.trim();
        if (!currentTone) return;

        // Separa baixo invertido se houver (ex: E/G#)
        let mainChord = currentTone;
        let bassChord = '';
        if (currentTone.includes('/')) {
            const parts = currentTone.split('/');
            mainChord = parts[0];
            bassChord = parts[1];
        }

        // Transpõe o acorde principal
        let newMain = transposeChordString(mainChord, semitones);
        let newTone = newMain;

        // Transpõe o baixo se houver
        if (bassChord) {
            let newBass = transposeChordString(bassChord, semitones);
            newTone = newMain + '/' + newBass;
        }

        input.value = newTone;
    }

    // Auxiliar de transposição
    function transposeChordString(chord, semitones) {
        // Extrai a nota principal (ex: C#, F, G)
        let note = '';
        let rest = '';

        if (chord.length >= 2 && (chord[1] === '#' || chord[1] === 'b')) {
            note = chord.slice(0, 2);
            rest = chord.slice(2);
        } else if (chord.length >= 1) {
            note = chord.slice(0, 1);
            rest = chord.slice(1);
        }

        // Mapeia bemol para sustenido correspondente se necessário
        if (note.endsWith('b')) {
            const flats = { 'Db': 'C#', 'Eb': 'D#', 'Gb': 'F#', 'Ab': 'G#', 'Bb': 'A#' };
            note = flats[note] || note;
        }

        let idx = notesChromatic.indexOf(note);
        if (idx === -1) return chord; // Nota não mapeada

        idx = (idx + semitones + 12) % 12;
        return notesChromatic[idx] + rest;
    }

    // Fecha dropdowns de autocomplete ao clicar fora
    document.addEventListener('click', (e) => {
        const dropdowns = document.querySelectorAll('.autocomplete-results');
        dropdowns.forEach(d => {
            if (!d.parentNode.contains(e.target)) {
                d.style.display = 'none';
            }
        });
    });
</script>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
