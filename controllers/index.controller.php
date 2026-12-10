<?php

require 'database.php';

$database = new Database();
$term = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$books = $term === '' ? $database->allBooks() : $database->searchBooks($term);

view('index', [
    'livros' => $books,
    'termo' => $term,
]);

?>

