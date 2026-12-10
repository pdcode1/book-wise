<?php

require 'database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

$database = new Database();
$livro = $id === false || $id === null ? null : $database->books()->findBook($id);

if ($livro === null) {
    abort(404);
}

view('livro', [
    'livro' => $livro,
]);

?>

