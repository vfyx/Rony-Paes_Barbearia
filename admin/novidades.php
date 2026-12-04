<?php
/**
 * GET admin/novidades.php?desde=ID  (JSON, usado pelo painel a cada 30 s)
 * Resposta: { pendentes: 3, ultimo: 57, novos: [ {id, cliente, servico, barbeiro, quando}, ... ] }
 * "novos" = agendamentos feitos pelo site depois do ID informado.
 */
require __DIR__ . '/../includes/functions.php';
if (!admin_logado()) json_resposta(['erro' => 'Faça login novamente.'], 401);
session_write_close(); // não segura a sessão enquanto responde

$pdo = db();
$desde = max(0, (int)($_GET['desde'] ?? 0));
$st = $pdo->prepare("SELECT a.id, a.inicio, c.nome cliente, s.nome servico, b.nome barbeiro
    FROM agendamentos a JOIN clientes c ON c.id=a.cliente_id JOIN servicos s ON s.id=a.servico_id JOIN barbeiros b ON b.id=a.barbeiro_id
    WHERE a.id > ? AND a.confirmado = 0 AND a.status = 'agendado' ORDER BY a.id LIMIT 10");
$st->execute([$desde]);
$novos = array_map(fn($r) => [
    'id' => (int)$r['id'], 'cliente' => $r['cliente'], 'servico' => $r['servico'], 'barbeiro' => $r['barbeiro'],
    'quando' => date('d/m', strtotime($r['inicio'])) . ' às ' . substr($r['inicio'], 11, 5),
], $st->fetchAll());

json_resposta([
    'pendentes' => total_a_resolver(), // número da bolinha do menu
    'ultimo' => (int)$pdo->query('SELECT COALESCE(MAX(id),0) FROM agendamentos')->fetchColumn(),
    'novos' => $novos,
]);
