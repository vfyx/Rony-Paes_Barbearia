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

/* ---------------- Identidade visual (inspirada no logo) ---------------- */

/** Separa o nome como no logo: "Rony Paes" (manuscrito) + "Barbearia" (letras espaçadas). */
function nome_partes(): array
{
    $nome = (string)config('nome');
    return preg_match('/^(.+?)\s+(barbearia)$/iu', $nome, $m) ? [$m[1], $m[2]] : [$nome, ''];
}

/** Texto em caixa alta espaçada entre duas linhas douradas, como o "——— BARBEARIA ———" do logo. */
function divisor(string $texto, bool $centro = false): string
{
    $linha = '<span class="h-px shrink bg-ouro/80 ' . ($centro ? 'w-10 sm:w-16 min-w-3' : 'w-8 shrink-0') . '"></span>';
    return '<div class="flex items-center gap-3 text-ouro ' . ($centro ? 'justify-center' : '') . '">' . $linha
        . '<span class="font-marca text-[11px] sm:text-xs font-semibold uppercase tracking-[0.45em] pl-[0.45em] whitespace-nowrap">' . e($texto) . '</span>'
        . $linha . '</div>';
}

/** Título de seção: divisor + título manuscrito. */
function titulo_secao(string $rotulo, string $titulo, string $tag = 'h2', bool $centro = false, string $tamanho = 'text-5xl md:text-6xl'): string
{
    return divisor($rotulo, $centro)
        . "<$tag class=\"font-script $tamanho text-white mt-3 leading-tight " . ($centro ? 'text-center' : '') . '">' . e($titulo) . "</$tag>";
}

/** Ícones do logo: 'navalha' e 'poste' (poste de barbeiro). Herdam a cor do texto (currentColor). */
function icone(string $nome, string $classe = 'h-5 w-auto'): string
{
    if ($nome === 'poste') {
        $listras = '';
        for ($y = -6; $y < 24; $y += 5) $listras .= "M0 " . ($y + 6) . " L6 $y L6 " . ($y + 2.5) . " L0 " . ($y + 8.5) . "Z ";
        return '<svg viewBox="0 0 12 30" class="' . $classe . '" aria-hidden="true">'
            . '<rect x="2" y="0" width="8" height="3.5" rx="1.75" fill="currentColor"/>'
            . '<rect x="3" y="4.5" width="6" height="21" rx="1" fill="none" stroke="currentColor" stroke-width="1"/>'
            . '<svg x="3" y="4.5" width="6" height="21"><path d="' . $listras . '" fill="currentColor"/></svg>'
            . '<rect x="2" y="26.5" width="8" height="3.5" rx="1.75" fill="currentColor"/></svg>';
    }
    // navalha aberta: lâmina reta + cabo inclinado com o pino
    return '<svg viewBox="0 0 40 20" class="' . $classe . '" aria-hidden="true" fill="currentColor">'
        . '<path d="M1 4.5h21l2.5 2.5v3.5H4.5L1 7.5z"/>'
        . '<path d="M23.5 8.2l2-1.6 13 9.6a2.2 2.2 0 0 1-2.6 3.5L23.2 10z"/>'
        . '<circle cx="25" cy="8.4" r="1.1" fill="#000"/><circle cx="35.6" cy="16.8" r="0.9" fill="#000"/></svg>';
}

/** Ícones de serviço (traço, 24x24, cor do texto). */
function icones_servico(): array
{
    return [
        'tesoura'     => 'Tesoura (corte)',
        'navalha'     => 'Navalha',
        'barba'       => 'Barba',
        'combo'       => 'Tesoura + navalha (combo)',
        'sobrancelha' => 'Sobrancelha',
        'pincel'      => 'Pincel (pigmentação)',
        'maquina'     => 'Máquina',
        'toalha'      => 'Toalha quente',
    ];
}

function icone_traco(string $nome, string $classe = 'h-6 w-6'): string
{
    $p = [
        'tesoura'     => '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M8.6 7.6 20 19M8.6 16.4 20 5"/>',
        'navalha'     => '<path d="M2.5 7.5h12l2 2V12H4.5l-2-2z"/><path d="m15.5 11 5.6 6.4a1.6 1.6 0 0 1-2.3 2.1L13 13.5"/>',
        'barba'       => '<path d="M4 4v5.5C4 15 7.6 20 12 20s8-5 8-10.5V4"/><path d="M7.5 11.5c1.5-1.3 3-1.3 4.5 0 1.5-1.3 3-1.3 4.5 0"/><path d="M10 15.5h4"/>',
        'sobrancelha' => '<path d="M3 8.5c3.5-3 14.5-3 18 0"/><path d="M2.5 15s3.5-4.5 9.5-4.5 9.5 4.5 9.5 4.5-3.5 4.5-9.5 4.5S2.5 15 2.5 15z"/><circle cx="12" cy="15" r="2.2"/>',
        'pincel'      => '<path d="m14.5 4.5 5 5"/><path d="M19.3 2.7a2.1 2.1 0 0 1 3 3L12.5 15.5l-3-3z"/><path d="M9.5 12.5c-2.6-.3-4.4 1.3-4.6 3.7-.1 1.6-1 2.8-2.9 3.3 4.3 1.9 9.6.8 10.5-4z"/>',
        'maquina'     => '<rect x="7" y="7" width="10" height="14.5" rx="3"/><path d="M6 2.5h12v4.5H6z"/><path d="M9 2.5V5M12 2.5V5M15 2.5V5M10 12h4"/>',
        'toalha'      => '<path d="M6 10h12v10H6z"/><path d="M4 10h16"/><path d="M9 6c0-1.5 1-1.5 1-3M12.5 6c0-1.5 1-1.5 1-3M16 6c0-1.5 1-1.5 1-3"/>',
    ];
    if ($nome === 'combo') {
        return '<span class="flex items-center -space-x-1.5">' . icone_traco('tesoura', 'h-5 w-5') . icone_traco('navalha', 'h-5 w-5') . '</span>';
    }
    return '<svg viewBox="0 0 24 24" class="' . $classe . '" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($p[$nome] ?? $p['navalha']) . '</svg>';
}

/** Ícone de um serviço: o escolhido no painel ou, se "automático", deduzido pelo nome. */
function icone_servico(array $s): string
{
    $nome = $s['icone'] ?? '';
    if (!isset(icones_servico()[$nome])) {
        $n = mb_strtolower($s['nome']);
        $temCorte = str_contains($n, 'corte') || str_contains($n, 'cabelo');
        $temBarba = str_contains($n, 'barba');
        $nome = match (true) {
            $temCorte && $temBarba => 'combo',
            $temBarba => 'barba',
            str_contains($n, 'sobrancelha') => 'sobrancelha',
            str_contains($n, 'pigment') || str_contains($n, 'luzes') || str_contains($n, 'tint') || str_contains($n, 'platin') => 'pincel',
            str_contains($n, 'máquina') || str_contains($n, 'maquina') || str_contains($n, 'zero') => 'maquina',
            str_contains($n, 'toalha') || str_contains($n, 'hidrat') || str_contains($n, 'relax') => 'toalha',
            $temCorte => 'tesoura',
            default => 'navalha',
        };
    }
    return icone_traco($nome);
}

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

/* ---------------- Configurações salvas pelo painel (tabela configuracoes) ---------------- */

function ajuste(string $chave, ?string $padrao = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        try {
            $cache = db()->query('SELECT chave, valor FROM configuracoes')->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable $e) {
            $cache = []; // tabela ainda não criada: usa os padrões
        }
    }
    return $cache[$chave] ?? $padrao;
}

function salvar_ajuste(string $chave, string $valor): void
{
    db()->prepare('INSERT INTO configuracoes (chave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)')
        ->execute([$chave, $valor]);
}

/** Hash da senha do painel: a trocada pelo painel vale mais que a do config.php. */
function admin_senha_hash(): string { return ajuste('admin_senha_hash') ?? (string)config('admin_senha_hash'); }

/** A senha ainda é a padrão "barbearia123"? (o painel mostra um aviso) */
function admin_senha_padrao(): bool { return password_verify('barbearia123', admin_senha_hash()); }

/** Agendamentos futuros feitos pelo site que ainda não foram confirmados. */
function total_pendentes(): int
{
    return (int)db()->query("SELECT COUNT(*) FROM agendamentos WHERE status='agendado' AND confirmado=0 AND inicio >= NOW()")->fetchColumn();
}

/** Atendimentos que já terminaram e ninguém marcou como concluído ou falta. */
function total_sem_fechamento(): int
{
    return (int)db()->query("SELECT COUNT(*) FROM agendamentos WHERE status='agendado' AND fim < NOW()")->fetchColumn();
}

/** Número da bolinha vermelha do menu: tudo que precisa de uma ação no painel. */
function total_a_resolver(): int { return total_pendentes() + total_sem_fechamento(); }

/* ---------------- Fotos enviadas pelo painel ---------------- */

/** Valida e salva uma imagem em uploads/$subpasta. Retorna o caminho público ou null. */
function salvar_imagem(array $arq, string $subpasta): ?string
{
    if (($arq['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $arq['size'] > 8 * 1024 * 1024) return null;
    $tipos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($arq['tmp_name']);
    if (!isset($tipos[$mime]) || !getimagesize($arq['tmp_name'])) return null;
    $pasta = __DIR__ . "/../uploads/$subpasta";
    if (!is_dir($pasta)) mkdir($pasta, 0775, true);
    $nome = bin2hex(random_bytes(10)) . '.' . $tipos[$mime];
    return move_uploaded_file($arq['tmp_name'], "$pasta/$nome") ? "uploads/$subpasta/$nome" : null;
}

/** Apaga uma imagem enviada (links externos e caminhos fora de uploads/ são ignorados). */
function apagar_imagem(string $caminho): void
{
    $arquivo = __DIR__ . '/../' . $caminho;
    if (preg_match('#^uploads/[a-z]+/[a-f0-9]+\.(jpg|png|webp)$#', $caminho) && is_file($arquivo)) @unlink($arquivo);
}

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
