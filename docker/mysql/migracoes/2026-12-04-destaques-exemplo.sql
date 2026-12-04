-- Fotos genéricas de exemplo para o carrossel de destaques (troque pelo painel em Destaques > Editar).
-- Rodar uma vez:
--   docker cp docker/mysql/migracoes/2026-12-04-destaques-exemplo.sql barbearia-db:/tmp/x.sql
--   docker exec barbearia-db sh -c "mysql -uroot -proot123 --default-character-set=utf8mb4 barbearia < /tmp/x.sql"
SET NAMES utf8mb4;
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
