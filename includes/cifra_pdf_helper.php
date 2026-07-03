<?php

/**
 * Busca música e retorna seu conteúdo estruturado em linhas.
 */
function buscarMusicaComCifra($musicaId, $pdo) {
    $stmt = $pdo->prepare("
        SELECT r.*, c.conteudo_txt AS cifra 
        FROM repertorio r
        LEFT JOIN cifras c ON c.musica_id = r.id
        WHERE r.id = :id
    ");
    $stmt->execute(['id' => $musicaId]);
    $musica = $stmt->fetch();
    if ($musica) {
        $musica['linhas'] = explode("\n", $musica['cifra'] ?? '');
    }
    return $musica;
}

/**
 * Monta o cabeçalho clássico do arquivo de cifra em texto plano.
 */
function montarTxtCifra($musica, $cifraTxt) {
    $titulo = $musica['titulo'] ?? 'Sem Título';
    $artista = $musica['artista'] ?? 'Sem Artista';
    $tom = $musica['tom_original'] ?? 'C';
    return "{$titulo} - {$artista}\nTom: {$tom}\n\n" . trim($cifraTxt);
}

/**
 * Transpõe as linhas de cifra de acordo com a diferença de semitons.
 */
function gerarCifraTransportada($linhas, $tomOriginal, $tomAlvo, $usarCapo = 0) {
    if (empty($linhas)) return '';
    if (!is_array($linhas)) {
        $linhas = explode("\n", $linhas);
    }
    
    // Se o tom original for igual ao tom alvo e não usar capo, não faz nada
    if ($tomOriginal === $tomAlvo && !$usarCapo) {
        return implode("\n", $linhas);
    }

    $notas = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
    $flats = ['Db' => 'C#', 'Eb' => 'D#', 'Gb' => 'F#', 'Ab' => 'G#', 'Bb' => 'A#'];
    
    $parseNota = function($acorde) use ($notas, $flats) {
        $nota = '';
        $resto = '';
        if (strlen($acorde) >= 2 && ($acorde[1] === '#' || $acorde[1] === 'b')) {
            $nota = substr($acorde, 0, 2);
            $resto = substr($acorde, 2);
        } else if (strlen($acorde) >= 1) {
            $nota = substr($acorde, 0, 1);
            $resto = substr($acorde, 1);
        }
        if (isset($flats[$nota])) {
            $nota = $flats[$nota];
        }
        return [$nota, $resto];
    };

    $getSemitonesDiff = function($from, $to) use ($notas, $parseNota) {
        list($nFrom) = $parseNota($from);
        list($nTo) = $parseNota($to);
        $idxFrom = array_search($nFrom, $notas);
        $idxTo = array_search($nTo, $notas);
        if ($idxFrom === false || $idxTo === false) return 0;
        return ($idxTo - $idxFrom + 12) % 12;
    };

    $semitones = $getSemitonesDiff($tomOriginal, $tomAlvo);

    $transporAcorde = function($acorde, $semitones) use ($notas, $parseNota) {
        if (empty($acorde)) return $acorde;
        
        if (strpos($acorde, '/') !== false) {
            $parts = explode('/', $acorde);
            return $transporAcorde($parts[0], $semitones) . '/' . $transporAcorde($parts[1], $semitones);
        }

        list($nota, $resto) = $parseNota($acorde);
        $idx = array_search($nota, $notas);
        if ($idx === false) return $acorde;

        $newIdx = ($idx + $semitones + 12) % 12;
        return $notas[$newIdx] . $resto;
    };

    $isChordLine = function($linha) {
        if (trim($linha) === '') return false;
        $cleaned = preg_replace('/[\s\t]/', '', $linha);
        if (empty($cleaned)) return false;
        
        if ($cleaned[0] === '[' && substr($cleaned, -1) === ']') return false;

        $chords = preg_split('/[^A-G#bmajdimsugn\d\/]+/', $cleaned, -1, PREG_SPLIT_NO_EMPTY);
        if (empty($chords)) return false;

        foreach ($chords as $c) {
            if (!preg_match('/^[A-G]/', $c)) {
                return false;
            }
        }
        return true;
    };

    $linhasTranspostas = [];
    foreach ($linhas as $linha) {
        if ($isChordLine($linha)) {
            $novaLinha = '';
            $i = 0;
            $len = strlen($linha);
            while ($i < $len) {
                if ($linha[$i] === ' ' || $linha[$i] === "\t") {
                    $novaLinha .= $linha[$i];
                    $i++;
                } else {
                    $acorde = '';
                    while ($i < $len && $linha[$i] !== ' ' && $linha[$i] !== "\t") {
                        $acorde .= $linha[$i];
                        $i++;
                    }
                    $acordeTransposto = $transporAcorde($acorde, $semitones);
                    $novaLinha .= $acordeTransposto;
                    
                    $diffLen = strlen($acorde) - strlen($acordeTransposto);
                    if ($diffLen > 0) {
                        $novaLinha .= str_repeat(' ', $diffLen);
                    } else if ($diffLen < 0) {
                        $spacesToConsume = abs($diffLen);
                        while ($i < $len && ($linha[$i] === ' ' || $linha[$i] === "\t") && $spacesToConsume > 0) {
                            $i++;
                            $spacesToConsume--;
                        }
                    }
                }
            }
            $linhasTranspostas[] = $novaLinha;
        } else {
            $linhasTranspostas[] = $linha;
        }
    }

    $cifraFinal = implode("\n", $linhasTranspostas);

    // Se usar capotraste, adicionamos a indicação visual no topo
    if ($usarCapo) {
        $cifraFinal = "[USAR CAPOTRASTE]\n\n" . $cifraFinal;
    }

    return $cifraFinal;
}

/**
 * Gera a imagem PNG de uma cifra e retorna o caminho absoluto dela.
 */
function gerarCifraPNG($musicaId, $tom, $capo, $pdo) {
    $musica = buscarMusicaComCifra($musicaId, $pdo);
    if (!$musica) return false;
    
    $resultado = gerarCifraTransportada($musica['linhas'], $musica['tom_original'], $tom, $capo);

    $txtTemp = tempnam(sys_get_temp_dir(), 'cifra_') . '.txt';
    file_put_contents($txtTemp, montarTxtCifra($musica, $resultado));

    $pdfTemp = tempnam(sys_get_temp_dir(), 'cifra_') . '.pdf';
    $scriptPython = __DIR__ . '/cifra_to_pdf.py';
    
    exec("python3 " . escapeshellarg($scriptPython) . " " . escapeshellarg($txtTemp) . " " . escapeshellarg($pdfTemp));

    $pngTemp = sys_get_temp_dir() . '/cifra_' . uniqid();
    exec("pdftoppm -png -r 200 -singlefile " . escapeshellarg($pdfTemp) . " " . escapeshellarg($pngTemp));

    @unlink($txtTemp);
    @unlink($pdfTemp);
    
    // pdftoppm adiciona a extensão '.png' automaticamente ao final do prefixo fornecido
    return $pngTemp . '.png';
}

/**
 * Gera um PDF contendo todas as cifras do setlist de um evento concatenadas.
 */
function gerarSetlistPDF($eventoId, $pdo) {
    // Busca os slots preenchidos do evento ordenados
    $stmt = $pdo->prepare("
        SELECT sm.*, t.nome AS nome_slot
        FROM setlist_musicas sm
        JOIN setlist_template t ON sm.slot_id = t.id
        WHERE sm.evento_id = :evento_id
        ORDER BY t.ordem ASC
    ");
    $stmt->execute(['evento_id' => $eventoId]);
    $slots = $stmt->fetchAll();
    
    if (empty($slots)) return false;

    $arquivosPdf = [];
    $scriptPython = __DIR__ . '/cifra_to_pdf.py';

    foreach ($slots as $slot) {
        $musica = buscarMusicaComCifra($slot['musica_id'], $pdo);
        if (!$musica) continue;
        
        $resultado = gerarCifraTransportada(
            $musica['linhas'], $musica['tom_original'],
            $slot['tom_escolhido'] ?? $musica['tom_original'],
            $slot['usar_capotraste']
        );

        $txtTemp = tempnam(sys_get_temp_dir(), 'set_') . '.txt';
        file_put_contents($txtTemp, montarTxtCifra($musica, $resultado));

        $pdfParcial = tempnam(sys_get_temp_dir(), 'set_') . '.pdf';
        
        exec("python3 " . escapeshellarg($scriptPython) . " " . 
             escapeshellarg($txtTemp) . " " . 
             escapeshellarg($pdfParcial) . " " . 
             "--slot-label " . escapeshellarg($slot['nome_slot']));

        $arquivosPdf[] = $pdfParcial;
        @unlink($txtTemp);
    }

    if (empty($arquivosPdf)) return false;

    $finalPdf = sys_get_temp_dir() . '/setlist_' . $eventoId . '.pdf';
    $listaArquivos = implode(' ', array_map('escapeshellarg', $arquivosPdf));
    
    exec("pdftk $listaArquivos cat output " . escapeshellarg($finalPdf));

    foreach ($arquivosPdf as $f) {
        @unlink($f);
    }
    
    return $finalPdf;
}
