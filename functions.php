<?php

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
