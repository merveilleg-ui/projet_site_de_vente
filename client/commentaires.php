<?php
require_once __DIR__ . '/session_bootstrap.php';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/../filtre/moderation.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!isset($_SESSION['client']['id_client'])) {
    http_response_code(401);
    exit('You must be logged in.');
}

if (isTokenNotValid($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Request rejected for security reasons.');
}

$idArt = filter_var($_POST['id_art'] ?? null, FILTER_VALIDATE_INT);
$idClient = (int) $_SESSION['client']['id_client'];
$action = (string) ($_POST['action'] ?? 'ajouter');
$bdd = getBD();

if (!$idArt || $idArt < 1) {
    http_response_code(422);
    exit('Invalid product.');
}

if ($action === 'supprimer') {
    $requete = $bdd->prepare(
        'DELETE FROM commentaires
         WHERE id_commentaire = :id_commentaire AND id_client = :id_client'
    );
    $requete->execute([
        'id_commentaire' => filter_var($_POST['id_commentaire'] ?? null, FILTER_VALIDATE_INT),
        'id_client' => $idClient
    ]);
} elseif ($action === 'like') {
    $requete = $bdd->prepare(
        'INSERT IGNORE INTO commentaires_likes (id_commentaire, id_client)
         SELECT id_commentaire, :id_client FROM commentaires
         WHERE id_commentaire = :id_commentaire AND id_art = :id_art'
    );
    $requete->execute([
        'id_commentaire' => filter_var($_POST['id_commentaire'] ?? null, FILTER_VALIDATE_INT),
        'id_client' => $idClient,
        'id_art' => $idArt
    ]);
} else {
    $note = filter_var($_POST['note'] ?? null, FILTER_VALIDATE_INT);
    $contenu = trim((string) ($_POST['commentaire'] ?? ''));

    if ($note === false || $note < 1 || $note > 5 || $contenu === ''
        || longueurTexte($contenu) > 1000
    ) {
        http_response_code(422);
        exit('The review or rating is invalid.');
    }

    $achat = $bdd->prepare(
        'SELECT 1 FROM commandes
         WHERE id_art = :id_art AND id_client = :id_client LIMIT 1'
    );
    $achat->execute(['id_art' => $idArt, 'id_client' => $idClient]);
    if (!$achat->fetchColumn()) {
        http_response_code(403);
        exit('You must have purchased this product to review it.');
    }

    $autorise = contenuAutoriseParIA($contenu);
    if ($autorise === null) {
        http_response_code(503);
        exit('Review moderation is temporarily unavailable.');
    }
    if (!$autorise) {
        http_response_code(422);
        exit('This review was filtered by moderation.');
    }

    $insertion = $bdd->prepare(
        'INSERT INTO commentaires (id_art, id_client, note, commentaire, created_at)
         VALUES (:id_art, :id_client, :note, :commentaire, NOW())'
    );
    $insertion->execute([
        'id_art' => $idArt,
        'id_client' => $idClient,
        'note' => $note,
        'commentaire' => $contenu
    ]);
}

header('Location: ../articles/article.php?id_art=' . $idArt . '#commentaires');
exit;
