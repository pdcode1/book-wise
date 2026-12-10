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

    public function createUserBook(int $userId, array $book): void
    {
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
