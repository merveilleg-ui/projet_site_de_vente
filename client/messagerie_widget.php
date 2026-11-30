<?php
require_once __DIR__ . '/session_bootstrap.php';

require_once __DIR__ . '/csrf.php';

$cheminMessages = $cheminMessages ?? 'messages.php';

if (isset($_SESSION['client']['id_client'])):
?>
<section id="messagerie" class="messagerie" aria-label="Chat">
    <button id="messagerie-toggle" type="button" aria-expanded="false">
        Chat
    </button>
    <div id="messagerie-contenu" style="display: none;">
        <div id="messages-liste" class="messages-liste" aria-live="polite"></div>
        <p id="message-messagerie" class="message-messagerie" role="status"></p>
        <form id="formulaire-message" autocomplete="off">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(getToken(), ENT_QUOTES, 'UTF-8') ?>"
            >
            <label for="champ-message" class="visually-hidden">Your message</label>
            <input
                id="champ-message"
                name="message"
                type="text"
                maxlength="256"
                placeholder="Your message..."
                required
            >
            <button type="submit">Send</button>
        </form>
    </div>
</section>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(function () {
    const liste = $('#messages-liste');
    const statut = $('#message-messagerie');
    const formulaire = $('#formulaire-message');
    const bouton = formulaire.find('button');
    const endpoint = <?= json_encode($cheminMessages, JSON_UNESCAPED_SLASHES) ?>;

    $('#messagerie-toggle').on('click', function () {
        const ouvert = $(this).attr('aria-expanded') === 'true';
        $(this).attr('aria-expanded', ouvert ? 'false' : 'true');
        $('#messagerie-contenu').toggle(!ouvert);
    });

    function chargerMessages() {
        $.getJSON(endpoint).done(function (reponse) {
            if (!reponse.succes) return;
            liste.empty();
            reponse.messages.forEach(function (ligne) {
                const ligneMessage = $('<p>').text(
                    String(ligne.prenom || 'User') +
                    ' says \'' + String(ligne.message || '') + '\''
                );
                if (Number(ligne.id_client) === <?= (int) $_SESSION['client']['id_client'] ?>) {
                    $('<button type="button">Delete</button>')
                        .on('click', function () {
                            $.post(endpoint, {
                                csrf_token: formulaire.find('[name="csrf_token"]').val(),
                                action: 'supprimer',
                                id_message: ligne.id_message
                            }).done(chargerMessages);
                        })
                        .appendTo(ligneMessage);
                }
                liste.append(ligneMessage);
            });
            liste.scrollTop(liste[0].scrollHeight);
        });
    }

    formulaire.on('submit', function (event) {
        event.preventDefault();
        bouton.prop('disabled', true);
        statut.text('Sending...');

        const csrfToken = formulaire.find('[name="csrf_token"]').val();
        $.ajax({
            url: endpoint,
            type: 'POST',
            data: formulaire.serialize(),
            dataType: 'json'
        }).done(function (reponse) {
            if (reponse.succes) {
                formulaire[0].reset();
                formulaire.find('[name="csrf_token"]').val(csrfToken);
                statut.text('');
                chargerMessages();
            } else {
                statut.text(reponse.message || 'The message was not sent.');
            }
        }).fail(function (requete) {
            const reponse = requete.responseJSON || {};
            statut.text(reponse.message || 'Unable to send the message.');
        }).always(function () {
            bouton.prop('disabled', false);
        });
    });

    chargerMessages();
    setInterval(chargerMessages, 3000);
});
</script>
<?php endif; ?>
