<?php
/**
 * Auto-posting functionality for TeeqScraper
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * TeeqScraper Auto Poster Class
 */
class TeeqScraper_Auto_Poster {
    
    /**
     * Hook name for auto-posting scheduled event
     */
    const AUTO_POST_HOOK = 'teeqscraper_auto_post_urls';
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action(self::AUTO_POST_HOOK, array($this, 'process_auto_posting'));
        add_filter('cron_schedules', array($this, 'add_auto_post_intervals'));
    }
    
    /**
     * Add custom auto-posting intervals
     */
    public function add_auto_post_intervals($schedules) {
        $schedules['every_10_minutes'] = array(
            'interval' => 600,
            'display' => __('Every 10 Minutes', 'teeqscraper')
        );
        
        $schedules['every_20_minutes'] = array(
            'interval' => 1200,
            'display' => __('Every 20 Minutes', 'teeqscraper')
        );
        
        $schedules['every_45_minutes'] = array(
            'interval' => 2700,
            'display' => __('Every 45 Minutes', 'teeqscraper')
        );
        
        return $schedules;
    }
    
    /**
     * Schedule auto-posting events
     */
    public static function schedule_auto_posting() {
        $auto_post_enabled = get_option('teeqscraper_auto_post_enabled', 'no');
        $auto_post_interval = get_option('teeqscraper_auto_post_interval', 'hourly');
        
        if ($auto_post_enabled === 'yes' && !wp_next_scheduled(self::AUTO_POST_HOOK)) {
            wp_schedule_event(time(), $auto_post_interval, self::AUTO_POST_HOOK);
        }
    }
    
    /**
     * Clear auto-posting scheduled events
     */
    public static function clear_auto_posting_schedule() {
        $timestamp = wp_next_scheduled(self::AUTO_POST_HOOK);
        if ($timestamp) {
            wp_unschedule_event($timestamp, self::AUTO_POST_HOOK);
        }
    }
    
    /**
     * Update auto-posting schedule
     */
    public static function update_auto_posting_schedule($interval, $enabled) {
        // Clear existing schedule
        self::clear_auto_posting_schedule();
        
        // Schedule with new interval if enabled
        if ($enabled === 'yes') {
            // Map interval names to WordPress intervals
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
            
            $wp_interval = isset($interval_map[$interval]) ? $interval_map[$interval] : 'hourly';
            wp_schedule_event(time(), $wp_interval, self::AUTO_POST_HOOK);
        }
        
        // Update options
        update_option('teeqscraper_auto_post_interval', $interval);
        update_option('teeqscraper_auto_post_enabled', $enabled);
    }
    
    /**
     * Process auto-posting for pending URLs
     */
    /**
     * Process auto posting
     * 
     * @param bool $return_result Whether to return result data (for manual runs)
     * @return array|void Result data if $return_result is true
     */
    public function process_auto_posting($return_result = false) {
        $auto_post_enabled = get_option('teeqscraper_auto_post_enabled', 'no');
        
        if ($auto_post_enabled !== 'yes') {
            if ($return_result) {
                return array(
                    'success' => false,
                    'message' => __('Auto posting is not enabled', 'teeqscraper'),
                    'posts_created' => 0,
                    'failed_count' => 0
                );
            }
            return;
        }
        
        // Get posting limits
        $batch_size = get_option('teeqscraper_auto_post_batch_size', 5);
        $max_posts_per_domain = get_option('teeqscraper_auto_post_max_per_domain', 2);
        
        // Get domains with auto-posting enabled
        $domains = $this->get_auto_post_domains();
        
        if (empty($domains)) {
            TeeqScraper_Database::add_log(null, 'auto_post_no_domains', 
                __('No domains configured for auto-posting', 'teeqscraper'), 'info');
            
            if ($return_result) {
                return array(
                    'success' => false,
                    'message' => __('No domains configured for auto-posting', 'teeqscraper'),
                    'posts_created' => 0,
                    'failed_count' => 0
                );
            }
            return;
        }
        
        $total_posted = 0;
        $total_failed = 0;
        
        foreach ($domains as $domain) {
            $result = $this->process_domain_auto_posting($domain, $max_posts_per_domain, $return_result);
            
            if ($return_result && is_array($result)) {
                $total_posted += $result['posted'];
                $total_failed += $result['failed'];
            } elseif (is_numeric($result)) {
                $total_posted += $result;
            }
            
            if ($total_posted >= $batch_size) {
                break;
            }
        }
        
        TeeqScraper_Database::add_log(null, 'auto_post_complete', 
            sprintf(__('Auto-posting completed. Created %d posts', 'teeqscraper'), $total_posted), 'info');
        
        if ($return_result) {
            return array(
                'success' => true,
                'message' => sprintf(__('Auto posting completed successfully', 'teeqscraper')),
                'posts_created' => $total_posted,
                'failed_count' => $total_failed
            );
        }
    }
    
    /**
     * Get domains configured for auto-posting
     */
    private function get_auto_post_domains() {
        global $wpdb;
        
        $domains_table = $wpdb->prefix . 'teeqscraper_domains';
        
        // Check if table exists
        if ($wpdb->get_var("SHOW TABLES LIKE '$domains_table'") != $domains_table) {
            return array();
        }
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $domains_table WHERE status = %s AND auto_post_enabled = %s",
            'active', 'yes'
        ));
    }
    
    /**
     * Get debug info about domains and auto-posting configuration
     */
    public static function get_debug_info() {
        global $wpdb;
        
        $domains_table = $wpdb->prefix . 'teeqscraper_domains';
        
        $debug_info = array(
            'total_domains' => 0,
            'active_domains' => 0,
            'auto_post_enabled_domains' => 0,
            'domains' => array()
        );
        
        // Check if table exists
        if ($wpdb->get_var("SHOW TABLES LIKE '$domains_table'") != $domains_table) {
            $debug_info['error'] = 'Domains table does not exist';
            return $debug_info;
        }
        
        // Get all domains
        $all_domains = $wpdb->get_results("SELECT domain, status, auto_post_enabled FROM $domains_table");
        
        $debug_info['total_domains'] = count($all_domains);
        
        foreach ($all_domains as $domain) {
            $debug_info['domains'][] = array(
                'domain' => $domain->domain,
                'status' => $domain->status,
                'auto_post_enabled' => $domain->auto_post_enabled
            );
            
            if ($domain->status === 'active') {
                $debug_info['active_domains']++;
            }
            
            if ($domain->status === 'active' && $domain->auto_post_enabled === 'yes') {
                $debug_info['auto_post_enabled_domains']++;
            }
        }
        
        return $debug_info;
    }
    
    /**
     * Process auto-posting for a specific domain
     * 
     * @param object $domain Domain object
     * @param int $max_posts Maximum posts to create
     * @param bool $return_result Whether to return detailed results
     * @return int|array Posted count or detailed results array
     */
    private function process_domain_auto_posting($domain, $max_posts, $return_result = false) {
        global $wpdb;
        
        $urls_table = $wpdb->prefix . 'teeqscraper_urls';
        
        // Check if table exists
        if ($wpdb->get_var("SHOW TABLES LIKE '$urls_table'") != $urls_table) {
            return $return_result ? array('posted' => 0, 'failed' => 0) : 0;
        }
        
        // Get pending URLs for this domain
        $urls = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $urls_table 
             WHERE domain_id = %d AND status = %s AND auto_post_status = %s 
             ORDER BY discovered_at ASC 
             LIMIT %d",
            $domain->id, 'pending', 'pending', $max_posts
        ));
        
        if (empty($urls)) {
            return $return_result ? array('posted' => 0, 'failed' => 0) : 0;
        }
        
        $posted_count = 0;
        $failed_count = 0;
        
        foreach ($urls as $url) {
            $result = $this->create_post_from_url($url, $domain);
            
            if ($result['success']) {
                // Update URL status
                $wpdb->update(
                    $urls_table,
                    array(
                        'auto_post_status' => 'posted',
                        'auto_post_id' => $result['post_id'],
                        'processed_at' => current_time('mysql')
                    ),
                    array('id' => $url->id),
                    array('%s', '%d', '%s'),
                    array('%d')
                );
                
                $posted_count++;
                
                TeeqScraper_Database::add_log($domain->id, 'auto_post_success', 
                    sprintf(__('Created post from URL: %s (Post ID: %d)', 'teeqscraper'), 
                    $url->url, $result['post_id']), 'info');
            } else {
                $failed_count++;
                
                // Update URL with error status
                $wpdb->update(
                    $urls_table,
                    array('auto_post_status' => 'failed'),
                    array('id' => $url->id),
                    array('%s'),
                    array('%d')
                );
                
                TeeqScraper_Database::add_log($domain->id, 'auto_post_error', 
                    sprintf(__('Failed to create post from URL: %s - %s', 'teeqscraper'), 
                    $url->url, $result['error']), 'error');
            }
            
            // Small delay between posts
            usleep(500000); // 0.5 second
        }
        
        return $return_result ? array('posted' => $posted_count, 'failed' => $failed_count) : $posted_count;
    }
    
    /**
     * Create a WordPress post from a URL
     */
    private function create_post_from_url($url, $domain) {
        try {
            // Fetch content from URL
            $content_data = $this->fetch_url_content($url->url);
            
            if (!$content_data) {
                return array('success' => false, 'error' => __('Failed to fetch content', 'teeqscraper'));
            }
            
            // Generate content using OpenAI if enabled
            $post_data = $this->generate_post_content($content_data, $domain);
            
            // Create the post
            $post_id = wp_insert_post(array(
                'post_title' => $post_data['title'],
                'post_content' => $post_data['content'],
                'post_excerpt' => $post_data['excerpt'],
                'post_status' => $domain->auto_post_status ?: 'draft',
                'post_type' => $domain->auto_post_type ?: 'post',
                'post_author' => $domain->auto_post_author ?: get_current_user_id(),
                'post_category' => $domain->auto_post_categories ? explode(',', $domain->auto_post_categories) : array(),
                'meta_input' => array(
                    'teeqscraper_source_url' => $url->url,
                    'teeqscraper_source_domain' => $domain->domain,
                    'teeqscraper_auto_generated' => true
                )
            ));
            
            if (is_wp_error($post_id)) {
                return array('success' => false, 'error' => $post_id->get_error_message());
            }
            
            // Add tags if specified
            if ($domain->auto_post_tags) {
                wp_set_post_tags($post_id, $domain->auto_post_tags);
            }
            
            return array('success' => true, 'post_id' => $post_id);
            
        } catch (Exception $e) {
            return array('success' => false, 'error' => $e->getMessage());
        }
    }
    
    /**
     * Fetch content from URL
     */
    private function fetch_url_content($url) {
        $response = wp_remote_get($url, array(
            'timeout' => 30,
            'user-agent' => 'TeeqScraper/1.0 (+https://techteeq.com)'
        ));
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        
        // Extract basic content
        $content_data = array(
            'title' => $this->extract_title($body),
            'content' => $this->extract_content($body),
            'description' => $this->extract_description($body),
            'url' => $url
        );
        
        return $content_data;
    }
    
    /**
     * Generate post content using OpenAI or fallback methods
     */
    private function generate_post_content($content_data, $domain) {
        $openai_enabled = get_option('teeqscraper_openai_enabled', 'no');
        
        if ($openai_enabled === 'yes') {
            $ai_content = $this->generate_ai_content($content_data, $domain);
            if ($ai_content) {
                return $ai_content;
            }
        }
        
        // Fallback to basic content processing
        return $this->generate_basic_content($content_data, $domain);
    }
    
    /**
     * Generate content using OpenAI
     */
    private function generate_ai_content($content_data, $domain) {
        $api_key = get_option('teeqscraper_openai_api_key');
        
        if (empty($api_key)) {
            return false;
        }
        
        $generate_title = get_option('teeqscraper_openai_generate_title', 'yes');
        $generate_content = get_option('teeqscraper_openai_generate_content', 'yes');
        $content_style = get_option('teeqscraper_openai_content_style', 'rewrite');
        
        $result = array(
            'title' => $content_data['title'],
            'content' => $content_data['content'],
            'excerpt' => $content_data['description']
        );
        
        try {
            // Generate title if enabled
            if ($generate_title === 'yes') {
                $title_prompt = sprintf(
                    "Create an engaging, SEO-friendly title based on this content. Original title: '%s'. Content preview: '%s'. Make it compelling and unique.",
                    $content_data['title'],
                    substr(strip_tags($content_data['content']), 0, 300)
                );
                
                $ai_title = $this->call_openai_api($title_prompt, 'title');
                if ($ai_title) {
                    $result['title'] = $ai_title;
                }
            }
            
            // Generate content if enabled
            if ($generate_content === 'yes') {
                $content_prompt = $this->build_content_prompt($content_data, $content_style);
                
                $ai_content = $this->call_openai_api($content_prompt, 'content');
                if ($ai_content) {
                    $result['content'] = $ai_content;
                    $result['excerpt'] = substr(strip_tags($ai_content), 0, 150) . '...';
                }
            }
            
            return $result;
            
        } catch (Exception $e) {
            TeeqScraper_Database::add_log(null, 'openai_error', 
                sprintf(__('OpenAI API error: %s', 'teeqscraper'), $e->getMessage()), 'error');
            return false;
        }
    }
    
    /**
     * Build content generation prompt
     */
    private function build_content_prompt($content_data, $style) {
        $source_content = strip_tags($content_data['content']);
        $source_content = substr($source_content, 0, 2000); // Limit for API
        
        switch ($style) {
            case 'rewrite':
                return sprintf(
                    "Rewrite this content in a unique, engaging way while maintaining the key information and meaning. Make it original and SEO-friendly:\n\n%s",
                    $source_content
                );
                
            case 'summarize':
                return sprintf(
                    "Create a comprehensive summary of this content, highlighting the main points and key information:\n\n%s",
                    $source_content
                );
                
            case 'expand':
                return sprintf(
                    "Expand on this content with additional insights, examples, and detailed explanations while keeping the original information:\n\n%s",
                    $source_content
                );
                
            default:
                return sprintf(
                    "Transform this content into a unique, well-structured article:\n\n%s",
                    $source_content
                );
        }
    }
    
    /**
     * Call OpenAI API
     */
    private function call_openai_api($prompt, $type = 'content') {
        $api_key = get_option('teeqscraper_openai_api_key');
        $model = get_option('teeqscraper_openai_model', 'gpt-3.5-turbo');
        $max_tokens = $type === 'title' ? 100 : 1500;
        
        $data = array(
            'model' => $model,
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            ),
            'max_tokens' => $max_tokens,
            'temperature' => 0.7
        );
        
        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => wp_json_encode($data),
            'timeout' => 60
        ));
        
        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        $result = json_decode($body, true);
        
        if (isset($result['error'])) {
            throw new Exception($result['error']['message']);
        }
        
        if (isset($result['choices'][0]['message']['content'])) {
            return trim($result['choices'][0]['message']['content']);
        }
        
        return false;
    }
    
    /**
     * Generate basic content without AI
     */
    private function generate_basic_content($content_data, $domain) {
        $title_prefix = get_option('teeqscraper_auto_post_title_prefix', '');
        $content_prefix = get_option('teeqscraper_auto_post_content_prefix', '');
        $content_suffix = get_option('teeqscraper_auto_post_content_suffix', '');
        
        return array(
            'title' => $title_prefix . $content_data['title'],
            'content' => $content_prefix . "\n\n" . $content_data['content'] . "\n\n" . $content_suffix . "\n\n" . sprintf(__('Source: %s', 'teeqscraper'), $content_data['url']),
            'excerpt' => $content_data['description']
        );
    }
    
    /**
     * Extract title from HTML
     */
    private function extract_title($html) {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches)) {
            return trim(html_entity_decode(strip_tags($matches[1])));
        }
        return __('Untitled', 'teeqscraper');
    }
    
    /**
     * Extract content from HTML
     */
    private function extract_content($html) {
        // Remove script and style elements
        $html = preg_replace('/<script[^>]*>.*?<\/script>/is', '', $html);
        $html = preg_replace('/<style[^>]*>.*?<\/style>/is', '', $html);
        
        // Try to extract main content
        $content_selectors = array(
            '/<article[^>]*>(.*?)<\/article>/is',
            '/<main[^>]*>(.*?)<\/main>/is',
            '/<div[^>]*class="[^"]*content[^"]*"[^>]*>(.*?)<\/div>/is',
            '/<div[^>]*class="[^"]*post[^"]*"[^>]*>(.*?)<\/div>/is'
        );
        
        foreach ($content_selectors as $selector) {
            if (preg_match($selector, $html, $matches)) {
                $content = $matches[1];
                $content = strip_tags($content, '<p><br><strong><em><ul><ol><li><h1><h2><h3><h4><h5><h6>');
                if (strlen(trim($content)) > 200) {
                    return trim($content);
                }
            }
        }
        
        // Fallback: extract body content
        if (preg_match('/<body[^>]*>(.*?)<\/body>/is', $html, $matches)) {
            $content = strip_tags($matches[1], '<p><br><strong><em>');
            return trim($content);
        }
        
        return trim(strip_tags($html));
    }
    
    /**
     * Extract meta description from HTML
     */
    private function extract_description($html) {
        if (preg_match('/<meta[^>]*name=["\']description["\'][^>]*content=["\']([^"\']*)["\'][^>]*>/i', $html, $matches)) {
            return trim(html_entity_decode($matches[1]));
        }
        return '';
    }
    
    /**
     * Get auto-posting status
     */
    public static function get_auto_posting_status() {
        $next_run = wp_next_scheduled(self::AUTO_POST_HOOK);
        $interval = get_option('teeqscraper_auto_post_interval', 'hourly');
        $enabled = get_option('teeqscraper_auto_post_enabled', 'no');
        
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
     * Get available auto-posting intervals
     */
    public static function get_auto_posting_intervals() {
        return array(
            'every_10_minutes' => __('Every 10 Minutes', 'teeqscraper'),
            'every_20_minutes' => __('Every 20 Minutes', 'teeqscraper'),
            'every_30_minutes' => __('Every 30 Minutes', 'teeqscraper'),
            'every_45_minutes' => __('Every 45 Minutes', 'teeqscraper'),
            'hourly' => __('Hourly', 'teeqscraper'),
            'every_2_hours' => __('Every 2 Hours', 'teeqscraper'),
            'every_6_hours' => __('Every 6 Hours', 'teeqscraper'),
            'twicedaily' => __('Twice Daily', 'teeqscraper'),
            'daily' => __('Daily', 'teeqscraper')
        );
    }
}
