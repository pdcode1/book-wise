<?php

require 'database.php';

$database = new Database();

view('index', [
    'livros' => $database->allBooks()
]);

?>

