<?php

require_once __DIR__ . '/repositories/LoginRepository.php';

class Database
{
    private PDO $connection;
    private BookRepository $books;
    private LoginRepository $login;

    public function __construct(?string $path = null)
    {
        $path ??= getenv('DB_PATH') ?: __DIR__ . '/database.sqlite';
        $this->connection = new PDO('sqlite:' . $path);
        $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->connection->exec('PRAGMA foreign_keys = ON');
        $this->books = new BookRepository($this->connection);
        $this->login = new LoginRepository($this->connection);
        $this->createBooksTable();
    }

    public function books(): BookRepository
    {
        return $this->books;
    }

    public function login(): LoginRepository
    {
        return $this->login;
    }

    public function audit(): BookAuditRepository
    {
        return new BookAuditRepository($this->connection);
    }

    private function createBooksTable(): void
    {
        $this->connection->exec(
            'CREATE TABLE IF NOT EXISTS livros (
                id INTEGER PRIMARY KEY,
                titulo TEXT NOT NULL,
                autor TEXT NOT NULL,
                descricao TEXT NOT NULL,
                imagem TEXT NOT NULL
            )'
        );

        $columns = $this->connection->query('PRAGMA table_info(livros)')->fetchAll(PDO::FETCH_COLUMN, 1);

        if (!in_array('imagem', $columns, true)) {
            $this->connection->exec("ALTER TABLE livros ADD COLUMN imagem TEXT NOT NULL DEFAULT ''");
        }

        $this->connection->exec(
            'CREATE TABLE IF NOT EXISTS meus_livros (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                usuario_id INTEGER NOT NULL,
                titulo TEXT NOT NULL,
                autor TEXT NOT NULL,
                descricao TEXT NOT NULL,
                imagem TEXT NOT NULL DEFAULT \'\',
                criado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
            )'
        );

        $version = (int) $this->connection->query('PRAGMA user_version')->fetchColumn();

        if ($version < 1) {
            $this->connection->exec('DELETE FROM livros');
            $this->seedBooks();
            $this->connection->exec('PRAGMA user_version = 1');
            $version = 1;
        }

        if ($version < 2) {
            $this->connection->exec(
                'CREATE TABLE IF NOT EXISTS auditoria_outbox (
                    evento_id TEXT PRIMARY KEY,
                    usuario_id INTEGER,
                    ator_email TEXT NOT NULL,
                    livro_id INTEGER,
                    livro_titulo TEXT NOT NULL,
                    acao TEXT NOT NULL,
                    criado_em TEXT NOT NULL,
                    publicado_em TEXT,
                    tentativas INTEGER NOT NULL DEFAULT 0,
                    proxima_tentativa_em TEXT NOT NULL,
                    ultimo_erro TEXT
                )'
            );
            $this->connection->exec('CREATE INDEX IF NOT EXISTS idx_auditoria_outbox_pendente ON auditoria_outbox(publicado_em, proxima_tentativa_em, criado_em)');
            $this->connection->exec('PRAGMA user_version = 2');
        }
    }

    private function seedBooks(): void
    {
        $books = [
            [1, 'Código Limpo', 'Robert C. Martin', 'Práticas para escrever código legível, simples e fácil de manter.', '9780132350884'],
            [2, 'O Programador Pragmático', 'David Thomas e Andrew Hunt', 'Princípios e técnicas para desenvolver software com qualidade.', '9780135957059'],
            [3, 'Refatoração', 'Martin Fowler', 'Técnicas para melhorar a estrutura do código sem alterar seu comportamento.', '9780134757599'],
            [4, 'Projeto de Aplicações de Dados Intensivos', 'Martin Kleppmann', 'Arquitetura de sistemas distribuídos, bancos de dados e processamento de dados.', '9781449373320'],
            [5, 'Use a Cabeça! Padrões de Projetos', 'Eric Freeman e Elisabeth Robson', 'Uma introdução prática a padrões de projeto de software.', '9781492078005'],
            [6, 'Entendendo Algoritmos', 'Aditya Y. Bhargava', 'Um guia visual e acessível sobre algoritmos e estruturas de dados.', '9788575225639'],
        ];

        $statement = $this->connection->prepare(
            'INSERT INTO livros (id, titulo, autor, descricao, imagem) '
            . 'VALUES (:id, :titulo, :autor, :descricao, :imagem)'
        );

        $this->connection->beginTransaction();

        try {
            foreach ($books as [$id, $title, $author, $description, $isbn]) {
                $statement->execute([
                    'id' => $id,
                    'titulo' => $title,
                    'autor' => $author,
                    'descricao' => $description,
                    'imagem' => 'https://covers.openlibrary.org/b/isbn/' . $isbn . '-M.jpg',
                ]);
            }

            $this->connection->commit();
        } catch (Throwable $error) {
            $this->connection->rollBack();
            throw $error;
        }
    }
}

class BookRepository
{
    public function __construct(private PDO $connection)
    {
    }

    public function allBooks(): array
    {
        $statement = $this->connection->query(
            'SELECT id, titulo, autor, descricao, imagem FROM livros ORDER BY id'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchBooks(string $term): array
    {
        $books = $this->allBooks();
        $normalizedTerm = $this->normalizeTitle($term);

        if ($normalizedTerm === '') {
            return [];
        }

        $closestBook = null;
        $closestScore = PHP_FLOAT_MAX;

        foreach ($books as $book) {
            $title = $this->normalizeTitle($book['titulo']);
            $score = $this->similarityScore($normalizedTerm, $title);

            if (str_contains($title, $normalizedTerm)) {
                $score = min($score, (strlen($title) - strlen($normalizedTerm)) / max(strlen($title), 1));
            }

            if ($score < $closestScore) {
                $closestScore = $score;
                $closestBook = $book;
            }
        }

        return $closestBook === null ? [] : [$closestBook];
    }

    public function findBook(int $id): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, titulo, autor, descricao, imagem FROM livros WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $book = $statement->fetch(PDO::FETCH_ASSOC);

        return $book === false ? null : $book;
    }

    public function userBooks(int $userId): array
    {
        $statement = $this->connection->prepare(
            'SELECT id, titulo, autor, descricao, imagem FROM meus_livros WHERE usuario_id = :usuario_id ORDER BY id DESC'
        );
        $statement->execute(['usuario_id' => $userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findUserBook(int $userId, int $bookId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, titulo, autor, descricao, imagem FROM meus_livros WHERE usuario_id = :usuario_id AND id = :id'
        );
        $statement->execute(['usuario_id' => $userId, 'id' => $bookId]);
        $book = $statement->fetch(PDO::FETCH_ASSOC);

        return $book === false ? null : $book;
    }

    public function createUserBook(int $userId, string $actorEmail, array $book): void
    {
        $this->connection->beginTransaction();
        try {
            $statement = $this->connection->prepare(
                'INSERT INTO meus_livros (usuario_id, titulo, autor, descricao, imagem) '
                . 'VALUES (:usuario_id, :titulo, :autor, :descricao, :imagem)'
            );
            $statement->execute([
                'usuario_id' => $userId,
                'titulo' => $book['titulo'],
                'autor' => $book['autor'],
                'descricao' => $book['descricao'],
                'imagem' => $book['imagem'],
            ]);
            $bookId = (int) $this->connection->lastInsertId();
            $eventId = bin2hex(random_bytes(16));
            $createdAt = gmdate('Y-m-d\TH:i:s\Z');
            $outbox = $this->connection->prepare(
                'INSERT INTO auditoria_outbox (evento_id, usuario_id, ator_email, livro_id, livro_titulo, acao, criado_em, proxima_tentativa_em) '
                . 'VALUES (:evento_id, :usuario_id, :ator_email, :livro_id, :livro_titulo, :acao, :criado_em, :proxima_tentativa_em)'
            );
            $outbox->execute([
                'evento_id' => $eventId,
                'usuario_id' => $userId,
                'ator_email' => $actorEmail,
                'livro_id' => $bookId,
                'livro_titulo' => $book['titulo'],
                'acao' => 'inserido',
                'criado_em' => $createdAt,
                'proxima_tentativa_em' => $createdAt,
            ]);
            $this->connection->commit();
        } catch (Throwable $error) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            throw $error;
        }
    }

    public function updateUserBook(int $userId, int $bookId, array $book): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE meus_livros SET titulo = :titulo, autor = :autor, descricao = :descricao, imagem = :imagem '
            . 'WHERE usuario_id = :usuario_id AND id = :id'
        );

        return $statement->execute([
            'usuario_id' => $userId,
            'id' => $bookId,
            'titulo' => $book['titulo'],
            'autor' => $book['autor'],
            'descricao' => $book['descricao'],
            'imagem' => $book['imagem'],
        ]);
    }

    public function deleteUserBook(int $userId, int $bookId): bool
    {
        $statement = $this->connection->prepare(
            'DELETE FROM meus_livros WHERE usuario_id = :usuario_id AND id = :id'
        );

        return $statement->execute(['usuario_id' => $userId, 'id' => $bookId]);
    }

    private function similarityScore(string $term, string $title): float
    {
        $score = levenshtein($term, $title) / max(strlen($term), strlen($title), 1);

        foreach (explode(' ', $title) as $word) {
            $score = min($score, levenshtein($term, $word) / max(strlen($term), strlen($word), 1));
        }

        return $score;
    }

    private function normalizeTitle(string $title): string
    {
        $asciiTitle = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title);

        return substr(strtolower($asciiTitle === false ? $title : $asciiTitle), 0, 120);
    }
}

class BookAuditRepository
{
    public function __construct(private PDO $connection)
    {
    }

    public function due(int $limit = 50): array
    {
        $statement = $this->connection->prepare(
            'SELECT evento_id, usuario_id, ator_email, livro_id, livro_titulo, acao, criado_em, tentativas '
            . 'FROM auditoria_outbox WHERE publicado_em IS NULL AND proxima_tentativa_em <= :agora '
            . 'ORDER BY criado_em LIMIT :limite'
        );
        $statement->bindValue(':agora', gmdate('Y-m-d\TH:i:s\Z'));
        $statement->bindValue(':limite', $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markPublished(string $eventId): void
    {
        $statement = $this->connection->prepare('UPDATE auditoria_outbox SET publicado_em = :agora, ultimo_erro = NULL WHERE evento_id = :id');
        $statement->execute(['agora' => gmdate('Y-m-d\TH:i:s\Z'), 'id' => $eventId]);
    }

    public function markFailed(string $eventId, int $attempts, string $error): void
    {
        $delay = min(3600, 5 * (2 ** min($attempts, 10)));
        $statement = $this->connection->prepare(
            'UPDATE auditoria_outbox SET tentativas = tentativas + 1, proxima_tentativa_em = :proxima, ultimo_erro = :erro WHERE evento_id = :id'
        );
        $statement->execute([
            'proxima' => gmdate('Y-m-d\TH:i:s\Z', time() + $delay),
            'erro' => substr($error, 0, 500),
            'id' => $eventId,
        ]);
    }

    public function purgePublished(): void
    {
        $statement = $this->connection->prepare('DELETE FROM auditoria_outbox WHERE publicado_em IS NOT NULL AND criado_em < :limite');
        $statement->execute(['limite' => gmdate('Y-m-d\TH:i:s\Z', time() - 30 * 86400)]);
    }
}
