<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.gc_maxlifetime', '3600');
    session_set_cookie_params([
        'lifetime' => 3600,
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}
set_exception_handler(function (Throwable $exception): void {
    error_log((string) $exception);

    http_response_code(500);
    require __DIR__ . '/views/500.view.php';
    exit;
});

set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    // Respeita erros que o PHP ou a configuração atual mandam ignorar.
    if (!(error_reporting() & $severity)) {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

// A sessão autenticada expira uma hora após o login/cadastro, mesmo com atividade.
if (
    isset($_SESSION['usuario'])
    && (!isset($_SESSION['_auth_expires_at']) || time() >= (int) $_SESSION['_auth_expires_at'])
) {
    $_SESSION = [];
    session_regenerate_id(true);
}

require "functions.php";
require "routes.php";
