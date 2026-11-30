<?php
// filepath: c:\MAMP\htdocs\GOUSSANOU\client\deconnexion.php

require_once __DIR__ . '/session_bootstrap.php';
require_once __DIR__ . '/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée');
}

if (isTokenNotValid($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Requête refusée pour des raisons de sécurité.');
}

unset($_SESSION['client']);
session_destroy();

header('Location: ../index.php');
exit;
