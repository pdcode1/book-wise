<?php

class Database
{
    private PDO $connection;

    public function __construct(string $path = __DIR__ . '/database.sqlite')
    {
        $this->connection = new PDO('sqlite:' . $path);
        $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->createBooksTable();
    }

    public function allBooks(): array
    {
        $statement = $this->connection->query('SELECT id, titulo, autor, descricao FROM livros ORDER BY id');

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findBook(int $id): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, titulo, autor, descricao FROM livros WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $book = $statement->fetch(PDO::FETCH_ASSOC);

        return $book === false ? null : $book;
    }

    private function createBooksTable(): void
    {
        $this->connection->exec(
            'CREATE TABLE IF NOT EXISTS livros (
                id INTEGER PRIMARY KEY,
                titulo TEXT NOT NULL,
                autor TEXT NOT NULL,
                descricao TEXT NOT NULL
            )'
        );

        $count = (int) $this->connection->query('SELECT COUNT(*) FROM livros')->fetchColumn();

        if ($count === 0) {
            $this->seedBooks();
        }
    }

    private function seedBooks(): void
    {
        $books = [
            [1, 'O Senhor dos Anéis', 'J.R.R. Tolkien', 'Uma aventura épica na Terra Média.'],
            [2, 'Dom Casmurro', 'Machado de Assis', 'A história de Bentinho e Capitu.'],
            [3, '1984', 'George Orwell', 'Um romance distópico sobre vigilância e controle.'],
            [4, 'O Pequeno Príncipe', 'Antoine de Saint-Exupéry', 'Uma fábula sobre amizade e amor.'],
            [5, 'Harry Potter e a Pedra Filosofal', 'J.K. Rowling', 'O começo da jornada de Harry no mundo da magia.'],
            [6, 'A Revolução dos Bichos', 'George Orwell', 'Uma sátira sobre o totalitarismo.'],
            [7, 'Cem Anos de Solidão', 'Gabriel García Márquez', 'A saga da família Buendía em Macondo.'],
            [8, 'A Metamorfose', 'Franz Kafka', 'A transformação de Gregor Samsa em inseto.'],
            [9, 'O Hobbit', 'J.R.R. Tolkien', 'A aventura de Bilbo Bolseiro.'],
        ];

        $statement = $this->connection->prepare(
            'INSERT INTO livros (id, titulo, autor, descricao) VALUES (:id, :titulo, :autor, :descricao)'
        );

        $this->connection->beginTransaction();

        try {
            foreach ($books as [$id, $title, $author, $description]) {
                $statement->execute([
                    'id' => $id,
                    'titulo' => $title,
                    'autor' => $author,
                    'descricao' => $description,
                ]);
            }

            $this->connection->commit();
        } catch (Throwable $error) {
            $this->connection->rollBack();
            throw $error;
        }
    }
}
