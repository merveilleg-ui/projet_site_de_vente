<?php
require_once __DIR__ . '/../client/session_bootstrap.php';
require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../client/csrf.php';
require_once __DIR__ . '/reservations.php';

if (($_GET['paiement'] ?? '') === 'annule') {
    unset($_SESSION['stripe_checkout_attempt']);
}

nettoyerReservationsExpirees(getBD());

if (!isset($_SESSION['client'])) {
    header('Location: ../client/connexion.php');
    exit;
}

$bdd = getBD();
$_SESSION['panier'] = synchroniserPanierAvecReservations(
    $bdd,
    (int) $_SESSION['client']['id_client']
);

if (!$_SESSION['panier']) {
    header('Location: panier.php');
    exit;
}

$quantites = [];

foreach ($_SESSION['panier'] ?? [] as $ligne) {
    $idArt = filter_var($ligne['id_art'] ?? null, FILTER_VALIDATE_INT);
    $quantite = filter_var($ligne['quantite'] ?? null, FILTER_VALIDATE_INT);

    if ($idArt && $quantite && $quantite > 0) {
        $quantites[$idArt] = ($quantites[$idArt] ?? 0) + $quantite;
    }
}

$articles = [];
$montantCommande = 0;
$requete = $bdd->prepare(
    'SELECT id_art, nom, prix FROM articles WHERE id_art = :id_art'
);

foreach ($quantites as $idArt => $quantite) {
    $requete->execute(['id_art' => $idArt]);
    $article = $requete->fetch();

    if ($article) {
        $prixTotal = (float) $article['prix'] * $quantite;
        $article['quantite_demandee'] = $quantite;
        $article['prix_total'] = $prixTotal;
        $articles[] = $article;
        $montantCommande += $prixTotal;
    }
}

if (!$articles) {
    header('Location: panier.php');
    exit;
}

function securise($texte)
{
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}

$client = $_SESSION['client'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../styles/styles.css">
    <title>Récapitulatif de votre commande - JOKEYS</title>
</head>
<body>

<header class="site-header">
    <h1>JOKEYS</h1>
</header>

<main class="page-commande">
    <h2>Récapitulatif de votre commande :</h2>
    <?php if (($_GET['paiement'] ?? '') === 'annule'): ?>
        <p>Le paiement a été annulé. Votre panier est conservé.</p>
    <?php endif; ?>

    <table class="table-panier">
        <thead>
            <tr>
                <th>Article</th>
                <th>Quantité</th>
                <th>Prix total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($articles as $article): ?>
                <tr>
                    <td><?= securise($article['nom']) ?></td>
                    <td><?= (int) $article['quantite_demandee'] ?></td>
                    <td><?= number_format($article['prix_total'], 2, ',', ' ') ?> €</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <p class="montant-commande">
        <strong>Montant de votre commande :</strong>
        <?= number_format($montantCommande, 2, ',', ' ') ?> €
    </p>

    <div class="adresse-livraison">
        <p>La commande sera expédiée à l’adresse suivante :</p>
        <p>
            <?= securise($client['nom'] ?? '') ?>
            <?= securise($client['prenom'] ?? '') ?><br>
            <?= nl2br(securise($client['adresse'] ?? '')) ?>
        </p>
    </div>

    <form action="payer.php" method="post">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(getToken(), ENT_QUOTES, 'UTF-8') ?>"
        >
        <button class="bouton-retour" type="submit">Valider</button>
    </form>

    <a id="retour" href="../index.php">Retour</a>
</main>

<?php
$cheminMessages = '../client/messages.php';
require __DIR__ . '/../client/messagerie_widget.php';
?>

</body>
</html>
