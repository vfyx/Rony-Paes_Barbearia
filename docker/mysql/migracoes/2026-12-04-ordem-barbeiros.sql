-- Ordem de exibição dos barbeiros no site (menor aparece primeiro).
-- Rodar uma vez:
--   Get-Content docker/mysql/migracoes/2026-12-04-ordem-barbeiros.sql -Raw | docker exec -i barbearia-db mysql -uroot -proot123 barbearia
ALTER TABLE barbeiros
    ADD COLUMN ordem INT NOT NULL DEFAULT 0 AFTER google_agenda_id;
