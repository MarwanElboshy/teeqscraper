<?php
/**
 * URL monitoring functionality for TeeqScraper
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * TeeqScraper URL Monitor Class
 */
class TeeqScraper_URL_Monitor {
    
    /**
     * Monitor all active domains
     */
    public static function monitor_all_domains() {
        $domains = TeeqScraper_Database::get_domains('active');
        
        if (empty($domains)) {
            TeeqScraper_Database::add_log(null, 'monitor_check', 
                __('No active domains to monitor', 'teeqscraper'), 'info');
            return;
        }
        
        $total_new_urls = 0;
        
        foreach ($domains as $domain) {
            $new_urls = self::monitor_domain($domain);
            $total_new_urls += $new_urls;
        }
        
        TeeqScraper_Database::add_log(null, 'monitor_complete', 
            sprintf(__('Monitoring complete. Found %d new URLs across all domains', 'teeqscraper'), 
            $total_new_urls), 'info');
    }
    
    /**
     * Monitor a specific domain
     */
    public static function monitor_domain($domain) {
        if (is_numeric($domain)) {
            $domain = TeeqScraper_Database::get_domain($domain);
        }
        
        if (!$domain || $domain->status !== 'active') {
            return 0;
        }
        
        TeeqScraper_Database::add_log($domain->id, 'monitor_start', 
            sprintf(__('Starting monitoring for domain: %s', 'teeqscraper'), $domain->domain), 'info');
        
        $urls = array();
        
        // Get URLs based on sitemap type
        switch ($domain->sitemap_type) {
            case 'auto':
            case 'custom_sitemap':
                if ($domain->sitemap_url) {
                    $urls = TeeqScraper_Sitemap_Detector::parse_sitemap($domain->sitemap_url);
                }
                break;
                
            case 'custom_urls':
                if ($domain->custom_urls) {
                    $urls = TeeqScraper_Sitemap_Detector::parse_custom_urls($domain->custom_urls);
                }
                break;
        }
        
        if (empty($urls)) {
            TeeqScraper_Database::add_log($domain->id, 'monitor_warning', 
                __('No URLs found to monitor', 'teeqscraper'), 'warning');
            return 0;
        }
        
        $new_urls_count = 0;
        $batch_size = 50; // Process in batches to avoid memory issues
        $url_batches = array_chunk($urls, $batch_size);
        
        foreach ($url_batches as $batch) {
            $new_urls_count += self::process_url_batch($domain->id, $batch);
            
            // Small delay between batches
            usleep(100000); // 0.1 second
        }
        
        // Update last checked time
        global $wpdb;
        $wpdb->update(
            $wpdb->prefix . 'teeqscraper_domains',
            array('last_checked' => current_time('mysql')),
            array('id' => $domain->id),
            array('%s'),
            array('%d')
        );
        
        TeeqScraper_Database::add_log($domain->id, 'monitor_complete', 
            sprintf(__('Monitoring complete for %s. Found %d new URLs', 'teeqscraper'), 
            $domain->domain, $new_urls_count), 'info');
        
        return $new_urls_count;
    }
    
    /**
     * Process a batch of URLs
     */
    private static function process_url_batch($domain_id, $urls) {
        $new_urls_count = 0;
        
        foreach ($urls as $url_data) {
            $url = is_array($url_data) ? $url_data['url'] : $url_data;
            
            // Skip invalid URLs
            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }
            
            // Try to add the URL
            $meta_data = is_array($url_data) ? $url_data : null;
            $url_id = TeeqScraper_Database::add_url($domain_id, $url, $meta_data);
            
            if ($url_id) {
                $new_urls_count++;
                
                // Optionally get additional meta data for new URLs
                if (self::should_fetch_meta_data()) {
                    self::enrich_url_meta_data($url_id, $url);
                }
            }
        }
        
        return $new_urls_count;
    }
    
    /**
     * Check if we should fetch meta data for URLs
     */
    private static function should_fetch_meta_data() {
        $fetch_meta = get_option('teeqscraper_fetch_meta_data', 'no');
        return $fetch_meta === 'yes';
    }
    
    /**
     * Enrich URL with meta data
     */
    private static function enrich_url_meta_data($url_id, $url) {
        $meta = TeeqScraper_Sitemap_Detector::get_page_meta($url);
        
        if ($meta) {
            global $wpdb;
            $wpdb->update(
                $wpdb->prefix . 'teeqscraper_urls',
                array('meta_data' => wp_json_encode($meta)),
                array('id' => $url_id),
                array('%s'),
                array('%d')
            );
        }
    }
    
    /**
     * Get monitoring statistics
     */
    public static function get_monitoring_stats() {
        global $wpdb;
        
        $domains_table = $wpdb->prefix . 'teeqscraper_domains';
        $urls_table = $wpdb->prefix . 'teeqscraper_urls';
        
        $stats = array();
        
        // Total domains
        $stats['total_domains'] = $wpdb->get_var("SELECT COUNT(*) FROM $domains_table");
        $stats['active_domains'] = $wpdb->get_var("SELECT COUNT(*) FROM $domains_table WHERE status = 'active'");
        
        // Total URLs
        $stats['total_urls'] = $wpdb->get_var("SELECT COUNT(*) FROM $urls_table");
        $stats['pending_urls'] = $wpdb->get_var("SELECT COUNT(*) FROM $urls_table WHERE status = 'pending'");
        $stats['processed_urls'] = $wpdb->get_var("SELECT COUNT(*) FROM $urls_table WHERE status = 'processed'");
        
        // Recent activity
        $stats['urls_today'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $urls_table WHERE DATE(discovered_at) = %s",
            current_time('Y-m-d')
        ));
        
        $stats['urls_this_week'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $urls_table WHERE discovered_at >= %s",
            date('Y-m-d', strtotime('-7 days'))
        ));
        
        // Last monitoring run
        $stats['last_monitoring'] = $wpdb->get_var(
            "SELECT MAX(last_checked) FROM $domains_table WHERE last_checked IS NOT NULL"
        );
        
        return $stats;
    }
    
    /**
     * Clean up old URLs
     */
    public static function cleanup_old_urls($days = 30) {
        global $wpdb;
        
        $urls_table = $wpdb->prefix . 'teeqscraper_urls';
        
        $cutoff_date = date('Y-m-d', strtotime("-{$days} days"));
        
        $deleted = $wpdb->query($wpdb->prepare(
            "DELETE FROM $urls_table WHERE status = 'processed' AND processed_at < %s",
            $cutoff_date
        ));
        
        if ($deleted) {
            TeeqScraper_Database::add_log(null, 'cleanup', 
                sprintf(__('Cleaned up %d old processed URLs', 'teeqscraper'), $deleted), 'info');
        }
        
        return $deleted;
    }
    
    /**
     * Test domain connectivity
     */
    public static function test_domain($domain) {
        $domain_obj = is_numeric($domain) ? TeeqScraper_Database::get_domain($domain) : $domain;
        
        if (!$domain_obj) {
            return array(
                'success' => false,
                'message' => __('Domain not found', 'teeqscraper')
            );
        }
        
        $test_results = array(
            'domain_reachable' => false,
            'sitemap_valid' => false,
            'urls_found' => 0,
            'messages' => array()
        );
        
        // Test domain connectivity
        $domain_url = 'https://' . str_replace(array('http://', 'https://'), '', $domain_obj->domain);
        
        $response = wp_remote_head($domain_url, array(
            'timeout' => 10,
            'user-agent' => 'TeeqScraper/1.0 (+https://techteeq.com)'
        ));
        
        if (!is_wp_error($response)) {
            $status_code = wp_remote_retrieve_response_code($response);
            if ($status_code >= 200 && $status_code < 400) {
                $test_results['domain_reachable'] = true;
                $test_results['messages'][] = __('Domain is reachable', 'teeqscraper');
            } else {
                $test_results['messages'][] = sprintf(__('Domain returned status code: %d', 'teeqscraper'), $status_code);
            }
        } else {
            $test_results['messages'][] = sprintf(__('Domain connection error: %s', 'teeqscraper'), $response->get_error_message());
        }
        
        // Test sitemap/URLs
        if ($domain_obj->sitemap_type === 'custom_urls' && $domain_obj->custom_urls) {
            $urls = TeeqScraper_Sitemap_Detector::parse_custom_urls($domain_obj->custom_urls);
            $test_results['urls_found'] = count($urls);
            $test_results['sitemap_valid'] = count($urls) > 0;
            $test_results['messages'][] = sprintf(__('Found %d custom URLs', 'teeqscraper'), count($urls));
        } elseif ($domain_obj->sitemap_url) {
            if (TeeqScraper_Sitemap_Detector::validate_sitemap($domain_obj->sitemap_url)) {
                $test_results['sitemap_valid'] = true;
                $urls = TeeqScraper_Sitemap_Detector::parse_sitemap($domain_obj->sitemap_url);
                $test_results['urls_found'] = count($urls);
                $test_results['messages'][] = sprintf(__('Sitemap is valid with %d URLs', 'teeqscraper'), count($urls));
            } else {
                $test_results['messages'][] = __('Sitemap is not valid or accessible', 'teeqscraper');
            }
        } else {
            $test_results['messages'][] = __('No sitemap or custom URLs configured', 'teeqscraper');
        }
        
        return array(
            'success' => $test_results['domain_reachable'] && ($test_results['sitemap_valid'] || $test_results['urls_found'] > 0),
            'data' => $test_results
        );
    }
}
