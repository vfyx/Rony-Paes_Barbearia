-- Integração com o Google Agenda (para bancos que já existem).
-- Rodar uma vez:
--   Get-Content docker/mysql/migracoes/2026-12-04-google-agenda.sql -Raw | docker exec -i barbearia-db mysql -uroot -proot123 barbearia
ALTER TABLE barbeiros
    ADD COLUMN google_agenda_id VARCHAR(255) NOT NULL DEFAULT '' AFTER almoco_fim;

ALTER TABLE agendamentos
    ADD COLUMN google_evento_id VARCHAR(255) NULL DEFAULT NULL AFTER confirmado,
    ADD COLUMN google_evento_agenda VARCHAR(255) NULL DEFAULT NULL AFTER google_evento_id;
