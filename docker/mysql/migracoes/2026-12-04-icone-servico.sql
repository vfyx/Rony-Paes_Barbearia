-- Ícone de cada serviço no site ('' = automático, pelo nome do serviço).
-- Rodar uma vez:
--   Get-Content docker/mysql/migracoes/2026-12-04-icone-servico.sql -Raw | docker exec -i barbearia-db mysql -uroot -proot123 barbearia
ALTER TABLE servicos
    ADD COLUMN icone VARCHAR(20) NOT NULL DEFAULT '' AFTER descricao;
