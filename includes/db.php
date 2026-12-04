<?php
/**
 * Conexão com o MySQL.
 * Os dados de acesso vêm das variáveis de ambiente (definidas no docker-compose.yml / .env).
 * Fora do Docker, preencha a seção 'banco' do config.php.
 * A estrutura das tabelas está em docker/mysql/init.sql.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    $cfg = config('banco') ?? [];
    $host = getenv('DB_HOST') ?: ($cfg['host'] ?? '127.0.0.1');
    $porta = getenv('DB_PORT') ?: ($cfg['porta'] ?? '3306');
    $nome = getenv('DB_NAME') ?: ($cfg['nome'] ?? 'barbearia');
    $usuario = getenv('DB_USER') ?: ($cfg['usuario'] ?? 'barbearia');
    $senha = getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($cfg['senha'] ?? '');

    $dsn = "mysql:host=$host;port=$porta;dbname=$nome;charset=utf8mb4";
    $opcoes = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    // O MySQL pode demorar alguns segundos para ficar pronto quando o Docker sobe
    $tentativas = 0;
    while (true) {
        try {
            $pdo = new PDO($dsn, $usuario, $senha, $opcoes);
            break;
        } catch (PDOException $e) {
            if (++$tentativas >= 5) {
                http_response_code(503);
                error_log('Erro ao conectar no banco: ' . $e->getMessage());
                exit('Banco de dados indisponível no momento. Tente novamente em instantes.');
            }
            sleep(2);
        }
    }

    // Fuso horário da sessão igual ao do PHP (NOW(), CURDATE() etc.)
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    return $pdo;
}
