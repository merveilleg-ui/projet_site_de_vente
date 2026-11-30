<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/session_bootstrap.php';
require_once __DIR__ . '/csrf.php';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../styles/styles.css">
    <title>Connexion</title>
</head>
<body class="page-client">
    <h1>Se connecter</h1>

    <p id="message-connexion" class="message-formulaire" role="status" aria-live="polite"></p>

    <p>
        <a href="nouveau.php">Créer un compte</a>
    </p>

    <form id="formulaire-connexion" action="connecter.php" method="post" novalidate>
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(getToken(), ENT_QUOTES, 'UTF-8') ?>"
        >
        <p>
            <label for="mail">Adresse e-mail</label>
            <input type="email" id="mail" name="mail" required>
            <small class="message-erreur" id="erreur-mail" aria-live="polite"></small>
        </p>

        <p>
            <label for="mdp">Mot de passe</label>
            <input type="password" id="mdp" name="mdp" required>
            <small class="message-erreur" id="erreur-mdp" aria-live="polite"></small>
        </p>

        <button type="submit" id="bouton-connexion">Se connecter</button>
    </form>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        $(function () {
            const formulaire = $('#formulaire-connexion');
            const bouton = $('#bouton-connexion');

            formulaire.on('submit', function (event) {
                event.preventDefault();

                const mail = $.trim($('#mail').val()).toLowerCase();
                const mdp = $('#mdp').val();
                let valide = true;

                $('.message-erreur').text('');
                $('.champ-invalide').removeClass('champ-invalide');

                if (mail === '') {
                    $('#mail').addClass('champ-invalide');
                    $('#erreur-mail').text('L’adresse e-mail est obligatoire.');
                    valide = false;
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail)) {
                    $('#mail').addClass('champ-invalide');
                    $('#erreur-mail').text('Veuillez saisir une adresse e-mail valide.');
                    valide = false;
                }

                if (mdp === '') {
                    $('#mdp').addClass('champ-invalide');
                    $('#erreur-mdp').text('Le mot de passe est obligatoire.');
                    valide = false;
                }

                if (!valide) {
                    return;
                }

                bouton.prop('disabled', true);
                $('#message-connexion')
                    .removeClass('message-succes message-erreur-formulaire')
                    .text('Connexion en cours...');

                $.ajax({
                    url: formulaire.attr('action'),
                    type: 'POST',
                    data: formulaire.serialize(),
                    dataType: 'json'
                }).done(function (reponse) {
                    if (reponse.succes) {
                        $('#message-connexion')
                            .removeClass('message-erreur-formulaire')
                            .addClass('message-succes')
                            .text(reponse.message);
                        setTimeout(function () {
                            window.location.href = '../index.php';
                        }, 1000);
                        return;
                    }

                    afficherErreur(reponse);
                    bouton.prop('disabled', false);
                }).fail(function (requete) {
                    afficherErreur(requete.responseJSON || {});
                    bouton.prop('disabled', false);
                });
            });

            function afficherErreur(reponse) {
                const erreurs = reponse.erreurs || {};

                $.each(erreurs, function (id, message) {
                    $('#' + id)
                        .addClass('champ-invalide')
                        .attr('aria-invalid', 'true');
                    $('#erreur-' + id).text(message);
                });

                $('#message-connexion')
                    .removeClass('message-succes')
                    .addClass('message-erreur-formulaire')
                    .text(reponse.message || 'Impossible de se connecter. Veuillez réessayer.');
            }
        });
    </script>
<?php
$cheminMessages = 'messages.php';
require __DIR__ . '/messagerie_widget.php';
?>
</body>
</html>