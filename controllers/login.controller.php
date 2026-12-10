<?php

require 'database.php';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        $error = 'A sessão expirou. Atualize a página e tente novamente.';
    } else {
        $email = $_POST['email'] ?? '';
        $password = $_POST['senha'] ?? '';
        $user = is_string($email) && is_string($password)
            ? (new Database())->login()->authenticate($email, $password)
            : null;

        if ($user !== null) {
            session_regenerate_id(true);
            $_SESSION['usuario'] = $user;
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
            header('Location: /');
            exit;
        }

        $error = 'E-mail ou senha inválidos.';
    }
}

view('login', ['erro' => $error]);
