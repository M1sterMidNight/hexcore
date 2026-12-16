<?php
// ============================================================
// models/User.php — modelo do utilizador
// métodos estáticos para as queries mais comuns sobre utilizadores
// os controllers chamam estes métodos em vez de escrever SQL directo
// ============================================================

class User {

    // encontra um utilizador pelo email — usado no login e no registo
    public static function findByEmail(string $email): ?array {
        $st = getDB()->prepare('SELECT * FROM utilizadores WHERE email = ? LIMIT 1');
        $st->execute([strtolower($email)]);
        return $st->fetch() ?: null;
    }

    // encontra pelo id — usado no currentUser() e em várias views
    public static function findById(int $id): ?array {
        $st = getDB()->prepare('SELECT * FROM utilizadores WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    // cria um novo utilizador com role cliente e devolve o id inserido
    public static function create(string $nome, string $email, string $passwordHash): int {
        $db = getDB();
        $db->prepare(
            'INSERT INTO utilizadores (nome, email, password_hash, role_id, ativo, email_verificado)
             VALUES (?, ?, ?, (SELECT id FROM roles WHERE slug = ?), 1, 1)'
        )->execute([$nome, strtolower($email), $passwordHash, ROLE_CLIENTE]);
        return (int)$db->lastInsertId();
    }

    // actualiza os campos editáveis do perfil público (não password, não role)
    public static function updateProfile(int $id, array $fields): void {
        $allowed = ['nome', 'morada', 'cidade', 'pais', 'contacto', 'imagem'];
        $set     = [];
        $params  = [];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $fields)) {
                $set[]    = "$f = ?";
                $params[] = $fields[$f];
            }
        }
        if (empty($set)) return;
        $params[] = $id;
        getDB()->prepare('UPDATE utilizadores SET ' . implode(', ', $set) . ' WHERE id = ?')
               ->execute($params);
    }

    // muda a password — recebe o hash bcrypt, nunca a password em texto
    public static function updatePassword(int $id, string $hash): void {
        $db = getDB();
        $db->prepare('UPDATE utilizadores SET password_hash = ?, login_tentativas = 0, bloqueado_ate = NULL WHERE id = ?')
           ->execute([$hash, $id]);
        self::apagarTokens($id, 'recuperacao');
    }

    // ---------- tokens enviados por email (tabela utilizador_tokens) ----------
    // $tipo: 'verificacao' (confirmar email) ou 'recuperacao' (nova password)

    // cria um token novo e invalida os anteriores do mesmo tipo; $minutos null = não expira
    public static function criarToken(int $id, string $tipo, ?int $minutos = null): string {
        self::apagarTokens($id, $tipo);
        $token = bin2hex(random_bytes(32)); // 64 caracteres hexadecimais
        getDB()->prepare(
            'INSERT INTO utilizador_tokens (user_id, tipo, token, expira) VALUES (?, ?, ?, NOW() + INTERVAL ? MINUTE)'
        )->execute([$id, $tipo, $token, $minutos]);
        return $token;
    }

    // devolve o id do dono do token, ou null se não existir ou já tiver expirado
    public static function idDoToken(string $token, string $tipo): ?int {
        $st = getDB()->prepare(
            'SELECT user_id FROM utilizador_tokens WHERE token = ? AND tipo = ? AND (expira IS NULL OR expira > NOW()) LIMIT 1'
        );
        $st->execute([$token, $tipo]);
        return (int)$st->fetchColumn() ?: null;
    }

    // true se já foi enviado um token deste tipo no último minuto
    public static function tokenRecente(int $id, string $tipo): bool {
        $st = getDB()->prepare(
            'SELECT 1 FROM utilizador_tokens WHERE user_id = ? AND tipo = ? AND created_at > NOW() - INTERVAL 1 MINUTE LIMIT 1'
        );
        $st->execute([$id, $tipo]);
        return (bool)$st->fetch();
    }

    public static function apagarTokens(int $id, string $tipo): void {
        getDB()->prepare('DELETE FROM utilizador_tokens WHERE user_id = ? AND tipo = ?')->execute([$id, $tipo]);
    }
}
