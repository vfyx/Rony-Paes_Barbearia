-- Configurações alteradas pelo painel (senha do admin, avisos etc.).
-- Rodar uma vez:
--   Get-Content docker/mysql/migracoes/2026-12-04-configuracoes.sql -Raw | docker exec -i barbearia-db mysql -uroot -proot123 barbearia
CREATE TABLE IF NOT EXISTS configuracoes (
    chave VARCHAR(50) PRIMARY KEY,
    valor TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
