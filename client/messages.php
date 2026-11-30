<?php
require_once __DIR__ . '/session_bootstrap.php';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/../filtre/moderation.php';

header('Content-Type: application/json; charset=utf-8');

function reponseMessagerie(bool $succes, string $message, array $donnees = [], int $code = 200): void
{
    http_response_code($code);
    echo json_encode(array_merge([
        'succes' => $succes,
        'message' => $message
    ], $donnees), JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['client']['id_client'])) {
    reponseMessagerie(false, 'You must be logged in to use the chat.', [], 401);
}

$bdd = getBD();
$bdd->prepare(
    'DELETE FROM messages WHERE created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)'
)->execute();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $requete = $bdd->prepare(
        'SELECT m.id_message, m.id_client, m.message, m.created_at, c.prenom
         FROM messages m
         INNER JOIN clients c ON c.id_client = m.id_client
         WHERE m.created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
         ORDER BY m.created_at ASC, m.id_message ASC'
    );
    $requete->execute();
    reponseMessagerie(true, 'Messages loaded.', ['messages' => $requete->fetchAll()]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reponseMessagerie(false, 'Method not allowed.', [], 405);
}

if (isTokenNotValid($_POST['csrf_token'] ?? '')) {
    reponseMessagerie(false, 'Your session expired. Reload the page and try again.', [], 403);
}

if (($_POST['action'] ?? '') === 'supprimer') {
    $suppression = $bdd->prepare(
        'DELETE FROM messages
         WHERE id_message = :id_message AND id_client = :id_client'
    );
    $suppression->execute([
        'id_message' => filter_var($_POST['id_message'] ?? null, FILTER_VALIDATE_INT),
        'id_client' => (int) $_SESSION['client']['id_client']
    ]);
    reponseMessagerie(true, 'Message deleted.');
}

$contenu = trim((string) ($_POST['message'] ?? ''));
if ($contenu === '') {
    reponseMessagerie(false, 'The message cannot be empty.', [], 422);
}

if (function_exists('mb_strlen') && mb_strlen($contenu, 'UTF-8') > 256) {
    reponseMessagerie(false, 'The message cannot exceed 256 characters.', [], 422);
}
if (!function_exists('mb_strlen') && strlen($contenu) > 256) {
    reponseMessagerie(false, 'The message cannot exceed 256 characters.', [], 422);
}

$autorise = contenuAutoriseParIA($contenu);
if ($autorise === null) {
    reponseMessagerie(false, 'Chat moderation is temporarily unavailable.', [], 503);
}
if (!$autorise) {
    reponseMessagerie(false, 'This message was filtered by moderation and was not sent.', [], 422);
}

$insertion = $bdd->prepare(
    'INSERT INTO messages (id_client, message, created_at) VALUES (:id_client, :message, NOW())'
);
$insertion->execute([
    ':id_client' => (int) $_SESSION['client']['id_client'],
    ':message' => $contenu
]);

reponseMessagerie(true, 'Message sent.');
