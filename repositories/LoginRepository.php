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
            'SELECT id, nome, email, senha_hash FROM usuarios WHERE email = :email COLLATE NOCASE'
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
}
