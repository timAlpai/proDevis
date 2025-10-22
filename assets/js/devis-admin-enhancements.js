jQuery(document).ready(function($) {
    
    // La fonction qui fait tout le travail
    function updateDevisItemTitles() {
        // On cible uniquement les groupes à l'intérieur de notre container de devis
        var container = $('.carbon-container[data-container_id*="Données du Devis"]');
        
        container.find('.carbon-group-row').each(function() {
            var groupRow = $(this);
            var descriptionInput = groupRow.find('input[data-field_name="description"]');
            var titlePlaceholder = groupRow.find('.devis-item-title-placeholder');

            if (descriptionInput.length && titlePlaceholder.length) {
                var newTitle = descriptionInput.val() || '(Poste sans description)';
                // Pour éviter que le titre ne soit trop long, on le coupe
                if (newTitle.length > 30) {
                    newTitle = newTitle.substring(0, 30) + '...';
                }
                titlePlaceholder.text(newTitle);
            }
        });
    }

    // On attend que tout soit chargé, puis on lance la fonction
    $(window).on('load', function() {
        updateDevisItemTitles();
    });

    // Écouteur d'événement pour la saisie en temps réel
    $('body').on('keyup', '.carbon-container[data-container_id*="Données du Devis"] input[data-field_name="description"]', function() {
        updateDevisItemTitles();
    });

    // Écouteur pour les actions de Carbon Fields (ajout, suppression, déplacement de postes)
    $(document).on('carbon-fields.group-refreshed', '.carbon-container[data-container_id*="Données du Devis"]', function() {
        updateDevisItemTitles();
    });

});