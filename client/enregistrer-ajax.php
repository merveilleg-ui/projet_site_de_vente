<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/session_bootstrap.php';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');

function reponseErreur(string $message, array $erreurs = [], int $code = 422): void
{
    http_response_code($code);
    echo json_encode([
        'succes' => false,
        'message' => $message,
        'erreurs' => $erreurs
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reponseErreur('Méthode non autorisée.', [], 405);
}

if (isTokenNotValid($_POST['csrf_token'] ?? '')) {
    reponseErreur('Votre session a expiré. Rechargez la page puis réessayez.', [], 403);
}

$n = trim($_POST['n'] ?? '');
$p = trim($_POST['p'] ?? '');
$adr = trim($_POST['adr'] ?? '');
$mail = normaliserEmail((string) ($_POST['mail'] ?? ''));
$tel = trim($_POST['tel'] ?? '');
$mdp1 = $_POST['mdp1'] ?? '';
$mdp2 = $_POST['mdp2'] ?? '';
$erreurs = [];

if ($n === '') {
    $erreurs['n'] = 'Le nom est obligatoire.';
}

if ($p === '') {
    $erreurs['p'] = 'Le prénom est obligatoire.';
}

if ($adr === '') {
    $erreurs['adr'] = "L'adresse postale est obligatoire.";
}

if ($mail === '') {
    $erreurs['mail'] = "L'adresse e-mail est obligatoire.";
} elseif (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
    $erreurs['mail'] = "L'adresse e-mail n'est pas valide.";
}

if ($tel === '') {
    $erreurs['tel'] = 'Le numéro de téléphone est obligatoire.';
} elseif (!preg_match('/^[+]?[0-9 ()-]{6,20}$/', $tel)) {
    $erreurs['tel'] = "Le numéro de téléphone n'est pas valide.";
}

if ($mdp1 === '') {
    $erreurs['mdp1'] = 'Le mot de passe est obligatoire.';
} elseif (!motDePasseValide($mdp1)) {
    $erreurs['mdp1'] = 'Le mot de passe doit contenir au moins 8 caractères, une lettre, un chiffre et un caractère spécial.';
}

if ($mdp2 === '') {
    $erreurs['mdp2'] = 'La confirmation du mot de passe est obligatoire.';
} elseif ($mdp1 !== $mdp2) {
    $erreurs['mdp2'] = 'Les mots de passe ne correspondent pas.';
}

if ($erreurs === []) {
    $bd = getBD();
    $requete = $bd->prepare(
        'SELECT 1 FROM Clients WHERE mail = :mail LIMIT 1'
    );
    $requete->execute([':mail' => $mail]);

    if ($requete->fetchColumn() !== false) {
        $erreurs['mail'] = 'Cette adresse e-mail possède déjà un compte.';
    }
}

if ($erreurs !== []) {
    reponseErreur('Veuillez corriger les champs indiqués.', $erreurs);
}

if (!getenv('STRIPE_SECRET_KEY')) {
    reponseErreur('La configuration Stripe du serveur est manquante.', [], 500);
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../stripe.php';

$stripeCustomer = null;

try {
    $bd = getBD();
    $bd->beginTransaction();

    $requete = $bd->prepare(
        'INSERT INTO Clients
        (nom, prenom, adresse, numero, mail, mdp, ID_STRIPE)
        VALUES
        (:nom, :prenom, :adresse, :numero, :mail, :mdp, NULL)'
    );
    $requete->execute([
        ':nom' => $n,
        ':prenom' => $p,
        ':adresse' => $adr,
        ':numero' => $tel,
        ':mail' => $mail,
        ':mdp' => password_hash($mdp1, PASSWORD_DEFAULT)
    ]);

    $idClient = (int) $bd->lastInsertId();
    $stripeCustomer = $stripe->customers->create([
        'name' => trim($p . ' ' . $n),
        'email' => $mail,
        'phone' => $tel,
        'metadata' => ['id_client' => (string) $idClient]
    ], [
        'idempotency_key' => 'signup-' . hash('sha256', $mail)
    ]);

    $lierClientStripe = $bd->prepare(
        'UPDATE Clients SET ID_STRIPE = :id_stripe WHERE id_client = :id_client'
    );
    $lierClientStripe->execute([
        ':id_stripe' => $stripeCustomer->id,
        ':id_client' => $idClient
    ]);

    $bd->commit();

    $client = [
        'id_client' => $idClient,
        'nom' => $n,
        'prenom' => $p,
        'adresse' => $adr,
        'numero' => $tel,
        'mail' => $mail,
        'ID_STRIPE' => $stripeCustomer->id
    ];

    session_regenerate_id(true);
    $_SESSION['client'] = $client;

    echo json_encode([
        'succes' => true,
        'message' => 'Votre compte a été créé avec succès. Redirection en cours.'
    ]);
} catch (\Stripe\Exception\ApiErrorException $exception) {
    if ($bd->inTransaction()) {
        $bd->rollBack();
    }

    error_log(sprintf(
        'Stripe customer creation failed (%s): %s',
        get_class($exception),
        $exception->getMessage()
    ));
    reponseErreur('Stripe n’a pas pu créer le compte client. Veuillez réessayer.', [], 502);
} catch (PDOException $exception) {
    if ($bd->inTransaction()) {
        $bd->rollBack();
    }

    if ($stripeCustomer !== null) {
        try {
            $stripe->customers->delete($stripeCustomer->id);
        } catch (\Stripe\Exception\ApiErrorException $cleanupException) {
            error_log(sprintf(
                'Stripe orphan customer cleanup failed (%s): %s',
                get_class($cleanupException),
                $cleanupException->getMessage()
            ));
        }
    }

    reponseErreur('Le compte n’a pas pu être créé. Veuillez réessayer.', [], 500);
}
