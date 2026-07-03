<?php
session_start();
require_once __DIR__ . '/../includes/auth_helper.php';
requireLogin();

require_once __DIR__ . '/../includes/db.php';

// --- BOOTSTRAP DE DADOS SIMULADOS (se a tabela repertorio estiver vazia) ---
$checkRepertorio = $pdo->query("SELECT COUNT(*) FROM repertorio");
if ($checkRepertorio->fetchColumn() == 0) {
    $musicasSeed = [
        ['titulo' => 'A boa parte', 'artista' => 'Fhop', 'tom_original' => 'E', 'video_id' => 'l5MwqE3F_D4', 'duracao' => '6:15', 'bloco' => 'clamor', 'posicao' => 1],
        ['titulo' => 'Clamo Jesus', 'artista' => 'Paulo Cesar Baruk', 'tom_original' => 'G', 'video_id' => 'jZac_64vH4Y', 'duracao' => '5:30', 'bloco' => 'clamor', 'posicao' => 2],
        ['titulo' => 'A maior honra', 'artista' => 'Julliany Souza', 'tom_original' => 'A', 'video_id' => '5aUaD4XhK1A', 'duracao' => '4:45', 'bloco' => 'exaltacao', 'posicao' => 1],
        ['titulo' => 'Ao único', 'artista' => 'Aline Barros', 'tom_original' => 'F', 'video_id' => 'H9Qx4nK_RzQ', 'duracao' => '5:10', 'bloco' => 'exaltacao', 'posicao' => 2],
        ['titulo' => 'Aclame ao Senhor', 'artista' => 'Diante do Trono', 'tom_original' => 'A', 'video_id' => 'l1HkZq8rWk4', 'duracao' => '5:50', 'bloco' => 'alegre', 'posicao' => 1],
        ['titulo' => 'Atos 2', 'artista' => 'Gabriela Rocha', 'tom_original' => 'E', 'video_id' => 'f8R_yq_T50E', 'duracao' => '6:00', 'bloco' => 'alegre', 'posicao' => 2],
        ['titulo' => 'Bondade de Deus', 'artista' => 'Fhop', 'tom_original' => 'G', 'video_id' => '9lGjE3g0J-E', 'duracao' => '5:20', 'bloco' => 'gratidao', 'posicao' => 1],
        ['titulo' => 'Aqui como no céu', 'artista' => 'Rafael Bicudo', 'tom_original' => 'D', 'video_id' => 'HcM0vW3fK-E', 'duracao' => '6:45', 'bloco' => 'intimidade', 'posicao' => 1],
    ];

    foreach ($musicasSeed as $m) {
        $insStmt = $pdo->prepare("INSERT INTO repertorio (titulo, artista, tom_original, video_id, duracao, bloco, posicao) VALUES (:titulo, :artista, :tom_original, :video_id, :duracao, :bloco, :posicao)");
        $insStmt->execute($m);
        $insertedId = $pdo->lastInsertId();

        // Se for "A boa parte" ou "A maior honra", criamos as cifras associadas
        if ($m['titulo'] === 'A boa parte') {
            $cifraTxt = "
[INTRO]
E  A  E  A

[VERSO 1]
E                             A
  Me lembro de onde me tirou, Senhor
E                        A
  E da caverna que me resgatou
C#m                     B
  Me deu um nome, me vestiu de amor
A                       B
  E em Teu altar me colocou

[REFRÃO]
        E                 A
Eu escolhi a boa parte, Jesus
             C#m               B
Que não me será tirada, me prostrarei
        E                 A
Eu escolhi a boa parte, Jesus
             C#m               B           E
Que não me será tirada, me prostrarei a Ti
";
            $insCifra = $pdo->prepare("INSERT INTO cifras (musica_id, conteudo_txt) VALUES (:musica_id, :conteudo)");
            $insCifra->execute(['musica_id' => $insertedId, 'conteudo' => $cifraTxt]);
        } elseif ($m['titulo'] === 'A maior honra') {
            $cifraTxt = "
[INTRO]
A  E  F#m7  D

[VERSO 1]
A                     E
  A maior honra é Te servir, Senhor
F#m7                  D
  Te entregar toda a minha vida
A                     E
  Em Teu altar eu me coloco hoje
F#m7                  D
  Como um sacrifício vivo de amor
";
            $insCifra = $pdo->prepare("INSERT INTO cifras (musica_id, conteudo_txt) VALUES (:musica_id, :conteudo)");
            $insCifra->execute(['musica_id' => $insertedId, 'conteudo' => $cifraTxt]);
        }
    }
}

// Consultar todas as músicas do banco de dados ordenadas
$stmt = $pdo->query("SELECT * FROM repertorio ORDER BY bloco ASC, posicao ASC, titulo ASC");
$musicas = $stmt->fetchAll();

// Mapeamento e agrupamento por blocos do culto exigidos
$blocosMapeamento = [
    'gratidao'   => 'Gratidão / Celebração',
    'celebracao' => 'Gratidão / Celebração',
    'clamor'     => 'Clamor / Entrega',
    'entrega'    => 'Clamor / Entrega',
    'exaltacao'  => 'Exaltação',
    'intimidade' => 'Adoração / Intimidade',
    'alegre'     => 'Adoração / Alegre'
];

$coresBlocos = [
    'Gratidão / Celebração' => '#4B8B3B', // verde
    'Clamor / Entrega'      => '#2C87CD', // azul
    'Exaltação'             => '#8B4DB8', // roxo
    'Adoração / Intimidade' => '#E0A37E', // pêssego
    'Adoração / Alegre'     => '#CA3328'  // vermelho
];

$tagsBlocos = [
    'Gratidão / Celebração' => 'GRA',
    'Clamor / Entrega'      => 'CLA',
    'Exaltação'             => 'EXA',
    'Adoração / Intimidade' => 'INT',
    'Adoração / Alegre'     => 'ALE'
];

$musicasAgrupadas = [];
foreach ($coresBlocos as $nomeBloco => $cor) {
    $musicasAgrupadas[$nomeBloco] = []; // Inicializa na ordem correta
}

foreach ($musicas as $m) {
    $blocoKey = strtolower($m['bloco'] ?? '');
    $blocoNome = isset($blocosMapeamento[$blocoKey]) ? $blocosMapeamento[$blocoKey] : 'Outros';
    
    if (!isset($musicasAgrupadas[$blocoNome])) {
        $musicasAgrupadas[$blocoNome] = [];
    }
    $musicasAgrupadas[$blocoNome][] = $m;
}

$activeTab = 'repertorio';
$pageTitle = 'Repertório';
$pageSubtitle = 'Músicas organizadas por blocos do culto';
include_once __DIR__ . '/../includes/header.php';
?>

<!-- Estilos Específicos para o Repertório e Player -->
<style>
    .repertorio-container {
        display: flex;
        flex-direction: column;
        gap: 16px;
        animation: lv-fadein .35s ease;
        padding-bottom: 96px; /* Altura extra para não esconder sob o player */
    }
    .block-card {
        background: #2e4e41;
        border: 1px solid rgba(246, 244, 241, 0.1);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
        border-radius: 14px;
        overflow: hidden;
        margin-bottom: 12px;
    }
    .block-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 16px;
        cursor: pointer;
        user-select: none;
    }
    .block-content {
        display: none;
    }
    .block-content.active {
        display: block;
    }
    .song-row {
        border-bottom: 1px solid rgba(246, 244, 241, 0.08);
        transition: background 0.2s;
    }
    .song-row:hover {
        background: rgba(246, 244, 241, 0.03);
    }
    .song-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 13px 16px;
        cursor: pointer;
        user-select: none;
    }
    .chevron-icon {
        width: 12px;
        height: 12px;
        color: #f6f4f1;
        transition: transform 0.2s ease;
    }
    .block-header.open .chevron-icon {
        transform: rotate(90deg);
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
        visibility: hidden; /* Oculto até carregar a primeira música */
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
            bottom: 60px; /* Posicionado acima da bottom-bar do celular */
            padding: 0 16px;
        }
        .repertorio-container {
            padding-bottom: 140px;
        }
    }
</style>

<div class="repertorio-container">
    <!-- Campo de Busca -->
    <div style="position:relative">
        <input type="text" id="search-input" placeholder="Buscar música ou artista…" style="width:100%;background:#2e4e41;border:1px solid rgba(246,244,241,0.14);border-radius:11px;padding:12px 14px 12px 40px;color:#f6f4f1;font-size:14px;outline:none" />
        <div style="position:absolute;left:13px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:#ccdbcd">
            <svg width="100%" height="100%" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="6.5"/><path d="M20 20 L16 16"/></svg>
        </div>
    </div>

    <!-- Lista de Blocos (Sanfona) -->
    <div id="repertorio-list">
        
        <?php foreach ($musicasAgrupadas as $nomeBloco => $lista): ?>
            <?php 
            $quantidade = count($lista);
            if ($quantidade === 0) continue; // Pula blocos vazios
            
            $cor = $coresBlocos[$nomeBloco] ?? '#2e4e41';
            $tag = $tagsBlocos[$nomeBloco] ?? 'ML';
            ?>
            <div class="block-card">
                <!-- Cabeçalho do Bloco -->
                <div class="block-header" style="background:<?php echo $cor; ?>;" onclick="toggleBlock(this)">
                    <div style="font-family:'Jost',sans-serif;font-size:13.5px;font-weight:700;color:#f6f4f1"><?php echo htmlspecialchars($nomeBloco); ?></div>
                    <div style="display:flex;align-items:center;gap:8px">
                        <div style="font-size:11px;color:#f6f4f1;opacity:0.85"><?php echo $quantidade; ?> <?php echo $quantidade === 1 ? 'música' : 'músicas'; ?></div>
                        <div class="chevron-icon"><?php echo $svgIcons['chevronRight']; ?></div>
                    </div>
                </div>
                
                <!-- Lista de Músicas no Bloco -->
                <div class="block-content">
                    <?php foreach ($lista as $m): ?>
                        <div class="song-row" style="border-left: 4px solid <?php echo $cor; ?>;">
                            <div class="song-header" onclick="loadTrack('<?php echo htmlspecialchars($m['video_id']); ?>', '<?php echo htmlspecialchars($m['titulo']); ?>', '<?php echo htmlspecialchars($m['artista']); ?>', '<?php echo $m['id']; ?>', '<?php echo htmlspecialchars($m['tom_original']); ?>')">
                                <div style="min-width:0;display:flex;align-items:center;gap:9px">
                                    <span style="flex:none;font-size:9.5px;font-weight:700;color:<?php echo $cor; ?>;border:1px solid <?php echo $cor; ?>;border-radius:5px;padding:2px 6px;text-transform:uppercase;letter-spacing:0.3px"><?php echo $tag; ?></span>
                                    <div style="min-width:0">
                                        <div class="song-title" style="font-size:13.5px;font-weight:600;color:#f6f4f1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?php echo htmlspecialchars($m['titulo']); ?></div>
                                        <div class="song-artist" style="font-size:11.5px;color:#ccdbcd;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?php echo htmlspecialchars($m['artista']); ?></div>
                                    </div>
                                </div>
                                <div style="display:flex;align-items:center;gap:8px;flex:none;">
                                    <div style="font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:700;color:#f6f4f1;background:#1d3028;border:1px solid rgba(246,244,241,0.14);border-radius:7px;padding:4px 9px"><?php echo htmlspecialchars($m['tom_original']); ?></div>
                                    <a href="download.php?type=png&musica_id=<?php echo $m['id']; ?>&tom=<?php echo urlencode($m['tom_original']); ?>&capo=0" onclick="event.stopPropagation();" style="color:#ccdbcd;display:flex;align-items:center;justify-content:center;transition:color 0.2s;text-decoration:none;" title="Baixar cifra em PNG">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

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

    <!-- Ações Adicionais (Ver Cifra) -->
    <div style="display:flex;align-items:center;justify-content:flex-end;gap:12px;width:30%">
        <span id="player-download-btn" style="display:none; cursor:pointer; color:#ccdbcd; display:flex; align-items:center; justify-content:center;" title="Baixar cifra em PNG">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
        </span>
        <a id="player-cifra-link" href="#" style="text-decoration:none;background:#2e4e41;border:1px solid rgba(246,244,241,0.2);color:#f6f4f1;font-size:12px;font-weight:700;padding:8px 14px;border-radius:8px;transition: background 0.2s;">Ver cifra</a>
    </div>
</div>

<!-- Script da API de IFrame do YouTube -->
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

    // Monitora as atualizações de estado do player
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

    // Gerencia o Play / Pause
    function togglePlay() {
        if (!player) return;
        const state = player.getPlayerState();
        if (state === YT.PlayerState.PLAYING) {
            player.pauseVideo();
        } else {
            player.playVideo();
        }
    }

    // Carrega uma música no player e atualiza a interface
    function loadTrack(videoId, title, artist, musicId, tomOriginal) {
        if (!player) return;

        // Ativa a barra do player
        document.getElementById('audio-player').classList.add('active');

        // Atualiza metadados do player
        document.getElementById('player-title').innerText = title;
        document.getElementById('player-artist').innerText = artist;
        document.getElementById('player-cover').src = `https://img.youtube.com/vi/${videoId}/hqdefault.jpg`;

        // Configura link da cifra e download
        const cifraLink = document.getElementById('player-cifra-link');
        cifraLink.href = `cifra.php?id=${musicId}`;
        cifraLink.style.display = 'block';

        const downloadBtn = document.getElementById('player-download-btn');
        downloadBtn.onclick = (e) => {
            e.stopPropagation();
            window.location.href = `download.php?type=png&musica_id=${musicId}&tom=${encodeURIComponent(tomOriginal)}&capo=0`;
        };
        downloadBtn.style.display = 'flex';

        // Cue do vídeo (carrega em buffer de forma oculta)
        player.cueVideoById(videoId);
        
        // Zera barra de progresso
        document.getElementById('player-progress-bar').style.width = '0%';
        document.getElementById('player-time-current').innerText = '0:00';
        document.getElementById('player-time-total').innerText = '0:00';
    }

    // Atualiza a barra de progresso a cada segundo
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

    // Permite seek clicando na barra de progresso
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

    // Funções das Sanfonas de Blocos
    function toggleBlock(element) {
        element.classList.toggle('open');
        const content = element.nextElementSibling;
        if (content.style.display === "block") {
            content.style.display = "none";
        } else {
            content.style.display = "block";
        }
    }

    // Campo de Busca
    document.getElementById('search-input').addEventListener('input', function(e) {
        const query = e.target.value.toLowerCase().trim();
        const songs = document.querySelectorAll('.song-row');
        
        songs.forEach(function(song) {
            const title = song.querySelector('.song-title').textContent.toLowerCase();
            const artist = song.querySelector('.song-artist').textContent.toLowerCase();
            const blockCard = song.closest('.block-card');
            const blockContent = blockCard.querySelector('.block-content');
            
            if (title.includes(query) || artist.includes(query)) {
                song.style.display = "block";
                if (query.length > 0) {
                    blockContent.style.display = "block";
                    blockCard.querySelector('.block-header').classList.add('open');
                }
            } else {
                song.style.display = "none";
            }
        });
        
        if (query.length === 0) {
            const contents = document.querySelectorAll('.block-content');
            contents.forEach(c => c.style.display = "none");
            const headers = document.querySelectorAll('.block-header');
            headers.forEach(h => h.classList.remove('open'));
        }
    });
</script>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
