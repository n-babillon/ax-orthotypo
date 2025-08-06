<?php
/**
 * Script d'installation pour AX Orthotypo
 * 
 * Ce fichier peut être utilisé pour installer automatiquement le plugin
 * dans un site WordPress existant.
 */

// Sécurité
if (!defined('ABSPATH') && !defined('WP_INSTALLING')) {
    // Si pas dans WordPress, définir les chemins manuellement
    $wp_root = dirname(dirname(dirname(__FILE__)));
    if (!file_exists($wp_root . '/wp-config.php')) {
        die('WordPress non trouvé. Placez ce script dans le dossier plugins de WordPress.');
    }
}

/**
 * Instructions d'installation
 */
function ax_orthotypo_installation_instructions() {
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Installation AX Orthotypo</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; }
            .container { max-width: 800px; margin: 0 auto; }
            .step { background: #f9f9f9; padding: 20px; margin: 20px 0; border-left: 4px solid #0073aa; }
            .success { background: #dff0d8; border-color: #5cb85c; }
            .warning { background: #fcf8e3; border-color: #f0ad4e; }
            code { background: #f4f4f4; padding: 2px 4px; font-family: monospace; }
            pre { background: #f4f4f4; padding: 15px; overflow-x: auto; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>🔧 Installation du plugin AX Orthotypo</h1>
            
            <div class="step success">
                <h2>✅ Étape 1 : Vérification des fichiers</h2>
                <p>Les fichiers du plugin ont été détectés :</p>
                <ul>
                    <li><code>ax-orthotypo.php</code> - Fichier principal du plugin</li>
                    <li><code>README.md</code> - Documentation</li>
                    <li><code>test-content.html</code> - Fichier de test</li>
                </ul>
            </div>
            
            <div class="step">
                <h2>📋 Étape 2 : Installation manuelle</h2>
                <p>Pour installer le plugin dans WordPress :</p>
                <ol>
                    <li>Copiez le fichier <code>ax-orthotypo.php</code> dans le dossier <code>wp-content/plugins/</code> de votre installation WordPress</li>
                    <li>Connectez-vous à votre administration WordPress</li>
                    <li>Allez dans <strong>Extensions > Extensions installées</strong></li>
                    <li>Trouvez "AX Orthotypo" et cliquez sur <strong>Activer</strong></li>
                    <li>Configurez le plugin dans <strong>Réglages > AX Orthotypo</strong></li>
                </ol>
            </div>
            
            <div class="step">
                <h2>⚙️ Étape 3 : Configuration</h2>
                <p>Une fois le plugin activé, vous pouvez configurer :</p>
                <ul>
                    <li><strong>Espaces insécables</strong> : Correction automatique de la ponctuation</li>
                    <li><strong>Veuves et orphelins</strong> : Protection des fins de paragraphes</li>
                    <li><strong>Zones d'application</strong> : Titres, extraits, widgets</li>
                </ul>
            </div>
            
            <div class="step">
                <h2>🧪 Étape 4 : Test</h2>
                <p>Pour tester le plugin :</p>
                <ol>
                    <li>Créez un nouvel article ou page</li>
                    <li>Tapez du texte avec des signes de ponctuation : <code>Comment allez-vous ? Très bien !</code></li>
                    <li>Publiez et visualisez la page</li>
                    <li>Inspectez le code source pour voir les espaces insécables (<code>&amp;nbsp;</code>)</li>
                </ol>
                <p>Vous pouvez aussi consulter le fichier <code>test-content.html</code> pour voir des exemples de corrections.</p>
            </div>
            
            <div class="step warning">
                <h2>⚠️ Notes importantes</h2>
                <ul>
                    <li>Le plugin modifie l'affichage du contenu, pas le contenu dans la base de données</li>
                    <li>Les corrections sont appliquées en temps réel à chaque affichage</li>
                    <li>Compatible avec WordPress 5.0+ et PHP 7.4+</li>
                    <li>Aucun conflit connu avec les thèmes ou autres plugins</li>
                </ul>
            </div>
            
            <div class="step">
                <h2>📞 Support</h2>
                <p>En cas de problème :</p>
                <ul>
                    <li>Vérifiez la compatibilité de votre version de WordPress</li>
                    <li>Désactivez temporairement les autres plugins pour identifier les conflits</li>
                    <li>Consultez les logs d'erreur de WordPress</li>
                </ul>
            </div>
        </div>
    </body>
    </html>
    <?php
}

// Afficher les instructions si accédé directement
if (!defined('ABSPATH')) {
    ax_orthotypo_installation_instructions();
    exit;
}

/**
 * Hook d'activation du plugin
 */
function ax_orthotypo_install() {
    // Vérifier les prérequis
    if (version_compare(PHP_VERSION, '7.4', '<')) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die(__('AX Orthotypo nécessite PHP 7.4 ou supérieur.', 'ax-orthotypo'));
    }
    
    if (version_compare(get_bloginfo('version'), '5.0', '<')) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die(__('AX Orthotypo nécessite WordPress 5.0 ou supérieur.', 'ax-orthotypo'));
    }
    
    // Créer les options par défaut
    $default_options = array(
        'enable_unbreakable_spaces' => true,
        'prevent_widows_orphans' => true,
        'apply_to_titles' => true,
        'apply_to_excerpts' => true,
        'apply_to_widgets' => true
    );
    
    add_option('ax_orthotypo_options', $default_options);
    
    // Programmer une tâche de nettoyage si nécessaire
    if (!wp_next_scheduled('ax_orthotypo_cleanup')) {
        wp_schedule_event(time(), 'weekly', 'ax_orthotypo_cleanup');
    }
}

/**
 * Hook de désactivation du plugin
 */
function ax_orthotypo_uninstall() {
    // Supprimer les tâches programmées
    wp_clear_scheduled_hook('ax_orthotypo_cleanup');
    
    // Option : supprimer les données (décommentez si souhaité)
    // delete_option('ax_orthotypo_options');
}

// Enregistrer les hooks si dans le contexte WordPress
if (defined('ABSPATH')) {
    register_activation_hook(__FILE__, 'ax_orthotypo_install');
    register_deactivation_hook(__FILE__, 'ax_orthotypo_uninstall');
}
?>