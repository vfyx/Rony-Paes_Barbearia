# Sistema da Barbearia (PHP + Tailwind + JavaScript)

Site responsivo com agendamento online e painel de gestão.

## O que tem
**Site do cliente**
- Página inicial com serviços/preços, equipe, horários, mapa, Instagram e botão de WhatsApp
- Agendamento em 4 passos: serviço → barbeiro → dia/horário → nome e WhatsApp
- Só mostra horários realmente livres (respeita expediente, almoço, folgas e outros agendamentos)
- Proteção contra dois clientes pegarem o mesmo horário
- Botão "Adicionar ao Google Agenda" e link para o cliente cancelar sozinho

**Painel (`/admin`)** — usuário `admin`, senha `barbearia123` (troque no `config.php`!)
- Painel: faturamento do dia/mês, ticket médio, comissão de cada barbeiro, Pix/cartão/dinheiro, serviços mais feitos
- Agenda por dia e por barbeiro: concluir (com forma de pagamento), faltou, cancelar, encaixe manual
- Lembrete no WhatsApp com 1 clique (mensagem pronta)
- Clientes: histórico, quanto gastou, faltas, preferências, e filtro de **clientes sumidos** com botão "Chamar de volta"
- Serviços e equipe: preços, duração, comissão, dias/horários de trabalho, almoço e folgas

## Como rodar com Docker (recomendado)
Precisa só do [Docker Desktop](https://www.docker.com/products/docker-desktop/) instalado.
```bash
cd barbearia
cp .env.example .env        # (opcional) troque as senhas aqui
docker compose up -d
```
| O quê | Endereço |
|---|---|
| Site | http://localhost:8080 |
| Painel | http://localhost:8080/admin |
| phpMyAdmin (ver o banco) | http://localhost:8081 — usuário `barbearia`, senha `barbearia123` |
| MySQL direto (DBeaver, Workbench) | `localhost:3306`, banco `barbearia` |

O que sobe:
- **db**: MySQL 8.4. Na primeira vez ele roda `docker/mysql/init.sql`, que cria as tabelas e os dados de exemplo. Os dados ficam salvos no volume `db_data`.
- **app**: PHP 8.3 + Apache com o site e o painel. A pasta do projeto é espelhada no container, então você edita os arquivos e só dá F5.
- **lembretes**: roda `cron/lembretes.php` a cada 15 minutos.
- **phpmyadmin**: interface web pra ver e editar o banco.

Comandos úteis:
```bash
docker compose logs -f app       # ver erros do site
docker compose down              # parar (os dados continuam salvos)
docker compose down -v           # parar e APAGAR o banco (recria do zero no próximo up)
docker compose exec db mysqldump -u root -proot123 barbearia > backup.sql   # backup
```
> O `init.sql` só roda quando o banco está vazio. Se mudar a estrutura depois, use `docker compose down -v` (apaga os dados) ou aplique o ALTER TABLE pelo phpMyAdmin.

## Como publicar
- **Servidor com Docker (VPS):** o mesmo `docker compose up -d`. Troque as senhas no `.env` e coloque um proxy com HTTPS na frente (Caddy, Nginx Proxy Manager ou Traefik).
- **Hospedagem PHP comum** (Hostinger, HostGator, Locaweb...): crie um banco MySQL no painel da hospedagem, importe `docker/mysql/init.sql` pelo phpMyAdmin, preencha a seção `banco` do `config.php` e envie os arquivos por FTP.
- Em ambos: preencha `url_site` no `config.php` com o endereço final. Os `.htaccess` já bloqueiam o acesso a configurações e arquivos do Docker.

## Personalizar
Tudo no `config.php`: nome, slogan, WhatsApp, endereço, logo, foto de capa, **cores** e horários.
Serviços e barbeiros são editados pelo painel.

Para trocar a senha do painel:
```bash
php -r 'echo password_hash("SUA_SENHA_NOVA", PASSWORD_DEFAULT);'
```
e cole o resultado em `admin_senha_hash`.

## Lembretes automáticos no WhatsApp (opcional)
Sem API, o painel abre o WhatsApp com a mensagem pronta (grátis).
Para envio automático, configure `whatsapp_api` no `config.php` com um destes provedores:
- **Evolution API** (gratuita, você hospeda) — `provedor => 'evolution'`
- **Z-API** (paga, fácil) — `provedor => 'zapi'`
- **WhatsApp Cloud API** oficial da Meta — `provedor => 'cloud'` (para mensagens fora da janela de 24h a Meta exige templates aprovados)

E agende o cron no servidor:
```
*/15 * * * * php /caminho/barbearia/cron/lembretes.php   (no Docker isso já roda sozinho)
```

## Estrutura
```
index.php           página inicial
agendar.php         fluxo de agendamento (JS em assets/agendar.js)
cancelar.php        cliente vê/cancela o horário pelo link
api/horarios.php    horários livres (JSON)
api/agendar.php     cria o agendamento (JSON)
admin/              painel
cron/lembretes.php  lembretes automáticos
includes/           banco, funções e layout
config.php          configurações
docker/mysql/       estrutura do banco (init.sql)
docker-compose.yml  MySQL + site + lembretes + phpMyAdmin
Dockerfile          imagem do PHP/Apache
```

## Próximos passos sugeridos
- Clube de assinatura mensal (cobrança recorrente via Mercado Pago ou Asaas)
- Cartão fidelidade (a cada X cortes, 1 grátis)
- Pagamento antecipado por Pix no agendamento
- Vários usuários no painel (cada barbeiro vê só a própria agenda)
- Compilar o Tailwind com o CLI para o site carregar mais rápido
