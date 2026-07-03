<?php
session_start();
require_once __DIR__ . '/../includes/auth_helper.php';
requireLogin();

require_once __DIR__ . '/../includes/db.php';

// Busca todos os diagramas de acorde cadastrados no banco de dados MySQL
$diagramasStmt = $pdo->query("SELECT acorde, instrumento, posicoes FROM diagramas_acorde");
$diagramasRaw = $diagramasStmt->fetchAll();

$diagramasViolao = [];
$diagramasTeclado = [];
foreach ($diagramasRaw as $row) {
    if ($row['instrumento'] === 'violao') {
        $diagramasViolao[$row['acorde']] = $row['posicoes'];
    } elseif ($row['instrumento'] === 'teclado') {
        $diagramasTeclado[$row['acorde']] = $row['posicoes'];
    }
}

$activeTab = 'cifra';
$songId = isset($_GET['id']) ? $_GET['id'] : 'boa-parte';

// Mapeamento estático para simular dados da cifra selecionada
$songsData = [
    'boa-parte' => [
        'title' => 'A boa parte',
        'artist' => 'Fhop',
        'tone' => 'E',
        'chords' => ['E', 'A', 'C', 'G'],
        'cifra' => "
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
"
    ],
    'maior-honra' => [
        'title' => 'A maior honra',
        'artist' => 'Julliany Souza',
        'tone' => 'A',
        'chords' => ['A', 'E', 'D', 'F#m7'],
        'cifra' => "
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
"
    ]
];

// Carga dinâmica a partir do banco de dados se for ID numérico (ex: cifra.php?id=1)
if (is_numeric($songId)) {
    $songStmt = $pdo->prepare("
        SELECT r.titulo AS title, r.artista AS artist, r.tom_original AS tone, c.conteudo_txt AS cifra 
        FROM repertorio r
        LEFT JOIN cifras c ON c.musica_id = r.id
        WHERE r.id = :id
    ");
    $songStmt->execute(['id' => (int)$songId]);
    $songDb = $songStmt->fetch();
    
    if ($songDb) {
        $song = $songDb;
        
        // Extrai acordes da cifra do banco de dados para popular a lista
        $chordsFound = [];
        preg_match_all('/\b[A-G](?:#|b)?(?:m|M|maj|min|sus|dim|aug|add|2|4|5|6|7|9)*(?:\/[A-G](?:#|b)?)?\b/', $songDb['cifra'], $matches);
        if (!empty($matches[0])) {
            $chordsFound = array_unique($matches[0]);
        }
        $song['chords'] = array_values($chordsFound);
    } else {
        // Fallback caso não encontre
        $songId = 'boa-parte';
        $song = $songsData[$songId];
    }
} else {
    // Fallback caso a música não exista no mock estático
    if (!array_key_exists($songId, $songsData)) {
        $songId = 'boa-parte';
    }
    $song = $songsData[$songId];
}

// Configurações para o cabeçalho dinâmico com botão Voltar
$pageTitle = $song['title'];
$pageSubtitle = $song['artist'];
$backActionUrl = 'repertorio.php';

include_once __DIR__ . '/../includes/header.php';
?>

<!-- Estilos para a Visualização da Cifra -->
<style>
    .cifra-container {
        display: flex;
        flex-direction: column;
        gap: 20px;
        animation: lv-fadein .3s ease;
        padding-bottom: 40px;
    }
    .cifra-control-panel {
        background: #2e4e41;
        border: 1px solid rgba(246, 244, 241, 0.1);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
        border-radius: 14px;
        padding: 14px 18px;
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        justify-content: space-between;
    }
    .cifra-text-area {
        font-family: 'JetBrains Mono', monospace;
        white-space: pre-wrap;
        line-height: 1.6;
        font-size: 14.5px;
        color: #ccdbcd;
        background: rgba(0, 0, 0, 0.15);
        border: 1px solid rgba(256, 256, 256, 0.05);
        border-radius: 12px;
        padding: 20px;
    }
    /* Destaque para acordes e seções */
    .cifra-text-area b {
        color: #f6f4f1;
        font-weight: 700;
    }
    .cifra-section-tag {
        display: inline-block;
        background: #CA3328;
        color: #f6f4f1;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.4px;
        padding: 5px 11px;
        border-radius: 6px;
        margin-top: 15px;
        margin-bottom: 5px;
        text-transform: uppercase;
    }
    .cifra-section-tag:first-child {
        margin-top: 0;
    }
    .chord-diagrams-card {
        background: #2e4e41;
        border: 1px solid rgba(246, 244, 241, 0.1);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
        border-radius: 14px;
        padding: 18px;
    }
    .chord-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
        gap: 14px;
    }
    .chord-box {
        background: #1d3028;
        border: 1px solid rgba(246, 244, 241, 0.14);
        border-radius: 12px;
        padding: 14px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
    }
    .switch-track {
        width: 36px;
        height: 20px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.15);
        position: relative;
        cursor: pointer;
        transition: background .15s;
    }
    .switch-track.active {
        background: #CA3328;
    }
    .switch-knob {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #f6f4f1;
        position: absolute;
        top: 2px;
        left: 2px;
        transition: left .15s;
    }
    .switch-track.active .switch-knob {
        left: 18px;
    }
    .guitar-fretboard {
        position: relative;
        width: 66px;
        height: 98px;
        background: rgba(0, 0, 0, 0.2);
        border: 1px solid #4a5c50;
        border-top: none;
        border-bottom: none;
        margin-top: 6px;
    }
    .guitar-string {
        position: absolute;
        width: 1px;
        background: rgba(204, 219, 205, 0.4);
        top: 0;
        bottom: 0;
    }
    .guitar-fret-line {
        position: absolute;
        left: 0;
        right: 0;
        height: 1px;
        background: #4a5c50;
    }
    .guitar-nut {
        position: absolute;
        left: 0;
        right: 0;
        top: 10px;
        height: 3px;
        background: #f6f4f1;
    }
    .guitar-dot {
        position: absolute;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #f6f4f1;
        transform: translate(-50%, -50%);
        z-index: 10;
    }
</style>

<div class="cifra-container">
    <!-- Painel de Controles -->
    <div class="cifra-control-panel">
        <div style="display:flex;align-items:center;gap:10px">
            <span style="font-size:12px;color:#ccdbcd;font-weight:600">Tom</span>
            <div style="display:flex;align-items:center;gap:2px;background:#1d3028;border:1px solid rgba(246,244,241,0.14);border-radius:9px;padding:3px">
                <div onclick="transpose(-1)" style="width:28px;height:28px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#f6f4f1;font-size:16px;font-weight:700;border-radius:7px;user-select:none;">−</div>
                <div id="current-tone" style="width:44px;text-align:center;font-family:'JetBrains Mono',monospace;font-size:14px;font-weight:700;color:#f6f4f1"><?php echo $song['tone']; ?></div>
                <div onclick="transpose(1)" style="width:28px;height:28px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#f6f4f1;font-size:16px;font-weight:700;border-radius:7px;user-select:none;">+</div>
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:10px">
            <div onclick="toggleCapo()" style="display:flex;align-items:center;gap:8px;cursor:pointer;user-select:none;">
                <span style="font-size:12px;color:#ccdbcd;font-weight:600">Capotraste</span>
                <div id="capo-switch" class="switch-track">
                    <div class="switch-knob"></div>
                </div>
            </div>
            <div id="capo-val-box" style="display:none;align-items:center;gap:2px;background:#1d3028;border:1px solid rgba(246,244,241,0.14);border-radius:9px;padding:3px">
                <div onclick="adjustCapo(-1)" style="width:24px;height:24px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#f6f4f1;font-size:14px;font-weight:700;user-select:none;">−</div>
                <div id="capo-label" style="width:52px;text-align:center;font-size:11px;font-weight:600;color:#f6f4f1">Sem Capo</div>
                <div onclick="adjustCapo(1)" style="width:24px;height:24px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#f6f4f1;font-size:14px;font-weight:700;user-select:none;">+</div>
            </div>
        </div>
    </div>

    <!-- Área de Texto com a Cifra (Populada dinamicamente via JS) -->
    <div class="cifra-text-area" id="cifra-text"></div>

    <!-- Diagramas de Acordes -->
    <div class="chord-diagrams-card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px">
            <div style="font-family:'Jost',sans-serif;font-size:14px;font-weight:700;color:#f6f4f1;flex:1">Diagramas de acorde</div>
            <div style="display:flex;background:#1d3028;border:1px solid rgba(246,244,241,0.14);border-radius:9px;padding:3px;gap:2px">
                <div id="btn-violao" onclick="selectInstrument('violao')" style="padding:6px 14px;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer;background:#f6f4f1;color:#1d3028;transition: all 0.2s;">Violão</div>
                <div id="btn-teclado" onclick="selectInstrument('teclado')" style="padding:6px 14px;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer;background:transparent;color:#ccdbcd;transition: all 0.2s;">Teclado</div>
            </div>
        </div>

        <!-- Grid para Violão -->
        <div class="chord-grid" id="violao-diagrams"></div>

        <!-- Grid para Teclado (Oculto inicialmente) -->
        <div class="chord-grid" id="teclado-diagrams" style="display:none;"></div>
    </div>

    <!-- Botão de Download de PDF -->
    <button onclick="downloadPdf()" style="width:100%;background:#f6f4f1;color:#1d3028;border:none;border-radius:11px;padding:14px;font-size:14.5px;font-weight:700;cursor:pointer; transition: opacity 0.2s;">
        Baixar PDF (tom <span id="btn-tone-label"><?php echo $song['tone']; ?></span>)
    </button>
</div>

<script>
    // Dicionários carregados dinamicamente do banco de dados MySQL
    const DIAGRAMAS_VIOLAO = <?php echo json_encode($diagramasViolao); ?>;
    const DIAGRAMAS_TECLADO = <?php echo json_encode($diagramasTeclado); ?>;

    // Escala cromática para transposição
    const CHROMATIC = ['C','C#','D','D#','E','F','F#','G','G#','A','A#','B'];
    const FLATS = {'Db':'C#', 'Eb':'D#', 'Gb':'F#', 'Ab':'G#', 'Bb':'A#'};

    const ORIGINAL_CIFRA = <?php echo json_encode($song['cifra']); ?>;
    let originalTone = "<?php echo $song['tone']; ?>";
    
    // Normaliza o tom inicial removendo indicações de menores ou de nona
    let originalToneClean = originalTone.replace('9','').replace('m','').replace('7','').trim();
    let originalToneIndex = CHROMATIC.indexOf(FLATS[originalToneClean] || originalToneClean);
    if (originalToneIndex === -1) originalToneIndex = 4; // fallback para E

    let currentToneIndex = originalToneIndex;
    let activeInstrument = 'violao';

    function normalizarNota(nota) {
        return FLATS[nota] || nota;
    }

    // Transpõe um acorde mantendo sufixos e tratando baixos (Ex: C#m7/F#)
    function transporAcorde(acorde, semitons) {
        const regex = /^([A-G](?:#|b)?)([^/]*)(?:\/([A-G](?:#|b)?))?$/;
        const match = acorde.match(regex);
        if (!match) return acorde;
        
        let base = match[1];
        let sufixo = match[2];
        let baixo = match[3];
        
        let baseNorm = normalizarNota(base);
        let idxBase = CHROMATIC.indexOf(baseNorm);
        if (idxBase !== -1) {
            let novoIdxBase = (idxBase + semitons + 12) % 12;
            base = CHROMATIC[novoIdxBase];
        }
        
        if (baixo) {
            let baixoNorm = normalizarNota(baixo);
            let idxBaixo = CHROMATIC.indexOf(baixoNorm);
            if (idxBaixo !== -1) {
                let novoIdxBaixo = (idxBaixo + semitons + 12) % 12;
                baixo = '/' + CHROMATIC[novoIdxBaixo];
            } else {
                baixo = '/' + baixo;
            }
        } else {
            baixo = '';
        }
        
        return base + sufixo + baixo;
    }

    function escapeHtml(text) {
        return text
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Renderiza a cifra com acordes transpostos e gera as tags necessárias
    function renderCifra() {
        let diff = currentToneIndex - originalToneIndex;
        let lines = ORIGINAL_CIFRA.split('\n');
        
        let processed = lines.map(line => {
            if (line.trim() === '' || line.trim().startsWith('<span')) {
                return line;
            }
            if (line.trim().startsWith('[')) {
                let sectionName = line.trim().replace('[', '').replace(']', '');
                return `<span class="cifra-section-tag">${sectionName}</span>`;
            }
            
            // Regex para capturar acordes
            const regexAcorde = /\b[A-G](?:#|b)?(?:m|M|maj|min|sus|dim|aug|add|2|4|5|6|7|9)*(?:\/[A-G](?:#|b)?)?\b/g;
            
            // Verifica se a linha consiste quase que integralmente de acordes e espaços
            let temp = line.replace(regexAcorde, '').replace(/\s+/g, '');
            if (temp.length === 0) {
                // É uma linha de acordes
                return line.replace(regexAcorde, (match) => {
                    let trans = transporAcorde(match, diff);
                    return `<b>${trans}</b>`;
                });
            }
            
            return escapeHtml(line);
        });
        
        document.getElementById('cifra-text').innerHTML = processed.join('\n');
        renderDiagrams();
    }

    // Gera os diagramas de acorde com base nas abas selecionadas
    function renderDiagrams() {
        let diff = currentToneIndex - originalToneIndex;
        const acordesUsados = new Set();
        const regexAcorde = /\b[A-G](?:#|b)?(?:m|M|maj|min|sus|dim|aug|add|2|4|5|6|7|9)*(?:\/[A-G](?:#|b)?)?\b/g;
        
        // Identifica acordes na cifra
        let lines = ORIGINAL_CIFRA.split('\n');
        lines.forEach(line => {
            let temp = line.replace(regexAcorde, '').replace(/\s+/g, '');
            if (temp.length === 0) {
                let matches = line.match(regexAcorde);
                if (matches) {
                    matches.forEach(m => {
                        acordesUsados.add(transporAcorde(m, diff));
                    });
                }
            }
        });
        
        const listaAcordes = Array.from(acordesUsados);
        
        // Renderiza abas
        let violaoHtml = '';
        listaAcordes.forEach(ac => {
            violaoHtml += renderAcordeViolaoBox(ac);
        });
        document.getElementById('violao-diagrams').innerHTML = violaoHtml || '<div style="grid-column: 1/-1; text-align:center; color:#ccdbcd; font-size: 13px;">Nenhum acorde identificado.</div>';
        
        let tecladoHtml = '';
        listaAcordes.forEach(ac => {
            tecladoHtml += renderAcordeTecladoBox(ac);
        });
        document.getElementById('teclado-diagrams').innerHTML = tecladoHtml || '<div style="grid-column: 1/-1; text-align:center; color:#ccdbcd; font-size: 13px;">Nenhum acorde identificado.</div>';
    }

    // Gera o HTML do card de acorde de violão
    function renderAcordeViolaoBox(acorde) {
        // Remove sufixo numérico/baixo complexo para consultar no dicionário de sementes abertas
        // (Ex: E7 ou Em7 pode cair no mockup padrão E ou Em)
        let lookupChord = acorde.replace('9','').replace('7','');
        if (acorde.includes('/')) {
            lookupChord = acorde.split('/')[0];
        }
        
        let posicoes = DIAGRAMAS_VIOLAO[lookupChord];
        
        let content = `
            <div class="chord-box">
                <div style="font-family:'JetBrains Mono',monospace;font-size:13px;font-weight:700;color:#f6f4f1">${acorde}</div>
        `;
        
        if (!posicoes) {
            content += `
                <div style="font-size:11px;color:#CA3328;text-align:center;margin: 22px 0; font-weight: 700;">Diagrama não cadastrado</div>
            </div>`;
            return content;
        }
        
        content += `
            <div class="guitar-fretboard">
                <div class="guitar-nut"></div>
                <div class="guitar-string" style="left: 0%;"></div>
                <div class="guitar-string" style="left: 20%;"></div>
                <div class="guitar-string" style="left: 40%;"></div>
                <div class="guitar-string" style="left: 60%;"></div>
                <div class="guitar-string" style="left: 80%;"></div>
                <div class="guitar-string" style="left: 100%;"></div>

                <div class="guitar-fret-line" style="top: 30px;"></div>
                <div class="guitar-fret-line" style="top: 50px;"></div>
                <div class="guitar-fret-line" style="top: 70px;"></div>
                <div class="guitar-fret-line" style="top: 90px;"></div>
        `;
        
        // Desenha marcações
        for (let c = 0; c < 6; c++) {
            let char = posicoes[c];
            let xPos = c * 20;
            
            if (char === 'x' || char === 'X') {
                content += `<div style="position:absolute;left:${xPos}%;top:0px;transform:translate(-50%,-50%);font-size:11px;color:#ccdbcd;font-weight:700">×</div>`;
            } else if (char === '0') {
                content += `<div style="position:absolute;left:${xPos}%;top:0px;transform:translate(-50%,-50%);font-size:10px;color:#ccdbcd;font-weight:700">○</div>`;
            } else {
                let casa = parseInt(char);
                let yPos = 20 + (casa - 1) * 20;
                content += `<div class="guitar-dot" style="left:${xPos}%;top:${yPos}px;"></div>`;
            }
        }
        
        content += `
            </div>
        </div>`;
        return content;
    }

    // Gera o HTML do card de acorde de teclado
    function renderAcordeTecladoBox(acorde) {
        let lookupChord = acorde.replace('9','').replace('7','');
        if (acorde.includes('/')) {
            lookupChord = acorde.split('/')[0];
        }
        
        let posicoes = DIAGRAMAS_TECLADO[lookupChord];
        
        let content = `
            <div class="chord-box" style="min-width: 140px;">
                <div style="font-family:'JetBrains Mono',monospace;font-size:13px;font-weight:700;color:#f6f4f1">${acorde}</div>
        `;
        
        if (!posicoes) {
            content += `
                <div style="font-size:11px;color:#CA3328;text-align:center;margin: 22px 0; font-weight: 700;">Diagrama não cadastrado</div>
            </div>`;
            return content;
        }
        
        const notas = posicoes.split('-');
        
        // Mapeamento de oitava simples do C ao B
        const brancasMap = {'C': 0, 'D': 1, 'E': 2, 'F': 3, 'G': 4, 'A': 5, 'B': 6};
        const pretasMap = {'C#': 0, 'Db': 0, 'D#': 1, 'Eb': 1, 'F#': 2, 'Gb': 2, 'G#': 3, 'Ab': 3, 'A#': 4, 'Bb': 4};
        
        let brancasAtivas = Array(7).fill(false);
        let pretasAtivas = Array(5).fill(false);
        
        notas.forEach(n => {
            let nt = n.trim();
            if (brancasMap[nt] !== undefined) brancasAtivas[brancasMap[nt]] = true;
            else if (pretasMap[nt] !== undefined) pretasAtivas[pretasMap[nt]] = true;
        });
        
        content += `
            <div style="position:relative;width:110px;height:55px;margin-top:10px;background:#2e4e41;border-radius:4px;overflow:hidden;border:1px solid #1d3028">
                <div style="display:flex;width:100%;height:100%">
        `;
        
        for (let w = 0; w < 7; w++) {
            let bg = brancasAtivas[w] ? '#CA3328' : '#f6f4f1';
            let borderRight = w < 6 ? '1px solid #1d3028' : 'none';
            content += `<div style="flex:1;border-right:${borderRight};background:${bg};"></div>`;
        }
        
        content += `
                </div>
        `;
        
        const lefts = [14, 28, 56, 70, 84];
        for (let b = 0; b < 5; b++) {
            let bg = pretasAtivas[b] ? '#CA3328' : '#10201a';
            content += `<div style="position:absolute;top:0;width:10px;height:35px;left:${lefts[b]}%;background:${bg};border-radius:0 0 2px 2px;"></div>`;
        }
        
        content += `
            </div>
        </div>`;
        return content;
    }

    // Altera o tom
    function transpose(dir) {
        currentToneIndex = (currentToneIndex + dir + 12) % 12;
        let newTone = CHROMATIC[currentToneIndex];
        
        if (originalTone.includes('m')) newTone += 'm';
        if (originalTone.includes('9')) newTone += '9';
        
        document.getElementById('current-tone').innerText = newTone;
        document.getElementById('btn-tone-label').innerText = newTone;
        
        renderCifra();
    }

    // Controle do Capotraste
    let capoOn = false;
    let capoFret = 1;

    function toggleCapo() {
        capoOn = !capoOn;
        const capoSwitch = document.getElementById('capo-switch');
        const capoBox = document.getElementById('capo-val-box');
        
        if (capoOn) {
            capoSwitch.classList.add('active');
            capoBox.style.display = 'flex';
            updateCapoLabel();
        } else {
            capoSwitch.classList.remove('active');
            capoBox.style.display = 'none';
        }
    }

    function adjustCapo(dir) {
        capoFret = Math.max(1, Math.min(7, capoFret + dir));
        updateCapoLabel();
    }

    function updateCapoLabel() {
        document.getElementById('capo-label').innerText = capoFret + "ª casa";
    }

    // Controle de Abas de Instrumento (Violão vs Teclado)
    function selectInstrument(inst) {
        activeInstrument = inst;
        const violaoDiv = document.getElementById('violao-diagrams');
        const tecladoDiv = document.getElementById('teclado-diagrams');
        const btnViolao = document.getElementById('btn-violao');
        const btnTeclado = document.getElementById('btn-teclado');

        if (inst === 'violao') {
            violaoDiv.style.display = 'grid';
            tecladoDiv.style.display = 'none';
            btnViolao.style.background = '#f6f4f1';
            btnViolao.style.color = '#1d3028';
            btnTeclado.style.background = 'transparent';
            btnTeclado.style.color = '#ccdbcd';
        } else {
            violaoDiv.style.display = 'none';
            tecladoDiv.style.display = 'grid';
            btnTeclado.style.background = '#f6f4f1';
            btnTeclado.style.color = '#1d3028';
            btnViolao.style.background = 'transparent';
            btnViolao.style.color = '#ccdbcd';
        }
    }

    function downloadPdf() {
        const tone = document.getElementById('current-tone').innerText;
        alert("PDF gerado no tom " + tone + " ✓");
    }

    // Inicialização da Cifra
    renderCifra();
</script>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
