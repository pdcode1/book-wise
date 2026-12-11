<?php

require 'database.php';

if (!isset($_SESSION['usuario']['id'])) {
    header('Location: /login');
    exit;
}

$values = [
    'titulo' => '',
    'autor' => '',
    'descricao' => '',
    'imagem' => '',
];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        $error = 'A sessão expirou. Atualize a página e tente novamente.';
    } else {
        foreach (['titulo' => 150, 'autor' => 120, 'descricao' => 2000, 'imagem' => 500] as $field => $limit) {
            $value = $_POST[$field] ?? '';
            $values[$field] = is_string($value) ? trim($value) : '';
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

        if ($error === null) {
            (new Database())->books()->createUserBook(
                (int) $_SESSION['usuario']['id'],
                (string) $_SESSION['usuario']['email'],
                $values
            );
            header('Location: /meus-livros');
            exit;
        }
    }
}

view('novo-livro', [
    'livro' => $values,
    'erro' => $error,
]);
