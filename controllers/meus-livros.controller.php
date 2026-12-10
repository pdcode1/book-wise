<?php

require 'database.php';

if (!isset($_SESSION['usuario']['id'])) {
    header('Location: /login');
    exit;
}

$userId = (int) $_SESSION['usuario']['id'];
$repository = (new Database())->books();
$error = null;
$editingId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$book = [
    'titulo' => '',
    'autor' => '',
    'descricao' => '',
    'imagem' => '',
];

if ($editingId !== false && $editingId !== null) {
    $book = $repository->findUserBook($userId, $editingId);
    if ($book === null) {
        abort(404);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        $error = 'A sessão expirou. Atualize a página e tente novamente.';
    } else {
        $action = $_POST['acao'] ?? '';
        $postedId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($action === 'excluir') {
            if ($postedId === false || $postedId === null || !$repository->deleteUserBook($userId, $postedId)) {
                abort(404);
            }
            header('Location: /meus-livros');
            exit;
        }

        $values = [];
        foreach (['titulo' => 150, 'autor' => 120, 'descricao' => 2000, 'imagem' => 500] as $field => $limit) {
            $value = $_POST[$field] ?? '';
            if (!is_string($value)) {
                $value = '';
            }
            $values[$field] = trim($value);
            if (strlen($values[$field]) > $limit) {
                $error = 'Um ou mais campos excedem o tamanho permitido.';
            }
        }

        if ($error === null && ($values['titulo'] === '' || $values['autor'] === '' || $values['descricao'] === '')) {
            $error = 'Preencha título, autor e descrição.';
        }
        if ($error === null && $values['imagem'] !== '' && !filter_var($values['imagem'], FILTER_VALIDATE_URL)) {
            $error = 'Informe uma URL válida para a imagem ou deixe o campo vazio.';
        }

        if ($error === null && $action === 'editar') {
            if ($postedId === false || $postedId === null || $repository->findUserBook($userId, $postedId) === null) {
                abort(404);
            }
            $repository->updateUserBook($userId, $postedId, $values);
            header('Location: /meus-livros');
            exit;
        } elseif ($error === null) {
            abort(400);
        }

        $book = $values;
    }
}

view('meus-livros', [
    'livros' => $repository->userBooks($userId),
    'livro' => $book,
    'editarId' => $editingId ?: null,
    'erro' => $error,
]);
