<?php
// ============================================================
// db.php — a única ligação à BD que existe em todo o projecto
// usa singleton estático para não abrir uma PDO nova em cada
// getDB() — basta chamar getDB() em qualquer sítio e pronto
// ============================================================

// lê de secrets.php (local) ou de variáveis de ambiente (produção)
// secrets.php é carregado em config.php que é sempre incluído antes deste ficheiro
define('DB_HOST', _env('SECRET_DB_HOST', 'DB_HOST', 'localhost'));
define('DB_NAME', _env('SECRET_DB_NAME', 'DB_NAME', 'hexcore'));
define('DB_USER', _env('SECRET_DB_USER', 'DB_USER', 'root'));
define('DB_PASS', _env('SECRET_DB_PASS', 'DB_PASS', ''));
define('DB_CHARSET', 'utf8mb4'); // utf8mb4 para suportar emojis e caracteres especiais

function getDB(): PDO {
    static $pdo = null; // static = só cria uma vez durante todo o request

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // erros viram excepções (não silenciosos)
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // fetchAll() devolve arrays associativos por defeito
            PDO::ATTR_EMULATE_PREPARES   => false,                   // prepared statements REAIS no MySQL (mais seguro)
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // nunca mostrar o erro real ao utilizador — só logar
            error_log('DB Error: ' . $e->getMessage());
            die(json_encode(['error' => 'Erro de ligação à base de dados.']));
        }
    }
    return $pdo;
}
