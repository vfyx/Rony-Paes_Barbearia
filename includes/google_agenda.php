<?php
/**
 * Integração com o Google Agenda (API v3) usando uma "conta de serviço" do Google Cloud.
 * Sem bibliotecas externas: o token é gerado com openssl e as chamadas usam curl.
 *
 * - google_sincronizar($id): cria / atualiza / apaga o evento de um agendamento na agenda do barbeiro.
 * - google_ocupado($barbeiro, $data): compromissos do Google que bloqueiam horários no site.
 *
 * Se a integração estiver desligada, sem credencial ou o Google falhar, o site continua
 * funcionando normalmente (o erro vai para o log do PHP).
 */

function google_config(): array
{
    return (config('google_agenda') ?? []) + ['ativo' => false, 'credenciais' => '', 'bloquear_pelo_google' => true];
}

/** Lê o JSON da conta de serviço. Retorna null se a integração estiver desligada ou o arquivo faltar. */
function google_credencial(): ?array
{
    static $cred = false;
    if ($cred !== false) return $cred;
    $cfg = google_config();
    $cred = null;
    if (!$cfg['ativo']) return null;
    if (!is_file($cfg['credenciais'])) {
        error_log('[google] arquivo de credencial não encontrado: ' . $cfg['credenciais']);
        return null;
    }
    $json = json_decode((string)file_get_contents($cfg['credenciais']), true);
    if (empty($json['client_email']) || empty($json['private_key'])) {
        error_log('[google] credencial inválida (faltam client_email/private_key)');
        return null;
    }
    return $cred = $json;
}

function google_ativo(): bool { return google_credencial() !== null; }

/** E-mail da conta de serviço (é com ele que cada barbeiro compartilha a agenda). */
function google_email_servico(): ?string { return google_credencial()['client_email'] ?? null; }

function google_b64url(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

/** Token de acesso (fica em cache num arquivo temporário até perto de expirar). */
function google_token(): ?string
{
    $cred = google_credencial();
    if (!$cred) return null;

    $cache = sys_get_temp_dir() . '/google_token_' . md5($cred['client_email']) . '.json';
    $salvo = is_file($cache) ? json_decode((string)file_get_contents($cache), true) : null;
    if (!empty($salvo['token']) && ($salvo['expira'] ?? 0) > time() + 60) return $salvo['token'];

    $agora = time();
    $cabecalho = google_b64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $dados = google_b64url(json_encode([
        'iss'   => $cred['client_email'],
        'scope' => 'https://www.googleapis.com/auth/calendar',
        'aud'   => 'https://oauth2.googleapis.com/token',
        'iat'   => $agora,
        'exp'   => $agora + 3600,
    ]));
    if (!openssl_sign("$cabecalho.$dados", $assinatura, $cred['private_key'], OPENSSL_ALGO_SHA256)) {
        error_log('[google] não foi possível assinar o token (private_key inválida?)');
        return null;
    }
    [$status, $resp] = google_http('POST', 'https://oauth2.googleapis.com/token', [
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion'  => "$cabecalho.$dados." . google_b64url($assinatura),
    ], null, true);
    if ($status !== 200 || empty($resp['access_token'])) {
        error_log('[google] falha ao obter token: ' . json_encode($resp));
        return null;
    }
    @file_put_contents($cache, json_encode(['token' => $resp['access_token'], 'expira' => $agora + (int)$resp['expires_in']]), LOCK_EX);
    return $resp['access_token'];
}

/** Requisição HTTP. Retorna [status, corpo decodificado]. */
function google_http(string $metodo, string $url, ?array $corpo = null, ?string $token = null, bool $form = false): array
{
    $ch = curl_init($url);
    $cab = [];
    if ($token) $cab[] = "Authorization: Bearer $token";
    if ($corpo !== null) {
        if ($form) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($corpo));
        } else {
            $cab[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($corpo));
        }
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $metodo,
        CURLOPT_HTTPHEADER     => $cab,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 8,
    ]);
    $resp = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($resp === false) error_log('[google] erro de conexão: ' . curl_error($ch));
    curl_close($ch);
    return [$status, $resp ? json_decode($resp, true) : null];
}

/** Chamada autenticada à API do Google Agenda. */
function google_api(string $metodo, string $caminho, ?array $corpo = null): array
{
    $token = google_token();
    if (!$token) return [0, null];
    return google_http($metodo, 'https://www.googleapis.com/calendar/v3' . $caminho, $corpo, $token);
}

/** Verifica se a conta de serviço consegue acessar a agenda. Retorna [ok, mensagem]. */
function google_testar_agenda(string $agendaId): array
{
    if (!google_ativo()) return [false, 'A integração está desligada ou o arquivo de credencial não foi encontrado (veja config.php).'];
    if (!google_token()) return [false, 'Não foi possível entrar no Google com a credencial. Confira o arquivo JSON.'];
    [$st, $r] = google_api('GET', '/calendars/' . rawurlencode($agendaId));
    if ($st === 200) {
        // Também precisa poder criar eventos (permissão "Fazer alterações nos eventos"): cria e apaga um evento de teste
        $base = '/calendars/' . rawurlencode($agendaId) . '/events';
        [$st2, $ev] = google_api('POST', $base, [
            'summary' => 'Teste da barbearia (pode apagar)',
            'start' => ['date' => date('Y-m-d', strtotime('+1 day'))], 'end' => ['date' => date('Y-m-d', strtotime('+2 days'))],
            'transparency' => 'transparent',
        ]);
        if ($st2 !== 200) {
            return [false, 'A agenda foi encontrada, mas não deixou criar eventos. No compartilhamento, dê a permissão "Fazer alterações nos eventos" para ' . google_email_servico() . '.'];
        }
        google_api('DELETE', $base . '/' . rawurlencode($ev['id']));
        return [true, 'Conectado à agenda "' . ($r['summary'] ?? $agendaId) . '". Os agendamentos vão aparecer nela.'];
    }
    if ($st === 404) return [false, 'Agenda não encontrada. Confira o ID e se ela foi compartilhada com ' . google_email_servico() . '.'];
    return [false, 'O Google respondeu com erro ' . $st . ': ' . ($r['error']['message'] ?? 'sem detalhes')];
}

/**
 * Deixa o Google Agenda igual ao agendamento:
 * agendado/concluído -> evento existe (criado ou atualizado); cancelado/falta -> evento apagado.
 * Pode ser chamada quantas vezes quiser depois de qualquer mudança.
 */
function google_sincronizar(int $agendamentoId): void
{
    if (!google_ativo()) return;
    try {
        $pdo = db();
        $st = $pdo->prepare('SELECT a.*, c.nome cliente_nome, c.telefone, c.observacoes, s.nome servico_nome,
                b.nome barbeiro_nome, b.google_agenda_id
            FROM agendamentos a JOIN clientes c ON c.id=a.cliente_id JOIN servicos s ON s.id=a.servico_id
            JOIN barbeiros b ON b.id=a.barbeiro_id WHERE a.id=?');
        $st->execute([$agendamentoId]);
        $a = $st->fetch();
        if (!$a) return;

        $deveExistir = in_array($a['status'], ['agendado', 'concluido'], true) && $a['google_agenda_id'] !== '';
        $agendaAtual = $a['google_evento_agenda'] ?: null;
        $eventoAtual = $a['google_evento_id'] ?: null;

        // Evento em outra agenda (barbeiro trocou de agenda) ou que não deve mais existir -> apaga
        if ($eventoAtual && (!$deveExistir || $agendaAtual !== $a['google_agenda_id'])) {
            [$s] = google_api('DELETE', '/calendars/' . rawurlencode($agendaAtual) . '/events/' . rawurlencode($eventoAtual));
            if (in_array($s, [200, 204, 404, 410], true)) {
                $pdo->prepare('UPDATE agendamentos SET google_evento_id=NULL, google_evento_agenda=NULL WHERE id=?')->execute([$a['id']]);
                $eventoAtual = null;
            } else {
                error_log("[google] não apagou o evento do agendamento {$a['id']} (HTTP $s)");
                return;
            }
        }
        if (!$deveExistir) return;

        $tz = config('timezone');
        $pendente = $a['status'] === 'agendado' && !$a['confirmado'];
        $evento = [
            'summary'     => ($pendente ? '⏳ ' : '✂ ') . $a['servico_nome'] . ' – ' . $a['cliente_nome'],
            'description' => "Cliente: {$a['cliente_nome']}\nWhatsApp: " . formatar_telefone($a['telefone'])
                . "\nServiço: {$a['servico_nome']} (" . dinheiro($a['preco']) . ")"
                . ($a['observacoes'] ? "\nPreferências: {$a['observacoes']}" : '')
                . ($pendente ? "\n\nAguardando confirmação no painel." : ''),
            'start'       => ['dateTime' => date('Y-m-d\TH:i:s', strtotime($a['inicio'])), 'timeZone' => $tz],
            'end'         => ['dateTime' => date('Y-m-d\TH:i:s', strtotime($a['fim'])), 'timeZone' => $tz],
            'colorId'     => $pendente ? '5' : '10', // amarelo = a confirmar, verde = confirmado
            'extendedProperties' => ['private' => ['barbearia_agendamento' => (string)$a['id']]],
        ];
        $base = '/calendars/' . rawurlencode($a['google_agenda_id']) . '/events';

        if ($eventoAtual) {
            [$s] = google_api('PATCH', $base . '/' . rawurlencode($eventoAtual), $evento);
            if ($s === 200) return;
            if (!in_array($s, [404, 410], true)) { error_log("[google] não atualizou o evento do agendamento {$a['id']} (HTTP $s)"); return; }
            // Evento foi apagado no Google: cria de novo
        }
        [$s, $r] = google_api('POST', $base, $evento);
        if ($s === 200 && !empty($r['id'])) {
            $pdo->prepare('UPDATE agendamentos SET google_evento_id=?, google_evento_agenda=? WHERE id=?')
                ->execute([$r['id'], $a['google_agenda_id'], $a['id']]);
        } else {
            error_log("[google] não criou o evento do agendamento {$a['id']} (HTTP $s): " . json_encode($r['error']['message'] ?? $r));
        }
    } catch (Throwable $ex) {
        error_log('[google] ' . $ex->getMessage());
    }
}

/**
 * Faixas ocupadas no Google Agenda do barbeiro num dia, em minutos desde 00:00: [[inicio, fim], ...].
 * Inclui compromissos pessoais (médico, folga marcada no celular etc.).
 */
function google_ocupado(array $barbeiro, string $data): array
{
    static $cache = [];
    if (!google_ativo() || !google_config()['bloquear_pelo_google'] || empty($barbeiro['google_agenda_id'])) return [];
    $chave = $barbeiro['google_agenda_id'] . "|$data";
    if (isset($cache[$chave])) return $cache[$chave];

    $diaIni = strtotime("$data 00:00:00");
    $diaFim = $diaIni + 86400;
    [$s, $r] = google_api('POST', '/freeBusy', [
        'timeMin'  => date('c', $diaIni),
        'timeMax'  => date('c', $diaFim),
        'timeZone' => config('timezone'),
        'items'    => [['id' => $barbeiro['google_agenda_id']]],
    ]);
    $faixas = [];
    if ($s === 200) {
        foreach ($r['calendars'][$barbeiro['google_agenda_id']]['busy'] ?? [] as $b) {
            $ini = max($diaIni, strtotime($b['start']));
            $fim = min($diaFim, strtotime($b['end']));
            if ($fim > $ini) $faixas[] = [intdiv($ini - $diaIni, 60), intdiv($fim - $diaIni, 60)];
        }
    } else {
        error_log("[google] freeBusy falhou para o barbeiro {$barbeiro['id']} (HTTP $s)");
    }
    return $cache[$chave] = $faixas;
}
