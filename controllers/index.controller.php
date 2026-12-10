<?php

require 'database.php';

$database = new Database();
$term = isset($_GET['q']) && is_string($_GET['q']) ? trim(substr($_GET['q'], 0, 120)) : '';
$books = $term === '' ? $database->allBooks() : $database->searchBooks($term);

view('index', [
    'livros' => $books,
    'termo' => $term,
]);

?>

