<?php

$controller = str_replace('/', '', parse_url($_SERVER['REQUEST_URI'])['path']);

if (!$controller)
    $controller = 'index';

// Só nomes simples de rota podem ser convertidos em caminhos de arquivo.
if (!preg_match('/\A[a-z0-9_-]+\z/i', $controller) || !is_file("controllers/{$controller}.controller.php")) {

    abort(404);

}

require "controllers/{$controller}.controller.php";
