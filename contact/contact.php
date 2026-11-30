<?php
require_once __DIR__ . '/../client/session_bootstrap.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../styles/styles.css">
    <title>À propos de JOKEYS</title>
</head>
<body>

<header class="site-header">
    <h1>JOKEYS</h1>
    <p>Stylé de la tête aux clés</p>
    <a href="../index.php">Accueil</a>
</header>

<main class="page-contact">
    <h2>À propos de JOKEYS</h2>

    <div class="presentation">
        <img src="../images/birthmark.png" alt="Jojo birthmark">

        <div>
            <h3>Créé par Merveille</h3>
            <p>
                Nous sommes un site de vente de porte-clés.
                Nous espérons que vous trouverez votre bonheur parmi nos produits.
            </p>
        </div>
    </div>

    <div class="informations">
        <h3>À propos de la créatrice</h3>
        <ul>
            <li>Étudiante en licence MIASHS</li>
            <li>Aime manger, cuisiner, regarder des animés et lire</li>
            <li>
                Email :
                <a href="mailto:jokajoestar@gmail.com">
                    jokajoestar@gmail.com
                </a>
            </li>
        </ul>
    </div>

    <a id="retour" href="../index.php">
        Retour aux produits
    </a>
</main>

<?php
$cheminMessages = '../client/messages.php';
require __DIR__ . '/../client/messagerie_widget.php';
?>
</body>
</html>