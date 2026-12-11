<?php

require __DIR__ . '/../database.php';

$uri = getenv('MONGODB_URI');
if (!$uri) {
    fwrite(STDERR, "MONGODB_URI não configurada.\n");
    exit(1);
}

$databaseName = getenv('MONGODB_DATABASE') ?: 'bookwise';
$manager = new MongoDB\Driver\Manager($uri);
$namespace = $databaseName . '.auditoria_livros';
$indexCommand = new MongoDB\Driver\Command([
    'createIndexes' => 'auditoria_livros',
    'indexes' => [
        ['key' => ['criado_em' => 1], 'name' => 'idx_auditoria_criado_em'],
        ['key' => ['usuario_id' => 1], 'name' => 'idx_auditoria_usuario'],
        ['key' => ['livro_id' => 1], 'name' => 'idx_auditoria_livro'],
        ['key' => ['expira_em' => 1], 'name' => 'ttl_auditoria_30_dias', 'expireAfterSeconds' => 0],
    ],
]);
$manager->executeCommand($databaseName, $indexCommand);

$audit = (new Database())->audit();
$audit->purgePublished();
foreach ($audit->due() as $event) {
    try {
        $createdAt = new DateTimeImmutable($event['criado_em'], new DateTimeZone('UTC'));
        $document = [
            '_id' => $event['evento_id'],
            'usuario_id' => (int) $event['usuario_id'],
            'ator_email' => $event['ator_email'],
            'livro_id' => (int) $event['livro_id'],
            'livro_titulo' => $event['livro_titulo'],
            'acao' => $event['acao'],
            'criado_em' => new MongoDB\BSON\UTCDateTime($createdAt->getTimestamp() * 1000),
            'expira_em' => new MongoDB\BSON\UTCDateTime(($createdAt->getTimestamp() + 30 * 86400) * 1000),
        ];
        $bulk = new MongoDB\Driver\BulkWrite();
        $bulk->update(
            ['_id' => $document['_id']],
            ['$set' => $document],
            ['upsert' => true]
        );
        $manager->executeBulkWrite($namespace, $bulk);
        $audit->markPublished($event['evento_id']);
    } catch (Throwable $error) {
        $audit->markFailed($event['evento_id'], (int) $event['tentativas'], $error->getMessage());
        fwrite(STDERR, "Falha ao publicar evento {$event['evento_id']}: {$error->getMessage()}\n");
    }
}
