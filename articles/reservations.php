<?php

const RESERVATION_DURATION_MINUTES = 1;
const CHECKOUT_RESERVATION_DURATION_MINUTES = 30;

function nettoyerReservationsExpirees(PDO $bdd): void
{
    $transactionLocale = !$bdd->inTransaction();

    if ($transactionLocale) {
        $bdd->beginTransaction();
    }

    try {
        libererReservationsExpirees($bdd);

        if ($transactionLocale) {
            $bdd->commit();
        }
    } catch (Throwable $exception) {
        if ($transactionLocale && $bdd->inTransaction()) {
            $bdd->rollBack();
        }
        throw $exception;
    }
}

function libererReservationsExpirees(PDO $bdd): void
{
    $requete = $bdd->query(
        'SELECT id_reservation, id_art, quantite
         FROM reservations
         WHERE expire_at <= NOW()
         FOR UPDATE'
    );
    $reservations = $requete->fetchAll();

    if (!$reservations) {
        return;
    }

    $restaurerStock = $bdd->prepare(
        'UPDATE articles
         SET quantite = quantite + :quantite
         WHERE id_art = :id_art'
    );
    $supprimer = $bdd->prepare(
        'DELETE FROM reservations WHERE id_reservation = :id_reservation'
    );

    foreach ($reservations as $reservation) {
        $restaurerStock->execute([
            'quantite' => (int) $reservation['quantite'],
            'id_art' => (int) $reservation['id_art']
        ]);
        $supprimer->execute([
            'id_reservation' => (int) $reservation['id_reservation']
        ]);
    }
}

function synchroniserPanierAvecReservations(
    PDO $bdd,
    int $idClient
): array {
    $requete = $bdd->prepare(
        'SELECT id_art, quantite
         FROM reservations
         WHERE id_client = :id_client AND expire_at > NOW()'
    );
    $requete->execute(['id_client' => $idClient]);

    $panier = [];
    foreach ($requete->fetchAll() as $reservation) {
        $panier[] = [
            'id_art' => (int) $reservation['id_art'],
            'quantite' => (int) $reservation['quantite']
        ];
    }

    return $panier;
}
