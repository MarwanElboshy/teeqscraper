<?php
/**
 * TeeqScraper Cron Debug Script
 * 
 * This script allows you to debug and test cron functionality directly
 * without relying on WordPress cron or page visits.
 * 
 * Usage: php cron-debug.php [action]
 * 
 * Actions:
 * - status: Show current cron status
 * - test: Test cron functionality
 * - run: Force run all cron jobs
 * - schedule: Reschedule all events
 * - monitor: Run monitoring task
 * - cleanup: Run cleanup task
 * - autopost: Run auto-posting task
 * 
 * @package TeeqScraper
 */

// WordPress bootstrap
if (!defined('ABSPATH')) {
    // Determine WordPress path
    $wp_path = dirname(dirname(dirname(dirname(__FILE__))));
    if (file_exists($wp_path . '/wp-config.php')) {
        require_once($wp_path . '/wp-config.php');
    } else {
        die("Error: Could not find WordPress installation. Please run this script from the plugin directory.\n");
    }
}

// Ensure we have WordPress functions
if (!function_exists('wp_next_scheduled')) {
    die("Error: WordPress not properly loaded.\n");
}

/**
 * TeeqScraper Cron Debugger Class
 */
class TeeqScraper_Cron_Debugger {
    
    const CRON_HOOK = 'teeqscraper_monitor_domains';
    const CLEANUP_HOOK = 'teeqscraper_cleanup_urls';
    const AUTO_POSTING_HOOK = 'teeqscraper_auto_posting_hook';
    
    /**
     * Main execution method
     */
    public static function run() {
        $action = isset($argv[1]) ? $argv[1] : 'status';
        
        echo "=== TeeqScraper Cron Debugger ===\n";
        echo "Date: " . date('Y-m-d H:i:s') . " (Local)\n";
        echo "UTC: " . gmdate('Y-m-d H:i:s') . " (UTC)\n";
        echo "Action: $action\n\n";
        
        switch ($action) {
            case 'status':
                self::show_status();
                break;
            case 'test':
                self::test_cron();
                break;
            case 'run':
                self::force_run_all();
                break;
            case 'schedule':
                self::reschedule_events();
                break;
            case 'monitor':
                self::run_monitoring();
                break;
            case 'cleanup':
                self::run_cleanup();
                break;
            case 'autopost':
                self::run_auto_posting();
                break;
            default:
                self::show_help();
                break;
        }
    }
    
    /**
     * Show current cron status
     */
    public static function show_status() {
        echo "=== CRON STATUS ===\n";
        
        // Check WordPress cron status
        $cron_disabled = defined('DISABLE_WP_CRON') && constant('DISABLE_WP_CRON') === true;
        echo "WordPress Cron: " . ($cron_disabled ? "DISABLED" : "ENABLED") . "\n";
        
        if ($cron_disabled) {
            echo "WARNING: WordPress cron is disabled. Events will not run automatically.\n";
        }
        
        // Check scheduled events
        $monitoring_scheduled = wp_next_scheduled(self::CRON_HOOK);
        $cleanup_scheduled = wp_next_scheduled(self::CLEANUP_HOOK);
        $autopost_scheduled = wp_next_scheduled(self::AUTO_POSTING_HOOK);
        
        echo "\n=== SCHEDULED EVENTS ===\n";
        echo "Monitoring: " . self::format_schedule_time($monitoring_scheduled) . "\n";
        echo "Cleanup: " . self::format_schedule_time($cleanup_scheduled) . "\n";
        echo "Auto-posting: " . self::format_schedule_time($autopost_scheduled) . "\n";
        
        // Show all cron events
        echo "\n=== ALL CRON EVENTS ===\n";
        $cron_array = _get_cron_array();
        $current_time = time();
        
        foreach ($cron_array as $timestamp => $cron) {
            $time_diff = $timestamp - $current_time;
            $status = $time_diff <= 0 ? "OVERDUE" : "PENDING";
            $time_str = date('Y-m-d H:i:s', $timestamp);
            
            foreach ($cron as $hook => $events) {
                if (strpos($hook, 'teeqscraper') === 0) {
                    echo "$hook: $time_str ($status, {$time_diff}s)\n";
                }
            }
        }
        
        // Check plugin settings
        echo "\n=== PLUGIN SETTINGS ===\n";
        echo "Monitoring Enabled: " . (get_option('teeqscraper_monitoring_enabled', 'yes') === 'yes' ? 'YES' : 'NO') . "\n";
        echo "Monitoring Interval: " . get_option('teeqscraper_monitoring_interval', 'hourly') . "\n";
        echo "Cleanup Enabled: " . (get_option('teeqscraper_cleanup_enabled', 'yes') === 'yes' ? 'YES' : 'NO') . "\n";
        echo "Auto-posting Enabled: " . (get_option('teeqscraper_auto_post_enabled', 'no') === 'yes' ? 'YES' : 'NO') . "\n";
        echo "Auto-posting Interval: " . get_option('teeqscraper_auto_post_interval', 'hourly') . "\n";
    }
    
    /**
     * Test cron functionality
     */
    public static function test_cron() {
        echo "=== TESTING CRON FUNCTIONALITY ===\n";
        
        // Load scheduler class
        if (!class_exists('TeeqScraper_Scheduler')) {
            require_once(dirname(__FILE__) . '/class-scheduler.php');
        }
        
        $scheduler = new TeeqScraper_Scheduler();
        
        // Test scheduler methods
        echo "Testing scheduler class instantiation... ";
        echo class_exists('TeeqScraper_Scheduler') ? "OK\n" : "FAILED\n";
        
        // Test custom intervals
        echo "Testing custom intervals... ";
        $schedules = wp_get_schedules();
        $custom_intervals = ['every_2_minutes', 'every_5_minutes', 'every_10_minutes', 'every_15_minutes', 'every_30_minutes'];
        $intervals_ok = true;
        
        foreach ($custom_intervals as $interval) {
            if (!isset($schedules[$interval])) {
                echo "FAILED (missing $interval)\n";
                $intervals_ok = false;
                break;
            }
        }
        
        if ($intervals_ok) {
            echo "OK\n";
        }
        
        // Test scheduling
        echo "Testing event scheduling... ";
        $test_hook = 'teeqscraper_test_event';
        
        // Clear any existing test events
        wp_clear_scheduled_hook($test_hook);
        
        // Schedule a test event
        $scheduled = wp_schedule_event(time() + 10, 'hourly', $test_hook);
        
        if ($scheduled !== false) {
            $next_run = wp_next_scheduled($test_hook);
            echo "OK (scheduled for " . date('Y-m-d H:i:s', $next_run) . ")\n";
            
            // Clean up test event
            wp_clear_scheduled_hook($test_hook);
        } else {
            echo "FAILED\n";
        }
        
        // Test database connection
        echo "Testing database connection... ";
        global $wpdb;
        $result = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_domains");
        echo ($result !== null) ? "OK ($result domains)\n" : "FAILED\n";
        
        echo "\n=== TEST COMPLETE ===\n";
    }
    
    /**
     * Force run all cron jobs
     */
    public static function force_run_all() {
        echo "=== FORCE RUNNING ALL CRON JOBS ===\n";
        
        // Load required classes
        self::load_classes();
        
        $results = [];
        
        // Run monitoring
        echo "Running monitoring task... ";
        try {
            $scheduler = new TeeqScraper_Scheduler();
            $scheduler->run_monitoring();
            echo "OK\n";
            $results['monitoring'] = 'OK';
        } catch (Exception $e) {
            echo "FAILED: " . $e->getMessage() . "\n";
            $results['monitoring'] = 'FAILED: ' . $e->getMessage();
        }
        
        // Run cleanup
        echo "Running cleanup task... ";
        try {
            $scheduler = new TeeqScraper_Scheduler();
            $scheduler->run_cleanup();
            echo "OK\n";
            $results['cleanup'] = 'OK';
        } catch (Exception $e) {
            echo "FAILED: " . $e->getMessage() . "\n";
            $results['cleanup'] = 'FAILED: ' . $e->getMessage();
        }
        
        // Run auto-posting
        echo "Running auto-posting task... ";
        try {
            $auto_post_enabled = get_option('teeqscraper_auto_post_enabled', 'no');
            if ($auto_post_enabled === 'yes') {
                $scheduler = new TeeqScraper_Scheduler();
                $scheduler->run_auto_posting();
                echo "OK\n";
                $results['autopost'] = 'OK';
            } else {
                echo "SKIPPED (auto-posting disabled)\n";
                $results['autopost'] = 'SKIPPED (disabled)';
            }
        } catch (Exception $e) {
            echo "FAILED: " . $e->getMessage() . "\n";
            $results['autopost'] = 'FAILED: ' . $e->getMessage();
        }
        
        echo "\n=== EXECUTION SUMMARY ===\n";
        foreach ($results as $task => $status) {
            echo ucfirst($task) . ": $status\n";
        }
    }
    
    /**
     * Reschedule all events
     */
    public static function reschedule_events() {
        echo "=== RESCHEDULING EVENTS ===\n";
        
        // Load scheduler class
        if (!class_exists('TeeqScraper_Scheduler')) {
            require_once(dirname(__FILE__) . '/class-scheduler.php');
        }
        
        try {
            $schedules = TeeqScraper_Scheduler::force_reschedule_events();
            echo "Rescheduling completed successfully!\n\n";
            
            echo "New schedule times:\n";
            foreach ($schedules as $hook => $time) {
                echo "$hook: " . self::format_schedule_time($time) . "\n";
            }
        } catch (Exception $e) {
            echo "FAILED: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Run monitoring task
     */
    public static function run_monitoring() {
        echo "=== RUNNING MONITORING TASK ===\n";
        
        self::load_classes();
        
        try {
            $scheduler = new TeeqScraper_Scheduler();
            
            echo "Starting monitoring process...\n";
            $start_time = microtime(true);
            
            $scheduler->run_monitoring();
            
            $end_time = microtime(true);
            $execution_time = round($end_time - $start_time, 2);
            
            echo "Monitoring completed in {$execution_time} seconds\n";
            
            // Show results
            global $wpdb;
            $urls_today = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls WHERE DATE(created_at) = %s",
                current_time('Y-m-d')
            ));
            
            echo "URLs discovered today: $urls_today\n";
            
        } catch (Exception $e) {
            echo "FAILED: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Run cleanup task
     */
    public static function run_cleanup() {
        echo "=== RUNNING CLEANUP TASK ===\n";
        
        self::load_classes();
        
        try {
            $scheduler = new TeeqScraper_Scheduler();
            
            // Count URLs before cleanup
            global $wpdb;
            $urls_before = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls");
            
            echo "URLs before cleanup: $urls_before\n";
            echo "Starting cleanup process...\n";
            
            $scheduler->run_cleanup();
            
            // Count URLs after cleanup
            $urls_after = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls");
            $cleaned = $urls_before - $urls_after;
            
            echo "URLs after cleanup: $urls_after\n";
            echo "URLs cleaned: $cleaned\n";
            
        } catch (Exception $e) {
            echo "FAILED: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Run auto-posting task
     */
    public static function run_auto_posting() {
        echo "=== RUNNING AUTO-POSTING TASK ===\n";
        
        self::load_classes();
        
        $auto_post_enabled = get_option('teeqscraper_auto_post_enabled', 'no');
        if ($auto_post_enabled !== 'yes') {
            echo "Auto-posting is disabled in settings.\n";
            return;
        }
        
        try {
            $scheduler = new TeeqScraper_Scheduler();
            
            echo "Starting auto-posting process...\n";
            $start_time = microtime(true);
            
            $scheduler->run_auto_posting();
            
            $end_time = microtime(true);
            $execution_time = round($end_time - $start_time, 2);
            
            echo "Auto-posting completed in {$execution_time} seconds\n";
            
        } catch (Exception $e) {
            echo "FAILED: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Show help
     */
    public static function show_help() {
        echo "=== TEEQSCRAPER CRON DEBUGGER HELP ===\n\n";
        echo "Usage: php cron-debug.php [action]\n\n";
        echo "Available actions:\n";
        echo "  status    - Show current cron status and scheduled events\n";
        echo "  test      - Test cron functionality and system requirements\n";
        echo "  run       - Force run all cron jobs immediately\n";
        echo "  schedule  - Reschedule all events with current settings\n";
        echo "  monitor   - Run only the monitoring task\n";
        echo "  cleanup   - Run only the cleanup task\n";
        echo "  autopost  - Run only the auto-posting task\n";
        echo "  help      - Show this help message\n\n";
        echo "Examples:\n";
        echo "  php cron-debug.php status\n";
        echo "  php cron-debug.php run\n";
        echo "  php cron-debug.php monitor\n\n";
    }
    
    /**
     * Load required classes
     */
    private static function load_classes() {
        $plugin_dir = dirname(dirname(__FILE__));
        
        $required_files = [
            'includes/class-database.php',
            'includes/class-sitemap-detector.php',
            'includes/class-url-monitor.php',
            'includes/class-scheduler.php',
            'includes/class-auto-poster.php'
        ];
        
        foreach ($required_files as $file) {
            $file_path = $plugin_dir . '/' . $file;
            if (file_exists($file_path)) {
                require_once($file_path);
            }
        }
    }
    
    /**
     * Format schedule time for display
     */
    private static function format_schedule_time($timestamp) {
        if (!$timestamp) {
            return "Not scheduled";
        }
        
        $current_time = time();
        $time_diff = $timestamp - $current_time;
        $formatted_time = date('Y-m-d H:i:s', $timestamp);
        
        if ($time_diff <= 0) {
            return "$formatted_time (OVERDUE by " . abs($time_diff) . "s)";
        } else {
            return "$formatted_time (in {$time_diff}s)";
        }
    }
}

// Run the debugger if called directly
if (php_sapi_name() === 'cli') {
    TeeqScraper_Cron_Debugger::run();
}
