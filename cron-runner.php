<?php
/**
 * TeeqScraper Standalone Cron Runner
 * 
 * This script runs TeeqScraper cron jobs independently of WordPress cron.
 * Perfect for setting up system cron jobs or manual execution.
 * 
 * Usage Examples:
 * 
 * Run all tasks:
 * php cron-runner.php
 * 
 * Run specific task:
 * php cron-runner.php monitor
 * php cron-runner.php cleanup
 * php cron-runner.php autopost
 * 
 * Add to system crontab for reliable execution:
 * # Run monitoring every hour
 * 0 * * * * cd /path/to/plugin && php cron-runner.php monitor
 * 
 * # Run cleanup daily at 2 AM
 * 0 2 * * * cd /path/to/plugin && php cron-runner.php cleanup
 * 
 * @package TeeqScraper
 */

// Define constants for standalone execution
define('DOING_CRON', true);
define('WP_USE_THEMES', false);

// Find WordPress installation
$wp_path = __DIR__;
$max_depth = 5; // Maximum directory levels to search up
$current_depth = 0;

while ($current_depth < $max_depth) {
    if (file_exists($wp_path . '/wp-config.php')) {
        break;
    }
    $wp_path = dirname($wp_path);
    $current_depth++;
}

if (!file_exists($wp_path . '/wp-config.php')) {
    fwrite(STDERR, "Error: Could not find WordPress installation.\n");
    fwrite(STDERR, "Please run this script from the plugin directory or specify the path.\n");
    exit(1);
}

// Load WordPress
require_once($wp_path . '/wp-config.php');

// Ensure WordPress is loaded
if (!function_exists('wp_schedule_event')) {
    fwrite(STDERR, "Error: WordPress functions not available.\n");
    exit(1);
}

/**
 * TeeqScraper Cron Runner
 */
class TeeqScraper_Cron_Runner {
    
    private $start_time;
    private $verbose = false;
    
    public function __construct($verbose = false) {
        $this->start_time = microtime(true);
        $this->verbose = $verbose;
        $this->load_plugin_classes();
    }
    
    /**
     * Main execution method
     */
    public static function main() {
        global $argv;
        
        $task = isset($argv[1]) ? $argv[1] : 'all';
        $verbose = in_array('--verbose', $argv) || in_array('-v', $argv);
        
        $runner = new self($verbose);
        
        if ($verbose) {
            echo "TeeqScraper Cron Runner\n";
            echo "Time: " . date('Y-m-d H:i:s') . "\n";
            echo "Task: $task\n";
            echo str_repeat("-", 40) . "\n";
        }
        
        switch ($task) {
            case 'all':
                $runner->run_all_tasks();
                break;
            case 'monitor':
                $runner->run_monitoring();
                break;
            case 'cleanup':
                $runner->run_cleanup();
                break;
            case 'autopost':
                $runner->run_auto_posting();
                break;
            case 'status':
                $runner->show_status();
                break;
            case 'test':
                $runner->test_functionality();
                break;
            default:
                if ($verbose) {
                    echo "Unknown task: $task\n";
                    $runner->show_help();
                }
                exit(1);
        }
        
        if ($verbose) {
            $runner->show_summary();
        }
    }
    
    /**
     * Run all cron tasks
     */
    public function run_all_tasks() {
        if ($this->verbose) {
            echo "Running all cron tasks...\n\n";
        }
        
        $tasks = [
            'monitoring' => [$this, 'run_monitoring'],
            'cleanup' => [$this, 'run_cleanup'],
            'auto_posting' => [$this, 'run_auto_posting']
        ];
        
        $results = [];
        
        foreach ($tasks as $task_name => $callback) {
            if ($this->verbose) {
                echo "• " . ucfirst(str_replace('_', '-', $task_name)) . "... ";
            }
            
            try {
                $task_start = microtime(true);
                call_user_func($callback, false); // Don't show individual task headers
                $task_time = round(microtime(true) - $task_start, 2);
                
                if ($this->verbose) {
                    echo "OK ({$task_time}s)\n";
                }
                $results[$task_name] = ['status' => 'success', 'time' => $task_time];
                
            } catch (Exception $e) {
                if ($this->verbose) {
                    echo "FAILED: " . $e->getMessage() . "\n";
                }
                $results[$task_name] = ['status' => 'failed', 'error' => $e->getMessage()];
            }
        }
        
        if ($this->verbose) {
            // Summary
            echo "\n" . str_repeat("-", 40) . "\n";
            $successful = array_filter($results, function($r) { return $r['status'] === 'success'; });
            $failed = array_filter($results, function($r) { return $r['status'] === 'failed'; });
            
            echo "Results: " . count($successful) . " successful, " . count($failed) . " failed\n";
            
            if (!empty($failed)) {
                echo "\nFailed tasks:\n";
                foreach ($failed as $task => $result) {
                    echo "• $task: " . $result['error'] . "\n";
                }
            }
        }
    }
    
    /**
     * Run monitoring task
     */
    public function run_monitoring($show_header = true) {
        if ($show_header) {
            echo "Running monitoring task...\n";
        }
        
        // Check if monitoring is enabled
        $monitoring_enabled = get_option('teeqscraper_monitoring_enabled', 'yes');
        if ($monitoring_enabled !== 'yes') {
            throw new Exception("Monitoring is disabled in settings");
        }
        
        // Count URLs before monitoring
        global $wpdb;
        $urls_before = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls");
        
        $scheduler = new TeeqScraper_Scheduler();
        $scheduler->run_monitoring();
        
        // Count URLs after monitoring
        $urls_after = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls");
        $new_urls = $urls_after - $urls_before;
        
        if ($this->verbose || $show_header) {
            echo "URLs discovered: $new_urls\n";
            echo "Total URLs: $urls_after\n";
        }
        
        // Log the execution
        $this->log_execution('monitoring', $new_urls);
    }
    
    /**
     * Run cleanup task
     */
    public function run_cleanup($show_header = true) {
        if ($show_header) {
            echo "Running cleanup task...\n";
        }
        
        // Check if cleanup is enabled
        $cleanup_enabled = get_option('teeqscraper_cleanup_enabled', 'yes');
        if ($cleanup_enabled !== 'yes') {
            throw new Exception("Cleanup is disabled in settings");
        }
        
        // Count URLs before cleanup
        global $wpdb;
        $urls_before = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls");
        
        $scheduler = new TeeqScraper_Scheduler();
        $scheduler->run_cleanup();
        
        // Count URLs after cleanup
        $urls_after = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls");
        $cleaned_urls = $urls_before - $urls_after;
        
        if ($this->verbose || $show_header) {
            echo "URLs cleaned: $cleaned_urls\n";
            echo "Remaining URLs: $urls_after\n";
        }
        
        // Log the execution
        $this->log_execution('cleanup', $cleaned_urls);
    }
    
    /**
     * Run auto-posting task
     */
    public function run_auto_posting($show_header = true) {
        if ($show_header) {
            echo "Running auto-posting task...\n";
        }
        
        // Check if auto-posting is enabled
        $auto_post_enabled = get_option('teeqscraper_auto_post_enabled', 'no');
        if ($auto_post_enabled !== 'yes') {
            throw new Exception("Auto-posting is disabled in settings");
        }
        
        $scheduler = new TeeqScraper_Scheduler();
        $scheduler->run_auto_posting();
        
        if ($this->verbose || $show_header) {
            echo "Auto-posting task completed\n";
        }
        
        // Log the execution
        $this->log_execution('auto_posting', 0);
    }
    
    /**
     * Show current status
     */
    public function show_status() {
        echo "Current Status:\n\n";
        
        // Plugin settings
        echo "Settings:\n";
        echo "• Monitoring: " . (get_option('teeqscraper_monitoring_enabled', 'yes') === 'yes' ? 'Enabled' : 'Disabled') . "\n";
        echo "• Cleanup: " . (get_option('teeqscraper_cleanup_enabled', 'yes') === 'yes' ? 'Enabled' : 'Disabled') . "\n";
        echo "• Auto-posting: " . (get_option('teeqscraper_auto_post_enabled', 'no') === 'yes' ? 'Enabled' : 'Disabled') . "\n";
        
        // WordPress cron status
        echo "\nWordPress Cron:\n";
        $cron_disabled = defined('DISABLE_WP_CRON') && constant('DISABLE_WP_CRON') === true;
        echo "• Status: " . ($cron_disabled ? 'Disabled' : 'Enabled') . "\n";
        
        // Scheduled events
        echo "\nScheduled Events:\n";
        $monitoring_scheduled = wp_next_scheduled('teeqscraper_monitor_domains');
        $cleanup_scheduled = wp_next_scheduled('teeqscraper_cleanup_urls');
        $autopost_scheduled = wp_next_scheduled('teeqscraper_auto_posting_hook');
        
        echo "• Monitoring: " . $this->format_next_run($monitoring_scheduled) . "\n";
        echo "• Cleanup: " . $this->format_next_run($cleanup_scheduled) . "\n";
        echo "• Auto-posting: " . $this->format_next_run($autopost_scheduled) . "\n";
        
        // Statistics
        global $wpdb;
        $total_domains = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_domains");
        $total_urls = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls");
        
        // Check if created_at column exists, fallback to alternative columns
        $columns = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}teeqscraper_urls");
        $date_column = 'created_at';
        $has_created_at = false;
        
        foreach ($columns as $column) {
            if ($column->Field === 'created_at') {
                $has_created_at = true;
                break;
            } elseif ($column->Field === 'discovered_at') {
                $date_column = 'discovered_at';
            } elseif ($column->Field === 'created') {
                $date_column = 'created';
            }
        }
        
        if ($has_created_at || $date_column !== 'created_at') {
            $urls_today = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls WHERE DATE($date_column) = %s",
                current_time('Y-m-d')
            ));
        } else {
            $urls_today = 'N/A';
        }
        
        echo "\nStatistics:\n";
        echo "• Total Domains: $total_domains\n";
        echo "• Total URLs: $total_urls\n";
        echo "• URLs Today: $urls_today\n";
    }
    
    /**
     * Test functionality
     */
    public function test_functionality() {
        echo "Testing TeeqScraper functionality...\n\n";
        
        $tests = [
            'Plugin classes loaded' => $this->test_classes_loaded(),
            'Database tables exist' => $this->test_database_tables(),
            'WordPress cron available' => function_exists('wp_schedule_event'),
            'Custom intervals registered' => $this->test_custom_intervals(),
            'Plugin settings accessible' => $this->test_plugin_settings(),
        ];
        
        foreach ($tests as $test_name => $result) {
            echo "• $test_name: " . ($result ? "PASS" : "FAIL") . "\n";
        }
        
        $passed = array_filter($tests);
        echo "\nResult: " . count($passed) . "/" . count($tests) . " tests passed\n";
        
        if (count($passed) !== count($tests)) {
            exit(1);
        }
    }
    
    /**
     * Show help
     */
    public function show_help() {
        echo "\nUsage: php cron-runner.php [task] [options]\n\n";
        echo "Tasks:\n";
        echo "  all       Run all cron tasks (default)\n";
        echo "  monitor   Run monitoring task only\n";
        echo "  cleanup   Run cleanup task only\n";
        echo "  autopost  Run auto-posting task only\n";
        echo "  status    Show current status\n";
        echo "  test      Test functionality\n";
        echo "\nOptions:\n";
        echo "  --verbose, -v  Show detailed output\n";
        echo "\nExamples:\n";
        echo "  php cron-runner.php\n";
        echo "  php cron-runner.php monitor --verbose\n";
        echo "  php cron-runner.php status\n";
    }
    
    /**
     * Show execution summary
     */
    public function show_summary() {
        if ($this->verbose) {
            $total_time = round(microtime(true) - $this->start_time, 2);
            echo "\nExecution completed in {$total_time} seconds\n";
            echo "Memory usage: " . round(memory_get_peak_usage() / 1024 / 1024, 2) . " MB\n";
        }
    }
    
    /**
     * Load plugin classes
     */
    private function load_plugin_classes() {
        $plugin_dir = __DIR__;
        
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
            } else {
                throw new Exception("Required file not found: $file");
            }
        }
    }
    
    /**
     * Log execution to database
     */
    private function log_execution($task, $count) {
        global $wpdb;
        
        // Check if the logs table has a context column
        $columns = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}teeqscraper_logs");
        $has_context = false;
        
        foreach ($columns as $column) {
            if ($column->Field === 'context') {
                $has_context = true;
                break;
            }
        }
        
        if ($has_context) {
            $wpdb->insert(
                $wpdb->prefix . 'teeqscraper_logs',
                [
                    'level' => 'info',
                    'message' => "Cron task '$task' executed successfully",
                    'context' => json_encode(['task' => $task, 'count' => $count, 'method' => 'cron-runner']),
                    'created_at' => current_time('mysql')
                ],
                ['%s', '%s', '%s', '%s']
            );
        } else {
            // Use existing log table structure
            $wpdb->insert(
                $wpdb->prefix . 'teeqscraper_logs',
                [
                    'action' => $task,
                    'message' => "Cron task executed successfully - count: $count (via cron-runner)",
                    'level' => 'info',
                    'created_at' => current_time('mysql')
                ],
                ['%s', '%s', '%s', '%s']
            );
        }
    }
    
    /**
     * Format next run time
     */
    private function format_next_run($timestamp) {
        if (!$timestamp) {
            return "Not scheduled";
        }
        
        $diff = $timestamp - time();
        if ($diff <= 0) {
            return "Overdue by " . abs($diff) . " seconds";
        } else {
            return "In " . $diff . " seconds (" . date('Y-m-d H:i:s', $timestamp) . ")";
        }
    }
    
    /**
     * Test if classes are loaded
     */
    private function test_classes_loaded() {
        $required_classes = [
            'TeeqScraper_Database',
            'TeeqScraper_Sitemap_Detector',
            'TeeqScraper_URL_Monitor',
            'TeeqScraper_Scheduler',
            'TeeqScraper_Auto_Poster'
        ];
        
        foreach ($required_classes as $class) {
            if (!class_exists($class)) {
                return false;
            }
        }
        return true;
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
        $custom_intervals = ['every_2_minutes', 'every_5_minutes', 'every_10_minutes'];
        
        foreach ($custom_intervals as $interval) {
            if (!isset($schedules[$interval])) {
                return false;
            }
        }
        return true;
    }
    
    /**
     * Test plugin settings
     */
    private function test_plugin_settings() {
        $settings = [
            'teeqscraper_monitoring_enabled',
            'teeqscraper_cleanup_enabled',
            'teeqscraper_auto_post_enabled'
        ];
        
        foreach ($settings as $setting) {
            if (get_option($setting) === false && get_option($setting, 'default') === 'default') {
                return false;
            }
        }
        return true;
    }
}

// Run only if called directly
if (php_sapi_name() === 'cli' && isset($argv[0]) && basename($argv[0]) === 'cron-runner.php') {
    try {
        TeeqScraper_Cron_Runner::main();
    } catch (Exception $e) {
        fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
        exit(1);
    }
}
