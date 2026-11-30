<?php
require_once __DIR__ . '/../client/session_bootstrap.php';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../client/csrf.php';
require_once __DIR__ . '/reservations.php';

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
    unset($_SESSION['panier']);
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
        $prixUnitaire = (float) $article['prix'];
        $prixTotal = $prixUnitaire * $quantite;
        $article['quantite_demandee'] = $quantite;
        $article['prix_total'] = $prixTotal;
        $articles[] = $article;
        $montantCommande += $prixTotal;
    }
}

function securise($texte)
{
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../styles/styles.css">
    <title>Votre panier - JOKEYS</title>
</head>
<body>

<header class="site-header">
    <h1>JOKEYS</h1>
</header>

<main class="page-panier">
    <h2>Votre panier</h2>

    <?php if (!$articles): ?>
        <p>Votre panier ne contient aucun article.</p>
    <?php else: ?>
        <table class="table-panier">
            <thead>
                <tr>
                    <th>Id</th>
                    <th>Article</th>
                    <th>Prix unitaire</th>
                    <th>Nombre d'exemplaires</th>
                    <th>Prix calculé</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($articles as $article): ?>
                    <tr>
                        <td><?= (int) $article['id_art'] ?></td>
                        <td><?= securise($article['nom']) ?></td>
                        <td><?= number_format((float) $article['prix'], 2, ',', ' ') ?> €</td>
                        <td><?= (int) $article['quantite_demandee'] ?></td>
                        <td><?= number_format($article['prix_total'], 2, ',', ' ') ?> €</td>
                        <td>
                            <form action="retirer.php" method="post">
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars(getToken(), ENT_QUOTES, 'UTF-8') ?>"
                                >
                                <input type="hidden" name="id_art" value="<?= (int) $article['id_art'] ?>">
                                <button class="bouton-retirer" type="submit">Retirer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5">Montant de la commande</th>
                    <th><?= number_format($montantCommande, 2, ',', ' ') ?> €</th>
                </tr>
            </tfoot>
        </table>
        <a class="bouton-retour" href="commande.php">Passer la commande</a>
    <?php endif; ?>

    <a id="retour" href="../index.php">Retour</a>
</main>

<?php
$cheminMessages = '../client/messages.php';
require __DIR__ . '/../client/messagerie_widget.php';
?>

</body>
</html>