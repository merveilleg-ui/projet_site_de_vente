<?php

require_once __DIR__ . '/../client/session_bootstrap.php';

require_once __DIR__ . '/../bd.php';

if (!isset($_SESSION['client']['id_client'])) {
    header('Location: ../client/connexion.php');
    exit;
}

$bdd = getBD();
$requete = $bdd->prepare(
    'SELECT commandes.id_commande, commandes.id_art, articles.nom,
            articles.prix, commandes.quantite, commandes.envoi
     FROM commandes
     INNER JOIN articles ON articles.id_art = commandes.id_art
     WHERE commandes.id_client = :id_client
     ORDER BY commandes.id_commande DESC'
);
$requete->execute([
    'id_client' => (int) $_SESSION['client']['id_client']
]);
$commandes = $requete->fetchAll();

function securise($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../styles/styles.css">
    <title>Historique des commandes - JOKEYS</title>
</head>
<body>

<header class="site-header">
    <h1>JOKEYS</h1>
</header>

<main class="page-commande">
    <h2>Historique des commandes</h2>

    <?php if (!$commandes): ?>
        <p>Vous n'avez encore passé aucune commande.</p>
    <?php else: ?>
        <table class="table-panier">
            <thead>
                <tr>
                    <th>Identifiant de commande</th>
                    <th>Identifiant de l'article</th>
                    <th>Article</th>
                    <th>Prix</th>
                    <th>Quantité</th>
                    <th>État</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($commandes as $commande): ?>
                    <tr>
                        <td><?= (int) $commande['id_commande'] ?></td>
                        <td><?= (int) $commande['id_art'] ?></td>
                        <td><?= securise($commande['nom']) ?></td>
                        <td><?= number_format((float) $commande['prix'], 2, ',', ' ') ?> €</td>
                        <td><?= (int) $commande['quantite'] ?></td>
                        <td>
                            <?= (int) $commande['envoi'] === 1
                                ? 'Envoyée'
                                : 'Non envoyée' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <a id="retour" href="../index.php">Retour à l'accueil</a>
</main>

<?php
$cheminMessages = '../client/messages.php';
require __DIR__ . '/../client/messagerie_widget.php';
?>

</body>
</html>
