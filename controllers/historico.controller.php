<?php

require_superadmin();

$uri = getenv('MONGODB_URI');
if (!$uri || !class_exists(MongoDB\Driver\Manager::class)) {
    http_response_code(503);
    view('historico', ['eventos' => [], 'erro' => 'MongoDB não está configurado neste serviço.']);
    return;
}

try {
    $database = getenv('MONGODB_DATABASE') ?: 'bookwise';
    $manager = new MongoDB\Driver\Manager($uri);
    $query = new MongoDB\Driver\Query([], ['sort' => ['criado_em' => -1], 'limit' => 100]);
    $cursor = $manager->executeQuery($database . '.auditoria_livros', $query);
    $eventos = [];
    foreach ($cursor as $document) {
        $eventos[] = [
            'criado_em' => isset($document->criado_em) ? $document->criado_em->toDateTime()->format('d/m/Y H:i:s') : '—',
            'acao' => $document->acao ?? '—',
            'livro_titulo' => $document->livro_titulo ?? '—',
            'ator_email' => $document->ator_email ?? '—',
            'evento_id' => $document->_id ?? '—',
        ];
    }
    view('historico', ['eventos' => $eventos, 'erro' => null]);
} catch (Throwable $error) {
    http_response_code(503);
    view('historico', ['eventos' => [], 'erro' => 'Não foi possível consultar o histórico no MongoDB.']);
}
