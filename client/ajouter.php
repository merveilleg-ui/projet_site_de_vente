<?php

require_once __DIR__ . '/session_bootstrap.php';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/../articles/reservations.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée');
}

if (!isset($_SESSION['client'])) {
    header('Location: connexion.php');
    exit;
}

if (isTokenNotValid($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Requête refusée pour des raisons de sécurité.');
}

$idArt = filter_input(INPUT_POST, 'id_art', FILTER_VALIDATE_INT);

if ($idArt === false || $idArt === null || $idArt < 1) {
    exit('Identifiant invalide');
}

$quantite = filter_input(INPUT_POST, 'quantite', FILTER_VALIDATE_INT);

if ($quantite === false || $quantite === null || $quantite < 1) {
    exit('Quantité invalide');
}

if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

$bdd = getBD();
$reservationExistante = false;

try {
    $bdd->beginTransaction();
    libererReservationsExpirees($bdd);

    $requete = $bdd->prepare(
        'SELECT id_art, quantite FROM articles WHERE id_art = :id_art FOR UPDATE'
    );
    $requete->execute(['id_art' => $idArt]);
    $article = $requete->fetch(PDO::FETCH_ASSOC);

    if (!$article) {
        throw new RuntimeException('Article introuvable');
    }

    if ($quantite > (int) $article['quantite']) {
        throw new RuntimeException('Quantité demandée indisponible');
    }

    $retirerStock = $bdd->prepare(
        'UPDATE articles
         SET quantite = quantite - :quantite
         WHERE id_art = :id_art AND quantite >= :quantite'
    );
    $retirerStock->execute([
        'quantite' => $quantite,
        'id_art' => $idArt
    ]);

    if ($retirerStock->rowCount() !== 1) {
        throw new RuntimeException('Quantité demandée indisponible');
    }

    $reservationActuelle = $bdd->prepare(
        'SELECT id_reservation
         FROM reservations
         WHERE id_art = :id_art AND id_client = :id_client
         FOR UPDATE'
    );
    $reservationActuelle->execute([
        'id_art' => $idArt,
        'id_client' => (int) $_SESSION['client']['id_client']
    ]);
    $reservationExistante = (bool) $reservationActuelle->fetchColumn();

    $reservation = $bdd->prepare(
        'INSERT INTO reservations (id_art, id_client, quantite, expire_at)
         VALUES (:id_art, :id_client, :quantite, DATE_ADD(NOW(), INTERVAL '
            . RESERVATION_DURATION_MINUTES . ' MINUTE))
         ON DUPLICATE KEY UPDATE
             quantite = quantite + VALUES(quantite),
             expire_at = DATE_ADD(NOW(), INTERVAL '
            . RESERVATION_DURATION_MINUTES . ' MINUTE)'
    );
    $reservation->execute([
        'id_art' => $idArt,
        'id_client' => (int) $_SESSION['client']['id_client'],
        'quantite' => $quantite
    ]);

    $bdd->commit();
} catch (PDOException $exception) {
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    http_response_code(500);
    exit('La réservation n’a pas pu être créée.');
} catch (RuntimeException $exception) {
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    http_response_code(409);
    exit($exception->getMessage());
}

if (!$reservationExistante) {
    $_SESSION['panier'] = array_values(array_filter(
        $_SESSION['panier'],
        static function (array $ligne) use ($idArt): bool {
            return (int) ($ligne['id_art'] ?? 0) !== $idArt;
        }
    ));
}

$_SESSION['panier'][] = [
    'id_art' => $idArt,
    'quantite' => $quantite
];

header('Location: ../index.php');
exit;