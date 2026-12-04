-- Galeria "antes e depois" (para bancos que já existem).
-- Rodar uma vez:
--   Get-Content docker/mysql/migracoes/2026-12-04-destaques.sql -Raw | docker exec -i barbearia-db mysql -uroot -proot123 barbearia
CREATE TABLE IF NOT EXISTS destaques (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barbeiro_id INT NULL,
    titulo VARCHAR(120) NOT NULL DEFAULT '',
    foto_antes VARCHAR(255) NOT NULL,
    foto_depois VARCHAR(255) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ativo (ativo, criado_em),
    CONSTRAINT fk_de_barbeiro FOREIGN KEY (barbeiro_id) REFERENCES barbeiros(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
