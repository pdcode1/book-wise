<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf_token($_POST['_csrf_token'] ?? null)) {
    http_response_code(403);
    abort(403);
}

$_SESSION = [];
session_regenerate_id(true);
header('Location: /');
exit;
