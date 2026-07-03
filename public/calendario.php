<?php
session_start();
require_once __DIR__ . '/../includes/auth_helper.php';
requireLogin();

require_once __DIR__ . '/../includes/db.php';

// Lê mês e ano selecionados ou padrão atual
$mes = isset($_GET['mes']) ? (int)$_GET['mes'] : (int)date('m');
$ano = isset($_GET['ano']) ? (int)$_GET['ano'] : (int)date('Y');

// Lógica de navegação de meses
$mesAnterior = $mes - 1;
$anoAnterior = $ano;
if ($mesAnterior < 1) {
    $mesAnterior = 12;
    $anoAnterior--;
}

$mesSeguinte = $mes + 1;
$anoSeguinte = $ano;
if ($mesSeguinte > 12) {
    $mesSeguinte = 1;
    $anoSeguinte++;
}

$nomesMeses = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];
$labelMes = $nomesMeses[$mes] . ' de ' . $ano;

// Consultar eventos no banco de dados para o mês selecionado
$dataInicio = sprintf('%04d-%02d-01', $ano, $mes);
$totalDiasMes = (int)date('t', strtotime($dataInicio));
$dataFim = sprintf('%04d-%02d-%02d', $ano, $mes, $totalDiasMes);

$stmt = $pdo->prepare("SELECT * FROM eventos WHERE data BETWEEN :inicio AND :fim ORDER BY data ASC, horario ASC");
$stmt->execute(['inicio' => $dataInicio, 'fim' => $dataFim]);
$eventos = $stmt->fetchAll();

// Agrupa eventos por dia para processar o grid do calendário
$eventosPorDia = [];
foreach ($eventos as $ev) {
    $diaEv = (int)date('d', strtotime($ev['data']));
    $eventosPorDia[$diaEv][] = $ev;
}

// Determinar em qual dia da semana cai o dia 1 do mês (0 = Dom, 6 = Sáb)
$primeiroDiaSemana = (int)date('w', strtotime($dataInicio));

// Dias do mês anterior para preenchimento de offset
$mesAnteriorNum = $mes - 1 < 1 ? 12 : $mes - 1;
$anoAnteriorNum = $mes - 1 < 1 ? $ano - 1 : $ano;
$totalDiasMesAnterior = (int)date('t', mktime(0, 0, 0, $mesAnteriorNum, 1, $anoAnteriorNum));

// Dia atualmente selecionado
$diaSelecionado = isset($_GET['dia']) ? (int)$_GET['dia'] : null;

// Se não houver dia selecionado, escolhe por padrão o primeiro dia com evento no mês
if ($diaSelecionado === null && !empty($eventosPorDia)) {
    $diaSelecionado = min(array_keys($eventosPorDia));
}

// Consultar escalas e dados do dia selecionado
$eventosDoDiaSelecionado = [];
if ($diaSelecionado !== null && isset($eventosPorDia[$diaSelecionado])) {
    $eventosDoDiaSelecionado = $eventosPorDia[$diaSelecionado];
    
    // Lista padrão de 6 funções exigida pelo sistema
    $funcoesPadrao = ['Ministro(a)', 'Apoio', 'Violão', 'Teclado', 'Bateria', 'Responsável pelo Setlist'];
    
    foreach ($eventosDoDiaSelecionado as &$ev) {
        $ev['escala'] = [];
        
        // Carrega alocações unindo escalas, membros e funções
        $escalaStmt = $pdo->prepare("
            SELECT f.nome AS funcao_nome, m.nome AS membro_nome 
            FROM funcoes f
            LEFT JOIN escalas esc ON esc.funcao_id = f.id AND esc.evento_id = :evento_id
            LEFT JOIN membros m ON esc.membro_id = m.id
            WHERE f.nome IN ('Ministro(a)', 'Apoio', 'Violão', 'Teclado', 'Bateria', 'Responsável pelo Setlist')
        ");
        $escalaStmt->execute(['evento_id' => $ev['id']]);
        $linhasEscala = $escalaStmt->fetchAll();
        
        $mapEscala = [];
        foreach ($linhasEscala as $linha) {
            $mapEscala[$linha['funcao_nome']] = $linha['membro_nome'];
        }
        
        foreach ($funcoesPadrao as $func) {
            $ev['escala'][] = [
                'funcao' => $func,
                'membro' => isset($mapEscala[$func]) ? $mapEscala[$func] : null
            ];
        }
        
        // Carrega músicas do setlist para o evento atual
        $setlistStmt = $pdo->prepare("
            SELECT sm.*, r.titulo, r.artista, r.tom_original, r.video_id, t.nome AS slot_nome
            FROM setlist_musicas sm
            JOIN repertorio r ON sm.musica_id = r.id
            JOIN setlist_template t ON sm.slot_id = t.id
            WHERE sm.evento_id = :evento_id
            ORDER BY t.ordem ASC
        ");
        $setlistStmt->execute(['evento_id' => $ev['id']]);
        $ev['setlist'] = $setlistStmt->fetchAll();
    }
    unset($ev);
}

// Prepara as células do grid
$celulas = [];

// Células do mês anterior (offset inicial)
for ($i = $primeiroDiaSemana - 1; $i >= 0; $i--) {
    $celulas[] = [
        'dia' => $totalDiasMesAnterior - $i,
        'classe' => 'calendar-cell other-month',
        'url' => '#',
        'hasEvent' => false
    ];
}

// Células do mês atual
for ($dia = 1; $dia <= $totalDiasMes; $dia++) {
    $isActive = ($dia === $diaSelecionado);
    $classe = $isActive ? 'calendar-cell active-day' : 'calendar-cell';
    $celulas[] = [
        'dia' => $dia,
        'classe' => $classe,
        'url' => "?mes={$mes}&ano={$ano}&dia={$dia}",
        'hasEvent' => isset($eventosPorDia[$dia]),
        'eventos' => isset($eventosPorDia[$dia]) ? $eventosPorDia[$dia] : []
    ];
}

// Células do mês seguinte (offset final)
$restante = count($celulas) % 7;
if ($restante > 0) {
    $diasSeguintes = 7 - $restante;
    for ($dia = 1; $dia <= $diasSeguintes; $dia++) {
        $celulas[] = [
            'dia' => $dia,
            'classe' => 'calendar-cell other-month',
            'url' => '#',
            'hasEvent' => false
        ];
    }
}

// Cores e estilos de bolinhas baseados no tipo do evento
function getEventColor($tipo) {
    $tipoClean = strtolower($tipo);
    if (strpos($tipoClean, 'ceia') !== false) return '#2C87CD'; // azul
    if (strpos($tipoClean, 'jovens') !== false) return '#8B4DB8'; // roxo
    if (strpos($tipoClean, 'oração') !== false || strpos($tipoClean, 'sala') !== false) return '#4B8B3B'; // verde
    return '#ccdbcd'; // padrão
}

$activeTab = 'calendario';
$pageTitle = 'Calendário';
$pageSubtitle = $labelMes;
include_once __DIR__ . '/../includes/header.php';
?>

<style>
    .calendar-layout {
        display: flex;
        flex-direction: row;
        gap: 20px;
        animation: lv-fadein .35s ease;
    }
    .calendar-grid-container {
        flex: 1.4;
        background: #2e4e41;
        border: 1px solid rgba(246, 244, 241, 0.1);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.22);
        border-radius: 16px;
        padding: 18px;
        min-width: 0;
    }
    .calendar-detail-container {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 4px;
    }
    .calendar-cell {
        aspect-ratio: 1;
        border-radius: 9px;
        background: rgba(29, 48, 40, 0.4);
        border: 1px solid rgba(246, 244, 241, 0.05);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none;
    }
    .calendar-cell:hover {
        background: rgba(246, 244, 241, 0.15);
        border-color: rgba(246, 244, 241, 0.25);
    }
    .calendar-cell.active-day {
        background: #f6f4f1 !important;
        border-color: #f6f4f1 !important;
    }
    .calendar-cell.active-day .day-num {
        color: #1d3028 !important;
    }
    .calendar-cell.other-month {
        opacity: 0.25;
        cursor: default;
        pointer-events: none;
    }
    .dot {
        width: 5px;
        height: 5px;
        border-radius: 50%;
    }
    @media (max-width: 767px) {
        .calendar-layout {
            flex-direction: column;
    }

    /* Player de Áudio Fixo no Rodapé */
    .audio-player-bar {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        height: 76px;
        background: #1d3028;
        border-top: 1px solid rgba(246, 244, 241, 0.14);
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 24px;
        z-index: 999;
        box-shadow: 0 -6px 20px rgba(0, 0, 0, 0.45);
        animation: lv-slideup .35s ease;
        visibility: hidden;
        opacity: 0;
        transition: opacity 0.3s, visibility 0.3s;
    }
    .audio-player-bar.active {
        visibility: visible;
        opacity: 1;
    }
    
    @keyframes lv-slideup {
        from { transform: translateY(100%); }
        to { transform: translateY(0); }
    }

    #yt-player {
        position: absolute;
        top: -9999px;
        left: -9999px;
        width: 1px;
        height: 1px;
        opacity: 0;
        pointer-events: none;
    }

    @media (max-width: 899px) {
        .audio-player-bar {
            bottom: 60px; /* Acima da bottom-bar do celular */
            padding: 0 16px;
        }
    }
</style>

<div class="calendar-layout">
    <!-- Grid do Calendário à esquerda -->
    <div class="calendar-grid-container">
        <!-- Controles de Mês -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
            <a href="?mes=<?php echo $mesAnterior; ?>&ano=<?php echo $anoAnterior; ?>" style="width:30px;height:30px;border-radius:8px;background:#1d3028;display:flex;align-items:center;justify-content:center;color:#f6f4f1;text-decoration:none;">
                <div style="width:14px;height:14px"><?php echo $svgIcons['chevronLeft']; ?></div>
            </a>
            <div style="font-family:'Jost',sans-serif;font-size:15px;font-weight:700;color:#f6f4f1;text-transform:capitalize"><?php echo $labelMes; ?></div>
            <a href="?mes=<?php echo $mesSeguinte; ?>&ano=<?php echo $anoSeguinte; ?>" style="width:30px;height:30px;border-radius:8px;background:#1d3028;display:flex;align-items:center;justify-content:center;color:#f6f4f1;text-decoration:none;">
                <div style="width:14px;height:14px"><?php echo $svgIcons['chevronRight']; ?></div>
            </a>
        </div>

        <!-- Dias da Semana -->
        <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:4px;margin-bottom:6px">
            <?php foreach (['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'] as $wd): ?>
                <div style="text-align:center;font-size:10.5px;color:#ccdbcd;font-weight:700;padding:4px 0"><?php echo $wd; ?></div>
            <?php endforeach; ?>
        </div>

        <!-- Células das Datas -->
        <div class="calendar-grid">
            <?php foreach ($celulas as $cel): ?>
                <a href="<?php echo $cel['url']; ?>" class="<?php echo $cel['classe']; ?>">
                    <span class="day-num" style="font-size:12px;font-weight:600;color:<?php echo ($cel['classe'] === 'calendar-cell active-day') ? '#1d3028' : '#ccdbcd'; ?>;"><?php echo $cel['dia']; ?></span>
                    
                    <!-- Bolinhas dos Eventos -->
                    <?php if ($cel['hasEvent']): ?>
                        <div style="display:flex;gap:3px">
                            <?php foreach ($cel['eventos'] as $ev): ?>
                                <div class="dot" style="background-color: <?php echo getEventColor($ev['tipo']); ?>;"></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Legenda -->
        <div style="display:flex;flex-wrap:wrap;gap:14px;margin-top:14px;padding-top:14px;border-top:1px solid rgba(246, 244, 241, 0.1)">
            <div style="display:flex;align-items:center;gap:6px"><div class="dot" style="background-color: #2C87CD;"></div><span style="font-size:11px;color:#ccdbcd">Culto/Celebração</span></div>
            <div style="display:flex;align-items:center;gap:6px"><div class="dot" style="background-color: #8B4DB8;"></div><span style="font-size:11px;color:#ccdbcd">Jovens</span></div>
            <div style="display:flex;align-items:center;gap:6px"><div class="dot" style="background-color: #4B8B3B;"></div><span style="font-size:11px;color:#ccdbcd">Sala de Oração/Ensaio</span></div>
        </div>
    </div>

    <!-- Detalhes do Dia Selecionado à direita -->
    <div class="calendar-detail-container">
        <?php if ($diaSelecionado !== null && !empty($eventosDoDiaSelecionado)): ?>
            <?php foreach ($eventosDoDiaSelecionado as $ev): ?>
                <div style="background:#2e4e41;border:1px solid rgba(246,244,241,0.1);box-shadow:0 4px 16px rgba(0,0,0,0.22);border-radius:16px;padding:20px;height:fit-content;animation:lv-fadein .25s ease; margin-bottom: 12px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;gap:10px">
                        <div style="font-size:15px;font-weight:700;color:#f6f4f1"><?php echo htmlspecialchars($ev['tipo']); ?></div>
                        <div style="flex:none;font-size:10.5px;font-weight:700;letter-spacing:0.4px;color:<?php echo getEventColor($ev['tipo']); ?>;background:rgba(255,255,255,0.06);padding:3px 8px;border-radius:6px;text-transform:uppercase"><?php echo htmlspecialchars($ev['local']); ?></div>
                    </div>
                    <div style="font-size:13px;color:#ccdbcd;margin-bottom:16px;">
                        <?php echo $diaSelecionado; ?> de <?php echo $nomesMeses[$mes]; ?> · <?php echo $ev['horario'] ? htmlspecialchars(date('H:i', strtotime($ev['horario']))) : 'Sem horário'; ?>
                    </div>
                    
                    <!-- Exibição das 5 Funções da Escala -->
                    <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px">
                        <?php foreach ($ev['escala'] as $role): ?>
                            <?php if ($role['membro'] !== null): ?>
                                <div style="display:flex;align-items:center;justify-content:space-between;background:#1d3028;border:1px solid rgba(204,219,205,0.14);border-radius:10px;padding:11px 13px">
                                    <span style="font-size:12.5px;color:#ccdbcd;font-weight:500"><?php echo htmlspecialchars($role['funcao']); ?></span>
                                    <span style="font-size:13px;color:#f6f4f1;font-weight:600"><?php echo htmlspecialchars($role['membro']); ?></span>
                                </div>
                            <?php else: ?>
                                <div style="display:flex;align-items:center;justify-content:space-between;background:rgba(201,120,74,0.1);border:1px dashed #C9784A;border-radius:10px;padding:11px 13px">
                                    <span style="font-size:12.5px;color:#e0a37e;font-weight:500"><?php echo htmlspecialchars($role['funcao']); ?></span>
                                    <span style="font-size:12.5px;color:#e0a37e;font-weight:600">vaga em aberto</span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <!-- Seção Setlist (Ajustes 3 e 4) -->
                    <?php if (!empty($ev['setlist'])): ?>
                        <div style="margin-top:20px;border-top:1px solid rgba(246, 244, 241, 0.1);padding-top:16px;margin-bottom:16px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
                                <span style="font-family:'Jost',sans-serif;font-size:14px;font-weight:700;color:#f6f4f1">Setlist do Evento</span>
                                <a href="download.php?type=pdf&evento_id=<?php echo $ev['id']; ?>" style="text-decoration:none;background:none;border:1px solid rgba(246,244,241,0.2);color:#f6f4f1;font-size:11px;font-weight:700;padding:5px 10px;border-radius:6px;cursor:pointer;white-space:nowrap;display:inline-block;">
                                    Baixar Setlist Completo (PDF)
                                </a>
                            </div>
                            
                            <div style="display:flex;flex-direction:column;gap:8px;">
                                <?php foreach ($ev['setlist'] as $setMus): ?>
                                    <div style="display:flex;align-items:center;justify-content:space-between;background:#1d3028;border:1px solid rgba(204,219,205,0.14);border-radius:10px;padding:10px 12px;gap:8px;">
                                        <div style="min-width:0;flex:1">
                                            <div style="font-size:10px;color:#2C87CD;font-weight:700;text-transform:uppercase;letter-spacing:0.3px;">Slot: <?php echo htmlspecialchars($setMus['slot_nome']); ?></div>
                                            <div style="font-size:12.5px;font-weight:600;color:#f6f4f1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;"><?php echo htmlspecialchars($setMus['titulo']); ?></div>
                                            <div style="font-size:11px;color:#ccdbcd;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo htmlspecialchars($setMus['artista']); ?> · Tom: <?php echo htmlspecialchars($setMus['tom_escolhido'] ?: $setMus['tom_original']); ?><?php echo $setMus['usar_capotraste'] ? ' (Capo)' : ''; ?></div>
                                        </div>
                                        <div style="display:flex;align-items:center;gap:12px;flex:none;">
                                            <!-- Ícone Play -->
                                            <span onclick="playSong('<?php echo htmlspecialchars($setMus['video_id']); ?>', '<?php echo htmlspecialchars($setMus['titulo'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($setMus['artista'], ENT_QUOTES); ?>')" style="cursor:pointer;color:#ccdbcd;display:flex;align-items:center;justify-content:center;transition:color 0.2s;" title="Ouvir música">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                                            </span>
                                            <!-- Ícone Download PNG Cifra Real -->
                                            <a href="download.php?type=png&musica_id=<?php echo $setMus['musica_id']; ?>&tom=<?php echo urlencode($setMus['tom_escolhido'] ?: $setMus['tom_original']); ?>&capo=<?php echo $setMus['usar_capotraste'] ? 1 : 0; ?>" style="color:#ccdbcd;display:flex;align-items:center;justify-content:center;transition:color 0.2s;text-decoration:none;" title="Baixar cifra em PNG">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Botão de Editar Escala (Apenas para Admin) -->
                    <?php if (isAdmin()): ?>
                        <a href="escala.php?id=<?php echo $ev['id']; ?>" style="display:block;text-align:center;text-decoration:none;width:100%;background:#1d3028;border:1px solid #f6f4f1;color:#f6f4f1;font-size:13px;font-weight:700;padding:12px;border-radius:9px;cursor:pointer">
                            Editar escala
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="background:#2e4e41;border:1px solid rgba(246,244,241,0.1);box-shadow:0 4px 16px rgba(0,0,0,0.22);border-radius:16px;padding:24px;text-align:center;color:#ccdbcd;">
                Nenhum evento registrado para este dia.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Div Oculta para a API de IFrame do YouTube (posicionada fora da tela) -->
<div id="yt-player"></div>

<!-- Componente de Player Fixo no Rodapé -->
<div class="audio-player-bar" id="audio-player">
    <!-- Capa, Título e Artista -->
    <div style="display:flex;align-items:center;gap:12px;width:30%;min-width:160px">
        <img id="player-cover" src="../assets/logo-cream.png" style="width:46px;height:46px;border-radius:8px;object-fit:cover;border:1px solid rgba(246,244,241,0.1);" />
        <div style="min-width:0">
            <div id="player-title" style="font-size:13px;font-weight:700;color:#f6f4f1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;letter-spacing:0.2px">Nenhuma</div>
            <div id="player-artist" style="font-size:11px;color:#ccdbcd;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">Selecione uma faixa</div>
        </div>
    </div>

    <!-- Controles Centrais (Play/Pause e Progresso) -->
    <div style="display:flex;flex-direction:column;align-items:center;gap:6px;width:40%;max-width:440px">
        <div style="display:flex;align-items:center;gap:16px">
            <!-- Botão Play/Pause -->
            <button id="player-play-btn" onclick="togglePlay()" style="background:#f6f4f1;color:#1d3028;border:none;border-radius:50%;width:34px;height:34px;display:flex;align-items:center;justify-content:center;cursor:pointer;outline:none;transition:transform 0.15s ease;">
                <!-- Ícone de Play -->
                <svg id="play-svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                <!-- Ícone de Pause -->
                <svg id="pause-svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor" style="display:none"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
            </button>
        </div>
        
        <!-- Barra de Progresso -->
        <div style="display:flex;align-items:center;gap:8px;width:100%;font-family:'JetBrains Mono',monospace;font-size:10px;color:#ccdbcd">
            <span id="player-time-current">0:00</span>
            <div onclick="seekPlayer(event)" style="flex:1;height:4px;background:rgba(255,255,255,0.15);border-radius:2px;position:relative;cursor:pointer" id="progress-bar-container">
                <div id="player-progress-bar" style="position:absolute;left:0;top:0;height:100%;width:0%;background:#ccdbcd;border-radius:2px"></div>
            </div>
            <span id="player-time-total">0:00</span>
        </div>
    </div>
    
    <!-- Lado direito apenas preenchimento para manter centralizado -->
    <div style="width:30%"></div>
</div>

<!-- Script da API de IFrame do YouTube e de Downloads -->
<script>
    // Carrega a API de IFrame de forma assíncrona
    var tag = document.createElement('script');
    tag.src = "https://www.youtube.com/iframe_api";
    var firstScriptTag = document.getElementsByTagName('script')[0];
    firstScriptTag.parentNode.insertBefore(tag, firstScriptTag);

    var player;
    var progressInterval;

    function onYouTubeIframeAPIReady() {
        player = new YT.Player('yt-player', {
            height: '1',
            width: '1',
            videoId: '',
            playerVars: {
                'playsinline': 1,
                'controls': 0,
                'disablekb': 1,
                'fs': 0,
                'modestbranding': 1,
                'rel': 0,
                'showinfo': 0
            },
            events: {
                'onStateChange': onPlayerStateChange
            }
        });
    }

    function onPlayerStateChange(event) {
        const playSvg = document.getElementById('play-svg');
        const pauseSvg = document.getElementById('pause-svg');

        if (event.data === YT.PlayerState.PLAYING) {
            playSvg.style.display = 'none';
            pauseSvg.style.display = 'block';
            startProgressBar();
        } else {
            playSvg.style.display = 'block';
            pauseSvg.style.display = 'none';
            stopProgressBar();
        }
    }

    function togglePlay() {
        if (!player) return;
        const state = player.getPlayerState();
        if (state === YT.PlayerState.PLAYING) {
            player.pauseVideo();
        } else {
            player.playVideo();
        }
    }

    function playSong(videoId, title, artist) {
        if (!player) return;

        // Ativa a barra do player
        document.getElementById('audio-player').classList.add('active');

        // Atualiza metadados
        document.getElementById('player-title').innerText = title;
        document.getElementById('player-artist').innerText = artist;
        document.getElementById('player-cover').src = `https://img.youtube.com/vi/${videoId}/hqdefault.jpg`;

        // Cue do vídeo
        player.cueVideoById(videoId);
        
        // Zera barra de progresso
        document.getElementById('player-progress-bar').style.width = '0%';
        document.getElementById('player-time-current').innerText = '0:00';
        document.getElementById('player-time-total').innerText = '0:00';
    }

    function startProgressBar() {
        stopProgressBar();
        progressInterval = setInterval(updateProgress, 500);
    }

    function stopProgressBar() {
        clearInterval(progressInterval);
    }

    function updateProgress() {
        if (!player || typeof player.getDuration !== 'function') return;

        const current = player.getCurrentTime();
        const duration = player.getDuration();

        if (duration > 0) {
            const pct = (current / duration) * 100;
            document.getElementById('player-progress-bar').style.width = pct + '%';
            document.getElementById('player-time-current').innerText = formatTime(current);
            document.getElementById('player-time-total').innerText = formatTime(duration);
        }
    }

    function seekPlayer(e) {
        if (!player || typeof player.getDuration !== 'function') return;

        const container = document.getElementById('progress-bar-container');
        const rect = container.getBoundingClientRect();
        const clickX = e.clientX - rect.left;
        const pct = clickX / rect.width;
        const duration = player.getDuration();
        
        if (duration > 0) {
            const newTime = duration * pct;
            player.seekTo(newTime, true);
            updateProgress();
        }
    }

    function formatTime(seconds) {
        const min = Math.floor(seconds / 60);
        const sec = Math.floor(seconds % 60);
        return min + ":" + (sec < 10 ? "0" : "") + sec;
    }

    // Funções de download simulado (Ajuste 3 e 4)
    function downloadCifraPNG(songTitle) {
        const toast = document.createElement('div');
        toast.style.position = 'fixed';
        toast.style.bottom = '90px';
        toast.style.left = '50%';
        toast.style.transform = 'translateX(-50%)';
        toast.style.background = '#10b981';
        toast.style.color = '#f6f4f1';
        toast.style.padding = '12px 24px';
        toast.style.borderRadius = '8px';
        toast.style.fontFamily = "'Jost', sans-serif";
        toast.style.fontSize = '13.5px';
        toast.style.fontWeight = '700';
        toast.style.zIndex = '99999';
        toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.3)';
        toast.innerText = `Download da cifra "${songTitle}" (PNG) iniciado ✓`;
        
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3500);
    }

    function downloadFullPDF(eventoId) {
        const toast = document.createElement('div');
        toast.style.position = 'fixed';
        toast.style.bottom = '90px';
        toast.style.left = '50%';
        toast.style.transform = 'translateX(-50%)';
        toast.style.background = '#2C87CD';
        toast.style.color = '#f6f4f1';
        toast.style.padding = '12px 24px';
        toast.style.borderRadius = '8px';
        toast.style.fontFamily = "'Jost', sans-serif";
        toast.style.fontSize = '13.5px';
        toast.style.fontWeight = '700';
        toast.style.zIndex = '99999';
        toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.3)';
        toast.innerText = `Baixando Setlist Completo em PDF (com todas as cifras ordenadas) ✓`;
        
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 4000);
    }
</script>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
