<?php

require_once __DIR__ . '/../client/session_bootstrap.php';
require_once __DIR__ . '/../bd.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}

$client = $_SESSION['client'] ?? [];
$idClient = filter_var($client['id_client'] ?? null, FILTER_VALIDATE_INT);
$idStripeClient = $client['ID_STRIPE'] ?? '';
$idSession = filter_input(INPUT_GET, 'session_id', FILTER_UNSAFE_RAW);

if (!$idClient || !is_string($idStripeClient) || $idStripeClient === '') {
    header('Location: ../client/connexion.php');
    exit;
}

if (!is_string($idSession) || !preg_match('/^cs_(test|live)_[A-Za-z0-9]+$/', $idSession)) {
    http_response_code(400);
    exit('Identifiant de paiement invalide.');
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../stripe.php';

try {
    $checkoutSession = $stripe->checkout->sessions->retrieve($idSession, [
        'expand' => ['line_items.data.price']
    ]);
} catch (\Stripe\Exception\ApiErrorException $exception) {
    http_response_code(502);
    exit('Le paiement n’a pas pu être vérifié auprès de Stripe.');
}

$stripeCustomerId = is_string($checkoutSession->customer)
    ? $checkoutSession->customer
    : ($checkoutSession->customer->id ?? '');
$clientReferenceId = (string) ($checkoutSession->client_reference_id ?? '');
$metadataClientId = (string) ($checkoutSession->metadata->id_client ?? '');

if (
    $checkoutSession->mode !== 'payment'
    || $checkoutSession->status !== 'complete'
    || $checkoutSession->payment_status !== 'paid'
    || $stripeCustomerId !== $idStripeClient
    || $clientReferenceId !== (string) $idClient
    || $metadataClientId !== (string) $idClient
) {
    http_response_code(409);
    exit('Le paiement n’est pas confirmé pour ce compte.');
}

$lineItems = $checkoutSession->line_items->data ?? [];
if (!$lineItems || ($checkoutSession->line_items->has_more ?? false)) {
    http_response_code(409);
    exit('Les articles payés n’ont pas pu être vérifiés.');
}

$bdd = getBD();
$selectionArticle = $bdd->prepare(
    'SELECT id_art, nom, prix, ID_STRIPE
     FROM articles
     WHERE ID_STRIPE_PRICE = :id_stripe_price'
);
$articlesPayes = [];
$incoherenceStripe = false;

foreach ($lineItems as $lineItem) {
    $priceId = is_string($lineItem->price)
        ? $lineItem->price
        : ($lineItem->price->id ?? '');
    $quantite = filter_var($lineItem->quantity, FILTER_VALIDATE_INT);

    if (!is_string($priceId) || $priceId === '' || !$quantite || $quantite < 1) {
        http_response_code(409);
        exit('Une ligne du paiement est invalide.');
    }

    $selectionArticle->execute(['id_stripe_price' => $priceId]);
    $articleStripe = $selectionArticle->fetch();

    if (!$articleStripe) {
        http_response_code(409);
        exit('Un produit payé n’est pas associé à un article du site.');
    }

    $stripePrice = $lineItem->price;
    if (!is_object($stripePrice)) {
        http_response_code(409);
        exit('Le tarif Stripe associé à cet article est invalide.');
    }

    $stripeProductId = is_string($stripePrice->product ?? null)
        ? $stripePrice->product
        : ($stripePrice->product->id ?? '');
    $prixStripeEnCentimes = filter_var(
        $stripePrice->unit_amount ?? null,
        FILTER_VALIDATE_INT
    );

    if (
        $stripePrice->currency !== 'eur'
        || $prixStripeEnCentimes === false
        || $prixStripeEnCentimes !== (int) round((float) $articleStripe['prix'] * 100)
        || $stripeProductId !== $articleStripe['ID_STRIPE']
    ) {
        $incoherenceStripe = true;
        error_log(sprintf(
            'Paid Stripe checkout %s has a product/price mismatch for article %d (%s): price=%s, product=%s, amount=%s %s; expected product=%s, amount=%s EUR.',
            $idSession,
            (int) $articleStripe['id_art'],
            $articleStripe['nom'],
            $priceId,
            $stripeProductId,
            $stripePrice->unit_amount_decimal ?? $stripePrice->unit_amount ?? 'unknown',
            $stripePrice->currency ?? 'unknown',
            $articleStripe['ID_STRIPE'] ?? 'missing',
            (int) round((float) $articleStripe['prix'] * 100)
        ));
    }

    $idArt = (int) $articleStripe['id_art'];
    $articlesPayes[$idArt] = ($articlesPayes[$idArt] ?? 0) + $quantite;
}

try {
    $bdd->beginTransaction();

    $commandeExistante = $bdd->prepare(
        'SELECT 1 FROM commandes WHERE stripe_session_id = :stripe_session_id LIMIT 1'
    );
    $commandeExistante->execute(['stripe_session_id' => $idSession]);

    if ($commandeExistante->fetchColumn()) {
        $bdd->commit();
    } else {
        $verifierReservation = $bdd->prepare(
            'SELECT quantite
             FROM reservations
             WHERE id_art = :id_art
               AND id_client = :id_client
               AND expire_at > NOW()
             FOR UPDATE'
        );
        $insererCommande = $bdd->prepare(
            'INSERT INTO commandes
                (id_art, id_client, quantite, stripe_session_id)
             VALUES
                (:id_art, :id_client, :quantite, :stripe_session_id)'
        );
        $supprimerReservation = $bdd->prepare(
            'DELETE FROM reservations
             WHERE id_art = :id_art AND id_client = :id_client'
        );

        foreach ($articlesPayes as $idArt => $quantite) {
            $verifierReservation->execute([
                'id_art' => $idArt,
                'id_client' => $idClient
            ]);
            $reservation = $verifierReservation->fetch();

            if (!$reservation || (int) $reservation['quantite'] !== $quantite) {
                throw new RuntimeException(
                    'Le paiement est confirmé, mais une réservation de stock a expiré. Contactez la boutique.'
                );
            }

            $insererCommande->execute([
                'id_art' => $idArt,
                'id_client' => $idClient,
                'quantite' => $quantite,
                'stripe_session_id' => $idSession
            ]);
            $supprimerReservation->execute([
                'id_art' => $idArt,
                'id_client' => $idClient
            ]);
        }

        $bdd->commit();
    }
} catch (PDOException $exception) {
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    http_response_code(500);
    exit('Le paiement est confirmé, mais la commande n’a pas pu être enregistrée. Contactez la boutique.');
} catch (RuntimeException $exception) {
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    http_response_code(409);
    exit($exception->getMessage());
}

unset($_SESSION['panier'], $_SESSION['stripe_checkout_attempt']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../styles/styles.css">
    <title>Commande enregistrée - JOKEYS</title>
</head>
<body>
<main class="page-commande">
    <p>Votre paiement est confirmé et votre commande a bien été enregistrée.</p>
    <?php if ($incoherenceStripe): ?>
        <p>Un écart de configuration Stripe a été détecté. Vérifiez les identifiants produit et prix associés à vos articles avant un prochain achat.</p>
    <?php endif; ?>
    <a id="retour" href="../index.php">Retour à l’accueil</a>
</main>
<?php
$cheminMessages = '../client/messages.php';
require __DIR__ . '/../client/messagerie_widget.php';
?>
</body>
</html>
