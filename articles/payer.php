<?php

require_once __DIR__ . '/../client/session_bootstrap.php';
require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../client/csrf.php';
require_once __DIR__ . '/reservations.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}

if (isTokenNotValid($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Requête refusée pour des raisons de sécurité.');
}

$client = $_SESSION['client'] ?? [];
$idClient = filter_var($client['id_client'] ?? null, FILTER_VALIDATE_INT);
$idStripeClient = $client['ID_STRIPE'] ?? '';

if (!$idClient || !is_string($idStripeClient) || $idStripeClient === '') {
    http_response_code(409);
    exit('Votre compte Stripe de test n’est pas associé à votre compte client.');
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../stripe.php';

$bdd = getBD();
$_SESSION['panier'] = synchroniserPanierAvecReservations(
    $bdd,
    $idClient
);

$quantites = [];
foreach ($_SESSION['panier'] as $ligne) {
    $idArt = filter_var($ligne['id_art'] ?? null, FILTER_VALIDATE_INT);
    $quantite = filter_var($ligne['quantite'] ?? null, FILTER_VALIDATE_INT);

    if ($idArt && $quantite && $idArt > 0 && $quantite > 0) {
        $quantites[$idArt] = ($quantites[$idArt] ?? 0) + $quantite;
    }
}

if (!$quantites) {
    header('Location: panier.php');
    exit;
}

$selectionArticle = $bdd->prepare(
    'SELECT ID_STRIPE_PRICE
     FROM articles
     WHERE id_art = :id_art'
);
$lineItems = [];

foreach ($quantites as $idArt => $quantite) {
    $selectionArticle->execute(['id_art' => $idArt]);
    $idStripePrice = $selectionArticle->fetchColumn();

    if (!is_string($idStripePrice) || !preg_match('/^price_[A-Za-z0-9]+$/', $idStripePrice)) {
        http_response_code(409);
        exit('Un article du panier n’a pas d’identifiant de prix Stripe valide.');
    }

    $lineItems[] = [
        'price' => $idStripePrice,
        'quantity' => $quantite
    ];
}

try {
    $bdd->beginTransaction();
    $verifierReservation = $bdd->prepare(
        'SELECT quantite
         FROM reservations
         WHERE id_art = :id_art
           AND id_client = :id_client
           AND expire_at > NOW()
         FOR UPDATE'
    );
    $prolongerReservation = $bdd->prepare(
        'UPDATE reservations
         SET expire_at = DATE_ADD(NOW(), INTERVAL '
            . CHECKOUT_RESERVATION_DURATION_MINUTES . ' MINUTE)
         WHERE id_art = :id_art AND id_client = :id_client'
    );

    foreach ($quantites as $idArt => $quantite) {
        $verifierReservation->execute([
            'id_art' => $idArt,
            'id_client' => $idClient
        ]);
        $reservation = $verifierReservation->fetch();

        if (!$reservation || (int) $reservation['quantite'] !== $quantite) {
            throw new RuntimeException(
                'Une réservation a expiré. Veuillez vérifier votre panier.'
            );
        }

        $prolongerReservation->execute([
            'id_art' => $idArt,
            'id_client' => $idClient
        ]);
    }

    $bdd->commit();
} catch (PDOException $exception) {
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    http_response_code(500);
    exit('Les réservations ne peuvent pas être vérifiées actuellement.');
} catch (RuntimeException $exception) {
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    http_response_code(409);
    exit($exception->getMessage());
}

$checkoutAttempt = $_SESSION['stripe_checkout_attempt'] ?? null;
if (
    !is_array($checkoutAttempt)
    || !isset($checkoutAttempt['id'], $checkoutAttempt['expires_at'])
    || !is_string($checkoutAttempt['id'])
    || !is_int($checkoutAttempt['expires_at'])
    || $checkoutAttempt['expires_at'] <= time()
) {
    $checkoutAttempt = [
        'id' => bin2hex(random_bytes(16)),
        'expires_at' => time() + CHECKOUT_RESERVATION_DURATION_MINUTES * 60
    ];
    $_SESSION['stripe_checkout_attempt'] = $checkoutAttempt;
}

$basketFingerprint = hash(
    'sha256',
    json_encode([
        $idClient,
        $checkoutAttempt['id'],
        $lineItems
    ], JSON_THROW_ON_ERROR)
);

try {
    $checkoutSession = $stripe->checkout->sessions->create([
        'customer' => $idStripeClient,
        'client_reference_id' => (string) $idClient,
        'metadata' => ['id_client' => (string) $idClient],
        'success_url' => $stripeBaseUrl
            . '/articles/acheter.php?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => $stripeBaseUrl . '/articles/commande.php?paiement=annule',
        'mode' => 'payment',
        'automatic_tax' => ['enabled' => false],
        'line_items' => $lineItems,
        'expires_at' => $checkoutAttempt['expires_at']
    ], [
        'idempotency_key' => 'checkout-' . $idClient . '-' . $basketFingerprint
    ]);
} catch (\Stripe\Exception\ApiErrorException $exception) {
    http_response_code(502);
    exit('Stripe n’a pas pu créer la session de paiement. Vérifiez votre configuration et réessayez.');
}

header('HTTP/1.1 303 See Other');
header('Location: ' . $checkoutSession->url);
exit;
