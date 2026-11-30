<?php

require_once __DIR__ . '/../client/session_bootstrap.php';

require_once __DIR__ . '/../client/csrf.php';
require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/reservations.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: panier.php');
    exit;
}

if (!isset($_SESSION['client']['id_client'])) {
    header('Location: ../client/connexion.php');
    exit;
}

if (isTokenNotValid($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Requête refusée pour des raisons de sécurité.');
}

$idArt = filter_input(INPUT_POST, 'id_art', FILTER_VALIDATE_INT);

if ($idArt === false || $idArt === null || $idArt < 1) {
    http_response_code(400);
    exit('Identifiant invalide');
}

$bdd = getBD();

try {
    $bdd->beginTransaction();
    libererReservationsExpirees($bdd);

    $reservation = $bdd->prepare(
        'SELECT id_reservation, quantite
         FROM reservations
         WHERE id_art = :id_art AND id_client = :id_client
         FOR UPDATE'
    );
    $reservation->execute([
        'id_art' => $idArt,
        'id_client' => (int) $_SESSION['client']['id_client']
    ]);
    $ligneReservation = $reservation->fetch();

    if ($ligneReservation) {
        $restaurerStock = $bdd->prepare(
            'UPDATE articles
             SET quantite = quantite + :quantite
             WHERE id_art = :id_art'
        );
        $restaurerStock->execute([
            'quantite' => (int) $ligneReservation['quantite'],
            'id_art' => $idArt
        ]);

        $supprimerReservation = $bdd->prepare(
            'DELETE FROM reservations WHERE id_reservation = :id_reservation'
        );
        $supprimerReservation->execute([
            'id_reservation' => (int) $ligneReservation['id_reservation']
        ]);
    }

    $bdd->commit();
} catch (PDOException $exception) {
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    http_response_code(500);
    exit('Le retrait du panier n’a pas pu être effectué.');
}

$panierMisAJour = [];

foreach ($_SESSION['panier'] ?? [] as $ligne) {
    $idLigne = filter_var($ligne['id_art'] ?? null, FILTER_VALIDATE_INT);

    if ($idLigne === $idArt) {
        continue;
    }

    $panierMisAJour[] = $ligne;
}

if ($panierMisAJour) {
    $_SESSION['panier'] = $panierMisAJour;
} else {
    unset($_SESSION['panier']);
}

header('Location: panier.php');
exit;
