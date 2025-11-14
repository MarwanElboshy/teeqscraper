<?php
/**
 * Plugin activation and setup notices
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * TeeqScraper Setup Notice Class
 */
class TeeqScraper_Setup_Notice {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_notices', array($this, 'show_activation_notice'));
        add_action('wp_ajax_teeqscraper_dismiss_notice', array($this, 'dismiss_notice'));
    }
    
    /**
     * Show activation notice
     */
    public function show_activation_notice() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Check if notice was dismissed
        if (get_option('teeqscraper_activation_notice_dismissed')) {
            return;
        }
        
        // Check if we're on the plugin page
        $screen = get_current_screen();
        if ($screen && strpos($screen->id, 'teeqscraper') !== false) {
            return;
        }
        
        // Check if plugin was just activated
        if (!get_transient('teeqscraper_activated')) {
            return;
        }
        
        $setup_url = admin_url('admin.php?page=teeqscraper&action=add');
        $settings_url = admin_url('admin.php?page=teeqscraper-settings');
        
        ?>
        <div class="notice notice-success is-dismissible teeqscraper-activation-notice">
            <h3><?php _e('TeeqScraper is now active!', 'teeqscraper'); ?></h3>
            <p><?php _e('Thank you for installing TeeqScraper. Get started by adding your first domain to monitor.', 'teeqscraper'); ?></p>
            <p>
                <a href="<?php echo esc_url($setup_url); ?>" class="button button-primary">
                    <?php _e('Add Your First Domain', 'teeqscraper'); ?>
                </a>
                <a href="<?php echo esc_url($settings_url); ?>" class="button button-secondary">
                    <?php _e('Configure Settings', 'teeqscraper'); ?>
                </a>
            </p>
            <button type="button" class="notice-dismiss" data-action="teeqscraper_dismiss_notice">
                <span class="screen-reader-text"><?php _e('Dismiss this notice.', 'teeqscraper'); ?></span>
            </button>
        </div>
        
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('.teeqscraper-activation-notice .notice-dismiss').on('click', function() {
                $.post(ajaxurl, {
                    action: 'teeqscraper_dismiss_notice',
                    nonce: '<?php echo wp_create_nonce('teeqscraper_dismiss_notice'); ?>'
                });
            });
        });
        </script>
        <?php
        
        // Delete the transient so notice doesn't show again
        delete_transient('teeqscraper_activated');
    }
    
    /**
     * Dismiss notice AJAX handler
     */
    public function dismiss_notice() {
        check_ajax_referer('teeqscraper_dismiss_notice', 'nonce');
        
        if (current_user_can('manage_options')) {
            update_option('teeqscraper_activation_notice_dismissed', true);
        }
        
        wp_die();
    }
}

// Initialize if in admin
if (is_admin()) {
    new TeeqScraper_Setup_Notice();
}
