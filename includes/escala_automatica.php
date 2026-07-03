<?php

/**
 * Gera os eventos recorrentes de um determinado mês e ano.
 *
 * @param int $ano
 * @param int $mes
 * @return array Lista de eventos com data, local, horario e tipo
 */
function gerarEventosDoMes($ano, $mes) {
    $eventos = [];
    $domingos = [];
    $quartas = [];

    $totalDias = (int) date('t', mktime(0,0,0,$mes,1,$ano));
    for ($dia = 1; $dia <= $totalDias; $dia++) {
        $diaSemana = (int) date('N', mktime(0,0,0,$mes,$dia,$ano));
        if ($diaSemana === 7) $domingos[] = $dia;
        if ($diaSemana === 3) $quartas[] = $dia;
    }

    foreach ($domingos as $index => $dia) {
        $data = sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
        if ($index === 0) {
            $eventos[] = ['data' => $data, 'local' => 'Bem-te-vi', 'horario' => '10:00', 'tipo' => 'Culto + Santa Ceia'];
            $eventos[] = ['data' => $data, 'local' => 'Vitória Régia', 'horario' => '19:00', 'tipo' => 'Culto + Santa Ceia'];
        } else {
            $eventos[] = ['data' => $data, 'local' => 'Vitória Régia', 'horario' => '19:00', 'tipo' => 'Culto'];
        }
    }

    if (!empty($quartas)) {
        $ultimaQuarta = end($quartas);
        $data = sprintf('%04d-%02d-%02d', $ano, $mes, $ultimaQuarta);
        $eventos[] = ['data' => $data, 'local' => 'Igreja', 'horario' => null, 'tipo' => 'Sala de Oração'];
    }

    return $eventos;
}
