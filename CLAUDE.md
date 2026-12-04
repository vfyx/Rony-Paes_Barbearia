# Contexto do projeto — Sistema da Barbearia Rony Paes

Este arquivo passa o contexto para o Claude Code. Ele foi criado a partir de uma conversa no claude.ai.

## O que é
Site responsivo + sistema de agendamento e gestão para a barbearia **Rony Paes Barbearia** (Instagram: @ronypaesbarbearia).
O dono do projeto fala português (Brasil). Responda sempre em português.

## Stack (escolha do usuário)
- **PHP 8.3** puro (sem framework), **Tailwind CSS via CDN**, **JavaScript puro**
- **MySQL 8.4** rodando em **Docker** (docker-compose com: `db`, `app` PHP+Apache, `lembretes`, `phpmyadmin`)
- Ambiente do usuário: **Windows + Docker Desktop**. A pasta do projeto é montada no container `app`, então editar arquivos reflete na hora.
- Portas: site 8080, phpMyAdmin 8081, MySQL 3306. O usuário já tem outro container (`etec-hub-db`, Postgres) na porta 5432.

## Estrutura
- `index.php`: página inicial (serviços, equipe, contato, mapa)
- `agendar.php` + `assets/agendar.js`: agendamento em 4 passos (serviço → barbeiro → dia/hora → dados)
- `cancelar.php`: o cliente cancela pelo link com token
- `api/horarios.php`, `api/agendar.php`: APIs JSON
- `admin/`: painel (login, dashboard com faturamento e comissões, agenda, clientes com filtro "sumidos", serviços, equipe com folgas)
- `cron/lembretes.php`: lembretes via API de WhatsApp (Evolution, Z-API ou Cloud API), roda no container `lembretes`
- `includes/`: `db.php` (PDO MySQL via env), `functions.php` (helpers, cálculo de horários livres, WhatsApp), layout
- `config.php`: nome, cores, contatos, senha do admin (hash), API do WhatsApp
- `docker/mysql/init.sql`: estrutura do banco + dados de exemplo (roda só com o volume vazio)
- `docker/mysql/migracoes/`: ALTER TABLE para bancos que já existem (um arquivo por mudança)
- `includes/google_agenda.php`: integração com o Google Agenda via conta de serviço (sem biblioteca; JWT com openssl + curl). `google_sincronizar($id)` deve ser chamada depois de qualquer mudança num agendamento. Credencial em `credenciais/google.json` (bloqueada por .htaccess). Passo a passo em `GOOGLE-AGENDA.md`.
- `destaques.php` + `admin/destaques.php`: galeria "antes e depois" (tabela `destaques`, fotos em `uploads/destaques/`, que só serve imagens). O painel reduz as fotos no navegador antes de enviar (o PHP não tem GD).
- Tabela `configuracoes` (`ajuste()` / `salvar_ajuste()`): valores mudados pelo painel. A senha trocada em `admin/conta.php` fica lá e vale mais que a do config.php (`admin_senha_hash()`).
- Painel: `admin/novidades.php` + `assets/painel.js` avisam agendamento novo a cada 30 s; fotos da equipe e dos destaques usam `salvar_imagem()` (pasta `uploads/`).
- Agendamentos têm `confirmado` (o dono aprova no painel; o horário já fica bloqueado desde a reserva).

## Decisões e convenções
- Nomes de variáveis, funções e tabelas em português.
- Toda escrita usa CSRF (`csrf_campo()` / `csrf_validar()`); a saída HTML passa por `e()`.
- Reserva dupla é evitada com transação + `SELECT ... FOR UPDATE` nos barbeiros.
- Telefones são salvos como `55DDDNUMERO` (`normalizar_telefone`).
- Login do painel: `admin` / `barbearia123` (hash no config.php; trocar antes de produção).

## Pendências
- **Identidade visual:** não foi possível acessar o Instagram. As cores atuais (preto #0B0B0B + dourado #C9A24B), o WhatsApp e o endereço são provisórios. O usuário vai mandar o logo, as cores e os contatos reais.
- A versão MySQL/Docker foi escrita sem poder rodar no ambiente original. Validar com `docker compose up -d` e `docker compose logs -f app`.
- Ideias para depois: clube de assinatura (Mercado Pago/Asaas), cartão fidelidade, Pix antecipado, um login por barbeiro, compilar o Tailwind.
- Mudanças na estrutura do banco: criar um ALTER TABLE para quem já tem dados (não depender só do init.sql).
