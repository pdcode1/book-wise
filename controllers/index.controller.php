<?php

require 'database.php';

$database = new Database();
$booksRepository = $database->books();
$term = isset($_GET['q']) && is_string($_GET['q']) ? trim(substr($_GET['q'], 0, 120)) : '';
$books = $term === '' ? $booksRepository->allBooks() : $booksRepository->searchBooks($term);

view('index', [
    'livros' => $books,
    'termo' => $term,
]);

?>

