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
            'INSERT INTO utilizadores (nome, email, password_hash, role, ativo, email_verificado)
             VALUES (?, ?, ?, "cliente", 1, 1)'
        )->execute([$nome, strtolower($email), $passwordHash]);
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
        getDB()->prepare(
            'UPDATE utilizadores SET password_hash = ?, token_recuperacao = NULL,
             token_expira = NULL, login_tentativas = 0, bloqueado_ate = NULL WHERE id = ?'
        )->execute([$hash, $id]);
    }

    // devolve true se o role do utilizador for suficiente para o role exigido
    // a hierarquia é: cliente < trabalhador < gerente < admin
    public static function hasRole(array $user, string $requiredRole): bool {
        $hierarchy = [ROLE_CLIENTE, ROLE_TRABALHADOR, ROLE_GERENTE, ROLE_ADMIN];
        $userLevel = array_search($user['role'], $hierarchy, true);
        $reqLevel  = array_search($requiredRole, $hierarchy, true);
        return $userLevel !== false && $reqLevel !== false && $userLevel >= $reqLevel;
    }
}
