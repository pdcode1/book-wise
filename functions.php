<?php

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (!isset($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function valid_csrf_token($token): bool
{
    return is_string($token)
        && isset($_SESSION['_csrf_token'])
        && hash_equals($_SESSION['_csrf_token'], $token);
}

function require_superadmin(): void
{
    if (!isset($_SESSION['usuario']['id'])) {
        header('Location: /login');
        exit;
    }
    if (($_SESSION['usuario']['papel'] ?? '') !== 'superadmin') {
        abort(403);
    }
}

function view($view, $data)
{
    foreach ($data as $key => $value) {

        $$key = $value;

    }

    require 'views/template/app.php';

}

function dd(...$dump)
{

    echo '<pre>';

    var_dump($dump);

    echo '</pre>';

    die();

}

function abort($code)
{

    http_response_code($code);

    view($code, []);

    die();

}
