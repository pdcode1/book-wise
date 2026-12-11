<?php

class LoginRepository
{
    public function __construct(private PDO $connection)
    {
        $this->connection->exec(
            'CREATE TABLE IF NOT EXISTS usuarios (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nome TEXT NOT NULL,
                email TEXT NOT NULL COLLATE NOCASE UNIQUE,
                senha_hash TEXT NOT NULL,
                criado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $columns = $this->connection->query('PRAGMA table_info(usuarios)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('papel', $columns, true)) {
            $this->connection->exec("ALTER TABLE usuarios ADD COLUMN papel TEXT NOT NULL DEFAULT 'usuario'");
        }
        $this->connection->exec(
            'CREATE TABLE IF NOT EXISTS tentativas_login (
                email TEXT PRIMARY KEY COLLATE NOCASE,
                falhas INTEGER NOT NULL DEFAULT 0,
                bloqueado_ate INTEGER
            )'
        );
    }

    public function createSuperadmin(string $name, string $email, string $password): bool
    {
        $statement = $this->connection->prepare(
            "INSERT INTO usuarios (nome, email, senha_hash, papel) VALUES (:nome, :email, :senha_hash, 'superadmin')"
        );
        try {
            return $statement->execute([
                'nome' => trim($name),
                'email' => strtolower(trim($email)),
                'senha_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000' || ($error->errorInfo[1] ?? null) === 19) {
                return false;
            }
            throw $error;
        }
    }

    public function createAccount(string $name, string $email, string $password): bool
    {
        $statement = $this->connection->prepare(
            'INSERT INTO usuarios (nome, email, senha_hash) VALUES (:nome, :email, :senha_hash)'
        );

        try {
            return $statement->execute([
                'nome' => trim($name),
                'email' => strtolower(trim($email)),
                'senha_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000' || ($error->errorInfo[1] ?? null) === 19) {
                return false;
            }

            throw $error;
        }
    }

    public function authenticate(string $email, string $password): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, nome, email, senha_hash, papel FROM usuarios WHERE email = :email COLLATE NOCASE'
        );
        $statement->execute(['email' => trim($email)]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        if ($user === false || !password_verify($password, $user['senha_hash'])) {
            return null;
        }

        if (password_needs_rehash($user['senha_hash'], PASSWORD_DEFAULT)) {
            $rehash = $this->connection->prepare('UPDATE usuarios SET senha_hash = :hash WHERE id = :id');
            $rehash->execute([
                'hash' => password_hash($password, PASSWORD_DEFAULT),
                'id' => $user['id'],
            ]);
        }

        unset($user['senha_hash']);

        return $user;
    }

    public function isLoginLocked(string $email): bool
    {
        $statement = $this->connection->prepare(
            'SELECT bloqueado_ate FROM tentativas_login WHERE email = :email COLLATE NOCASE'
        );
        $statement->execute(['email' => strtolower(trim($email))]);
        $lockedUntil = $statement->fetchColumn();

        return $lockedUntil !== false && $lockedUntil !== null && (int) $lockedUntil > time();
    }

    public function recordFailedLogin(string $email): bool
    {
        $email = strtolower(trim($email));
        $statement = $this->connection->prepare(
            'INSERT INTO tentativas_login (email, falhas, bloqueado_ate) VALUES (:email, 1, NULL)
             ON CONFLICT(email) DO UPDATE SET
                falhas = CASE WHEN tentativas_login.bloqueado_ate IS NOT NULL
                    AND tentativas_login.bloqueado_ate <= :agora_reinicio THEN 1
                    ELSE tentativas_login.falhas + 1 END,
                bloqueado_ate = CASE WHEN
                    (CASE WHEN tentativas_login.bloqueado_ate IS NOT NULL
                        AND tentativas_login.bloqueado_ate <= :agora_bloqueio THEN 1
                        ELSE tentativas_login.falhas + 1 END) >= 5
                    THEN :bloqueio_ate ELSE NULL END'
        );
        $now = time();
        $statement->execute([
            'email' => $email,
            'agora_reinicio' => $now,
            'agora_bloqueio' => $now,
            'bloqueio_ate' => $now + 900,
        ]);

        return $this->isLoginLocked($email);
    }

    public function clearFailedLogins(string $email): void
    {
        $statement = $this->connection->prepare('DELETE FROM tentativas_login WHERE email = :email COLLATE NOCASE');
        $statement->execute(['email' => strtolower(trim($email))]);
    }
}
