<?php
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

header('Content-Type: application/json');
header('Cache-Control: no-store');

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

echo json_encode(['token' => $_SESSION['csrf_token']]);
