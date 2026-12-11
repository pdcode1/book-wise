<?php

require 'database.php';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        $error = 'A sessão expirou. Atualize a página e tente novamente.';
    } else {
        $name = $_POST['nome'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['senha'] ?? '';

        if (!is_string($name) || !is_string($email) || !is_string($password)) {
            $error = 'Preencha os campos corretamente.';
        } elseif (trim($name) === '' || strlen(trim($name)) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Informe um nome e um e-mail válidos.';
        } elseif (preg_match('/\A.{8}\z/us', $password) !== 1) {
            $error = 'A senha deve ter exatamente 8 caracteres.';
        } else {
            $repository = (new Database())->login();

            if ($repository->createAccount($name, $email, $password)) {
                $user = $repository->authenticate($email, $password);
                session_regenerate_id(true);
                $_SESSION['usuario'] = $user;
                $_SESSION['_auth_expires_at'] = time() + 3600;
                $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
                header('Location: /');
                exit;
            }

            $error = 'Não foi possível criar a conta. Verifique os dados e tente novamente.';
        }
    }
}

view('cadastro', ['erro' => $error]);
