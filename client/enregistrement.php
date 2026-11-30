<?php

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/session_bootstrap.php';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée');
}

if (isTokenNotValid($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Requête refusée pour des raisons de sécurité.');
}

function enregistrer(
    string $nom,
    string $prenom,
    string $adresse,
    string $email,
    string $telephone,
    string $motDePasse
): void {
    $bd = getBD();

    $requete = $bd->prepare(
        'INSERT INTO Clients
        (nom, prenom, adresse, numero, mail, mdp)
        VALUES
        (:nom, :prenom, :adresse, :numero, :mail, :mdp)'
    );

    $requete->execute([
        ':nom' => $nom,
        ':prenom' => $prenom,
        ':adresse' => $adresse,
        ':numero' => $telephone,
        ':mail' => $email,
        ':mdp' => password_hash($motDePasse, PASSWORD_DEFAULT)
    ]);
}

$n = trim($_POST['n'] ?? '');
$p = trim($_POST['p'] ?? '');
$adr = trim($_POST['adr'] ?? '');
$mail = normaliserEmail((string) ($_POST['mail'] ?? ''));
$tel = trim($_POST['tel'] ?? '');
$mdp1 = $_POST['mdp1'] ?? '';
$mdp2 = $_POST['mdp2'] ?? '';

$prob = false;
$erreurs = [];

if ($n === '') {
    $prob = true;
    $erreurs[] = "Le nom est obligatoire.";
}

if ($p === '') {
    $prob = true;
    $erreurs[] = "Le prénom est obligatoire.";
}

if ($adr === '') {
    $prob = true;
    $erreurs[] = "L'adresse postale est obligatoire.";
}

if ($mail === '') {
    $prob = true;
    $erreurs[] = "L'adresse e-mail est obligatoire.";
} elseif (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
    $prob = true;
    $erreurs[] = "L'adresse e-mail n'est pas valide.";
} else {
    $requete = getBD()->prepare(
        'SELECT 1 FROM Clients WHERE mail = :mail LIMIT 1'
    );
    $requete->execute([':mail' => $mail]);

    if ($requete->fetchColumn() !== false) {
        $prob = true;
        $erreurs[] = "Cette adresse e-mail possède déjà un compte.";
    }
}

if ($tel === '') {
    $prob = true;
    $erreurs[] = "Le numéro de téléphone est obligatoire.";
} elseif (!preg_match('/^[+]?[0-9 ()-]{6,20}$/', $tel)) {
    $prob = true;
    $erreurs[] = "Le numéro de téléphone n'est pas valide.";
}

if ($mdp1 === '') {
    $prob = true;
    $erreurs[] = "Le mot de passe est obligatoire.";
}
elseif (!motDePasseValide($mdp1)) {
    $prob = true;
    $erreurs[] = "Le mot de passe doit contenir au moins 8 caractères, une lettre, un chiffre et un caractère spécial.";
}

if ($mdp2 === '') {
    $prob = true;
    $erreurs[] = "La confirmation du mot de passe est obligatoire.";
}

if ($mdp1 !== '' && $mdp2 !== '' && $mdp1 !== $mdp2) {
    $prob = true;
    $erreurs[] = "Les mots de passe ne correspondent pas.";
}

if ($prob === false) {
    enregistrer($n, $p, $adr, $mail, $tel, $mdp1);
    $message = "Compte enregistré avec succès.";
    $destination = "../index.php";
} else {
    $message = "Veuillez corriger les erreurs suivantes.";

    $parametres = http_build_query([
        'n' => $n,
        'p' => $p,
        'adr' => $adr,
        'mail' => $mail,
        'tel' => $tel
    ]);

    $destination = "nouveau.php?" . $parametres;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../styles/styles.css">
    <meta http-equiv="refresh"
          content="3;url=<?= htmlspecialchars($destination, ENT_QUOTES, 'UTF-8') ?>">
    <title>Résultat</title>
</head>
<body class="page-client">
    <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>

    <?php if ($prob): ?>
        <ul>
            <?php foreach ($erreurs as $erreur): ?>
                <li><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p>Redirection dans 3 secondes.</p>
<?php
$cheminMessages = 'messages.php';
require __DIR__ . '/messagerie_widget.php';
?>
</body>
</html>