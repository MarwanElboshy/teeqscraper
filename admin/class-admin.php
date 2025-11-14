<?php
/**
 * Admin interface for TeeqScraper
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * TeeqScraper Admin Class
 */
class TeeqScraper_Admin {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_teeqscraper_detect_sitemap', array($this, 'ajax_detect_sitemap'));
        add_action('wp_ajax_teeqscraper_test_domain', array($this, 'ajax_test_domain'));
        add_action('wp_ajax_teeqscraper_run_monitoring', array($this, 'ajax_run_monitoring'));
        add_action('wp_ajax_teeqscraper_update_url_status', array($this, 'ajax_update_url_status'));
        add_action('wp_ajax_teeqscraper_test_scheduler', array($this, 'ajax_test_scheduler'));
        add_action('wp_ajax_teeqscraper_clear_logs', array($this, 'ajax_clear_logs'));
        add_action('wp_ajax_teeqscraper_test_openai', array($this, 'ajax_test_openai'));
        add_action('wp_ajax_teeqscraper_run_auto_posting', array($this, 'ajax_run_auto_posting'));
        add_action('wp_ajax_teeqscraper_test_ajax', array($this, 'ajax_test_connection'));
        add_action('wp_ajax_teeqscraper_force_reschedule', array($this, 'ajax_force_reschedule'));
        add_action('wp_ajax_teeqscraper_force_run_cron', array($this, 'ajax_force_run_cron'));
        add_action('wp_ajax_teeqscraper_debug_auto_posting', array($this, 'ajax_debug_auto_posting'));
        
        // Handle form submissions
        add_action('admin_post_teeqscraper_save_domain', array($this, 'handle_save_domain'));
        add_action('admin_post_teeqscraper_delete_domain', array($this, 'handle_delete_domain'));
        add_action('admin_post_teeqscraper_save_settings', array($this, 'handle_save_settings'));
        add_action('admin_post_teeqscraper_save_auto_posting', array($this, 'handle_save_auto_posting'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('TeeqScraper', 'teeqscraper'),
            __('TeeqScraper', 'teeqscraper'),
            'manage_options',
            'teeqscraper',
            array($this, 'admin_page_domains'),
            'dashicons-admin-site-alt3',
            30
        );
        
        add_submenu_page(
            'teeqscraper',
            __('Domains', 'teeqscraper'),
            __('Domains', 'teeqscraper'),
            'manage_options',
            'teeqscraper',
            array($this, 'admin_page_domains')
        );
        
        add_submenu_page(
            'teeqscraper',
            __('URLs', 'teeqscraper'),
            __('URLs', 'teeqscraper'),
            'manage_options',
            'teeqscraper-urls',
            array($this, 'admin_page_urls')
        );
        
        add_submenu_page(
            'teeqscraper',
            __('Logs', 'teeqscraper'),
            __('Logs', 'teeqscraper'),
            'manage_options',
            'teeqscraper-logs',
            array($this, 'admin_page_logs')
        );
        
        add_submenu_page(
            'teeqscraper',
            __('Auto Posting', 'teeqscraper'),
            __('Auto Posting', 'teeqscraper'),
            'manage_options',
            'teeqscraper-auto-posting',
            array($this, 'admin_page_auto_posting')
        );
        
        add_submenu_page(
            'teeqscraper',
            __('Settings', 'teeqscraper'),
            __('Settings', 'teeqscraper'),
            'manage_options',
            'teeqscraper-settings',
            array($this, 'admin_page_settings')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'teeqscraper') === false) {
            return;
        }
        
        wp_enqueue_style('teeqscraper-admin', TEEQSCRAPER_PLUGIN_URL . 'admin/css/admin.css', array(), TEEQSCRAPER_VERSION);
        wp_enqueue_script('teeqscraper-admin', TEEQSCRAPER_PLUGIN_URL . 'admin/js/admin.js', array('jquery'), TEEQSCRAPER_VERSION, true);
        
        wp_localize_script('teeqscraper-admin', 'teeqscraper_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('teeqscraper_ajax_nonce'),
            'strings' => array(
                'detecting_sitemap' => __('Detecting sitemap...', 'teeqscraper'),
                'testing_domain' => __('Testing domain...', 'teeqscraper'),
                'running_monitoring' => __('Running monitoring...', 'teeqscraper'),
                'error' => __('Error', 'teeqscraper'),
                'success' => __('Success', 'teeqscraper'),
                'confirm_delete' => __('Are you sure you want to delete this domain?', 'teeqscraper')
            )
        ));
    }
    
    /**
     * Domains admin page
     */
    public function admin_page_domains() {
        $action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : 'list';
        $domain_id = isset($_GET['domain_id']) ? intval($_GET['domain_id']) : 0;
        
        switch ($action) {
            case 'add':
            case 'edit':
                $this->render_domain_form($domain_id);
                break;
            default:
                $this->render_domains_list();
                break;
        }
    }
    
    /**
     * URLs admin page
     */
    public function admin_page_urls() {
        $domain_id = isset($_GET['domain_id']) ? intval($_GET['domain_id']) : null;
        $status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : null;
        $page = isset($_GET['paged']) ? intval($_GET['paged']) : 1;
        
        $limit = 50;
        $offset = ($page - 1) * $limit;
        
        $urls = TeeqScraper_Database::get_urls($domain_id, $status, $limit, $offset);
        $domains = TeeqScraper_Database::get_domains();
        
        include TEEQSCRAPER_PLUGIN_DIR . 'admin/views/urls.php';
    }
    
    /**
     * Logs admin page
     */
    public function admin_page_logs() {
        $domain_id = isset($_GET['domain_id']) ? intval($_GET['domain_id']) : null;
        $level = isset($_GET['level']) ? sanitize_text_field($_GET['level']) : null;
        
        $logs = TeeqScraper_Database::get_logs($domain_id, $level);
        $domains = TeeqScraper_Database::get_domains();
        
        include TEEQSCRAPER_PLUGIN_DIR . 'admin/views/logs.php';
    }
    
    /**
     * Auto Posting admin page
     */
    public function admin_page_auto_posting() {
        // Get available intervals
        $available_intervals = array(
            'twominutes' => __('Every 2 Minutes', 'teeqscraper'),
            'fiveminutes' => __('Every 5 Minutes', 'teeqscraper'),
            'tenminutes' => __('Every 10 Minutes', 'teeqscraper'),
            'fifteenminutes' => __('Every 15 Minutes', 'teeqscraper'),
            'thirtyminutes' => __('Every 30 Minutes', 'teeqscraper'),
            'hourly' => __('Hourly', 'teeqscraper'),
            'twicedaily' => __('Twice Daily', 'teeqscraper'),
            'daily' => __('Daily', 'teeqscraper')
        );
        
        // Get auto posting status
        $auto_posting_status = array(
            'enabled' => get_option('teeqscraper_auto_post_enabled', 'no') === 'yes'
        );
        
        // Get next scheduled run
        $next_run = wp_next_scheduled('teeqscraper_auto_posting_hook');
        if ($next_run) {
            $auto_posting_status['next_run'] = $next_run;
            $auto_posting_status['next_run_formatted'] = wp_date(
                get_option('date_format') . ' ' . get_option('time_format'),
                $next_run
            );
        } else {
            $auto_posting_status['next_run'] = false;
            $auto_posting_status['next_run_formatted'] = __('Not scheduled', 'teeqscraper');
        }
        
        include TEEQSCRAPER_PLUGIN_DIR . 'admin/views/auto-posting.php';
    }
    
    /**
     * Settings admin page
     */
    public function admin_page_settings() {
        $monitoring_status = TeeqScraper_Scheduler::get_monitoring_status();
        $cleanup_status = TeeqScraper_Scheduler::get_cleanup_status();
        $available_intervals = TeeqScraper_Scheduler::get_available_intervals();
        $stats = TeeqScraper_URL_Monitor::get_monitoring_stats();
        
        include TEEQSCRAPER_PLUGIN_DIR . 'admin/views/settings.php';
    }
    
    /**
     * Render domains list
     */
    private function render_domains_list() {
        $domains = TeeqScraper_Database::get_domains();
        include TEEQSCRAPER_PLUGIN_DIR . 'admin/views/domains.php';
    }
    
    /**
     * Render domain form
     */
    private function render_domain_form($domain_id = 0) {
        $domain = null;
        if ($domain_id) {
            $domain = TeeqScraper_Database::get_domain($domain_id);
        }
        
        include TEEQSCRAPER_PLUGIN_DIR . 'admin/views/domain-form.php';
    }
    
    /**
     * Handle save domain
     */
    public function handle_save_domain() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'], 'teeqscraper_save_domain')) {
            wp_die(__('Security check failed', 'teeqscraper'));
        }
        
        $domain_data = array(
            'id' => isset($_POST['domain_id']) ? intval($_POST['domain_id']) : 0,
            'domain' => sanitize_text_field($_POST['domain']),
            'sitemap_type' => sanitize_text_field($_POST['sitemap_type']),
            'sitemap_url' => sanitize_url($_POST['sitemap_url']),
            'custom_urls' => sanitize_textarea_field($_POST['custom_urls']),
            'status' => sanitize_text_field($_POST['status']),
            // Auto-posting settings
            'auto_post_enabled' => isset($_POST['auto_post_enabled']) ? 'yes' : 'no',
            'auto_post_type' => sanitize_text_field($_POST['auto_post_type'] ?? 'post'),
            'auto_post_status' => sanitize_text_field($_POST['auto_post_status'] ?? 'draft'),
            'auto_post_author' => intval($_POST['auto_post_author'] ?? 0),
            'auto_post_categories' => isset($_POST['auto_post_categories']) ? implode(',', array_map('intval', $_POST['auto_post_categories'])) : '',
            'auto_post_tags' => sanitize_text_field($_POST['auto_post_tags'] ?? '')
        );
        
        $result = TeeqScraper_Database::save_domain($domain_data);
        
        if ($result) {
            $message = $domain_data['id'] ? __('Domain updated successfully', 'teeqscraper') : __('Domain added successfully', 'teeqscraper');
            wp_redirect(add_query_arg(array('message' => 'success', 'text' => urlencode($message)), admin_url('admin.php?page=teeqscraper')));
        } else {
            wp_redirect(add_query_arg(array('message' => 'error', 'text' => urlencode(__('Failed to save domain', 'teeqscraper'))), admin_url('admin.php?page=teeqscraper')));
        }
        exit;
    }
    
    /**
     * Handle delete domain
     */
    public function handle_delete_domain() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_GET['_wpnonce'], 'teeqscraper_delete_domain')) {
            wp_die(__('Security check failed', 'teeqscraper'));
        }
        
        $domain_id = intval($_GET['domain_id']);
        $result = TeeqScraper_Database::delete_domain($domain_id);
        
        if ($result) {
            wp_redirect(add_query_arg(array('message' => 'success', 'text' => urlencode(__('Domain deleted successfully', 'teeqscraper'))), admin_url('admin.php?page=teeqscraper')));
        } else {
            wp_redirect(add_query_arg(array('message' => 'error', 'text' => urlencode(__('Failed to delete domain', 'teeqscraper'))), admin_url('admin.php?page=teeqscraper')));
        }
        exit;
    }
    
    /**
     * Handle save settings
     */
    public function handle_save_settings() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'], 'teeqscraper_save_settings')) {
            wp_die(__('Security check failed', 'teeqscraper'));
        }
        
        // Update monitoring settings
        $monitoring_enabled = isset($_POST['monitoring_enabled']) ? 'yes' : 'no';
        $monitoring_interval = sanitize_text_field($_POST['monitoring_interval']);
        $fetch_meta_data = isset($_POST['fetch_meta_data']) ? 'yes' : 'no';
        
        update_option('teeqscraper_monitoring_enabled', $monitoring_enabled);
        update_option('teeqscraper_fetch_meta_data', $fetch_meta_data);
        
        // Update cleanup settings
        $cleanup_enabled = isset($_POST['cleanup_enabled']) ? 'yes' : 'no';
        $cleanup_days = intval($_POST['cleanup_days']);
        
        update_option('teeqscraper_cleanup_enabled', $cleanup_enabled);
        update_option('teeqscraper_cleanup_days', $cleanup_days);
        
        // Update monitoring schedule if interval changed
        $current_interval = get_option('teeqscraper_monitoring_interval', 'hourly');
        if ($current_interval !== $monitoring_interval) {
            TeeqScraper_Scheduler::update_monitoring_schedule($monitoring_interval);
        }
        
        wp_redirect(add_query_arg(array('message' => 'success', 'text' => urlencode(__('Settings saved successfully', 'teeqscraper'))), admin_url('admin.php?page=teeqscraper-settings')));
        exit;
    }
    
    /**
     * Handle save auto-posting settings
     */
    public function handle_save_auto_posting() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'], 'teeqscraper_save_auto_posting')) {
            wp_die(__('Security check failed', 'teeqscraper'));
        }
        
        // Update auto-posting settings
        $auto_post_enabled = isset($_POST['auto_post_enabled']) ? 'yes' : 'no';
        $auto_post_interval = sanitize_text_field($_POST['auto_post_interval']);
        $batch_size = intval($_POST['auto_post_batch_size']);
        $max_per_domain = intval($_POST['auto_post_max_per_domain']);
        
        update_option('teeqscraper_auto_post_enabled', $auto_post_enabled);
        update_option('teeqscraper_auto_post_batch_size', $batch_size);
        update_option('teeqscraper_auto_post_max_per_domain', $max_per_domain);
        
        // Update OpenAI settings
        $openai_enabled = isset($_POST['openai_enabled']) ? 'yes' : 'no';
        $openai_api_key = sanitize_text_field($_POST['openai_api_key']);
        $openai_model = sanitize_text_field($_POST['openai_model']);
        $openai_generate_title = isset($_POST['openai_generate_title']) ? 'yes' : 'no';
        $openai_generate_content = isset($_POST['openai_generate_content']) ? 'yes' : 'no';
        $openai_content_style = sanitize_text_field($_POST['openai_content_style']);
        
        update_option('teeqscraper_openai_enabled', $openai_enabled);
        update_option('teeqscraper_openai_api_key', $openai_api_key);
        update_option('teeqscraper_openai_model', $openai_model);
        update_option('teeqscraper_openai_generate_title', $openai_generate_title);
        update_option('teeqscraper_openai_generate_content', $openai_generate_content);
        update_option('teeqscraper_openai_content_style', $openai_content_style);
        
        // Update basic content settings
        $title_prefix = sanitize_text_field($_POST['auto_post_title_prefix']);
        $content_prefix = sanitize_textarea_field($_POST['auto_post_content_prefix']);
        $content_suffix = sanitize_textarea_field($_POST['auto_post_content_suffix']);
        
        update_option('teeqscraper_auto_post_title_prefix', $title_prefix);
        update_option('teeqscraper_auto_post_content_prefix', $content_prefix);
        update_option('teeqscraper_auto_post_content_suffix', $content_suffix);
        
        // Update auto-posting schedule if interval changed
        $current_interval = get_option('teeqscraper_auto_post_interval', 'hourly');
        if ($current_interval !== $auto_post_interval || $auto_post_enabled !== get_option('teeqscraper_auto_post_enabled', 'no')) {
            TeeqScraper_Auto_Poster::update_auto_posting_schedule($auto_post_interval, $auto_post_enabled);
        }
        
        wp_redirect(add_query_arg(array('message' => 'success', 'text' => urlencode(__('Auto-posting settings saved successfully', 'teeqscraper'))), admin_url('admin.php?page=teeqscraper-auto-posting')));
        exit;
    }
    
    /**
     * AJAX: Detect sitemap
     */
    public function ajax_detect_sitemap() {
        check_ajax_referer('teeqscraper_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permission denied', 'teeqscraper'));
        }
        
        $domain = sanitize_text_field($_POST['domain']);
        $sitemap_url = TeeqScraper_Sitemap_Detector::detect_sitemap($domain);
        
        if ($sitemap_url) {
            wp_send_json_success(array(
                'sitemap_url' => $sitemap_url,
                'message' => __('Sitemap detected successfully', 'teeqscraper')
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('No sitemap found for this domain', 'teeqscraper')
            ));
        }
    }
    
    /**
     * AJAX: Test domain
     */
    public function ajax_test_domain() {
        check_ajax_referer('teeqscraper_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permission denied', 'teeqscraper'));
        }
        
        $domain_id = intval($_POST['domain_id']);
        $result = TeeqScraper_URL_Monitor::test_domain($domain_id);
        
        if ($result['success']) {
            wp_send_json_success($result['data']);
        } else {
            wp_send_json_error($result);
        }
    }
    
    /**
     * AJAX: Run monitoring manually
     */
    public function ajax_run_monitoring() {
        check_ajax_referer('teeqscraper_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permission denied', 'teeqscraper'));
        }
        
        $result = TeeqScraper_Scheduler::run_manual_monitoring();
        
        if ($result) {
            wp_send_json_success(array(
                'message' => __('Monitoring completed successfully', 'teeqscraper')
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Monitoring failed', 'teeqscraper')
            ));
        }
    }
    
    /**
     * AJAX: Update URL status
     */
    public function ajax_update_url_status() {
        check_ajax_referer('teeqscraper_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permission denied', 'teeqscraper'));
        }
        
        $url_id = intval($_POST['url_id']);
        $status = sanitize_text_field($_POST['status']);
        
        $result = TeeqScraper_Database::update_url_status($url_id, $status);
        
        if ($result) {
            wp_send_json_success(array(
                'message' => __('URL status updated', 'teeqscraper')
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Failed to update URL status', 'teeqscraper')
            ));
        }
    }
    
    /**
     * AJAX: Test scheduler
     */
    public function ajax_test_scheduler() {
        check_ajax_referer('teeqscraper_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permission denied', 'teeqscraper'));
        }
        
        $test_results = TeeqScraper_Scheduler::test_scheduler();
        
        wp_send_json_success($test_results);
    }
    
    /**
     * AJAX: Clear logs
     */
    public function ajax_clear_logs() {
        check_ajax_referer('teeqscraper_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permission denied', 'teeqscraper'));
        }
        
        global $wpdb;
        $logs_table = $wpdb->prefix . 'teeqscraper_logs';
        
        $result = $wpdb->query("TRUNCATE TABLE $logs_table");
        
        if ($result !== false) {
            wp_send_json_success(array(
                'message' => __('Logs cleared successfully', 'teeqscraper')
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Failed to clear logs', 'teeqscraper')
            ));
        }
    }
    
    /**
     * AJAX: Test OpenAI connection
     */
    public function ajax_test_openai() {
        check_ajax_referer('teeqscraper_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permission denied', 'teeqscraper'));
        }
        
        $api_key = sanitize_text_field($_POST['api_key']);
        $model = sanitize_text_field($_POST['model']);
        
        if (empty($api_key)) {
            wp_send_json_error(array(
                'message' => __('API key is required', 'teeqscraper')
            ));
        }
        
        try {
            $data = array(
                'model' => $model,
                'messages' => array(
                    array(
                        'role' => 'user',
                        'content' => 'Hello, this is a test message. Please respond with "OpenAI connection successful!"'
                    )
                ),
                'max_tokens' => 50,
                'temperature' => 0.7
            );
            
            $response = wp_remote_post('https://api.openai.com/v1/chat/completions', array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $api_key,
                    'Content-Type' => 'application/json'
                ),
                'body' => wp_json_encode($data),
                'timeout' => 30
            ));
            
            if (is_wp_error($response)) {
                wp_send_json_error(array(
                    'message' => $response->get_error_message()
                ));
            }
            
            $body = wp_remote_retrieve_body($response);
            $result = json_decode($body, true);
            
            if (isset($result['error'])) {
                wp_send_json_error(array(
                    'message' => $result['error']['message']
                ));
            }
            
            if (isset($result['choices'][0]['message']['content'])) {
                wp_send_json_success(array(
                    'message' => __('OpenAI connection successful!', 'teeqscraper'),
                    'response' => trim($result['choices'][0]['message']['content'])
                ));
            } else {
                wp_send_json_error(array(
                    'message' => __('Unexpected response from OpenAI', 'teeqscraper')
                ));
            }
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage()
            ));
        }
    }
    
    /**
     * Handle AJAX request to run auto posting manually
     */
    public function ajax_run_auto_posting() {
        // Debug information
        $nonce_provided = $_POST['nonce'] ?? 'not provided';
        $action_provided = $_POST['action'] ?? 'not provided';
        
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'teeqscraper_ajax_nonce')) {
            wp_send_json_error(array(
                'message' => __('Security check failed', 'teeqscraper'),
                'debug' => array(
                    'nonce_provided' => $nonce_provided,
                    'action_provided' => $action_provided,
                    'expected_nonce_action' => 'teeqscraper_ajax_nonce'
                )
            ));
            return;
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'teeqscraper')));
            return;
        }
        
        try {
            // Check if auto posting is enabled
            $auto_post_enabled = get_option('teeqscraper_auto_post_enabled', 'no');
            if ($auto_post_enabled !== 'yes') {
                wp_send_json_error(array(
                    'message' => sprintf(__('Auto posting is not enabled. Current setting: %s', 'teeqscraper'), $auto_post_enabled)
                ));
                return;
            }
            
            // Load the auto poster class
            if (!class_exists('TeeqScraper_Auto_Poster')) {
                $plugin_dir = plugin_dir_path(dirname(dirname(__FILE__)));
                require_once $plugin_dir . 'includes/class-auto-poster.php';
            }
            
            $auto_poster = new TeeqScraper_Auto_Poster();
            $result = $auto_poster->process_auto_posting(true); // Pass true for detailed results
            
            if (is_array($result) && isset($result['success'])) {
                if ($result['success']) {
                    wp_send_json_success(array(
                        'message' => sprintf(
                            __('Auto posting completed. %d posts created, %d failed.', 'teeqscraper'),
                            $result['posts_created'],
                            $result['failed_count']
                        )
                    ));
                } else {
                    wp_send_json_error(array(
                        'message' => $result['message']
                    ));
                }
            } else {
                wp_send_json_error(array(
                    'message' => __('Unexpected result from auto posting process', 'teeqscraper')
                ));
            }
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Error: %s', 'teeqscraper'), $e->getMessage())
            ));
        }
    }
    
    /**
     * Test AJAX connection
     */
    public function ajax_test_connection() {
        wp_send_json_success(array(
            'message' => 'AJAX connection working!',
            'nonce' => $_POST['nonce'] ?? 'not provided',
            'action' => $_POST['action'] ?? 'not provided'
        ));
    }
    
    /**
     * Force reschedule all cron events
     */
    public function ajax_force_reschedule() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'teeqscraper')));
        }
        
        $schedules = TeeqScraper_Scheduler::force_reschedule_events();
        
        wp_send_json_success(array(
            'message' => __('All schedules have been cleared and rescheduled', 'teeqscraper'),
            'schedules' => $schedules
        ));
    }
    
    /**
     * Force run cron jobs manually
     */
    public function ajax_force_run_cron() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'teeqscraper')));
        }
        
        $results = TeeqScraper_Scheduler::force_run_cron();
        
        wp_send_json_success(array(
            'message' => __('Cron jobs executed manually', 'teeqscraper'),
            'results' => $results
        ));
    }
    
    /**
     * Debug auto-posting configuration
     */
    public function ajax_debug_auto_posting() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'teeqscraper')));
        }
        
        if (!class_exists('TeeqScraper_Auto_Poster')) {
            $plugin_dir = plugin_dir_path(dirname(dirname(__FILE__)));
            require_once $plugin_dir . 'includes/class-auto-poster.php';
        }
        
        $debug_info = TeeqScraper_Auto_Poster::get_debug_info();
        
        wp_send_json_success(array(
            'message' => sprintf(__('Found %d total domains, %d active, %d with auto-posting enabled', 'teeqscraper'), 
                $debug_info['total_domains'], 
                $debug_info['active_domains'], 
                $debug_info['auto_post_enabled_domains']
            ),
            'debug_info' => $debug_info
        ));
    }
}
