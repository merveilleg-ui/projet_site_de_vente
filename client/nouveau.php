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
    <title>Nouveau</title>
</head>
<body class="page-client">
    <h1>Créer un compte</h1>

    <p id="message-formulaire" class="message-formulaire" role="status" aria-live="polite"></p>

    <form id="formulaire-inscription" action="enregistrer-ajax.php" method="post" autocomplete="off" novalidate>
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(getToken(), ENT_QUOTES, 'UTF-8') ?>"
        >
        <p>
            <label for="n">Nom</label>
            <input type="text" id="n" name="n" required
                   value="<?= htmlspecialchars($_GET['n'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <small class="message-erreur" id="erreur-n" aria-live="polite"></small>
        </p>

        <p>
            <label for="p">Prénom</label>
            <input type="text" id="p" name="p" required
                   value="<?= htmlspecialchars($_GET['p'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <small class="message-erreur" id="erreur-p" aria-live="polite"></small>
        </p>

        <p>
            <label for="adr">Adresse postale</label>
            <input type="text" id="adr" name="adr" required
                   value="<?= htmlspecialchars($_GET['adr'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <small class="message-erreur" id="erreur-adr" aria-live="polite"></small>
        </p>

        <p>
            <label for="tel">Téléphone</label>
            <input type="tel" id="tel" name="tel" required
                   value="<?= htmlspecialchars($_GET['tel'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <small class="message-erreur" id="erreur-tel" aria-live="polite"></small>
        </p>

        <p>
            <label for="mail">Adresse e-mail</label>
            <input
                type="email"
                id="mail"
                name="mail"
                required
                value="<?= htmlspecialchars($_GET['mail'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
            <small class="message-erreur" id="erreur-mail" aria-live="polite"></small>
        </p>

        <p>
            <label for="mdp1">Mot de passe</label>
            <input type="password" id="mdp1" name="mdp1" required>
            <small class="message-erreur" id="erreur-mdp1" aria-live="polite"></small>
        </p>

        <p>
            <label for="mdp2">Confirmer le mot de passe</label>
            <input type="password" id="mdp2" name="mdp2" required>
            <small class="message-erreur" id="erreur-mdp2" aria-live="polite"></small>
        </p>

        <p>
            <input type="submit" value="Enregistrer" disabled>
        </p>
    </form>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        $(function () {
            const champs = ['n', 'p', 'adr', 'tel', 'mail', 'mdp1', 'mdp2'];
            const formulaire = $('#formulaire-inscription');
            const bouton = formulaire.find('input[type="submit"]');
            let emailDisponible = false;
            let verificationEmailEnCours = false;
            let derniereVerification = '';
            let numeroVerificationEmail = 0;

            function resultatChamp(id) {
                const valeur = $('#' + id).val();

                if ($.trim(valeur) === '') {
                    return 'Ce champ est obligatoire.';
                }

                if (id === 'mail' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valeur)) {
                    return 'Veuillez saisir une adresse e-mail valide.';
                }

                if (id === 'mdp1' &&
                    (valeur.length < 8 ||
                     !/[A-Za-z]/.test(valeur) ||
                     !/[0-9]/.test(valeur) ||
                     !/[^A-Za-z0-9]/.test(valeur))) {
                    return 'Le mot de passe doit contenir au moins 8 caractères, une lettre, un chiffre et un caractère spécial.';
                }

                if (id === 'mdp2' && valeur !== $('#mdp1').val()) {
                    return 'Les mots de passe ne correspondent pas.';
                }

                return '';
            }

            function validerChamp(id, afficher) {
                const champ = $('#' + id);
                const message = resultatChamp(id);
                const messageErreur = $('#erreur-' + id);

                if (id === 'mail' && message === '' && !verificationEmailEnCours &&
                    derniereVerification === champ.val() && !emailDisponible) {
                    return false;
                }

                if (afficher) {
                    champ
                        .toggleClass('champ-valide', message === '')
                        .toggleClass('champ-invalide', message !== '')
                        .attr('aria-invalid', message !== '');
                    messageErreur.text(message);
                }

                return message === '';
            }

            function validerFormulaire(afficher) {
                let valide = !verificationEmailEnCours && emailDisponible;

                $.each(champs, function (_, id) {
                    if (!validerChamp(id, afficher)) {
                        valide = false;
                    }
                });

                bouton.prop('disabled', !valide);
                return valide;
            }

            function verifierDisponibiliteEmail() {
                const mail = $.trim($('#mail').val()).toLowerCase();

                if (resultatChamp('mail') !== '') {
                    emailDisponible = false;
                    derniereVerification = '';
                    verificationEmailEnCours = false;
                    validerChamp('mail', true);
                    validerFormulaire(false);
                    return;
                }

                verificationEmailEnCours = true;
                emailDisponible = false;
                derniereVerification = mail;
                const numeroVerification = ++numeroVerificationEmail;
                $('#mail')
                    .removeClass('champ-valide champ-invalide')
                    .attr('aria-invalid', 'false');
                $('#erreur-mail').text('Vérification de la disponibilité...');
                validerFormulaire(false);

                $.ajax({
                    url: 'verifier-email.php',
                    type: 'POST',
                    data: { mail: mail },
                    dataType: 'json'
                }).done(function (existe) {
                    if (numeroVerification !== numeroVerificationEmail ||
                        mail !== $.trim($('#mail').val())) {
                        return;
                    }

                    emailDisponible = existe === false;
                    $('#mail')
                        .toggleClass('champ-valide', emailDisponible)
                        .toggleClass('champ-invalide', !emailDisponible)
                        .attr('aria-invalid', !emailDisponible);
                    $('#erreur-mail').text(
                        emailDisponible
                            ? ''
                            : 'Cette adresse e-mail possède déjà un compte.'
                    );
                }).fail(function () {
                    if (numeroVerification !== numeroVerificationEmail) {
                        return;
                    }

                    emailDisponible = false;
                    $('#mail')
                        .removeClass('champ-valide')
                        .addClass('champ-invalide')
                        .attr('aria-invalid', 'true');
                    $('#erreur-mail').text(
                        'Impossible de vérifier cette adresse e-mail. Réessayez.'
                    );
                }).always(function () {
                    if (numeroVerification === numeroVerificationEmail) {
                        verificationEmailEnCours = false;
                        validerFormulaire(false);
                    }
                });
            }

            $.each(champs, function (_, id) {
                $('#' + id).on('input blur', function () {
                    if (id === 'mail') {
                        emailDisponible = false;
                        derniereVerification = '';
                    }
                    validerChamp(id, true);
                    if (id === 'mdp1' || id === 'mdp2') {
                        validerChamp('mdp1', $('#mdp1').val() !== '');
                        validerChamp('mdp2', $('#mdp2').val() !== '');
                    }
                    validerFormulaire(false);
                });
            });

            $('#mail').on('blur', verifierDisponibiliteEmail);

            formulaire.on('submit', function (event) {
                event.preventDefault();

                if (!validerFormulaire(true) || verificationEmailEnCours) {
                    return;
                }

                bouton.prop('disabled', true);
                $('#message-formulaire')
                    .removeClass('message-succes message-erreur-formulaire')
                    .text('Création de votre compte...');

                $.ajax({
                    url: formulaire.attr('action'),
                    type: 'POST',
                    data: formulaire.serialize(),
                    dataType: 'json'
                }).done(function (reponse) {
                    if (reponse.succes) {
                        $('#message-formulaire')
                            .removeClass('message-erreur-formulaire')
                            .addClass('message-succes')
                            .text(reponse.message);
                        setTimeout(function () {
                            window.location.href = '../index.php';
                        }, 1000);
                        return;
                    }

                    afficherErreursServeur(reponse);
                    bouton.prop('disabled', false);
                }).fail(function (requete) {
                    const reponse = requete.responseJSON || {};
                    afficherErreursServeur(reponse);
                    bouton.prop('disabled', false);
                });
            });

            function afficherErreursServeur(reponse) {
                const erreurs = reponse.erreurs || {};

                $.each(erreurs, function (id, message) {
                    $('#' + id)
                        .removeClass('champ-valide')
                        .addClass('champ-invalide')
                        .attr('aria-invalid', 'true');
                    $('#erreur-' + id).text(message);
                });

                $('#message-formulaire')
                    .removeClass('message-succes')
                    .addClass('message-erreur-formulaire')
                    .text(reponse.message || 'Une erreur est survenue. Veuillez réessayer.');
            }
        });
    </script>
<?php
$cheminMessages = 'messages.php';
require __DIR__ . '/messagerie_widget.php';
?>
</body>
</html>
