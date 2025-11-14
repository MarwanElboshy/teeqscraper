<?php
/**
 * Plugin Name: TeeqScraper
 * Plugin URI: https://techteeq.com
 * Description: A WordPress plugin for domain sitemap detection and URL monitoring with automated scheduling.
 * Version: 1.0.0
 * Author: TechTeeq
 * Author URI: https://techteeq.com
 * Text Domain: teeqscraper
 * Domain Path: /languages
 * 
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('TEEQSCRAPER_VERSION', '1.0.0');
define('TEEQSCRAPER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TEEQSCRAPER_PLUGIN_URL', plugin_dir_url(__FILE__));
define('TEEQSCRAPER_PLUGIN_FILE', __FILE__);

/**
 * Main TeeqScraper Class
 */
class TeeqScraper {
    
    /**
     * Single instance
     */
    private static $instance = null;
    
    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init();
    }
    
    /**
     * Initialize plugin
     */
    private function init() {
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('init', array($this, 'init_plugin'));
        
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Load required files
        $this->load_dependencies();
    }
    
    /**
     * Load plugin textdomain
     */
    public function load_textdomain() {
        load_plugin_textdomain('teeqscraper', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Initialize plugin functionality
     */
    public function init_plugin() {
        // Initialize admin interface for admin pages and AJAX
        if (is_admin() || wp_doing_ajax()) {
            new TeeqScraper_Admin();
        }
        
        // Initialize scheduler
        new TeeqScraper_Scheduler();
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        require_once TEEQSCRAPER_PLUGIN_DIR . 'includes/class-database.php';
        require_once TEEQSCRAPER_PLUGIN_DIR . 'includes/class-sitemap-detector.php';
        require_once TEEQSCRAPER_PLUGIN_DIR . 'includes/class-url-monitor.php';
        require_once TEEQSCRAPER_PLUGIN_DIR . 'includes/class-scheduler.php';
        require_once TEEQSCRAPER_PLUGIN_DIR . 'includes/class-auto-poster.php';
        require_once TEEQSCRAPER_PLUGIN_DIR . 'includes/class-setup-notice.php';
        
        // Load WP-CLI commands if WP-CLI is available
        if (defined('WP_CLI') && constant('WP_CLI') === true) {
            require_once TEEQSCRAPER_PLUGIN_DIR . 'includes/class-cli-commands.php';
        }
        
        // Load admin class for admin pages and AJAX
        if (is_admin() || wp_doing_ajax()) {
            require_once TEEQSCRAPER_PLUGIN_DIR . 'admin/class-admin.php';
        }
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        TeeqScraper_Database::create_tables();
        TeeqScraper_Scheduler::schedule_events();
        
        // Set activation notice transient
        set_transient('teeqscraper_activated', true, 30);
        
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        TeeqScraper_Scheduler::clear_scheduled_events();
        flush_rewrite_rules();
    }
}

// Initialize the plugin
TeeqScraper::get_instance();
