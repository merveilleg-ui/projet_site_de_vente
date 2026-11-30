<?php
require_once __DIR__ . '/client/session_bootstrap.php';

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/bd.php';
require_once __DIR__ . '/client/csrf.php';
require_once __DIR__ . '/bd.php';
require_once __DIR__ . '/articles/reservations.php';

nettoyerReservationsExpirees(getBD());

$bdd = getBD();
$rep = $bdd->query(
    'SELECT a.*, COALESCE(avis.note_moyenne, 0) AS note_moyenne,
            COALESCE(avis.total_commentaires, 0) AS total_commentaires
     FROM articles a
     LEFT JOIN (
         SELECT id_art, AVG(note) AS note_moyenne, COUNT(*) AS total_commentaires
         FROM commentaires
         GROUP BY id_art
     ) avis ON avis.id_art = a.id_art
     ORDER BY COALESCE(avis.note_moyenne, 0) DESC,
              COALESCE(avis.total_commentaires, 0) DESC, a.id_art ASC'
);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="styles/styles.css?v=5">
    <title>JOKEYS SITE</title>
</head>
<body>

<header class="site-header">
    <div class="identite">
        <h1>JOKEYS</h1>
        <p>Stylé de la tête aux clés !</p>
    </div>

    <nav class="navigation">
        <a href="contact/contact.php">Contact</a>

        <?php if (!isset($_SESSION['client'])): ?>
            <a href="client/connexion.php">Connexion</a>
            <a href="client/nouveau.php">Inscription</a>
        <?php else: ?>
            <span>
                Bonjour
                <?= htmlspecialchars($_SESSION['client']['prenom'], ENT_QUOTES, 'UTF-8') ?>
                <?= htmlspecialchars($_SESSION['client']['nom'], ENT_QUOTES, 'UTF-8') ?>
            </span>
            <a href="articles/panier.php">Mon panier</a>
            <a href="articles/historique.php">Historique</a>
            <form action="client/deconnexion.php" method="post">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(getToken(), ENT_QUOTES, 'UTF-8') ?>"
                >
                <button type="submit">Déconnexion</button>
            </form>
        <?php endif; ?>
    </nav>
</header>

<main class="articles">
    <?php $rangProduit = 0; ?>
    <?php while ($ligne = $rep->fetch(PDO::FETCH_ASSOC)): ?>
        <article class="produit<?= $rangProduit === 0 ? ' produit-moment' : '' ?>">
            <?php if ($rangProduit === 0): ?>
                <span
                    class="badge-produit-moment"
                    role="img"
                    aria-label="Produit du moment"
                    title="Produit du moment"
                ></span>
            <?php endif; ?>
            <a href="articles/article.php?id_art=<?= (int) $ligne['id_art'] ?>">
                <img
                    class="im_prod"
                    src="<?= htmlspecialchars($ligne['url_photo'], ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars($ligne['nom'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <h2 class="nom">
                    <?= htmlspecialchars($ligne['nom'], ENT_QUOTES, 'UTF-8') ?>
                </h2>

                <p class="prix">
                    <?= htmlspecialchars($ligne['prix'], ENT_QUOTES, 'UTF-8') ?> €
                </p>

                <p class="note-carte">
                    <?= number_format((float) $ligne['note_moyenne'], 1, ',', ' ') ?>/5
                    <?= str_repeat('★', (int) round((float) $ligne['note_moyenne'])) ?>
                    (<?= (int) $ligne['total_commentaires'] ?>)
                </p>

                <p class="stock">
                    Stock : <?= (int) $ligne['quantite'] ?>
                </p>
            </a>
        </article>
        <?php $rangProduit++; ?>
    <?php endwhile; ?>
</main>

<?php $rep->closeCursor(); ?>

<?php
$cheminMessages = 'client/messages.php';
require __DIR__ . '/client/messagerie_widget.php';
?>

</body>
</html>