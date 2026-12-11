<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../database.php';

function prompt(string $label): string
{
    fwrite(STDOUT, $label);
    return trim((string) fgets(STDIN));
}

$name = prompt('Nome: ');
$email = prompt('E-mail: ');
$password = prompt('Senha (exatamente 8 caracteres): ');

if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/\A.{8}\z/us', $password) !== 1) {
    fwrite(STDERR, "Dados inválidos. Confira nome, e-mail e senha de exatamente 8 caracteres.\n");
    exit(1);
}

if (!(new Database())->login()->createSuperadmin($name, $email, $password)) {
    fwrite(STDERR, "Esse e-mail já está cadastrado; nenhuma conta foi alterada.\n");
    exit(1);
}

fwrite(STDOUT, "Conta superadmin criada para {$email}. Faça login novamente para atualizar a sessão.\n");
