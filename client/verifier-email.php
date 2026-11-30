<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erreur' => 'Méthode non autorisée']);
    exit;
}

$mail = normaliserEmail((string) ($_POST['mail'] ?? ''));

if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['erreur' => 'Adresse e-mail invalide']);
    exit;
}

$requete = getBD()->prepare(
    'SELECT 1 FROM Clients WHERE mail = :mail LIMIT 1'
);
$requete->execute([':mail' => $mail]);

echo json_encode($requete->fetchColumn() !== false);
