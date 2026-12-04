<?php
/**
 * GET /api/horarios.php?servico=1&barbeiro=2&data=2026-12-10
 * barbeiro=0 significa "qualquer barbeiro".
 * Resposta: { "horarios": [ { "hora": "09:00", "barbeiros": [1,2], "ocupado": false }, ... ] }
 */
require __DIR__ . '/../includes/functions.php';

$servico = (int)($_GET['servico'] ?? 0);
$barbeiro = (int)($_GET['barbeiro'] ?? 0);
$data = (string)($_GET['data'] ?? '');

if (!$servico || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
    json_resposta(['erro' => 'Parâmetros inválidos'], 422);
}

$ids = $barbeiro
    ? [$barbeiro]
    : db()->query('SELECT id FROM barbeiros WHERE ativo = 1')->fetchAll(PDO::FETCH_COLUMN);

$mapa = [];
foreach ($ids as $id) {
    foreach (horarios_do_dia((int)$id, $servico, $data) as $h => $livre) {
        $mapa[$h] ??= [];
        if ($livre) $mapa[$h][] = (int)$id;
    }
}
ksort($mapa);

// "ocupado": horário do expediente que já foi reservado (o site mostra em vermelho, sem clique)
$saida = [];
foreach ($mapa as $hora => $bs) $saida[] = ['hora' => $hora, 'barbeiros' => $bs, 'ocupado' => !$bs];
json_resposta(['horarios' => $saida]);
