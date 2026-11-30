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
$contenu = trim((string) ($_POST['contenu'] ?? ''));
$action = (string) ($_POST['action'] ?? 'question');
$bdd = getBD();

if (!$idArt || $idArt < 1) {
    http_response_code(422);
    exit('Invalid product.');
}

if ($action === 'reponse') {
    if ($contenu === '' || longueurTexte($contenu) > 1000) {
        http_response_code(422);
        exit('This answer is invalid.');
    }
    $autorise = contenuAutoriseParIA($contenu);
    if ($autorise === null) {
        http_response_code(503);
        exit('Answer moderation is temporarily unavailable.');
    }
    if (!$autorise) {
        http_response_code(422);
        exit('This answer was filtered by moderation.');
    }
    $idQuestion = filter_var($_POST['id_question'] ?? null, FILTER_VALIDATE_INT);
    $valeurParent = (string) ($_POST['id_reponse_parent'] ?? '');
    $idReponseParent = $valeurParent === ''
        ? null
        : filter_var($valeurParent, FILTER_VALIDATE_INT);

    if (!$idQuestion || $idQuestion < 1) {
        http_response_code(422);
        exit('Invalid question.');
    }

    if ($idReponseParent === false) {
        http_response_code(422);
        exit('Invalid parent answer.');
    }

    if ($idReponseParent !== null) {
        if ($idReponseParent < 1) {
            http_response_code(422);
            exit('Invalid parent answer.');
        }
        $requete = $bdd->prepare(
            'INSERT INTO reponses
                (id_question, id_reponse_parent, id_client, contenu, created_at)
             SELECT q.id_question, parent.id_reponse, :id_client, :contenu, NOW()
             FROM questions q
             INNER JOIN reponses parent
                ON parent.id_reponse = :id_reponse_parent
               AND parent.id_question = q.id_question
             WHERE q.id_question = :id_question AND q.id_art = :id_art'
        );
        $requete->execute([
            'id_reponse_parent' => $idReponseParent,
            'id_client' => $idClient,
            'contenu' => $contenu,
            'id_question' => $idQuestion,
            'id_art' => $idArt
        ]);
    } else {
        $requete = $bdd->prepare(
            'INSERT INTO reponses
                (id_question, id_reponse_parent, id_client, contenu, created_at)
             SELECT q.id_question, NULL, :id_client, :contenu, NOW()
             FROM questions q
             WHERE q.id_question = :id_question AND q.id_art = :id_art'
        );
        $requete->execute([
            'id_client' => $idClient,
            'contenu' => $contenu,
            'id_question' => $idQuestion,
            'id_art' => $idArt
        ]);
    }
} elseif ($action === 'supprimer_question') {
    $requete = $bdd->prepare(
        'DELETE FROM questions WHERE id_question = :id_question AND id_client = :id_client'
    );
    $requete->execute([
        'id_question' => filter_var($_POST['id_question'] ?? null, FILTER_VALIDATE_INT),
        'id_client' => $idClient
    ]);
} elseif ($action === 'supprimer_reponse') {
    $requete = $bdd->prepare(
        'DELETE FROM reponses WHERE id_reponse = :id_reponse AND id_client = :id_client'
    );
    $requete->execute([
        'id_reponse' => filter_var($_POST['id_reponse'] ?? null, FILTER_VALIDATE_INT),
        'id_client' => $idClient
    ]);
} else {
    if ($contenu === '' || longueurTexte($contenu) > 1000) {
        http_response_code(422);
        exit('This question is invalid.');
    }
    $autorise = contenuAutoriseParIA($contenu);
    if ($autorise === null) {
        http_response_code(503);
        exit('Question moderation is temporarily unavailable.');
    }
    if (!$autorise) {
        http_response_code(422);
        exit('This question was filtered by moderation.');
    }
    $requete = $bdd->prepare(
        'INSERT INTO questions (id_art, id_client, contenu, created_at)
         VALUES (:id_art, :id_client, :contenu, NOW())'
    );
    $requete->execute([
        'id_art' => $idArt,
        'id_client' => $idClient,
        'contenu' => $contenu
    ]);
}

header('Location: ../articles/article.php?id_art=' . $idArt . '#questions');
exit;
