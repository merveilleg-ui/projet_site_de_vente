<?php
require_once __DIR__ . '/../client/session_bootstrap.php';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../client/csrf.php';
require_once __DIR__ . '/reservations.php';

nettoyerReservationsExpirees(getBD());

$bdd = getBD();

$id_art = filter_input(INPUT_GET, 'id_art', FILTER_VALIDATE_INT);

if (!$id_art) {
    exit('Identifiant invalide.');
}

$requete = $bdd->prepare(
    'SELECT * FROM articles WHERE id_art = :id_art'
);

$requete->execute([
    'id_art' => $id_art
]);

$article = $requete->fetch();

if (!$article) {
    exit('Article introuvable.');
}

function securise($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

$idClient = (int) ($_SESSION['client']['id_client'] ?? 0);
$interactionToken = getToken();
$stats = $bdd->prepare(
    'SELECT COUNT(*) AS total, COALESCE(AVG(note), 0) AS moyenne,
            SUM(note = 5) AS etoiles_5, SUM(note = 4) AS etoiles_4,
            SUM(note = 3) AS etoiles_3, SUM(note = 2) AS etoiles_2,
            SUM(note = 1) AS etoiles_1
     FROM commentaires WHERE id_art = :id_art'
);
$stats->execute(['id_art' => $id_art]);
$statistiques = $stats->fetch();

$commentaires = $bdd->prepare(
    'SELECT c.id_commentaire, c.id_client, c.note, c.commentaire, c.created_at,
            cl.prenom, cl.nom, COUNT(l.id_client) AS likes,
            MAX(l.id_client = :id_client) AS aime
     FROM commentaires c
     INNER JOIN clients cl ON cl.id_client = c.id_client
     LEFT JOIN commentaires_likes l ON l.id_commentaire = c.id_commentaire
     WHERE c.id_art = :id_art
     GROUP BY c.id_commentaire, c.id_client, c.note, c.commentaire, c.created_at,
              cl.prenom, cl.nom
     ORDER BY c.created_at DESC, c.id_commentaire DESC'
);
$commentaires->execute(['id_art' => $id_art, 'id_client' => $idClient]);
$listeCommentaires = $commentaires->fetchAll();

$achat = $bdd->prepare(
    'SELECT 1 FROM commandes WHERE id_art = :id_art AND id_client = :id_client LIMIT 1'
);
$achat->execute(['id_art' => $id_art, 'id_client' => $idClient]);
$peutCommenter = (bool) $achat->fetchColumn();

$rechercheQuestion = trim((string) ($_GET['q'] ?? ''));
$questionsRequete = $bdd->prepare(
    'SELECT q.id_question, q.id_client, q.contenu, q.created_at,
            c.prenom, c.nom
     FROM questions q
     INNER JOIN clients c ON c.id_client = q.id_client
     WHERE q.id_art = :id_art
       AND (:recherche = "" OR q.contenu LIKE :motif)
     ORDER BY q.created_at DESC, q.id_question DESC'
);
$questionsRequete->execute([
    'id_art' => $id_art,
    'recherche' => $rechercheQuestion,
    'motif' => '%' . $rechercheQuestion . '%'
]);
$questions = $questionsRequete->fetchAll();

$reponses = [];
if ($questions) {
    $idsQuestions = array_column($questions, 'id_question');
    $marqueurs = implode(',', array_fill(0, count($idsQuestions), '?'));
    $reponsesRequete = $bdd->prepare(
        'SELECT r.id_reponse, r.id_question, r.id_reponse_parent,
                r.id_client, r.contenu, r.created_at,
                c.prenom, c.nom
         FROM reponses r
         INNER JOIN clients c ON c.id_client = r.id_client
         WHERE r.id_question IN (' . $marqueurs . ')
         ORDER BY r.created_at ASC, r.id_reponse ASC'
    );
    $reponsesRequete->execute($idsQuestions);
    foreach ($reponsesRequete->fetchAll() as $reponse) {
        $parentId = $reponse['id_reponse_parent'] === null
            ? 0
            : (int) $reponse['id_reponse_parent'];
        $reponses[$reponse['id_question']][$parentId][] = $reponse;
    }
}

$noteMoyenne = (float) ($statistiques['moyenne'] ?? 0);

function afficherReponses(
    int $idQuestion,
    int $idParent,
    array $reponses,
    int $idArt,
    int $idClient,
    string $interactionToken
): void {
    foreach ($reponses[$idQuestion][$idParent] ?? [] as $reponse): ?>
        <div class="reponse-interaction">
            <strong><?= securise($reponse['prenom'] . ' ' . $reponse['nom']) ?></strong>
            <time datetime="<?= securise($reponse['created_at']) ?>"><?= securise($reponse['created_at']) ?></time>
            <p><?= nl2br(securise($reponse['contenu'])) ?></p>
            <?php if ($idClient > 0): ?>
                <?php if ($idClient === (int) $reponse['id_client']): ?>
                    <form action="../client/questions.php" method="post" class="form-inline">
                        <input type="hidden" name="csrf_token" value="<?= securise($interactionToken) ?>">
                        <input type="hidden" name="id_art" value="<?= $idArt ?>">
                        <input type="hidden" name="id_reponse" value="<?= (int) $reponse['id_reponse'] ?>">
                        <input type="hidden" name="action" value="supprimer_reponse">
                        <button type="submit">Delete</button>
                    </form>
                <?php endif; ?>
                <form action="../client/questions.php" method="post" class="form-reponse">
                    <input type="hidden" name="csrf_token" value="<?= securise($interactionToken) ?>">
                    <input type="hidden" name="id_art" value="<?= $idArt ?>">
                    <input type="hidden" name="id_question" value="<?= $idQuestion ?>">
                    <input type="hidden" name="id_reponse_parent" value="<?= (int) $reponse['id_reponse'] ?>">
                    <input type="hidden" name="action" value="reponse">
                    <input name="contenu" maxlength="1000" placeholder="Reply to this answer" required>
                    <button type="submit">Reply</button>
                </form>
            <?php endif; ?>
            <?php afficherReponses(
                $idQuestion,
                (int) $reponse['id_reponse'],
                $reponses,
                $idArt,
                $idClient,
                $interactionToken
            ); ?>
        </div>
    <?php endforeach;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../styles/styles.css?v=3">
    <title><?php echo securise($article['nom']); ?></title>
</head>
<body>

<header class="site-header">
    <div class="identite">
        <h1>JOKEYS</h1>
        <p>Stylé de la tête aux clés !</p>
    </div>

    <nav class="navigation">
        <a href="../index.php">Boutique</a>
        <a href="../articles/panier.php">Mon panier</a>
        <?php if (isset($_SESSION['client'])): ?>
            <a href="../articles/historique.php">Historique</a>
            <form action="../client/deconnexion.php" method="post">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(getToken(), ENT_QUOTES, 'UTF-8') ?>"
                >
                <button type="submit">Déconnexion</button>
            </form>
        <?php else: ?>
            <a href="../client/connexion.php">Connexion</a>
        <?php endif; ?>
    </nav>
</header>

<main class="detail-produit">
    <div class="detail-image">
        <img
            class="image-detail"
            src="../<?php echo securise($article['url_photo']); ?>"
            alt="<?php echo securise($article['nom']); ?>"
        >
    </div>

    <div class="detail-informations">
        <p class="fil-ariane"><a href="../index.php">Boutique</a> / Produit</p>
        <h2><?php echo securise($article['nom']); ?></h2>

        <p class="detail-prix">
            <?php echo number_format((float) $article['prix'], 2, ',', ' '); ?> €
        </p>

        <p class="description">
            <?php echo nl2br(securise($article['description'])); ?>
        </p>

        <p class="detail-stock">
            <?= (int) $article['quantite'] > 0
                ? 'En stock'
                : 'Rupture de stock' ?>
        </p>

        <?php if (isset($_SESSION['client']) && (int) $article['quantite'] > 0): ?>
            <form action="../client/ajouter.php" method="post">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(getToken(), ENT_QUOTES, 'UTF-8') ?>"
                >
                <input
                    type="hidden"
                    name="id_art"
                    value="<?= (int) $article['id_art'] ?>"
                >

                <label for="quantite">Quantité</label>
                <div class="ajout-panier">
                    <input
                        type="number"
                        id="quantite"
                        name="quantite"
                        min="1"
                        max="<?= (int) $article['quantite'] ?>"
                        value="1"
                        required
                    >
                    <input type="submit" value="Ajouter au panier">
                </div>
            </form>
        <?php elseif (!isset($_SESSION['client'])): ?>
            <p><a class="lien-connexion" href="../client/connexion.php">
                Connectez-vous pour commander
            </a></p>
        <?php endif; ?>

        <a class="lien-retour" href="../index.php">Retour à la boutique</a>
    </div>
</main>

<main class="interactions-produit">
    <section id="commentaires" class="section-interaction">
        <h2>Reviews</h2>
        <div class="note-produit">
            <strong><?= number_format($noteMoyenne, 1, ',', ' ') ?>/5</strong>
            <span class="etoiles" aria-label="Average rating <?= number_format($noteMoyenne, 1, ',', ' ') ?> out of 5">
                <?= str_repeat('★', (int) round($noteMoyenne)) . str_repeat('☆', 5 - (int) round($noteMoyenne)) ?>
            </span>
            <span>(<?= (int) $statistiques['total'] ?> reviews)</span>
        </div>
        <ul class="repartition-etoiles">
            <?php for ($etoile = 5; $etoile >= 1; $etoile--): ?>
                <li><?= $etoile ?> stars: <?= (int) ($statistiques['etoiles_' . $etoile] ?? 0) ?></li>
            <?php endfor; ?>
        </ul>

        <?php if ($peutCommenter): ?>
            <form class="form-interaction" action="../client/commentaires.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= securise($interactionToken) ?>">
                <input type="hidden" name="id_art" value="<?= (int) $id_art ?>">
                <label for="commentaire">Your review</label>
                <textarea id="commentaire" name="commentaire" maxlength="1000" required></textarea>
                <label for="note">Rating</label>
                <select id="note" name="note" required>
                    <?php for ($note = 5; $note >= 1; $note--): ?>
                        <option value="<?= $note ?>"><?= $note ?> star<?= $note > 1 ? 's' : '' ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit">Post review</button>
            </form>
        <?php elseif (!isset($_SESSION['client'])): ?>
            <p><a href="../client/connexion.php">Log in</a> to post a review.</p>
        <?php else: ?>
            <p>You can post a review after purchasing this product.</p>
        <?php endif; ?>

        <?php foreach ($listeCommentaires as $commentaire): ?>
            <article class="message-interaction">
                <strong><?= securise($commentaire['prenom'] . ' ' . $commentaire['nom']) ?></strong>
                <span class="etoiles"><?= str_repeat('★', (int) $commentaire['note']) . str_repeat('☆', 5 - (int) $commentaire['note']) ?></span>
                <time datetime="<?= securise($commentaire['created_at']) ?>"><?= securise($commentaire['created_at']) ?></time>
                <p><?= nl2br(securise($commentaire['commentaire'])) ?></p>
                <?php if (isset($_SESSION['client'])): ?>
                    <form action="../client/commentaires.php" method="post" class="form-inline">
                        <input type="hidden" name="csrf_token" value="<?= securise($interactionToken) ?>">
                        <input type="hidden" name="id_art" value="<?= (int) $id_art ?>">
                        <input type="hidden" name="id_commentaire" value="<?= (int) $commentaire['id_commentaire'] ?>">
                        <input type="hidden" name="action" value="like">
                        <button type="submit"><?= (int) $commentaire['aime'] ? 'Liked' : 'Helpful' ?> (<?= (int) $commentaire['likes'] ?>)</button>
                    </form>
                    <?php if ((int) $commentaire['id_client'] === $idClient): ?>
                        <form action="../client/commentaires.php" method="post" class="form-inline">
                            <input type="hidden" name="csrf_token" value="<?= securise($interactionToken) ?>">
                            <input type="hidden" name="id_art" value="<?= (int) $id_art ?>">
                            <input type="hidden" name="id_commentaire" value="<?= (int) $commentaire['id_commentaire'] ?>">
                            <input type="hidden" name="action" value="supprimer">
                            <button type="submit">Delete</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>

    <section id="questions" class="section-interaction">
        <h2>Questions &amp; Answers</h2>
        <?php if (isset($_SESSION['client'])): ?>
            <form class="form-interaction" action="../client/questions.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= securise($interactionToken) ?>">
                <input type="hidden" name="id_art" value="<?= (int) $id_art ?>">
                <label for="question">Ask a question</label>
                <textarea id="question" name="contenu" maxlength="1000" required></textarea>
                <button type="submit">Post question</button>
            </form>
        <?php else: ?>
            <p><a href="../client/connexion.php">Log in</a> to ask or answer a question.</p>
        <?php endif; ?>
        <form class="recherche-questions" method="get">
            <input type="hidden" name="id_art" value="<?= (int) $id_art ?>">
            <label for="recherche-question">Search questions</label>
            <input id="recherche-question" type="search" name="q" value="<?= securise($rechercheQuestion) ?>">
            <button type="submit">Search</button>
        </form>

        <?php foreach ($questions as $question): ?>
            <article class="message-interaction question">
                <strong><?= securise($question['prenom'] . ' ' . $question['nom']) ?></strong>
                <time datetime="<?= securise($question['created_at']) ?>"><?= securise($question['created_at']) ?></time>
                <p><?= nl2br(securise($question['contenu'])) ?></p>
                <?php if ($idClient === (int) $question['id_client']): ?>
                    <form action="../client/questions.php" method="post" class="form-inline">
                        <input type="hidden" name="csrf_token" value="<?= securise($interactionToken) ?>">
                        <input type="hidden" name="id_art" value="<?= (int) $id_art ?>">
                        <input type="hidden" name="id_question" value="<?= (int) $question['id_question'] ?>">
                        <input type="hidden" name="action" value="supprimer_question">
                        <button type="submit">Delete</button>
                    </form>
                <?php endif; ?>
                <?php afficherReponses(
                    (int) $question['id_question'],
                    0,
                    $reponses,
                    (int) $id_art,
                    $idClient,
                    $interactionToken
                ); ?>
                <?php if (isset($_SESSION['client'])): ?>
                    <form action="../client/questions.php" method="post" class="form-reponse">
                        <input type="hidden" name="csrf_token" value="<?= securise($interactionToken) ?>">
                        <input type="hidden" name="id_art" value="<?= (int) $id_art ?>">
                        <input type="hidden" name="id_question" value="<?= (int) $question['id_question'] ?>">
                        <input type="hidden" name="id_reponse_parent" value="">
                        <input type="hidden" name="action" value="reponse">
                        <input name="contenu" maxlength="1000" placeholder="Your answer" required>
                        <button type="submit">Answer</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
</main>

<?php
$cheminMessages = '../client/messages.php';
require __DIR__ . '/../client/messagerie_widget.php';
?>

</body>
</html>