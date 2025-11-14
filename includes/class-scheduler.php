<?php
/**
 * Scheduling functionality for TeeqScraper
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * TeeqScraper Scheduler Class
 */
class TeeqScraper_Scheduler {
    
    /**
     * Hook name for the scheduled event
     */
    const CRON_HOOK = 'teeqscraper_monitor_domains';
    
    /**
     * Hook name for cleanup event
     */
    const CLEANUP_HOOK = 'teeqscraper_cleanup_urls';
    
    /**
     * Hook name for auto posting event
     */
    const AUTO_POSTING_HOOK = 'teeqscraper_auto_posting_hook';
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action(self::CRON_HOOK, array($this, 'run_monitoring'));
        add_action(self::CLEANUP_HOOK, array($this, 'run_cleanup'));
        add_action(self::AUTO_POSTING_HOOK, array($this, 'run_auto_posting'));
        
        // Add custom cron intervals
        add_filter('cron_schedules', array($this, 'add_custom_cron_intervals'));
    }
    
    /**
     * Add custom cron intervals
     */
    public function add_custom_cron_intervals($schedules) {
        $schedules['every_2_minutes'] = array(
            'interval' => 120,
            'display' => __('Every 2 Minutes', 'teeqscraper')
        );
        
        $schedules['every_5_minutes'] = array(
            'interval' => 300,
            'display' => __('Every 5 Minutes', 'teeqscraper')
        );
        
        $schedules['every_10_minutes'] = array(
            'interval' => 600,
            'display' => __('Every 10 Minutes', 'teeqscraper')
        );
        
        $schedules['every_15_minutes'] = array(
            'interval' => 900,
            'display' => __('Every 15 Minutes', 'teeqscraper')
        );
        
        $schedules['every_30_minutes'] = array(
            'interval' => 1800,
            'display' => __('Every 30 Minutes', 'teeqscraper')
        );
        
        $schedules['every_2_hours'] = array(
            'interval' => 7200,
            'display' => __('Every 2 Hours', 'teeqscraper')
        );
        
        $schedules['every_6_hours'] = array(
            'interval' => 21600,
            'display' => __('Every 6 Hours', 'teeqscraper')
        );
        
        return $schedules;
    }
    
    /**
     * Schedule events on plugin activation
     */
    public static function schedule_events() {
        // Clear any existing events first to avoid conflicts
        self::clear_scheduled_events();
        
        // Get monitoring interval from settings and map to WordPress intervals
        $interval = get_option('teeqscraper_monitoring_interval', 'hourly');
        $wp_interval = self::map_interval_to_wp($interval);
        
        // Schedule monitoring event
        wp_schedule_event(time(), $wp_interval, self::CRON_HOOK);
        
        // Schedule daily cleanup
        wp_schedule_event(time(), 'daily', self::CLEANUP_HOOK);
        
        // Schedule auto-posting if enabled
        $auto_post_enabled = get_option('teeqscraper_auto_post_enabled', 'no');
        if ($auto_post_enabled === 'yes') {
            $auto_post_interval = get_option('teeqscraper_auto_post_interval', 'hourly');
            $wp_auto_interval = self::map_interval_to_wp($auto_post_interval);
            wp_schedule_event(time(), $wp_auto_interval, self::AUTO_POSTING_HOOK);
        }
    }
    
    /**
     * Map custom interval names to WordPress cron intervals
     */
    private static function map_interval_to_wp($interval) {
        $interval_map = array(
            'twominutes' => 'every_2_minutes',
            'fiveminutes' => 'every_5_minutes',
            'tenminutes' => 'every_10_minutes',
            'fifteenminutes' => 'every_15_minutes',
            'thirtyminutes' => 'every_30_minutes',
            'hourly' => 'hourly',
            'twicedaily' => 'twicedaily',
            'daily' => 'daily'
        );
        
        return isset($interval_map[$interval]) ? $interval_map[$interval] : 'hourly';
    }
    
    /**
     * Force reschedule all events (useful for debugging)
     */
    public static function force_reschedule_events() {
        // Clear all existing events
        self::clear_scheduled_events();
        
        // Wait a moment to ensure cleanup
        usleep(100000); // 0.1 second
        
        // Reschedule everything
        self::schedule_events();
        
        return array(
            'monitoring_scheduled' => wp_next_scheduled(self::CRON_HOOK),
            'cleanup_scheduled' => wp_next_scheduled(self::CLEANUP_HOOK),
            'auto_posting_scheduled' => wp_next_scheduled(self::AUTO_POSTING_HOOK)
        );
    }
    
    /**
     * Force run cron jobs manually
     */
    public static function force_run_cron() {
        $results = array(
            'monitoring_run' => false,
            'cleanup_run' => false,
            'auto_posting_run' => false,
            'messages' => array()
        );
        
        // Force run monitoring if scheduled
        $monitoring_scheduled = wp_next_scheduled(self::CRON_HOOK);
        if ($monitoring_scheduled) {
            // Create scheduler instance to run monitoring
            $scheduler = new self();
            $scheduler->run_monitoring();
            $results['monitoring_run'] = true;
            $results['messages'][] = __('Monitoring task executed manually', 'teeqscraper');
            
            // Reschedule the event for next run
            wp_unschedule_event($monitoring_scheduled, self::CRON_HOOK);
            $interval = get_option('teeqscraper_monitoring_interval', 'hourly');
            $wp_interval = self::map_interval_to_wp($interval);
            wp_schedule_event(time(), $wp_interval, self::CRON_HOOK);
        } else {
            $results['messages'][] = __('No monitoring task scheduled', 'teeqscraper');
        }
        
        // Force run cleanup if scheduled
        $cleanup_scheduled = wp_next_scheduled(self::CLEANUP_HOOK);
        if ($cleanup_scheduled) {
            $scheduler = new self();
            $scheduler->run_cleanup();
            $results['cleanup_run'] = true;
            $results['messages'][] = __('Cleanup task executed manually', 'teeqscraper');
            
            // Reschedule the event for next run
            wp_unschedule_event($cleanup_scheduled, self::CLEANUP_HOOK);
            wp_schedule_event(time(), 'daily', self::CLEANUP_HOOK);
        } else {
            $results['messages'][] = __('No cleanup task scheduled', 'teeqscraper');
        }
        
        // Force run auto-posting if scheduled
        $auto_posting_scheduled = wp_next_scheduled(self::AUTO_POSTING_HOOK);
        if ($auto_posting_scheduled) {
            $scheduler = new self();
            $scheduler->run_auto_posting();
            $results['auto_posting_run'] = true;
            $results['messages'][] = __('Auto-posting task executed manually', 'teeqscraper');
            
            // Reschedule the event for next run
            wp_unschedule_event($auto_posting_scheduled, self::AUTO_POSTING_HOOK);
            $auto_post_enabled = get_option('teeqscraper_auto_post_enabled', 'no');
            if ($auto_post_enabled === 'yes') {
                $auto_post_interval = get_option('teeqscraper_auto_post_interval', 'hourly');
                $wp_auto_interval = self::map_interval_to_wp($auto_post_interval);
                wp_schedule_event(time(), $wp_auto_interval, self::AUTO_POSTING_HOOK);
            }
        } else {
            $results['messages'][] = __('No auto-posting task scheduled', 'teeqscraper');
        }
        
        return $results;
    }
    
    /**
     * Clear scheduled events on plugin deactivation
     */
    public static function clear_scheduled_events() {
        $timestamp = wp_next_scheduled(self::CRON_HOOK);
        if ($timestamp) {
            wp_unschedule_event($timestamp, self::CRON_HOOK);
        }
        
        $cleanup_timestamp = wp_next_scheduled(self::CLEANUP_HOOK);
        if ($cleanup_timestamp) {
            wp_unschedule_event($cleanup_timestamp, self::CLEANUP_HOOK);
        }
        
        $auto_post_timestamp = wp_next_scheduled(self::AUTO_POSTING_HOOK);
        if ($auto_post_timestamp) {
            wp_unschedule_event($auto_post_timestamp, self::AUTO_POSTING_HOOK);
        }
    }
    
    /**
     * Update monitoring schedule
     */
    public static function update_monitoring_schedule($interval) {
        // Clear existing monitoring schedule
        $timestamp = wp_next_scheduled(self::CRON_HOOK);
        if ($timestamp) {
            wp_unschedule_event($timestamp, self::CRON_HOOK);
        }
        
        // Map interval and schedule with new interval
        $wp_interval = self::map_interval_to_wp($interval);
        wp_schedule_event(time(), $wp_interval, self::CRON_HOOK);
        
        // Update option
        update_option('teeqscraper_monitoring_interval', $interval);
    }
    
    /**
     * Run monitoring task
     */
    public function run_monitoring() {
        // Check if monitoring is enabled
        $monitoring_enabled = get_option('teeqscraper_monitoring_enabled', 'yes');
        
        if ($monitoring_enabled !== 'yes') {
            TeeqScraper_Database::add_log(null, 'monitoring_disabled', 
                __('Monitoring is disabled', 'teeqscraper'), 'info');
            return;
        }
        
        // Run the monitoring
        TeeqScraper_URL_Monitor::monitor_all_domains();
    }
    
    /**
     * Run cleanup task
     */
    public function run_cleanup() {
        $cleanup_enabled = get_option('teeqscraper_cleanup_enabled', 'yes');
        $cleanup_days = get_option('teeqscraper_cleanup_days', 30);
        
        if ($cleanup_enabled === 'yes') {
            TeeqScraper_URL_Monitor::cleanup_old_urls($cleanup_days);
        }
    }
    
    /**
     * Get monitoring status
     */
    public static function get_monitoring_status() {
        $next_run = wp_next_scheduled(self::CRON_HOOK);
        $interval = get_option('teeqscraper_monitoring_interval', 'hourly');
        $enabled = get_option('teeqscraper_monitoring_enabled', 'yes');
        
        // Get timezone-aware formatted date
        $next_run_formatted = null;
        if ($next_run) {
            $timezone = wp_timezone();
            $next_run_formatted = wp_date('Y-m-d H:i:s', $next_run, $timezone);
        }
        
        return array(
            'enabled' => $enabled === 'yes',
            'interval' => $interval,
            'next_run' => $next_run,
            'next_run_formatted' => $next_run_formatted,
            'is_scheduled' => (bool) $next_run
        );
    }
    
    /**
     * Get cleanup status
     */
    public static function get_cleanup_status() {
        $next_run = wp_next_scheduled(self::CLEANUP_HOOK);
        $enabled = get_option('teeqscraper_cleanup_enabled', 'yes');
        $days = get_option('teeqscraper_cleanup_days', 30);
        
        // Get timezone-aware formatted date
        $next_run_formatted = null;
        if ($next_run) {
            $timezone = wp_timezone();
            $next_run_formatted = wp_date('Y-m-d H:i:s', $next_run, $timezone);
        }
        
        return array(
            'enabled' => $enabled === 'yes',
            'days' => $days,
            'next_run' => $next_run,
            'next_run_formatted' => $next_run_formatted,
            'is_scheduled' => (bool) $next_run
        );
    }
    
    /**
     * Get available intervals
     */
    public static function get_available_intervals() {
        $schedules = wp_get_schedules();
        
        $intervals = array(
            'every_2_minutes' => __('Every 2 Minutes', 'teeqscraper'),
            'every_5_minutes' => __('Every 5 Minutes', 'teeqscraper'),
            'every_15_minutes' => __('Every 15 Minutes', 'teeqscraper'),
            'every_30_minutes' => __('Every 30 Minutes', 'teeqscraper'),
            'hourly' => __('Hourly', 'teeqscraper'),
            'every_2_hours' => __('Every 2 Hours', 'teeqscraper'),
            'every_6_hours' => __('Every 6 Hours', 'teeqscraper'),
            'twicedaily' => __('Twice Daily', 'teeqscraper'),
            'daily' => __('Daily', 'teeqscraper')
        );
        
        return $intervals;
    }
    
    /**
     * Run monitoring manually
     */
    public static function run_manual_monitoring() {
        TeeqScraper_Database::add_log(null, 'manual_monitoring', 
            __('Manual monitoring started', 'teeqscraper'), 'info');
        
        TeeqScraper_URL_Monitor::monitor_all_domains();
        
        return true;
    }
    
    /**
     * Test scheduler functionality
     */
    public static function test_scheduler() {
        $test_results = array(
            'wp_cron_enabled' => true,
            'schedules_available' => false,
            'monitoring_scheduled' => false,
            'cleanup_scheduled' => false,
            'auto_posting_scheduled' => false,
            'custom_intervals_registered' => false,
            'messages' => array()
        );
        
        // Check if WP-Cron is enabled
        if (defined('DISABLE_WP_CRON') && constant('DISABLE_WP_CRON')) {
            $test_results['wp_cron_enabled'] = false;
            $test_results['messages'][] = __('WP-Cron is disabled. Scheduled tasks will not run automatically.', 'teeqscraper');
        } else {
            $test_results['messages'][] = __('WP-Cron is enabled.', 'teeqscraper');
        }
        
        // Check available schedules
        $schedules = wp_get_schedules();
        if (!empty($schedules)) {
            $test_results['schedules_available'] = true;
            $test_results['messages'][] = sprintf(__('Found %d available cron schedules.', 'teeqscraper'), count($schedules));
            
            // Check if our custom intervals are registered
            $custom_intervals = array('every_2_minutes', 'every_5_minutes', 'every_10_minutes', 'every_15_minutes', 'every_30_minutes');
            $registered_custom = 0;
            foreach ($custom_intervals as $interval) {
                if (isset($schedules[$interval])) {
                    $registered_custom++;
                }
            }
            
            if ($registered_custom > 0) {
                $test_results['custom_intervals_registered'] = true;
                $test_results['messages'][] = sprintf(__('Custom intervals registered: %d/%d', 'teeqscraper'), $registered_custom, count($custom_intervals));
            } else {
                $test_results['messages'][] = __('No custom intervals registered.', 'teeqscraper');
            }
        }
        
        // Check if events are scheduled
        $monitoring_scheduled = wp_next_scheduled(self::CRON_HOOK);
        if ($monitoring_scheduled) {
            $test_results['monitoring_scheduled'] = true;
            $timezone = wp_timezone();
            $formatted_time = wp_date('Y-m-d H:i:s', $monitoring_scheduled, $timezone);
            $test_results['messages'][] = sprintf(__('Monitoring is scheduled for: %s', 'teeqscraper'), $formatted_time);
        } else {
            $test_results['messages'][] = __('Monitoring is not scheduled.', 'teeqscraper');
        }
        
        $cleanup_scheduled = wp_next_scheduled(self::CLEANUP_HOOK);
        if ($cleanup_scheduled) {
            $test_results['cleanup_scheduled'] = true;
            $timezone = wp_timezone();
            $formatted_time = wp_date('Y-m-d H:i:s', $cleanup_scheduled, $timezone);
            $test_results['messages'][] = sprintf(__('Cleanup is scheduled for: %s', 'teeqscraper'), $formatted_time);
        } else {
            $test_results['messages'][] = __('Cleanup is not scheduled.', 'teeqscraper');
        }
        
        $auto_posting_scheduled = wp_next_scheduled(self::AUTO_POSTING_HOOK);
        if ($auto_posting_scheduled) {
            $test_results['auto_posting_scheduled'] = true;
            $timezone = wp_timezone();
            $formatted_time = wp_date('Y-m-d H:i:s', $auto_posting_scheduled, $timezone);
            $test_results['messages'][] = sprintf(__('Auto-posting is scheduled for: %s', 'teeqscraper'), $formatted_time);
        } else {
            $test_results['messages'][] = __('Auto-posting is not scheduled.', 'teeqscraper');
        }
        
        return $test_results;
    }
    
    /**
     * Run auto posting
     */
    public function run_auto_posting() {
        if (get_option('teeqscraper_auto_post_enabled', 'no') !== 'yes') {
            return;
        }
        
        // Load the auto poster class if not already loaded
        if (!class_exists('TeeqScraper_Auto_Poster')) {
            require_once TEEQSCRAPER_PLUGIN_DIR . 'includes/class-auto-poster.php';
        }
        
        $auto_poster = new TeeqScraper_Auto_Poster();
        $auto_poster->process_auto_posting();
    }
}
