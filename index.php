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

// A sessão autenticada expira uma hora após o login/cadastro, mesmo com atividade.
if (isset($_SESSION['usuario'])
    && (!isset($_SESSION['_auth_expires_at']) || time() >= (int) $_SESSION['_auth_expires_at'])) {
    $_SESSION = [];
    session_regenerate_id(true);
}

require "functions.php";
require "routes.php";
