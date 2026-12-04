<?php
/**
 * Envia lembretes automáticos pelo WhatsApp (só funciona com 'whatsapp_api' ativo no config.php).
 * Agende no servidor para rodar a cada 15 minutos, por exemplo:
 *   * /15 * * * * php /caminho/para/barbearia/cron/lembretes.php
 * Envia para agendamentos que começam entre 2h e 3h a partir de agora (ajuste abaixo).
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Somente via linha de comando.'); }
require __DIR__ . '/../includes/functions.php';

const HORAS_ANTES = 2;

$de = date('Y-m-d H:i:s');
$ate = date('Y-m-d H:i:s', strtotime('+' . (HORAS_ANTES + 1) . ' hours'));

$st = db()->prepare("SELECT a.*, c.nome cliente_nome, c.telefone, s.nome servico_nome, b.nome barbeiro_nome
    FROM agendamentos a JOIN clientes c ON c.id=a.cliente_id JOIN servicos s ON s.id=a.servico_id JOIN barbeiros b ON b.id=a.barbeiro_id
    WHERE a.status='agendado' AND a.lembrete_enviado=0 AND a.inicio BETWEEN ? AND ?");
$st->execute([$de, $ate]);

$enviados = 0;
foreach ($st as $a) {
    if (enviar_whatsapp($a['telefone'], mensagem_lembrete($a))) {
        db()->prepare('UPDATE agendamentos SET lembrete_enviado=1 WHERE id=?')->execute([$a['id']]);
        $enviados++;
    }
}
echo date('d/m H:i') . " - lembretes enviados: $enviados\n";
