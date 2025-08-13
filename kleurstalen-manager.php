<?php
/**
 * Plugin Name: Kleurstalen Manager Pro
 * Plugin URI: https://jaloezieopmaat.com
 * Description: Professionele kleurstalen manager met popup flow en volledige beheer mogelijkheden
 * Version: 2.0.3
 * Author: Jaloezie op Maat
 * Text Domain: kleurstalen-manager
 * Domain Path: /languages
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

// Voorkom directe toegang
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constanten
define('KSM_VERSION', '2.0.3');
define('KSM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('KSM_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('KSM_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Hoofdklasse
class Kleurstalen_Manager {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    private function load_dependencies() {
        // Laad alle required classes
        require_once KSM_PLUGIN_PATH . 'includes/class-post-types.php';
        require_once KSM_PLUGIN_PATH . 'includes/class-admin.php';
        require_once KSM_PLUGIN_PATH . 'includes/class-frontend.php';
        require_once KSM_PLUGIN_PATH . 'includes/class-ajax.php';
        require_once KSM_PLUGIN_PATH . 'includes/class-cart.php';
        require_once KSM_PLUGIN_PATH . 'includes/class-order.php';
        require_once KSM_PLUGIN_PATH . 'includes/class-email.php';
        require_once KSM_PLUGIN_PATH . 'includes/class-shortcodes.php';
        require_once KSM_PLUGIN_PATH . 'includes/class-core.php';
    }
    
    private function init_hooks() {
        // Init op priority 0 voor vroege registratie
        add_action('init', array($this, 'init'), 0);
        
        // Activation/Deactivation
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Scripts en styles
        add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'frontend_scripts'));
        
        // Plugin action links
        add_filter('plugin_action_links_' . KSM_PLUGIN_BASENAME, array($this, 'plugin_action_links'));
        
        // WooCommerce check
        add_action('admin_notices', array($this, 'check_woocommerce'));
    }
    
    public function init() {
        // Load textdomain
        load_plugin_textdomain('kleurstalen-manager', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Init Post Types FIRST
        $post_types = new KSM_Post_Types();
        $post_types->init();
        
        // Dan Admin (voor menu's)
        if (is_admin()) {
            new KSM_Admin();
        }
        
        // Frontend
        if (!is_admin()) {
            new KSM_Frontend();
        }
        
        // Other modules
        $shortcodes = new KSM_Shortcodes();
        $shortcodes->init();
        
        $ajax = new KSM_Ajax();
        $ajax->init();
        
        if (class_exists('WooCommerce')) {
            $cart = new KSM_Cart();
            $cart->init();
            
            $order = new KSM_Order();
            $order->init();
        }
    }
    
    public function check_woocommerce() {
        if (!class_exists('WooCommerce')) {
            ?>
            <div class="notice notice-error">
                <p><strong>Kleurstalen Manager Pro:</strong> Deze plugin vereist WooCommerce om volledig te functioneren.</p>
            </div>
            <?php
        }
    }
    
    public function plugin_action_links($links) {
        $action_links = array(
            '<a href="' . admin_url('edit.php?post_type=kleurstaal') . '">Kleurstalen</a>',
            '<a href="' . admin_url('edit.php?post_type=kleurstaal&page=ksm-settings') . '">Instellingen</a>',
        );
        
        return array_merge($action_links, $links);
    }
    
    public function admin_scripts($hook) {
        global $post_type;
        
        // Check of we op een kleurstaal pagina zijn
        $is_ksm_page = false;
        
        if ('kleurstaal' === $post_type) {
            $is_ksm_page = true;
        }
        
        if (strpos($hook, 'ksm-') !== false) {
            $is_ksm_page = true;
        }
        
        if (strpos($hook, 'kleurstaal') !== false) {
            $is_ksm_page = true;
        }
        
        // Check voor de settings pagina specifiek
        if (isset($_GET['page']) && strpos($_GET['page'], 'ksm-') !== false) {
            $is_ksm_page = true;
        }
        
        if ($is_ksm_page) {
            // Media uploader
            wp_enqueue_media();
            
            // jQuery UI
            wp_enqueue_script('jquery-ui-sortable');
            
            // Color picker
            wp_enqueue_style('wp-color-picker');
            wp_enqueue_script('wp-color-picker');
            
            // Admin CSS
            wp_enqueue_style('ksm-admin', KSM_PLUGIN_URL . 'assets/css/admin.css', array(), KSM_VERSION);
            
            // Admin JS
            wp_enqueue_script('ksm-admin', KSM_PLUGIN_URL . 'assets/js/admin.js', array('jquery', 'wp-color-picker', 'jquery-ui-sortable'), KSM_VERSION, true);
            
            // Localize
            wp_localize_script('ksm-admin', 'ksm_admin', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ksm_admin_nonce'),
                'strings' => array(
                    'select_image' => __('Selecteer afbeelding', 'kleurstalen-manager'),
                    'use_image' => __('Gebruik deze afbeelding', 'kleurstalen-manager'),
                    'remove_confirm' => __('Weet je zeker dat je deze afbeelding wilt verwijderen?', 'kleurstalen-manager')
                )
            ));
        }
    }
    
    public function frontend_scripts() {
        // jQuery
        wp_enqueue_script('jquery');
        
        // Frontend CSS
        wp_enqueue_style('ksm-frontend', KSM_PLUGIN_URL . 'assets/css/frontend.css', array(), KSM_VERSION);
        
        // Frontend JS
        wp_enqueue_script('ksm-frontend', KSM_PLUGIN_URL . 'assets/js/frontend.js', array('jquery'), KSM_VERSION, true);
        
        // Localize
        wp_localize_script('ksm-frontend', 'ksm_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ksm_nonce'),
            'cart_url' => function_exists('wc_get_cart_url') ? wc_get_cart_url() : '',
            'checkout_url' => function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : '',
            'currency' => function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '€',
            'price_per_sample' => get_option('ksm_price_per_sample', 4),
            'max_samples' => get_option('ksm_max_samples', 10),
            'strings' => array(
                'select_category' => __('Selecteer een categorie', 'kleurstalen-manager'),
                'select_samples' => __('Selecteer kleurstalen', 'kleurstalen-manager'),
                'added_to_cart' => __('Toegevoegd aan winkelwagen', 'kleurstalen-manager'),
                'error' => __('Er ging iets mis. Probeer het opnieuw.', 'kleurstalen-manager'),
                'loading' => __('Laden...', 'kleurstalen-manager'),
                'close' => __('Sluiten', 'kleurstalen-manager'),
                'no_samples' => __('Geen kleurstalen geselecteerd', 'kleurstalen-manager'),
                'max_reached' => __('Maximum aantal kleurstalen bereikt', 'kleurstalen-manager')
            )
        ));
    }
    
    public function activate() {
        // Eerst dependencies laden
        $this->load_dependencies();
        
        // Registreer post types
        $post_types = new KSM_Post_Types();
        $post_types->init();
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Maak database tabellen
        $this->create_tables();
        
        // Maak standaard categorieën
        $this->create_default_categories();
        
        // Maak sample product
        if (class_exists('WooCommerce')) {
            $core = new KSM_Core();
            $core->create_sample_product();
        }
        
        // Set default options
        add_option('ksm_price_per_sample', 4);
        add_option('ksm_max_samples', 10);
        add_option('ksm_delivery_days', '3-4');
        add_option('ksm_discount_enabled', 1);
        add_option('ksm_discount_validity_days', 90);
        add_option('ksm_send_confirmation_email', 1);
        add_option('ksm_email_from_name', get_bloginfo('name'));
        add_option('ksm_email_from_address', get_option('admin_email'));
        
        // Voeg capabilities toe
        $this->add_capabilities();
        
        // Set transient voor welkomstbericht
        set_transient('ksm_activation_notice', true, 5);
    }
    
    public function deactivate() {
        flush_rewrite_rules();
        wp_clear_scheduled_hook('ksm_daily_cleanup');
    }
    
    private function add_capabilities() {
        $role = get_role('administrator');
        if ($role) {
            $role->add_cap('edit_post');
            $role->add_cap('read_post');
            $role->add_cap('delete_post');
            $role->add_cap('edit_posts');
            $role->add_cap('edit_others_posts');
            $role->add_cap('publish_posts');
            $role->add_cap('read_private_posts');
            $role->add_cap('manage_kleurstalen');
            $role->add_cap('edit_kleurstalen');
            $role->add_cap('delete_kleurstalen');
            $role->add_cap('publish_kleurstalen');
        }
        
        $shop_manager = get_role('shop_manager');
        if ($shop_manager) {
            $shop_manager->add_cap('edit_post');
            $shop_manager->add_cap('read_post');
            $shop_manager->add_cap('delete_post');
            $shop_manager->add_cap('edit_posts');
            $shop_manager->add_cap('edit_others_posts');
            $shop_manager->add_cap('publish_posts');
            $shop_manager->add_cap('read_private_posts');
            $shop_manager->add_cap('manage_kleurstalen');
            $shop_manager->add_cap('edit_kleurstalen');
            $shop_manager->add_cap('delete_kleurstalen');
            $shop_manager->add_cap('publish_kleurstalen');
        }
    }
    
    private function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $table_name = $wpdb->prefix . 'ksm_selections';
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) DEFAULT 0,
            session_id varchar(100) DEFAULT '',
            sample_ids text NOT NULL,
            category_id bigint(20) DEFAULT 0,
            order_id bigint(20) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY order_id (order_id),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        update_option('ksm_db_version', '1.0');
    }
    
    public function create_default_categories() {
        $categories = array(
            'aluminium' => array(
                'name' => 'Aluminium Jaloezieën',
                'description' => 'Hoogwaardige aluminium jaloezieën in diverse kleuren'
            ),
            'houten' => array(
                'name' => 'Houten Jaloezieën',
                'description' => 'Natuurlijke houten jaloezieën voor een warme uitstraling'
            ),
            'bamboe' => array(
                'name' => 'Bamboe Jaloezieën',
                'description' => 'Duurzame bamboe jaloezieën voor een natuurlijke look'
            ),
            'kunststof' => array(
                'name' => 'Kunststof Jaloezieën',
                'description' => 'Onderhoudsvrije kunststof jaloezieën'
            )
        );
        
        foreach ($categories as $slug => $category) {
            if (!term_exists($slug, 'kleurstaal_category')) {
                $term = wp_insert_term(
                    $category['name'],
                    'kleurstaal_category',
                    array(
                        'slug' => $slug,
                        'description' => $category['description']
                    )
                );
                
                if (!is_wp_error($term)) {
                    update_term_meta($term['term_id'], 'category_icon', 'dashicons-admin-appearance');
                }
            }
        }
    }
}

// Start de plugin
function ksm_init() {
    return Kleurstalen_Manager::get_instance();
}
add_action('plugins_loaded', 'ksm_init');

// Toon welkomstbericht na activatie
add_action('admin_notices', function() {
    if (get_transient('ksm_activation_notice')) {
        ?>
        <div class="notice notice-success is-dismissible">
            <h3>🎉 Kleurstalen Manager Pro is geactiveerd!</h3>
            <p>Bedankt voor het installeren van Kleurstalen Manager Pro.</p>
            <p>
                <a href="<?php echo admin_url('edit.php?post_type=kleurstaal'); ?>" class="button button-primary">
                    Naar Kleurstalen
                </a>
                <a href="<?php echo admin_url('edit.php?post_type=kleurstaal&page=ksm-settings'); ?>" class="button">
                    Instellingen configureren
                </a>
                <a href="<?php echo admin_url('post-new.php?post_type=kleurstaal'); ?>" class="button">
                    Eerste kleurstaal toevoegen
                </a>
            </p>
        </div>
        <?php
        delete_transient('ksm_activation_notice');
    }
});

// Fix voor directe page access - voeg deze functie toe
add_action('admin_init', function() {
    // Als we op de settings pagina zijn, check of het menu bestaat
    if (isset($_GET['page']) && $_GET['page'] === 'ksm-settings') {
        // Forceer het laden van de admin class als die nog niet geladen is
        if (!class_exists('KSM_Admin')) {
            require_once KSM_PLUGIN_PATH . 'includes/class-admin.php';
        }
    }
});

// AJAX handlers voor categorieën
add_action('wp_ajax_ksm_get_categories', 'ksm_ajax_get_categories');
add_action('wp_ajax_nopriv_ksm_get_categories', 'ksm_ajax_get_categories');

function ksm_ajax_get_categories() {
    check_ajax_referer('ksm_nonce', 'nonce');
    
    $categories = get_terms(array(
        'taxonomy' => 'kleurstaal_category',
        'hide_empty' => true,
        'orderby' => 'name',
        'order' => 'ASC'
    ));
    
    $result = array();
    
    if (!empty($categories) && !is_wp_error($categories)) {
        foreach ($categories as $category) {
            $image = get_term_meta($category->term_id, 'category_image', true);
            $icon = get_term_meta($category->term_id, 'category_icon', true);
            
            $result[] = array(
                'id' => $category->term_id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'count' => $category->count,
                'image' => $image,
                'icon' => $icon
            );
        }
    }
    
    wp_send_json_success($result);
}

// AJAX handler voor samples
add_action('wp_ajax_ksm_get_samples', 'ksm_ajax_get_samples');
add_action('wp_ajax_nopriv_ksm_get_samples', 'ksm_ajax_get_samples');

function ksm_ajax_get_samples() {
    check_ajax_referer('ksm_nonce', 'nonce');
    
    $category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;
    
    if (!$category_id) {
        wp_send_json_error(__('Geen categorie geselecteerd', 'kleurstalen-manager'));
        return;
    }
    
    $args = array(
        'post_type' => 'kleurstaal',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'meta_value_num',
        'meta_key' => '_ksm_sort_order',
        'order' => 'ASC',
        'tax_query' => array(
            array(
                'taxonomy' => 'kleurstaal_category',
                'field' => 'term_id',
                'terms' => $category_id
            )
        ),
        'meta_query' => array(
            array(
                'key' => '_ksm_active',
                'value' => '1',
                'compare' => '='
            )
        )
    );
    
    $query = new WP_Query($args);
    $samples = array();
    
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();
            
            $sample_images = get_post_meta($post_id, '_ksm_sample_images', true);
            $image_urls = array();
            
            if (is_array($sample_images) && !empty($sample_images)) {
                foreach ($sample_images as $image_id) {
                    $url = wp_get_attachment_image_url($image_id, 'medium');
                    if ($url) {
                        $image_urls[] = $url;
                    }
                }
            }
            
            $display_type = get_post_meta($post_id, '_ksm_display_type', true);
            if (!$display_type) {
                $display_type = 'colors';
            }
            
            $sample_price = get_post_meta($post_id, '_ksm_price', true);
            if (!$sample_price) {
                $sample_price = get_option('ksm_price_per_sample', 4);
            }
            
            $samples[] = array(
                'id' => $post_id,
                'title' => get_the_title(),
                'sku' => get_post_meta($post_id, '_ksm_sku', true),
                'description' => get_post_meta($post_id, '_ksm_description', true),
                'colors' => get_post_meta($post_id, '_ksm_colors', true),
                'material' => get_post_meta($post_id, '_ksm_material', true),
                'popular' => get_post_meta($post_id, '_ksm_popular', true) === '1',
                'thumbnail' => get_the_post_thumbnail_url($post_id, 'medium'),
                'images' => $image_urls,
                'display_type' => $display_type,
                'price' => floatval($sample_price),
                'price_formatted' => function_exists('wc_price') ? wc_price($sample_price) : '€' . number_format($sample_price, 2, ',', '.')
            );
        }
        wp_reset_postdata();
    }
    
    wp_send_json_success(array(
        'samples' => $samples,
        'count' => count($samples)
    ));
}