<?php

/**
 * Sincroniza as faixas de uma playlist do YouTube na tabela 'repertorio'.
 * Realiza upsert identificando o registro por 'video_id'.
 *
 * @param string $playlistId
 * @param string $apiKey
 * @param PDO $pdo
 * @return array Lista de músicas importadas
 * @throws Exception
 */
function syncPlaylist($playlistId, $apiKey, $pdo) {
    $url = "https://music.youtube.com/playlist?list=PLZtQGkklJo8c" . urlencode($playlistId) . "&key=" . urlencode($apiKey);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        $errorMsg = "API do YouTube retornou erro HTTP {$httpCode}.";
        if (!empty($response)) {
            $errData = json_decode($response, true);
            if (isset($errData['error']['message'])) {
                $errorMsg .= " Detalhes: " . $errData['error']['message'];
            }
        }
        throw new Exception($errorMsg);
    }

    $data = json_decode($response, true);
    if (empty($data['items'])) {
        throw new Exception("Nenhum item retornado pela API ou a playlist está vazia/privada.");
    }

    $importados = [];
    foreach ($data['items'] as $item) {
        $snippet = $item['snippet'];
        $rawTitle = $snippet['title'] ?? 'Sem título';
        $videoId = $snippet['resourceId']['videoId'] ?? '';
        $position = (int)($snippet['position'] ?? 0);

        if (empty($videoId)) continue;

        // Filtra títulos do YouTube comuns que tenham "Artista - Título"
        $artista = 'YouTube Import';
        $titulo = $rawTitle;
        if (strpos($rawTitle, ' - ') !== false) {
            $parts = explode(' - ', $rawTitle, 2);
            $artista = trim($parts[0]);
            $titulo = trim($parts[1]);
        }

        // Tenta buscar no banco de dados para decidir entre INSERT e UPDATE (Upsert manual)
        $checkStmt = $pdo->prepare("SELECT id FROM repertorio WHERE video_id = :video_id");
        $checkStmt->execute(['video_id' => $videoId]);
        $row = $checkStmt->fetch();

        if ($row) {
            $id = $row['id'];
            $updateStmt = $pdo->prepare("UPDATE repertorio SET titulo = :titulo, artista = :artista, posicao = :posicao WHERE id = :id");
            $updateStmt->execute([
                'titulo' => $titulo,
                'artista' => $artista,
                'posicao' => $position,
                'id' => $id
            ]);
        } else {
            // Insere como tom padrão C e bloco padrão 'exaltacao'
            $insertStmt = $pdo->prepare("INSERT INTO repertorio (titulo, artista, tom_original, video_id, duracao, bloco, posicao) VALUES (:titulo, :artista, 'C', :video_id, '5:00', 'exaltacao', :posicao)");
            $insertStmt->execute([
                'titulo' => $titulo,
                'artista' => $artista,
                'video_id' => $videoId,
                'posicao' => $position
            ]);
            $id = $pdo->lastInsertId();
        }

        $importados[] = [
            'id' => $id,
            'titulo' => $titulo,
            'artista' => $artista,
            'video_id' => $videoId
        ];
    }

    return $importados;
}
