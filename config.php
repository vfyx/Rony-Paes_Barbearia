<?php
/**
 * CONFIGURAÇÃO DA BARBEARIA
 * Edite este arquivo para trocar nome, contatos, cores e integrações.
 */
return [
    // ---------- Identidade ----------
    'nome'        => 'Rony Paes Barbearia',
    'slogan'      => 'Estilo, precisão e respeito pela tradição.',
    'instagram'   => 'ronypaesbarbearia',
    'whatsapp'    => '5513982303725',          // DDI + DDD + número, só dígitos (ex: 5511999998888)
    'whatsapp_mensagem' => 'Olá, Rony! 👋 Vim pelo site da barbearia e queria tirar uma dúvida:', // texto que já vem escrito ao clicar no WhatsApp do site
    'endereco'    => 'Av. Rui Barbosa, 1292A - Satélite, Itanhaém - SP',
    'desde'       => 2012,                      // ano de fundação (selo "Desde 2012" no site)
    'logo'        => 'assets/logo.svg',       // arquivo do logo (se não existir, o site mostra o nome em texto)
    'foto_hero'   => 'assets/barbearia.jpg',      // foto de fundo do topo do site (se o arquivo não existir, usa uma foto genérica)

    // Cores (hex). Troque para as cores do Instagram/logo da barbearia.
    'cor_primaria' => '#E8AF2D', // dourado (o mesmo do logo)
    'cor_fundo'    => '#0B0B0B', // preto
    'cor_card'     => '#161616',

    // Horário exibido no site (o horário real de agenda é por barbeiro, no painel)
    'horario_texto' => [
        'Segunda a Sexta' => '09:00 – 20:00',
        'Sábado'          => '08:00 – 18:00',
        'Domingo'         => 'Fechado',
    ],

    // Endereço público do site (usado nos links enviados pelo WhatsApp). Ex: 'https://ronypaes.com.br'
    'url_site' => '',

    // ---------- Banco de dados (MySQL) ----------
    // No Docker isso é ignorado: os dados vêm do docker-compose.yml / .env.
    // Use esta seção ao publicar numa hospedagem comum.
    'banco' => [
        'host'    => '127.0.0.1',
        'porta'   => '3306',
        'nome'    => 'barbearia',
        'usuario' => 'barbearia',
        'senha'   => '',
    ],

    // ---------- Agenda ----------
    'timezone'          => 'America/Sao_Paulo',
    'intervalo_slots'   => 30,   // minutos entre opções de horário
    'dias_antecedencia' => 30,   // até quantos dias no futuro o cliente pode agendar
    'antecedencia_min'  => 60,   // minutos mínimos antes do horário para aceitar agendamento
    'dias_cliente_sumido' => 45, // painel destaca clientes sem vir há X dias

    // ---------- Painel admin ----------
    'admin_usuario' => 'admin',
    // Senha padrão: barbearia123  -> TROQUE! Gere um hash com: php -r 'echo password_hash("nova", PASSWORD_DEFAULT);'
    'admin_senha_hash' => '$2y$10$mabZs/VkY/44l.oT3KvroOi2IkqJF3j2zwE89P8DtVnYMiXbY6Zcu',

    // ---------- Google Agenda (opcional) ----------
    // Passo a passo em GOOGLE-AGENDA.md. Depois de ligar, coloque o ID da agenda de cada barbeiro em Painel > Equipe.
    'google_agenda' => [
        'ativo'       => false,
        'credenciais' => __DIR__ . '/credenciais/google.json', // arquivo JSON da conta de serviço
        'bloquear_pelo_google' => true, // compromissos marcados direto no Google bloqueiam o horário no site
    ],

    // ---------- WhatsApp API (opcional) ----------
    // Sem API: o painel mostra botões que abrem o WhatsApp com a mensagem pronta (wa.me).
    // Com API (ex: Evolution API, Z-API, ou WhatsApp Cloud API) os lembretes saem sozinhos via cron.
    'whatsapp_api' => [
        'ativo'    => false,
        'provedor' => 'evolution', // 'evolution' | 'zapi' | 'cloud'
        'url'      => '',          // evolution: https://sua-evolution.com  | zapi: https://api.z-api.io/instances/ID/token/TOKEN
        'instancia'=> '',          // evolution: nome da instância | cloud: phone_number_id
        'token'    => '',          // evolution: apikey | zapi: client-token | cloud: access token
    ],
];
