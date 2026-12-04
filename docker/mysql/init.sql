-- Estrutura do banco da barbearia (MySQL 8)
-- Executado automaticamente pelo container do MySQL na PRIMEIRA vez que ele sobe.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS barbeiros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(80) NOT NULL,
    foto VARCHAR(255) NOT NULL DEFAULT '',
    especialidade VARCHAR(120) NOT NULL DEFAULT '',
    comissao DECIMAL(5,2) NOT NULL DEFAULT 50,
    dias VARCHAR(20) NOT NULL DEFAULT '1,2,3,4,5,6',   -- 0=dom ... 6=sáb
    inicio CHAR(5) NOT NULL DEFAULT '09:00',
    fim CHAR(5) NOT NULL DEFAULT '19:00',
    almoco_inicio CHAR(5) NULL DEFAULT '12:00',
    almoco_fim CHAR(5) NULL DEFAULT '13:00',
    google_agenda_id VARCHAR(255) NOT NULL DEFAULT '',  -- ID da agenda Google do barbeiro (geralmente o Gmail dele)
    ordem INT NOT NULL DEFAULT 0,                        -- ordem no site (menor primeiro)
    ativo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS servicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(80) NOT NULL,
    descricao VARCHAR(255) NOT NULL DEFAULT '',
    icone VARCHAR(20) NOT NULL DEFAULT '',  -- ícone no site ('' = automático pelo nome)
    preco DECIMAL(10,2) NOT NULL,
    duracao INT NOT NULL,                              -- minutos
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    ordem INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(80) NOT NULL,
    telefone VARCHAR(20) NOT NULL,
    observacoes VARCHAR(255) NOT NULL DEFAULT '',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_telefone (telefone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agendamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    barbeiro_id INT NOT NULL,
    servico_id INT NOT NULL,
    inicio DATETIME NOT NULL,
    fim DATETIME NOT NULL,
    status ENUM('agendado','concluido','cancelado','falta') NOT NULL DEFAULT 'agendado',
    preco DECIMAL(10,2) NOT NULL,
    pagamento ENUM('pix','cartao','dinheiro') NULL DEFAULT NULL,
    token CHAR(24) NOT NULL,
    lembrete_enviado TINYINT(1) NOT NULL DEFAULT 0,
    confirmado TINYINT(1) NOT NULL DEFAULT 0,          -- 1 = o dono aprovou o horário no painel
    google_evento_id VARCHAR(255) NULL DEFAULT NULL,   -- evento criado no Google Agenda
    google_evento_agenda VARCHAR(255) NULL DEFAULT NULL, -- em qual agenda esse evento está
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_token (token),
    KEY idx_barbeiro_inicio (barbeiro_id, inicio),
    KEY idx_status_inicio (status, inicio),
    CONSTRAINT fk_ag_cliente  FOREIGN KEY (cliente_id)  REFERENCES clientes(id),
    CONSTRAINT fk_ag_barbeiro FOREIGN KEY (barbeiro_id) REFERENCES barbeiros(id),
    CONSTRAINT fk_ag_servico  FOREIGN KEY (servico_id)  REFERENCES servicos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bloqueios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barbeiro_id INT NOT NULL,
    data DATE NOT NULL,
    motivo VARCHAR(120) NOT NULL DEFAULT '',
    KEY idx_barbeiro_data (barbeiro_id, data),
    CONSTRAINT fk_bl_barbeiro FOREIGN KEY (barbeiro_id) REFERENCES barbeiros(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Configurações alteradas pelo painel (senha do admin, avisos etc.)
CREATE TABLE IF NOT EXISTS configuracoes (
    chave VARCHAR(50) PRIMARY KEY,
    valor TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Galeria "antes e depois" (fotos ficam em uploads/destaques/)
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

-- Dados iniciais (edite pelo painel)
INSERT INTO servicos (nome, descricao, preco, duracao, ordem) VALUES
    ('Corte', 'Corte na máquina e tesoura, finalizado com produto.', 45, 30, 1),
    ('Barba', 'Barba com toalha quente e navalha.', 35, 30, 2),
    ('Corte + Barba', 'O combo completo.', 70, 60, 3),
    ('Sobrancelha', 'Alinhamento na navalha.', 15, 15, 4),
    ('Pigmentação', 'Disfarça falhas no cabelo ou barba.', 30, 30, 5);

INSERT INTO barbeiros (nome, especialidade, comissao) VALUES
    ('Rony Paes', 'Degradê e navalhado', 100),
    ('Barbeiro 2', 'Barba e acabamento', 50);

-- Destaques de exemplo (fotos genéricas; troque pelo painel em Destaques > Editar)
INSERT INTO destaques (titulo, foto_antes, foto_depois) VALUES
    ('Degradê na máquina e tesoura',
     'https://images.unsplash.com/photo-1590540179852-2110a54f813a?auto=format&fit=crop&w=800&h=1000&q=70',
     'https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?auto=format&fit=crop&w=800&h=1000&q=70'),
    ('Corte texturizado',
     'https://images.unsplash.com/photo-1567894340315-735d7c361db0?auto=format&fit=crop&w=800&h=1000&q=70',
     'https://images.unsplash.com/photo-1622286342621-4bd786c2447c?auto=format&fit=crop&w=800&h=1000&q=70'),
    ('Barba com toalha quente e navalha',
     'https://images.unsplash.com/photo-1532710093739-9470acff878f?auto=format&fit=crop&w=800&h=1000&q=70',
     'https://images.unsplash.com/photo-1596728325488-58c87691e9af?auto=format&fit=crop&w=800&h=1000&q=70'),
    ('Corte + barba alinhada',
     'https://images.unsplash.com/photo-1622287162716-f311baa1a2b8?auto=format&fit=crop&w=800&h=1000&q=70',
     'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?auto=format&fit=crop&w=800&h=1000&q=70');
