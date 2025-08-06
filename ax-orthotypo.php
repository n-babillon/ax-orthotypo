<?php
/**
 * Plugin Name: AX Orthotypo
 * Plugin URI: https://github.com/votre-repo/ax-orthotypo
 * Description: Plugin WordPress pour corriger automatiquement les règles d'orthotypographie française : espaces insécables, veuves et orphelins.
 * Version: 1.0.0
 * Author: Votre Nom
 * License: GPL v2 or later
 * Text Domain: ax-orthotypo
 * Domain Path: /languages
 */

// Sécurité : empêcher l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

// Définir les constantes du plugin
define('AX_ORTHOTYPO_VERSION', '1.0.0');
define('AX_ORTHOTYPO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AX_ORTHOTYPO_PLUGIN_PATH', plugin_dir_path(__FILE__));

/**
 * Classe principale du plugin AX Orthotypo
 */
class AX_Orthotypo {
    
    private static $instance = null;
    
    /**
     * Obtenir l'instance unique du plugin (Singleton)
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructeur privé pour le pattern Singleton
     */
    private function __construct() {
        $this->init();
    }
    
    /**
     * Initialiser le plugin
     */
    private function init() {
        // Charger les traductions
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        
        // Ajouter les hooks pour traiter le contenu
        add_filter('the_content', array($this, 'apply_orthotypo_rules'), 20);
        add_filter('the_title', array($this, 'apply_orthotypo_rules'), 20);
        add_filter('the_excerpt', array($this, 'apply_orthotypo_rules'), 20);
        add_filter('widget_text', array($this, 'apply_orthotypo_rules'), 20);
        
        // Ajouter le menu d'administration
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Enregistrer les options par défaut à l'activation
        register_activation_hook(__FILE__, array($this, 'activate'));
        
        // Nettoyer à la désactivation
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Charger les traductions
     */
    public function load_textdomain() {
        load_plugin_textdomain('ax-orthotypo', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Appliquer les règles d'orthotypographie au contenu
     */
    public function apply_orthotypo_rules($content) {
        if (empty($content)) {
            return $content;
        }
        
        // Récupérer les options du plugin
        $options = get_option('ax_orthotypo_options', $this->get_default_options());
        
        // Appliquer les règles d'espaces insécables
        if ($options['enable_unbreakable_spaces']) {
            $content = $this->add_unbreakable_spaces($content);
        }
        
        // Empêcher les veuves et orphelins
        if ($options['prevent_widows_orphans']) {
            $content = $this->prevent_widows_orphans($content);
        }
        
        // Appliquer l'italique aux mots étrangers
        if ($options['auto_italic_foreign']) {
            $content = $this->add_italic_foreign_words($content);
        }
        
        return $content;
    }
    
    /**
     * Appliquer les règles d'orthotypographie française selon les standards professionnels
     */
    private function add_unbreakable_spaces($content) {
        // Récupérer les options pour le mode accessibilité
        $options = get_option('ax_orthotypo_options', $this->get_default_options());
        $accessibility_mode = $options['accessibility_mode'];
        
        // Choisir le type d'espace selon le mode
        $nbsp = $accessibility_mode ? '&#8239;' : '&nbsp;'; // Espace fine insécable en mode accessibilité
        // Protéger les balises HTML, les entités HTML et les URLs
        $protected_content = array();
        
        // Protéger les balises HTML
        $content = preg_replace_callback(
            '/(<[^>]*>)/i',
            function($matches) use (&$protected_content) {
                $key = '###PROTECTED_TAG_' . count($protected_content) . '###';
                $protected_content[$key] = $matches[1];
                return $key;
            },
            $content
        );
        
        // Protéger les entités HTML existantes (éviter la double correction)
        $content = preg_replace_callback(
            '/(&[a-zA-Z0-9#]+;)/i',
            function($matches) use (&$protected_content) {
                $key = '###PROTECTED_ENTITY_' . count($protected_content) . '###';
                $protected_content[$key] = $matches[1];
                return $key;
            },
            $content
        );
        
        // Protéger les URLs et emails
        $content = preg_replace_callback(
            '/(https?:\/\/[^\s]+|[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/i',
            function($matches) use (&$protected_content) {
                $key = '###PROTECTED_URL_' . count($protected_content) . '###';
                $protected_content[$key] = $matches[1];
                return $key;
            },
            $content
        );
        
        // === RÈGLES D'ORTHOTYPOGRAPHIE FRANÇAISE PROFESSIONNELLE ===
        
        // 1. ABRÉVIATIONS COURANTES
        // Corriger les abréviations mal formatées
        $content = preg_replace('/\bDocteur\b/', 'Dr', $content);
        $content = preg_replace('/\bProfesseur\b/', 'Pr', $content);
        $content = preg_replace('/\bMaître\b/', 'Me', $content);
        $content = preg_replace('/\bMonsieur\b/', 'M.', $content);
        $content = preg_replace('/\bMessieurs\b/', 'MM.', $content);
        $content = preg_replace('/\bMadame\b/', 'Mme', $content);
        $content = preg_replace('/\bMademoiselle\b/', 'Mlle', $content);
        
        // 2. SIÈCLES avec exposant et espaces insécables (PRIORITÉ ABSOLUE)
        // IMPORTANT : traiter les siècles AVANT les ordinaux généraux
        // Capturer "21eme siècle", "21e siècle", "21eme  siècle" (espaces multiples)
        $content = preg_replace('/(\d+)(eme)\s+(siècle)/i', '$1<sup>e</sup>' . $nbsp . '$3', $content);
        $content = preg_replace('/(\d+)(e)\s+(siècle)/i', '$1<sup>e</sup>' . $nbsp . '$3', $content);
        // Aussi pour "premier" et "second"
        $content = preg_replace('/(\d+)(er)\s+(siècle)/i', '$1<sup>er</sup>' . $nbsp . '$3', $content);
        
        // 2b. CHIFFRES ORDINAUX généraux - Corriger 2ème en 2e (APRÈS les siècles)
        // Cette règle ne doit PAS affecter les siècles déjà traités
        $content = preg_replace('/(\d+)ème\b(?!.*siècle)/', '$1e', $content);
        
        // 3. ESPACES INSÉCABLES AVANT LA PONCTUATION HAUTE
        // Point d'interrogation, d'exclamation, deux-points, point-virgule
        // Gérer tous les cas : pas d'espace, un espace, plusieurs espaces
        if ($accessibility_mode) {
            // Mode accessibilité : seulement pour la ponctuation critique
            $content = preg_replace('/([a-zA-Z0-9])(\s*)([?!])/', '$1' . $nbsp . '$3', $content);
        } else {
            // Mode standard : toute la ponctuation haute
            $content = preg_replace('/([a-zA-Z0-9])(\s*)([?!;:])/', '$1' . $nbsp . '$3', $content);
        }
        
        // 4. GUILLEMETS FRANÇAIS avec espaces insécables
        $content = preg_replace('/«\s*/', '«' . $nbsp, $content);
        $content = preg_replace('/\s*»/', $nbsp . '»', $content);
        
        // 5. NOMBRES ET ESPACES INSÉCABLES
        // Séparer les groupes de 3 chiffres avec des espaces insécables
        if (!$accessibility_mode) {
            $content = preg_replace_callback(
                '/\b(\d{1,3}(?:\s?\d{3})*)\b/',
                function($matches) use ($nbsp) {
                    $number = preg_replace('/\s/', '', $matches[1]);
                    if (strlen($number) > 4) {
                        return preg_replace('/(\d)(?=(\d{3})+(?!\d))/', '$1' . $nbsp, $number);
                    }
                    return $matches[1];
                },
                $content
            );
        }
        
        // 6. UNITÉS DE MESURE avec espaces insécables
        $content = preg_replace('/(\d+)\s+(km|m|cm|mm|kg|g|mg|l|ml|°C|°F|h|min|s|Hz|kHz|MHz|GHz|V|A|W|kW|MW)\b/', '$1' . $nbsp . '$2', $content);
        
        // 7. SYMBOLES MONÉTAIRES ET POURCENTAGES
        $content = preg_replace('/(\d+)\s+([€$£¥%])/', '$1' . $nbsp . '$2', $content);
        
        // 8. DATES avec espaces insécables
        // Format : 1er janvier, 2e février, etc.
        $content = preg_replace('/(\d+)(er|e)\s+(janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre)/i', '$1$2' . $nbsp . '$3', $content);
        
        // 9. HEURES avec espaces insécables
        $content = preg_replace('/(\d+)\s*h\s*(\d+)/', '$1' . $nbsp . 'h' . $nbsp . '$2', $content);
        $content = preg_replace('/(\d+)\s*h(?!\s*\d)/', '$1' . $nbsp . 'h', $content);
        
        // 10. MOTS COURTS À PROTÉGER (articles, prépositions, conjonctions)
        if (!$accessibility_mode) {
            // Mode standard : protéger tous les mots courts
            $content = preg_replace('/\b(à|de|du|le|la|les|un|une|et|ou|si|ce|se|ne|me|te|je|tu|il|on|en|au|aux|sur|par|pour|avec|sans|sous|dans|vers|chez|dès|très|bien|tout|tous|son|sa|ses|mon|ma|mes|ton|ta|tes|nos|vos|leur|leurs)\s+/i', '$1' . $nbsp, $content);
        } else {
            // Mode accessibilité : seulement les mots les plus critiques
            $content = preg_replace('/\b(à|de|du|le|la|et|ou)\s+/i', '$1' . $nbsp, $content);
        }
        
        // 11. TIRETS LONGS (em dash) dans les dialogues
        $content = preg_replace('/\s*—\s*/', $nbsp . '—' . $nbsp, $content);
        
        // 12. ABRÉVIATIONS SPÉCIALES avec espaces insécables
        // Numéros, articles, chapitres, etc.
        $content = preg_replace('/\b(n°|N°|art\.|Art\.|chap\.|Chap\.|vol\.|Vol\.|p\.|P\.|fig\.|Fig\.)\s*(\d+)/', '$1' . $nbsp . '$2', $content);
        
        // 13. AUTRES ORDINAUX - déjà traités dans la section 2b pour les siècles
        
        // Restaurer les éléments protégés
        foreach ($protected_content as $key => $value) {
            $content = str_replace($key, $value, $content);
        }
        
        return $content;
    }
    
    /**
     * Ajouter l'italique aux mots étrangers courants selon les règles typographiques
     */
    private function add_italic_foreign_words($content) {
        // Protéger les balises HTML et le contenu déjà en italique
        $protected_content = array();
        
        // Protéger les balises HTML
        $content = preg_replace_callback(
            '/(<[^>]*>)/i',
            function($matches) use (&$protected_content) {
                $key = '###PROTECTED_TAG_' . count($protected_content) . '###';
                $protected_content[$key] = $matches[1];
                return $key;
            },
            $content
        );
        
        // Protéger le contenu déjà en italique
        $content = preg_replace_callback(
            '/<em>(.*?)<\/em>|<i>(.*?)<\/i>/i',
            function($matches) use (&$protected_content) {
                $key = '###PROTECTED_ITALIC_' . count($protected_content) . '###';
                $protected_content[$key] = $matches[0];
                return $key;
            },
            $content
        );
        
        // Mots latins courants qui doivent être en italique
        $latin_words = array(
            'a priori', 'a posteriori', 'ad hoc', 'ad libitum', 'alias', 'alma mater',
            'alter ego', 'bis', 'circa', 'de facto', 'de jure', 'et cetera', 'etc.',
            'exempli gratia', 'ex nihilo', 'grosso modo', 'idem', 'in extenso',
            'in fine', 'in situ', 'ipso facto', 'mea culpa', 'nota bene', 'per se',
            'post scriptum', 'prima facie', 'pro rata', 'quasi', 'sine qua non',
            'status quo', 'stricto sensu', 'sui generis', 'terra incognita',
            'versus', 'vice versa', 'vox populi'
        );
        
        // Mots anglais courants qui doivent être en italique
        $english_words = array(
            'best-seller', 'brainstorming', 'briefing', 'budget', 'business',
            'cash-flow', 'chief executive officer', 'design', 'feedback',
            'freelance', 'high-tech', 'know-how', 'leader', 'leadership',
            'marketing', 'meeting', 'open source', 'planning', 'remake',
            'software', 'start-up', 'storytelling', 'timing', 'weekend'
        );
        
        // Expressions italiennes courantes
        $italian_words = array(
            'a cappella', 'al dente', 'bravo', 'crescendo', 'forte', 'largo',
            'maestro', 'piano', 'solo', 'soprano', 'tempo'
        );
        
        // Combiner tous les mots étrangers
        $foreign_words = array_merge($latin_words, $english_words, $italian_words);
        
        // Appliquer l'italique aux mots étrangers (éviter la double correction)
        foreach ($foreign_words as $word) {
            $pattern = '/\b' . preg_quote($word, '/') . '\b/i';
            $replacement = '<em>' . $word . '</em>';
            
            // Vérifier que le mot n'est pas déjà en italique
            if (!preg_match('/<em[^>]*>' . preg_quote($word, '/') . '<\/em>/i', $content) &&
                !preg_match('/<i[^>]*>' . preg_quote($word, '/') . '<\/i>/i', $content)) {
                $content = preg_replace($pattern, $replacement, $content);
            }
        }
        
        // Restaurer les éléments protégés
        foreach ($protected_content as $key => $value) {
            $content = str_replace($key, $value, $content);
        }
        
        return $content;
    }
    
    /**
     * Empêcher les veuves et orphelins (version simplifiée)
     */
    private function prevent_widows_orphans($content) {
        // Approche plus simple : remplacer le dernier espace avant la fin d'un paragraphe
        // Cela évite les mots seuls en fin de ligne sans sur-corriger
        
        // Protéger les balises HTML
        $protected_content = array();
        $content = preg_replace_callback(
            '/(<[^>]*>)/i',
            function($matches) use (&$protected_content) {
                $key = '###PROTECTED_TAG_' . count($protected_content) . '###';
                $protected_content[$key] = $matches[1];
                return $key;
            },
            $content
        );
        
        // Remplacer le dernier espace dans les phrases longues (plus de 5 mots)
        // par un espace insécable pour éviter les mots orphelins
        $content = preg_replace_callback(
            '/(\w+\s+\w+\s+\w+\s+\w+\s+)(\w+)\s+(\w+)([.!?]?)/',
            function($matches) {
                return $matches[1] . $matches[2] . '&nbsp;' . $matches[3] . $matches[4];
            },
            $content
        );
        
        // Restaurer les balises HTML protégées
        foreach ($protected_content as $key => $value) {
            $content = str_replace($key, $value, $content);
        }
        
        return $content;
    }
    
    /**
     * Ajouter le menu d'administration
     */
    public function add_admin_menu() {
        add_options_page(
            __('AX Orthotypo', 'ax-orthotypo'),
            __('AX Orthotypo', 'ax-orthotypo'),
            'manage_options',
            'ax-orthotypo',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Page d'administration du plugin
     */
    public function admin_page() {
        // Traitement du formulaire
        if (isset($_POST['submit']) && wp_verify_nonce($_POST['ax_orthotypo_nonce'], 'ax_orthotypo_save_options')) {
            $options = array(
                'enable_unbreakable_spaces' => isset($_POST['enable_unbreakable_spaces']),
                'prevent_widows_orphans' => isset($_POST['prevent_widows_orphans']),
                'auto_italic_foreign' => isset($_POST['auto_italic_foreign']),
                'accessibility_mode' => isset($_POST['accessibility_mode']),
                'apply_to_titles' => isset($_POST['apply_to_titles']),
                'apply_to_excerpts' => isset($_POST['apply_to_excerpts']),
                'apply_to_widgets' => isset($_POST['apply_to_widgets'])
            );
            
            update_option('ax_orthotypo_options', $options);
            echo '<div class="notice notice-success"><p>' . __('Options sauvegardées !', 'ax-orthotypo') . '</p></div>';
        }
        
        $options = get_option('ax_orthotypo_options', $this->get_default_options());
        
        ?>
        <div class="wrap">
            <h1><?php _e('AX Orthotypo - Configuration', 'ax-orthotypo'); ?></h1>
            
            <form method="post" action="">
                <?php wp_nonce_field('ax_orthotypo_save_options', 'ax_orthotypo_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Espaces insécables', 'ax-orthotypo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="enable_unbreakable_spaces" value="1" <?php checked($options['enable_unbreakable_spaces']); ?>>
                                <?php _e('Ajouter automatiquement des espaces insécables avant ?, !, :, ; etc.', 'ax-orthotypo'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Veuves et orphelins', 'ax-orthotypo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="prevent_widows_orphans" value="1" <?php checked($options['prevent_widows_orphans']); ?>>
                                <?php _e('Empêcher les veuves et orphelins dans les paragraphes', 'ax-orthotypo'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Italique automatique', 'ax-orthotypo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="auto_italic_foreign" value="1" <?php checked($options['auto_italic_foreign']); ?>>
                                <?php _e('Mettre automatiquement en italique les mots étrangers courants (latin, anglais, italien)', 'ax-orthotypo'); ?>
                            </label>
                            <p class="description"><?php _e('Exemples : a priori, business, al dente, etc.', 'ax-orthotypo'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Mode accessibilité', 'ax-orthotypo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="accessibility_mode" value="1" <?php checked($options['accessibility_mode']); ?>>
                                <?php _e('Activer le mode accessibilité (espaces insécables réduits, espaces fines)', 'ax-orthotypo'); ?>
                            </label>
                            <p class="description"><?php _e('Améliore la compatibilité avec les lecteurs d’écran et réduit les problèmes d’accessibilité.', 'ax-orthotypo'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Appliquer aux titres', 'ax-orthotypo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="apply_to_titles" value="1" <?php checked($options['apply_to_titles']); ?>>
                                <?php _e('Appliquer les règles aux titres des articles', 'ax-orthotypo'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Appliquer aux extraits', 'ax-orthotypo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="apply_to_excerpts" value="1" <?php checked($options['apply_to_excerpts']); ?>>
                                <?php _e('Appliquer les règles aux extraits des articles', 'ax-orthotypo'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Appliquer aux widgets', 'ax-orthotypo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="apply_to_widgets" value="1" <?php checked($options['apply_to_widgets']); ?>>
                                <?php _e('Appliquer les règles aux widgets texte', 'ax-orthotypo'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(__('Sauvegarder les options', 'ax-orthotypo')); ?>
            </form>
            
            <h2><?php _e('À propos de ce plugin', 'ax-orthotypo'); ?></h2>
            <p><?php _e('Ce plugin applique automatiquement les règles d\'orthotypographie française à vos contenus WordPress :', 'ax-orthotypo'); ?></p>
            <ul>
                <li><?php _e('Espaces insécables avant ?, !, :, ; et les symboles monétaires', 'ax-orthotypo'); ?></li>
                <li><?php _e('Guillemets français « » avec espaces insécables', 'ax-orthotypo'); ?></li>
                <li><?php _e('Protection contre les veuves et orphelins', 'ax-orthotypo'); ?></li>
                <li><?php _e('Espaces insécables entre les nombres et leurs unités', 'ax-orthotypo'); ?></li>
            </ul>
        </div>
        <?php
    }
    
    /**
     * Options par défaut du plugin
     */
    private function get_default_options() {
        return array(
            'enable_unbreakable_spaces' => true,
            'prevent_widows_orphans' => true,
            'auto_italic_foreign' => true,
            'accessibility_mode' => false,
            'apply_to_titles' => true,
            'apply_to_excerpts' => true,
            'apply_to_widgets' => true
        );
    }
    
    /**
     * Activation du plugin
     */
    public function activate() {
        add_option('ax_orthotypo_options', $this->get_default_options());
    }
    
    /**
     * Désactivation du plugin
     */
    public function deactivate() {
        // Nettoyer si nécessaire (garder les options pour une réactivation)
    }
}

// Initialiser le plugin
add_action('plugins_loaded', function() {
    AX_Orthotypo::get_instance();
});