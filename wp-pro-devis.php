<?php
/**
 * Plugin Name: WP Pro Devis Builder
 * Description: Un plugin pour créer et gérer des devis professionnels avec Carbon Fields.
 * Version: 1.0 
 * Author: Timothée de Almeida
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// --- Étape 1 : Charger le framework Carbon Fields ---
if ( file_exists( __DIR__ . '/carbon-fields/vendor/autoload.php' ) ) {
    require_once( __DIR__ . '/carbon-fields/vendor/autoload.php' );
    \Carbon_Fields\Carbon_Fields::boot();
}

// --- Étape 2 : Enregistrer nos champs personnalisés ---
add_action('carbon_fields_register_fields', 'wp_pro_devis_register_fields');

function wp_pro_devis_register_fields() {
    // --- Champs pour le CPT "Client" ---
    \Carbon_Fields\Container::make('post_meta', 'Coordonnées du Client')
        ->where('post_type', '=', 'client')
        ->add_fields(array(
            \Carbon_Fields\Field::make('text', 'client_contact_name', 'Nom du contact'),
            \Carbon_Fields\Field::make('textarea', 'client_address', 'Adresse')->set_rows(3),
            \Carbon_Fields\Field::make('text', 'client_email', 'Email')->set_attribute('type', 'email'),
            \Carbon_Fields\Field::make('text', 'client_phone', 'Téléphone'),
        ));

    // --- Champs pour le CPT "Devis" ---
    \Carbon_Fields\Container::make('post_meta', 'Données du Devis')
        ->where('post_type', '=', 'devis')
        // Onglet 1: Général
        ->add_tab('Général', array(
            \Carbon_Fields\Field::make('association', 'devis_client', 'Client')
                ->set_types(array(
                    array('type' => 'post', 'post_type' => 'client')
                ))
                ->set_max(1)
                ->set_required(true),
            \Carbon_Fields\Field::make('text', 'devis_reference', 'Référence')->set_width(50),
            \Carbon_Fields\Field::make('select', 'devis_currency', 'Devise')
                ->set_options(array('EUR' => 'Euro (€)', 'CAD' => 'Dollar Canadien (CAD)', 'USD' => 'Dollar Américain ($)'))
                ->set_default_value('EUR')
                ->set_required(true)
                ->set_width(50),
            \Carbon_Fields\Field::make('select', 'devis_status', 'Statut')
                ->set_options(array('brouillon' => 'Brouillon', 'envoye' => 'Envoyé', 'accepte' => 'Accepté', 'refuse' => 'Refusé'))
                ->set_default_value('brouillon')
                ->set_required(true),
            \Carbon_Fields\Field::make('text', 'devis_delai', 'Délai Estimé')->set_default_value('20 à 30 jours ouvrés')->set_width(50),
            \Carbon_Fields\Field::make('text', 'devis_validite', 'Validité du Devis')->set_default_value('30 jours')->set_width(50),
        
        ))
        // Onglet 2: Postes
        ->add_tab('Postes', array(
            \Carbon_Fields\Field::make('complex', 'devis_line_items', 'Postes du Devis')
                ->set_layout('tabbed-horizontal')
                ->add_fields(array(
                    \Carbon_Fields\Field::make('text', 'description', 'Description')->set_width(50),
                    \Carbon_Fields\Field::make('text', 'quantity', 'Quantité / Heures')
                        ->set_attribute('type', 'number')
                        ->set_attribute('step', 0.25)
                        ->set_width(25),
                    \Carbon_Fields\Field::make('text', 'unit_price', 'Taux / Prix Unitaire')
                        ->set_attribute('type', 'number')
                        ->set_attribute('step', 0.01)
                        ->set_width(25),
                ))
                ->set_header_template('<strong><span class="devis-item-title-placeholder">(Nouveau poste)</span></strong>')
        ))
        // Onglet 3: Options
       // ... ->add_tab('Postes', array( ... ))
->add_tab('Options', array(
    \Carbon_Fields\Field::make('checkbox', 'devis_use_default_maintenance', 'Utiliser les options de maintenance globales')
        ->set_option_value('yes')
        ->set_default_value('yes')
        ->set_help_text('Décochez pour définir des prix et des descriptions de maintenance spécifiques à ce devis.'),

    // Ce champ Répéteur ne s'affichera QUE si la case ci-dessus est DÉCOCHÉE
    \Carbon_Fields\Field::make('complex', 'devis_custom_maint_options', 'Options de Maintenance Personnalisées')
        ->set_layout('tabbed-vertical')
        ->add_fields(array(
            \Carbon_Fields\Field::make('text', 'option_id', 'ID unique')->set_required(true),
            \Carbon_Fields\Field::make('text', 'option_title', 'Titre')->set_required(true),
            \Carbon_Fields\Field::make('text', 'option_price', 'Prix Mensuel')->set_attribute('type', 'number')->set_required(true),
            \Carbon_Fields\Field::make('text', 'option_short_desc', 'Description Courte'),
            \Carbon_Fields\Field::make('textarea', 'option_tooltip', 'Description Détaillée (Tooltip)')->set_required(true),
        ))
        ->set_conditional_logic(array(
            array(
                'field' => 'devis_use_default_maintenance',
                'value' => false, // On compare à 'false' car la checkbox n'est pas cochée
            )
        )),
    
    // Le champ Propriété Intellectuelle ne change pas
    \Carbon_Fields\Field::make('radio', 'devis_ip', 'Propriété Intellectuelle')
        ->set_options(['standard' => 'Standard (incluse)', 'exclusive' => 'Exclusive (+10%)', 'cession' => 'Cession (+40%)'])
        ->set_default_value('standard'),
))
        // onglet 4: livrable 
        ->add_tab('Livrables', array(
            \Carbon_Fields\Field::make('complex', 'devis_livrables', 'Livrables')
                ->add_fields(array(
                    \Carbon_Fields\Field::make('text', 'livrable_item', 'Item'),
                )),
                ))
        // Onglet 5: Acceptation & Sécurité
        ->add_tab('Acceptation & Sécurité', array(
            \Carbon_Fields\Field::make('text', 'devis_access_key', 'Clé d\'accès unique')
                ->set_help_text('Générée automatiquement. Ne pas modifier.')
                ->set_attribute('readOnly', true),  // CORRECTION : Utilisation de set_attribute
            
            \Carbon_Fields\Field::make('separator', 'acceptance_sep', 'Données d\'acceptation'),

            \Carbon_Fields\Field::make('text', 'devis_signer_name', 'Nom du signataire')
                ->set_attribute('readOnly', true), 
            \Carbon_Fields\Field::make('text', 'devis_accepted_date', 'Date d\'acceptation')
                ->set_attribute('readOnly', true), 
            \Carbon_Fields\Field::make('text', 'devis_signer_ip', 'Adresse IP du signataire')
                ->set_attribute('readOnly', true), 
            \Carbon_Fields\Field::make('text', 'devis_final_maintenance_choice', 'Choix de Maintenance Final')
                ->set_help_text('L\'ID de l\'option de maintenance choisie par le client au moment de la signature.')
                ->set_attribute('readOnly', true),

        ));
}

// --- Étape 3 : Enregistrer nos CPTs ---
add_action('init', 'wp_pro_devis_register_post_types');
function wp_pro_devis_register_post_types() {
    register_post_type('client', [
        'labels' => ['name' => 'Clients', 'singular_name' => 'Client'],
        'public' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-businessperson',
        'supports' => ['title'], 'rewrite' => ['slug' => 'clients'],
    ]);
    register_post_type('devis', [
        'labels' => ['name' => 'Devis', 'singular_name' => 'Devis'],
        'public' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-media-document',
        'supports' => ['title', 'editor'],
        'rewrite' => ['slug' => 'devis'],
    ]);
}

// --- Étape 4 : Charger les CSS et JS pour le template de devis ---
add_action('wp_enqueue_scripts', 'wp_pro_devis_enqueue_assets');

function wp_pro_devis_enqueue_assets() {
    if ( is_singular('devis') ) {
        // 1. Charger le CSS (inchangé)
        wp_enqueue_style(
            'wp-pro-devis-style',
            plugin_dir_url(__FILE__) . 'assets/css/devis-template.css',
            array(),
            filemtime(plugin_dir_path(__FILE__) . 'assets/css/devis-template.css')
        );

        // 2. Charger le JS (inchangé)
        wp_enqueue_script(
            'wp-pro-devis-script',
            plugin_dir_url(__FILE__) . 'assets/js/devis-template.js',
            array(),
            filemtime(plugin_dir_path(__FILE__) . 'assets/js/devis-template.js'),
            true
        );

        // 3. Passer les données PHP à notre script JS
        global $post;
        $line_items = carbon_get_post_meta($post->ID, 'devis_line_items');
        $sub_total = 0;
        if (!empty($line_items)) {
            foreach ($line_items as $item) {
                $sub_total += (floatval($item['quantity'] ?? 0) * floatval($item['unit_price'] ?? 0));
            }
        }
        
        // CORRECTION : On récupère les données dynamiques
        $tva_rate_percent = carbon_get_theme_option('tva_rate');
        $tva_rate = floatval($tva_rate_percent) / 100; // Convertit 21 en 0.21

        $currency_code = carbon_get_post_meta($post->ID, 'devis_currency');
        $currency_symbol = $currency_code;
        if ($currency_code === 'EUR') $currency_symbol = '€';
        if ($currency_code === 'USD') $currency_symbol = '$';

        wp_localize_script(
            'wp-pro-devis-script',
            'devisData',
            array(
                'ajaxUrl'        => admin_url('admin-ajax.php'), 
                'subTotal'       => $sub_total,
                'tvaRate'        => $tva_rate, // On passe le bon taux
                'currencySymbol' => $currency_symbol, // On passe aussi le symbole de la devise
            )
        );
    }
}
// --- Étape 4 : Créer la Page d'Options du Plugin ---
add_action('carbon_fields_register_fields', 'wp_pro_devis_theme_options');

function wp_pro_devis_theme_options() {
    \Carbon_Fields\Container::make('theme_options', 'Réglages Devis')
        ->set_page_parent('edit.php?post_type=devis') // Attache la page au menu "Devis"
        ->add_tab('Maintenance', array(
            \Carbon_Fields\Field::make('text', 'maint_discount_annual', 'Mois offerts (paiement annuel)')
                ->set_attribute('type', 'number')
                ->set_default_value(2)
                ->set_help_text('Nombre de mois offerts si le client choisit un paiement annuel.'),
            
            // On utilise un champ Complex (répéteur) pour définir les options de maintenance
            \Carbon_Fields\Field::make('complex', 'maint_options', 'Options de Maintenance')
                ->set_layout('tabbed-vertical')
                ->add_fields(array(
                    \Carbon_Fields\Field::make('text', 'option_id', 'ID unique')->set_required(true)->set_help_text('Ex: standard, avance, premium'),
                    \Carbon_Fields\Field::make('text', 'option_title', 'Titre')->set_required(true)->set_help_text('Ex: Standard, Avancé'),
                    \Carbon_Fields\Field::make('text', 'option_price', 'Prix Mensuel')->set_attribute('type', 'number')->set_required(true),
                    \Carbon_Fields\Field::make('text', 'option_short_desc', 'Description Courte')->set_help_text('Ex: Mises à jour + sauvegardes'),
                    \Carbon_Fields\Field::make('textarea', 'option_tooltip', 'Description Détaillée (Tooltip)')->set_required(true),
                ))
        ))
        ->add_tab('TVA', array(
            \Carbon_Fields\Field::make('text', 'tva_rate', 'Taux de TVA (%)')
                ->set_attribute('type', 'number')
                ->set_default_value(21)
                ->set_help_text('Entrez le taux sans le signe %. Ex: 21 pour 21%.'),
        ));
}



add_action('carbon_fields_post_meta_container_saved', 'wp_pro_devis_generate_access_key');

function wp_pro_devis_generate_access_key($post_id) {
    // On s'assure qu'on est bien sur un devis. C'est la seule vérification nécessaire.
    if (get_post_type($post_id) !== 'devis') {
        return;
    }

    // On ignore les révisions et auto-saves.
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }

    // On récupère la clé.
    $existing_key = carbon_get_post_meta($post_id, 'devis_access_key');

    // Si la clé est vide, on la génère et on la sauvegarde.
    if (empty($existing_key)) {
        $new_key = wp_generate_password(32, false);
        carbon_set_post_meta($post_id, 'devis_access_key', $new_key);
    }
}


// =================================================================
// BLOC 2 : FONCTION API POUR GÉRER L'ACCEPTATION
// =================================================================
add_action('wp_ajax_nopriv_accept_devis', 'wp_pro_devis_handle_acceptance');
add_action('wp_ajax_accept_devis', 'wp_pro_devis_handle_acceptance');

function wp_pro_devis_handle_acceptance() {
    // 1. Sécurité : Vérifier le nonce
    if (!isset($_POST['devis_nonce']) || !wp_verify_nonce($_POST['devis_nonce'], 'wp_pro_devis_accept')) {
        wp_send_json_error(['message' => 'Vérification de sécurité échouée.']);
        return;
    }

    // 2. Sécurité : Vérifier la clé d'accès
    $devis_id = intval($_POST['devis_id']);
    $key_from_form = isset($_POST['access_key']) ? sanitize_text_field($_POST['access_key']) : '';
    $stored_key = carbon_get_post_meta($devis_id, 'devis_access_key');

    if (empty($key_from_form) || empty($stored_key) || $key_from_form !== $stored_key) {
         wp_send_json_error(['message' => 'Clé d\'accès invalide.']);
         return;
    }
    
    // 3. Valider les données reçues
    if (empty($devis_id) || empty($_POST['signer_name'])) {
        wp_send_json_error(['message' => 'Données manquantes. Veuillez remplir tous les champs.']);
        return;
    }

    $signer_name = sanitize_text_field($_POST['signer_name']);
    $selected_maintenance = sanitize_text_field($_POST['selected_maintenance']);
    $selected_ip = sanitize_text_field($_POST['selected_ip']);
    
    // 4. Vérifier que le devis existe et n'est pas déjà accepté
    $devis = get_post($devis_id);
    $current_status = carbon_get_post_meta($devis_id, 'devis_status');
    if (!$devis || $devis->post_type !== 'devis' || $current_status === 'accepte') {
        wp_send_json_error(['message' => 'Ce devis est invalide ou a déjà été accepté.']);
        return;
    }

    // 5. Mettre à jour les données du devis
 // On sauvegarde le nouveau statut.
    carbon_set_post_meta($devis_id, 'devis_status', 'accepte');
    
    // On sauvegarde le choix de Propriété Intellectuelle (ce champ existe toujours).
    carbon_set_post_meta($devis_id, 'devis_ip', $selected_ip); 

    // On sauvegarde les informations de l'acceptation.
    carbon_set_post_meta($devis_id, 'devis_signer_name', $signer_name);
    carbon_set_post_meta($devis_id, 'devis_accepted_date', current_time('mysql'));
    carbon_set_post_meta($devis_id, 'devis_signer_ip', $_SERVER['REMOTE_ADDR']);

    // --- NOUVELLE LOGIQUE POUR LA MAINTENANCE ---
    // On vérifie si ce devis utilisait les options globales ou non.
    $use_default_maintenance = carbon_get_post_meta($devis_id, 'devis_use_default_maintenance');

    if ($use_default_maintenance) {
        // Le devis utilisait les options globales.
        // On va sauvegarder le choix final du client dans un nouveau champ dédié,
        // uniquement pour l'archivage, sans affecter l'affichage.
        carbon_set_post_meta($devis_id, 'devis_final_maintenance_choice', $selected_maintenance);
    } else {
        // Le devis utilisait des options personnalisées.
        // On sauvegarde le choix final dans le champ des options personnalisées.
        // Ceci n'est pas directement possible car c'est un champ 'complex'.
        // La meilleure approche est de sauvegarder le choix dans un champ dédié également.
        carbon_set_post_meta($devis_id, 'devis_final_maintenance_choice', $selected_maintenance);
    }

    // 6. Envoyer les emails de notification
    $admin_email = get_option('admin_email');
    $subject_admin = "Le devis #" . carbon_get_post_meta($devis_id, 'devis_reference') . " a été accepté !";
    $message_admin = "Le devis pour " . get_the_title($devis_id) . " a été accepté par " . $signer_name . ".\n\n" . "Lien vers le devis : " . get_edit_post_link($devis_id);
    wp_mail($admin_email, $subject_admin, $message_admin);
    
    // 7. Renvoyer une réponse de succès
    wp_send_json_success(['message' => 'Merci ! Votre acceptation a bien été enregistrée.']);
}

// =================================================================
// BLOC 3 : AFFICHER LE LIEN SÉCURISÉ DANS L'ADMINISTRATION
// =================================================================
add_action('add_meta_boxes', 'wp_pro_devis_add_link_meta_box');

function wp_pro_devis_add_link_meta_box() {
    add_meta_box(
        'wp_pro_devis_link_box',           // ID unique de la meta-box
        'Lien de Partage Client',          // Titre de la boîte
        'wp_pro_devis_render_link_meta_box', // Fonction qui affiche le contenu
        'devis',                           // Le CPT sur lequel l'afficher
        'side',                            // Position (colonne latérale)
        'high'                             // Priorité
    );
}

function wp_pro_devis_render_link_meta_box($post) {
    // On récupère la clé d'accès
    $access_key = carbon_get_post_meta($post->ID, 'devis_access_key');

    // On vérifie le statut du post
    if ($post->post_status !== 'publish' && $post->post_status !== 'private') {
        echo '<p>Veuillez d\'abord publier le devis pour générer le lien de partage.</p>';
        return;
    }

    if (empty($access_key)) {
        echo '<p>Clé d\'accès non trouvée. Veuillez ré-enregistrer le devis.</p>';
        return;
    }

    // On construit l'URL complète
    $secure_link = get_permalink($post->ID) . '?key=' . $access_key;

    // --- AFFICHAGE DU LIEN (inchangé) ---
    echo '<p>Copiez ce lien sécurisé pour l\'envoyer manuellement :</p>';
    echo '<input type="text" value="' . esc_url($secure_link) . '" readonly style="width: 100%; padding: 6px; margin-bottom: 10px;" onclick="this.select(); document.execCommand(\'copy\');" />';
    echo '<hr style="margin: 15px 0;">';
    
    $nonce = wp_create_nonce('send_devis_nonce');
    ?>
    <button type="button" id="send-devis-button" class="button button-primary" data-postid="<?php echo esc_attr($post->ID); ?>" data-nonce="<?php echo esc_attr($nonce); ?>">
        Envoyer au client par email
    </button>
    <div id="send-devis-feedback" style="margin-top: 8px; font-size: 12px;"></div>
    <?php
}


// =================================================================
// BLOC 5 : CHARGER LES SCRIPTS POUR L'ADMINISTRATION
// =================================================================
add_action('admin_enqueue_scripts', 'wp_pro_devis_enqueue_admin_assets');

function wp_pro_devis_enqueue_admin_assets($hook) {
    // On ne charge ce script que sur les pages d'édition ('post.php') et de création ('post-new.php')
    if ('post.php' !== $hook && 'post-new.php' !== $hook) {
        return;
    }

    // On vérifie qu'on est bien sur l'écran d'édition d'un "devis"
    global $post;
    if ('devis' !== $post->post_type) {
        return;
    }

    // On charge notre nouveau script d'admin
    wp_enqueue_script(
        'wp-pro-devis-admin-script',
        plugin_dir_url(__FILE__) . 'assets/js/devis-admin.js',
        array(), // Pas de dépendance
        filemtime(plugin_dir_path(__FILE__) . 'assets/js/devis-admin.js'),
        true // Chargé en pied de page
    );
    // NOUVEAU : On charge notre script d'amélioration de l'interface
    wp_enqueue_script(
        'wp-pro-devis-admin-enhancements-script',
        plugin_dir_url(__FILE__) . 'assets/js/devis-admin-enhancements.js',
        array('jquery'), // Ce script dépend de jQuery
        filemtime(plugin_dir_path(__FILE__) . 'assets/js/devis-admin-enhancements.js'),
        true
    );
}

// =================================================================
// BLOC 4 : API POUR ENVOYER LE DEVIS AU CLIENT
// =================================================================
add_action('wp_ajax_send_devis_to_client', 'wp_pro_devis_handle_send_email');

function wp_pro_devis_handle_send_email() {
    // 1. Sécurité : Vérifier le nonce. C'est la première et la plus importante vérification.
    if ( !isset($_POST['nonce']) || !wp_verify_nonce( sanitize_text_field($_POST['nonce']), 'send_devis_nonce') ) {
        wp_send_json_error( ['message' => 'Échec de la vérification de sécurité (nonce). Veuillez recharger la page et réessayer.'] );
        wp_die(); // IMPORTANT : Toujours arrêter l'exécution après un send_json.
    }

    // 2. Sécurité : Vérifier les permissions de l'utilisateur.
    if ( !current_user_can('edit_posts') ) {
        wp_send_json_error( ['message' => 'Permissions insuffisantes.'] );
        wp_die();
    }

    // 3. Valider l'ID du post.
    if ( empty($_POST['post_id']) ) {
        wp_send_json_error( ['message' => 'ID du devis manquant.'] );
        wp_die();
    }
    $post_id = intval($_POST['post_id']);

    // 4. Récupérer toutes les informations nécessaires
    $devis_title = get_the_title($post_id);
    $access_key = carbon_get_post_meta($post_id, 'devis_access_key');
    $client_assoc = carbon_get_post_meta($post_id, 'devis_client');
    $client_id = !empty($client_assoc) ? $client_assoc[0]['id'] : 0;

    if (!$client_id || empty($access_key)) {
        wp_send_json_error(['message' => 'Client non associé ou clé d\'accès manquante. Veuillez enregistrer le devis.']);
        wp_die();
    }

    $client_email = carbon_get_post_meta($client_id, 'client_email');
    if (empty($client_email) || !is_email($client_email)) {
        wp_send_json_error(['message' => 'L\'adresse email du client est invalide ou manquante.']);
        wp_die();
    }

    $secure_link = get_permalink($post_id) . '?key=' . $access_key;

    // 5. Construire et envoyer l'email
    $subject = "Votre devis pour le projet : " . $devis_title;
    $message  = "<html><body>";
    $message .= "<p>Bonjour,</p>";
    $message .= "<p>Suite à votre demande, veuillez trouver ci-dessous le lien pour consulter votre devis personnalisé pour le projet : <strong>" . esc_html($devis_title) . "</strong>.</p>";
    $message .= '<p style="margin: 20px 0;"><a href="' . esc_url($secure_link) . '" style="background-color: #0f62fe; color: white; padding: 12px 20px; text-decoration: none; border-radius: 8px;">Consulter et accepter le devis</a></p>';
    $message .= "<p>Cordialement,<br>Tim @ 1proamonservice</p>";
    $message .= "</body></html>";
    $headers = ['Content-Type: text/html; charset=UTF-8'];
    
    // On met à jour le statut du devis à "Envoyé"
    carbon_set_post_meta($post_id, 'devis_status', 'envoye');

    if (wp_mail($client_email, $subject, $message, $headers)) {
       
        wp_send_json_success(['message' => 'Email envoyé avec succès à ' . $client_email]);
    } else {
        wp_send_json_error(['message' => 'L\'envoi de l\'email a échoué. Vérifiez la configuration de votre serveur.']);
    }
    
    // On s'assure d'arrêter l'exécution à la fin.
    wp_die();
}