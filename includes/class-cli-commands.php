<?php
/**
 * WP-CLI Commands for TeeqScraper
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * TeeqScraper WP-CLI Commands
 */
class TeeqScraper_CLI_Commands extends WP_CLI_Command {
    
    /**
     * Show cron status and scheduled events
     *
     * ## EXAMPLES
     *
     *     wp teeqscraper status
     *
     * @when after_wp_load
     */
    public function status($args, $assoc_args) {
        WP_CLI::log("=== TeeqScraper Cron Status ===");
        
        // Check WordPress cron status
        $cron_disabled = defined('DISABLE_WP_CRON') && constant('DISABLE_WP_CRON') === true;
        WP_CLI::log("WordPress Cron: " . ($cron_disabled ? WP_CLI::colorize('%RDisabled%n') : WP_CLI::colorize('%GEnabled%n')));
        
        if ($cron_disabled) {
            WP_CLI::warning("WordPress cron is disabled. Events will not run automatically.");
        }
        
        // Check scheduled events
        $monitoring_scheduled = wp_next_scheduled('teeqscraper_monitor_domains');
        $cleanup_scheduled = wp_next_scheduled('teeqscraper_cleanup_urls');
        $autopost_scheduled = wp_next_scheduled('teeqscraper_auto_posting_hook');
        
        WP_CLI::log("\n=== Scheduled Events ===");
        WP_CLI::log("Monitoring: " . $this->format_schedule_time($monitoring_scheduled));
        WP_CLI::log("Cleanup: " . $this->format_schedule_time($cleanup_scheduled));
        WP_CLI::log("Auto-posting: " . $this->format_schedule_time($autopost_scheduled));
        
        // Show plugin settings
        WP_CLI::log("\n=== Plugin Settings ===");
        WP_CLI::log("Monitoring Enabled: " . (get_option('teeqscraper_monitoring_enabled', 'yes') === 'yes' ? 'YES' : 'NO'));
        WP_CLI::log("Monitoring Interval: " . get_option('teeqscraper_monitoring_interval', 'hourly'));
        WP_CLI::log("Cleanup Enabled: " . (get_option('teeqscraper_cleanup_enabled', 'yes') === 'yes' ? 'YES' : 'NO'));
        WP_CLI::log("Auto-posting Enabled: " . (get_option('teeqscraper_auto_post_enabled', 'no') === 'yes' ? 'YES' : 'NO'));
        
        // Show statistics
        global $wpdb;
        $total_domains = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_domains");
        $total_urls = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls");
        $urls_today = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls WHERE DATE(created_at) = %s",
            current_time('Y-m-d')
        ));
        
        WP_CLI::log("\n=== Statistics ===");
        WP_CLI::log("Total Domains: $total_domains");
        WP_CLI::log("Total URLs: $total_urls");
        WP_CLI::log("URLs Today: $urls_today");
    }
    
    /**
     * Run monitoring task immediately
     *
     * ## EXAMPLES
     *
     *     wp teeqscraper monitor
     *
     * @when after_wp_load
     */
    public function monitor($args, $assoc_args) {
        WP_CLI::log("Running monitoring task...");
        
        $this->load_classes();
        
        try {
            $start_time = microtime(true);
            
            $scheduler = new TeeqScraper_Scheduler();
            $scheduler->run_monitoring();
            
            $end_time = microtime(true);
            $execution_time = round($end_time - $start_time, 2);
            
            WP_CLI::success("Monitoring completed in {$execution_time} seconds");
            
            // Show results
            global $wpdb;
            $urls_today = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls WHERE DATE(created_at) = %s",
                current_time('Y-m-d')
            ));
            
            WP_CLI::log("URLs discovered today: $urls_today");
            
        } catch (Exception $e) {
            WP_CLI::error("Monitoring failed: " . $e->getMessage());
        }
    }
    
    /**
     * Run cleanup task immediately
     *
     * ## EXAMPLES
     *
     *     wp teeqscraper cleanup
     *
     * @when after_wp_load
     */
    public function cleanup($args, $assoc_args) {
        WP_CLI::log("Running cleanup task...");
        
        $this->load_classes();
        
        try {
            global $wpdb;
            $urls_before = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls");
            
            $scheduler = new TeeqScraper_Scheduler();
            $scheduler->run_cleanup();
            
            $urls_after = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls");
            $cleaned = $urls_before - $urls_after;
            
            WP_CLI::success("Cleanup completed");
            WP_CLI::log("URLs before: $urls_before");
            WP_CLI::log("URLs after: $urls_after");
            WP_CLI::log("URLs cleaned: $cleaned");
            
        } catch (Exception $e) {
            WP_CLI::error("Cleanup failed: " . $e->getMessage());
        }
    }
    
    /**
     * Run auto-posting task immediately
     *
     * ## EXAMPLES
     *
     *     wp teeqscraper autopost
     *
     * @when after_wp_load
     */
    public function autopost($args, $assoc_args) {
        $auto_post_enabled = get_option('teeqscraper_auto_post_enabled', 'no');
        if ($auto_post_enabled !== 'yes') {
            WP_CLI::error("Auto-posting is disabled in settings.");
            return;
        }
        
        WP_CLI::log("Running auto-posting task...");
        
        $this->load_classes();
        
        try {
            $start_time = microtime(true);
            
            $scheduler = new TeeqScraper_Scheduler();
            $scheduler->run_auto_posting();
            
            $end_time = microtime(true);
            $execution_time = round($end_time - $start_time, 2);
            
            WP_CLI::success("Auto-posting completed in {$execution_time} seconds");
            
        } catch (Exception $e) {
            WP_CLI::error("Auto-posting failed: " . $e->getMessage());
        }
    }
    
    /**
     * Run all cron tasks immediately
     *
     * ## EXAMPLES
     *
     *     wp teeqscraper run
     *
     * @when after_wp_load
     */
    public function run($args, $assoc_args) {
        WP_CLI::log("Running all cron tasks...");
        
        $this->load_classes();
        
        $results = [];
        
        // Run monitoring
        WP_CLI::log("• Running monitoring...");
        try {
            $scheduler = new TeeqScraper_Scheduler();
            $scheduler->run_monitoring();
            WP_CLI::log("  ✓ Monitoring completed");
            $results['monitoring'] = true;
        } catch (Exception $e) {
            WP_CLI::warning("  ✗ Monitoring failed: " . $e->getMessage());
            $results['monitoring'] = false;
        }
        
        // Run cleanup
        WP_CLI::log("• Running cleanup...");
        try {
            $scheduler = new TeeqScraper_Scheduler();
            $scheduler->run_cleanup();
            WP_CLI::log("  ✓ Cleanup completed");
            $results['cleanup'] = true;
        } catch (Exception $e) {
            WP_CLI::warning("  ✗ Cleanup failed: " . $e->getMessage());
            $results['cleanup'] = false;
        }
        
        // Run auto-posting
        WP_CLI::log("• Running auto-posting...");
        $auto_post_enabled = get_option('teeqscraper_auto_post_enabled', 'no');
        if ($auto_post_enabled === 'yes') {
            try {
                $scheduler = new TeeqScraper_Scheduler();
                $scheduler->run_auto_posting();
                WP_CLI::log("  ✓ Auto-posting completed");
                $results['autopost'] = true;
            } catch (Exception $e) {
                WP_CLI::warning("  ✗ Auto-posting failed: " . $e->getMessage());
                $results['autopost'] = false;
            }
        } else {
            WP_CLI::log("  - Auto-posting skipped (disabled)");
            $results['autopost'] = 'skipped';
        }
        
        // Summary
        $successful = array_filter($results, function($result) { return $result === true; });
        $failed = array_filter($results, function($result) { return $result === false; });
        
        WP_CLI::log("\n=== Summary ===");
        WP_CLI::log("Successful: " . count($successful));
        WP_CLI::log("Failed: " . count($failed));
        
        if (count($failed) > 0) {
            WP_CLI::warning("Some tasks failed. Check logs for details.");
        } else {
            WP_CLI::success("All tasks completed successfully!");
        }
    }
    
    /**
     * Reschedule all cron events
     *
     * ## EXAMPLES
     *
     *     wp teeqscraper reschedule
     *
     * @when after_wp_load
     */
    public function reschedule($args, $assoc_args) {
        WP_CLI::log("Rescheduling all cron events...");
        
        $this->load_classes();
        
        try {
            $schedules = TeeqScraper_Scheduler::force_reschedule_events();
            
            WP_CLI::success("All events rescheduled successfully!");
            
            WP_CLI::log("\nNew schedule times:");
            foreach ($schedules as $hook => $time) {
                WP_CLI::log("• $hook: " . $this->format_schedule_time($time));
            }
            
        } catch (Exception $e) {
            WP_CLI::error("Rescheduling failed: " . $e->getMessage());
        }
    }
    
    /**
     * Test cron functionality
     *
     * ## EXAMPLES
     *
     *     wp teeqscraper test
     *
     * @when after_wp_load
     */
    public function test($args, $assoc_args) {
        WP_CLI::log("Testing TeeqScraper functionality...");
        
        $this->load_classes();
        
        $tests = [
            'Scheduler class' => class_exists('TeeqScraper_Scheduler'),
            'Database tables' => $this->test_database_tables(),
            'Custom intervals' => $this->test_custom_intervals(),
            'Event scheduling' => $this->test_event_scheduling(),
        ];
        
        foreach ($tests as $test => $result) {
            if ($result) {
                WP_CLI::log("✓ $test: " . WP_CLI::colorize('%GPassed%n'));
            } else {
                WP_CLI::log("✗ $test: " . WP_CLI::colorize('%RFailed%n'));
            }
        }
        
        $passed = array_filter($tests);
        $total = count($tests);
        
        if (count($passed) === $total) {
            WP_CLI::success("All tests passed!");
        } else {
            WP_CLI::warning(sprintf("%d of %d tests passed", count($passed), $total));
        }
    }
    
    /**
     * Force trigger WordPress cron
     *
     * ## EXAMPLES
     *
     *     wp teeqscraper cron
     *
     * @when after_wp_load
     */
    public function cron($args, $assoc_args) {
        WP_CLI::log("Triggering WordPress cron...");
        
        // Spawn wp-cron.php
        wp_remote_post(site_url('wp-cron.php'), array(
            'timeout' => 0.01,
            'blocking' => false,
            'sslverify' => apply_filters('https_local_ssl_verify', false)
        ));
        
        WP_CLI::success("WordPress cron triggered");
        
        // Wait a moment and show status
        sleep(2);
        WP_CLI::log("\nCurrent status:");
        $this->status([], []);
    }
    
    /**
     * Test database tables
     */
    private function test_database_tables() {
        global $wpdb;
        
        $tables = [
            $wpdb->prefix . 'teeqscraper_domains',
            $wpdb->prefix . 'teeqscraper_urls',
            $wpdb->prefix . 'teeqscraper_logs'
        ];
        
        foreach ($tables as $table) {
            $exists = $wpdb->get_var("SHOW TABLES LIKE '$table'");
            if (!$exists) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Test custom intervals
     */
    private function test_custom_intervals() {
        $schedules = wp_get_schedules();
        $custom_intervals = ['every_2_minutes', 'every_5_minutes', 'every_10_minutes', 'every_15_minutes', 'every_30_minutes'];
        
        foreach ($custom_intervals as $interval) {
            if (!isset($schedules[$interval])) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Test event scheduling
     */
    private function test_event_scheduling() {
        $test_hook = 'teeqscraper_test_event';
        
        // Clear any existing test events
        wp_clear_scheduled_hook($test_hook);
        
        // Schedule a test event
        $scheduled = wp_schedule_event(time() + 10, 'hourly', $test_hook);
        
        if ($scheduled !== false) {
            $next_run = wp_next_scheduled($test_hook);
            // Clean up test event
            wp_clear_scheduled_hook($test_hook);
            return $next_run !== false;
        }
        
        return false;
    }
    
    /**
     * Load required classes
     */
    private function load_classes() {
        $plugin_dir = plugin_dir_path(dirname(__FILE__));
        
        $required_files = [
            'includes/class-database.php',
            'includes/class-sitemap-detector.php',
            'includes/class-url-monitor.php',
            'includes/class-scheduler.php',
            'includes/class-auto-poster.php'
        ];
        
        foreach ($required_files as $file) {
            $file_path = $plugin_dir . $file;
            if (file_exists($file_path)) {
                require_once($file_path);
            }
        }
    }
    
    /**
     * Format schedule time for display
     */
    private function format_schedule_time($timestamp) {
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

// Register WP-CLI commands
if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('teeqscraper', 'TeeqScraper_CLI_Commands');
}
