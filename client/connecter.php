<?php
// filepath: c:\MAMP\htdocs\GOUSSANOU\client\connecter.php

require_once __DIR__ . '/session_bootstrap.php';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');

function reponseConnexion(bool $succes, string $message, array $erreurs = [], int $code = 200): void
{
    http_response_code($code);
    echo json_encode([
        'succes' => $succes,
        'message' => $message,
        'erreurs' => $erreurs
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reponseConnexion(false, 'Méthode non autorisée.', [], 405);
}

if (isTokenNotValid($_POST['csrf_token'] ?? '')) {
    reponseConnexion(false, 'Votre session a expiré. Rechargez la page puis réessayez.', [], 403);
}

$mail = normaliserEmail((string) ($_POST['mail'] ?? ''));
$mdp = $_POST['mdp'] ?? '';

if ($mail === '' || $mdp === '') {
    reponseConnexion(false, 'Veuillez renseigner votre e-mail et votre mot de passe.', [], 422);
}

$bd = getBD();

$requete = $bd->prepare(
    'SELECT id_client, nom, prenom, adresse, numero, mail, mdp, ID_STRIPE
     FROM Clients
     WHERE mail = :mail'
);

$requete->execute([':mail' => $mail]);
$client = $requete->fetch(PDO::FETCH_ASSOC);

if ($client === false || !password_verify($mdp, $client['mdp'])) {
    reponseConnexion(false, 'E-mail ou mot de passe incorrect.', [
        'mail' => 'Vérifiez votre adresse e-mail et votre mot de passe.'
    ], 401);
}

unset($client['mdp']);

session_regenerate_id(true);
$_SESSION['client'] = $client;

reponseConnexion(true, 'Connexion réussie. Redirection en cours.');
