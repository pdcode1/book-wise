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
        $repository = (new Database())->login();
        $validInput = is_string($email)
            && filter_var($email, FILTER_VALIDATE_EMAIL)
            && is_string($password)
            && preg_match('/\A.{1,8}\z/us', $password) === 1;
        $locked = is_string($email) && $repository->isLoginLocked($email);
        $user = $validInput && !$locked ? $repository->authenticate($email, $password) : null;

        if ($user !== null) {
            $repository->clearFailedLogins($email);
            session_regenerate_id(true);
            $_SESSION['usuario'] = $user;
            $_SESSION['_auth_expires_at'] = time() + 3600;
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
            header('Location: /');
            exit;
        }

        if ($locked || ($validInput && $repository->recordFailedLogin($email))) {
            http_response_code(429);
            $error = 'Muitas tentativas inválidas. Tente novamente em 15 minutos.';
        } else {
            $error = 'E-mail ou senha inválidos.';
        }
    }
}

view('login', ['erro' => $error]);
