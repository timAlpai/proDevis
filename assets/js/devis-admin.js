document.addEventListener('DOMContentLoaded', function() {
    const sendButton = document.getElementById('send-devis-button');
    if (!sendButton) {
        return;
    }

    const feedbackDiv = document.getElementById('send-devis-feedback');
    const postId = sendButton.dataset.postid;
    const nonce = sendButton.dataset.nonce;

    sendButton.addEventListener('click', function() {
        this.disabled = true;
        feedbackDiv.textContent = 'Envoi en cours...';
        feedbackDiv.style.color = 'blue';

        // On construit la chaîne de requête manuellement pour une compatibilité maximale
        const bodyPayload = 'action=send_devis_to_client' +
                            '&post_id=' + encodeURIComponent(postId) +
                            '&nonce=' + encodeURIComponent(nonce);

        fetch(ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: bodyPayload // On envoie la chaîne directement
        })
        .then(response => {
            if (!response.ok) {
                // On essaie de lire le corps de la réponse pour plus de détails
                return response.text().then(text => {
                    throw new Error('Erreur HTTP ' + response.status + ': ' + text);
                });
            }
            return response.json();
        })
        .then(result => {
            if (result.success) {
                feedbackDiv.textContent = result.data.message;
                feedbackDiv.style.color = 'green';
            } else {
                feedbackDiv.textContent = 'Erreur: ' + (result.data.message || 'Réponse invalide.');
                feedbackDiv.style.color = 'red';
                this.disabled = false;
            }
        })
        .catch(error => {
            console.error('Erreur AJAX:', error);
            feedbackDiv.textContent = 'Erreur critique. Consultez la console.';
            feedbackDiv.style.color = 'red';
            this.disabled = false;
        });
    });
});