-- Adiciona a confirmação de agendamentos pelo painel (para bancos que já existem).
-- Rodar uma vez:
--   Get-Content docker/mysql/migracoes/2026-12-04-confirmado.sql -Raw | docker exec -i barbearia-db mysql -uroot -proot123 barbearia
ALTER TABLE agendamentos
    ADD COLUMN confirmado TINYINT(1) NOT NULL DEFAULT 0 AFTER lembrete_enviado;

-- O que já foi atendido conta como confirmado.
UPDATE agendamentos SET confirmado = 1 WHERE status IN ('concluido', 'falta');
