<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/google_agenda.php';

function config(?string $chave = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/../config.php';
        date_default_timezone_set($cfg['timezone']);
    }
    return $chave === null ? $cfg : ($cfg[$chave] ?? null);
}
config(); // aplica timezone

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ---------------- Utilidades ---------------- */

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function dinheiro($v): string { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }

/** Endereço de uma foto: links externos (fotos de exemplo) ficam como estão; arquivos enviados ganham o prefixo da pasta. */
function foto_url(string $caminho, string $prefixo = ''): string
{
    return preg_match('#^https?://#i', $caminho) ? $caminho : $prefixo . $caminho;
}

function so_digitos(string $s): string { return preg_replace('/\D+/', '', $s); }

/** Normaliza telefone brasileiro para 55DDDNUMERO. */
function normalizar_telefone(string $tel): string
{
    $d = so_digitos($tel);
    if (strlen($d) === 10 || strlen($d) === 11) $d = '55' . $d;
    return $d;
}

function formatar_telefone(string $tel): string
{
    $d = so_digitos($tel);
    if (str_starts_with($d, '55')) $d = substr($d, 2);
    if (strlen($d) === 11) return sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 5), substr($d, 7));
    if (strlen($d) === 10) return sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 4), substr($d, 6));
    return $tel;
}

function json_resposta($dados, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function dias_semana(): array
{
    return [0 => 'Dom', 1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb'];
}

function data_br(string $dataHora, bool $comHora = true): string
{
    $t = strtotime($dataHora);
    return $comHora ? date('d/m/Y \à\s H:i', $t) : date('d/m/Y', $t);
}

/* ---------------- Segurança ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_campo(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }

function csrf_validar(): void
{
    $t = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!hash_equals(csrf_token(), (string)$t)) {
        http_response_code(419);
        exit('Sessão expirada. Volte e recarregue a página.');
    }
}

function admin_logado(): bool { return !empty($_SESSION['admin']); }

function exigir_admin(): void
{
    if (!admin_logado()) { header('Location: login.php'); exit; }
}

/* ---------------- Agenda ---------------- */

function min_para_hora(int $m): string { return sprintf('%02d:%02d', intdiv($m, 60), $m % 60); }
function hora_para_min(string $h): int { [$a, $b] = array_map('intval', explode(':', $h)); return $a * 60 + $b; }

/**
 * Retorna os horários livres (HH:MM) de um barbeiro para um serviço numa data (Y-m-d).
 */
function horarios_livres(int $barbeiroId, int $servicoId, string $data): array
{
    $livres = [];
    foreach (horarios_do_dia($barbeiroId, $servicoId, $data) as $hora => $livre) {
        if ($livre) $livres[] = $hora;
    }
    return $livres;
}

/**
 * Todos os horários do expediente de um barbeiro numa data: ['HH:MM' => true (livre) | false (já agendado)].
 * Horários do almoço e os que já passaram não entram na lista.
 */
function horarios_do_dia(int $barbeiroId, int $servicoId, string $data): array
{
    $pdo = db();
    $barbeiro = $pdo->prepare('SELECT * FROM barbeiros WHERE id = ? AND ativo = 1');
    $barbeiro->execute([$barbeiroId]);
    $b = $barbeiro->fetch();
    $sv = $pdo->prepare('SELECT duracao FROM servicos WHERE id = ? AND ativo = 1');
    $sv->execute([$servicoId]);
    $duracao = (int)$sv->fetchColumn();
    if (!$b || !$duracao) return [];

    $ts = strtotime($data);
    if ($ts === false) return [];
    $hoje = strtotime(date('Y-m-d'));
    if ($ts < $hoje || $ts > strtotime('+' . config('dias_antecedencia') . ' days', $hoje)) return [];

    // Dia de trabalho?
    $diasTrabalho = array_map('intval', explode(',', $b['dias']));
    if (!in_array((int)date('w', $ts), $diasTrabalho, true)) return [];

    // Folga / bloqueio?
    $bl = $pdo->prepare('SELECT 1 FROM bloqueios WHERE barbeiro_id = ? AND data = ?');
    $bl->execute([$barbeiroId, $data]);
    if ($bl->fetchColumn()) return [];

    // Ocupações do dia
    $ag = $pdo->prepare("SELECT inicio, fim FROM agendamentos
        WHERE barbeiro_id = ? AND date(inicio) = ? AND status IN ('agendado','concluido')");
    $ag->execute([$barbeiroId, $data]);
    $agendados = [];
    foreach ($ag as $r) $agendados[] = [hora_para_min(substr($r['inicio'], 11, 5)), hora_para_min(substr($r['fim'], 11, 5))];
    // Compromissos marcados direto no Google Agenda do barbeiro também ocupam o horário
    array_push($agendados, ...google_ocupado($b, $data));
    $almoco = ($b['almoco_inicio'] && $b['almoco_fim'])
        ? [hora_para_min($b['almoco_inicio']), hora_para_min($b['almoco_fim'])] : null;
    $choca = function (int $m, array $faixas) use ($duracao): bool {
        foreach ($faixas as [$oi, $of]) {
            if ($m < $of && $m + $duracao > $oi) return true;
        }
        return false;
    };

    $inicio = hora_para_min($b['inicio']);
    $fim = hora_para_min($b['fim']);
    $passo = (int)config('intervalo_slots');

    // Não oferecer horários muito próximos de agora
    $limiteHoje = -1;
    if ($data === date('Y-m-d')) {
        $limiteHoje = (int)date('H') * 60 + (int)date('i') + (int)config('antecedencia_min');
    }

    $horarios = [];
    for ($m = $inicio; $m + $duracao <= $fim; $m += $passo) {
        if ($m < $limiteHoje) continue;
        if ($almoco && $choca($m, [$almoco])) continue;
        $horarios[min_para_hora($m)] = !$choca($m, $agendados);
    }
    return $horarios;
}

/* ---------------- WhatsApp ---------------- */

function link_whatsapp(string $telefone, string $mensagem = ''): string
{
    return 'https://wa.me/' . so_digitos($telefone) . ($mensagem ? '?text=' . rawurlencode($mensagem) : '');
}

function mensagem_lembrete(array $a): string
{
    $nome = explode(' ', trim($a['cliente_nome']))[0];
    return "Olá, {$nome}! Passando para lembrar do seu horário na " . config('nome') . ":\n\n"
        . "✂️ {$a['servico_nome']} com {$a['barbeiro_nome']}\n"
        . "📅 " . data_br($a['inicio']) . "\n\n"
        . "Se precisar desmarcar: " . url_base() . "/cancelar.php?t={$a['token']}";
}

function mensagem_sumido(array $c): string
{
    $nome = explode(' ', trim($c['nome']))[0];
    return "Fala, {$nome}! Sentimos sua falta aqui na " . config('nome') . " 💈\n"
        . "Bora dar aquele trato no visual? Agende em: " . url_base() . "/agendar.php";
}

function url_base(): string
{
    if (config('url_site')) return rtrim(config('url_site'), '/');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $dir = preg_replace('#/(admin|api|cron)$#', '', $dir);
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

/**
 * Envia mensagem pela API configurada. Retorna true se enviou.
 */
function enviar_whatsapp(string $telefone, string $mensagem): bool
{
    $api = config('whatsapp_api');
    if (empty($api['ativo'])) return false;
    $tel = so_digitos($telefone);

    switch ($api['provedor']) {
        case 'evolution':
            $url = rtrim($api['url'], '/') . '/message/sendText/' . rawurlencode($api['instancia']);
            $headers = ['Content-Type: application/json', 'apikey: ' . $api['token']];
            $body = ['number' => $tel, 'text' => $mensagem];
            break;
        case 'zapi':
            $url = rtrim($api['url'], '/') . '/send-text';
            $headers = ['Content-Type: application/json', 'Client-Token: ' . $api['token']];
            $body = ['phone' => $tel, 'message' => $mensagem];
            break;
        case 'cloud':
            $url = 'https://graph.facebook.com/v21.0/' . $api['instancia'] . '/messages';
            $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $api['token']];
            $body = ['messaging_product' => 'whatsapp', 'to' => $tel, 'type' => 'text', 'text' => ['body' => $mensagem]];
            break;
        default:
            return false;
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
    ]);
    curl_exec($ch);
    $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $codigo >= 200 && $codigo < 300;
}
