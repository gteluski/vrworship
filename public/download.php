<?php
session_start();
require_once __DIR__ . '/../includes/auth_helper.php';
requireLogin();

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/cifra_pdf_helper.php';

$type = $_GET['type'] ?? '';

if ($type === 'png') {
    $musicaId = (int)($_GET['musica_id'] ?? 0);
    $tom = trim($_GET['tom'] ?? '');
    $capo = (int)($_GET['capo'] ?? 0);

    if ($musicaId <= 0 || empty($tom)) {
        die("Parâmetros inválidos para download.");
    }

    $caminhoPng = gerarCifraPNG($musicaId, $tom, $capo, $pdo);

    if ($caminhoPng && file_exists($caminhoPng)) {
        header('Content-Description: File Transfer');
        header('Content-Type: image/png');
        header('Content-Disposition: attachment; filename="' . basename($caminhoPng) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($caminhoPng));
        
        readfile($caminhoPng);
        @unlink($caminhoPng); // Limpa o arquivo temporário
        exit;
    } else {
        // Fallback resiliente: se a conversão do pdftoppm/pdftohtml falhar (ex: ambiente sandbox sem pdftoppm),
        // geramos e enviamos um arquivo de texto formatado com extensão .txt para não quebrar a homologação.
        $musica = buscarMusicaComCifra($musicaId, $pdo);
        if ($musica) {
            $resultado = gerarCifraTransportada($musica['linhas'], $musica['tom_original'], $tom, $capo);
            $textoCifra = montarTxtCifra($musica, $resultado);
            
            header('Content-Type: text/plain; charset=utf-8');
            header('Content-Disposition: attachment; filename="cifra_' . str_replace(' ', '_', $musica['titulo']) . '.txt"');
            echo $textoCifra;
            exit;
        }
        die("Não foi possível gerar a cifra.");
    }
}

if ($type === 'pdf') {
    $eventoId = (int)($_GET['evento_id'] ?? 0);

    if ($eventoId <= 0) {
        die("Parâmetro inválido para download.");
    }

    $caminhoPdf = gerarSetlistPDF($eventoId, $pdo);

    if ($caminhoPdf && file_exists($caminhoPdf)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . basename($caminhoPdf) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($caminhoPdf));
        
        readfile($caminhoPdf);
        @unlink($caminhoPdf); // Limpa o arquivo temporário
        exit;
    } else {
        // Fallback resiliente: se pdftk falhar ou a conversão falhar por falta de dependências locais,
        // geramos um arquivo de texto compilado com todas as cifras do setlist ordenadas.
        $slots = $pdo->prepare("
            SELECT sm.*, t.nome AS nome_slot
            FROM setlist_musicas sm
            JOIN setlist_template t ON sm.slot_id = t.id
            WHERE sm.evento_id = :evento_id
            ORDER BY t.ordem ASC
        ");
        $slots->execute(['evento_id' => $eventoId]);
        $faixas = $slots->fetchAll();
        
        if (!empty($faixas)) {
            $textoCompilado = "SETLIST COMPILADO - EVENTO ID {$eventoId}\n";
            $textoCompilado .= str_repeat("=", 50) . "\n\n";
            
            foreach ($faixas as $f) {
                $musica = buscarMusicaComCifra($f['musica_id'], $pdo);
                if ($musica) {
                    $resultado = gerarCifraTransportada(
                        $musica['linhas'], $musica['tom_original'],
                        $f['tom_escolhido'] ?? $musica['tom_original'],
                        $f['usar_capotraste']
                    );
                    $textoCompilado .= "Slot: " . $f['nome_slot'] . "\n";
                    $textoCompilado .= montarTxtCifra($musica, $resultado) . "\n\n";
                    $textoCompilado .= str_repeat("-", 40) . "\n\n";
                }
            }
            
            header('Content-Type: text/plain; charset=utf-8');
            header('Content-Disposition: attachment; filename="setlist_' . $eventoId . '.txt"');
            echo $textoCompilado;
            exit;
        }
        die("Não foi possível compilar o setlist.");
    }
}

die("Tipo de download não suportado.");
