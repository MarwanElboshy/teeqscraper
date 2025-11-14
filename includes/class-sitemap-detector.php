<?php
/**
 * Sitemap detection functionality for TeeqScraper
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * TeeqScraper Sitemap Detector Class
 */
class TeeqScraper_Sitemap_Detector {
    
    /**
     * Common sitemap paths to check
     */
    private static $common_sitemap_paths = array(
        '/sitemap.xml',
        '/sitemap_index.xml',
        '/sitemap-index.xml',
        '/sitemaps.xml',
        '/sitemap1.xml',
        '/wp-sitemap.xml',
        '/news-sitemap.xml'
    );
    
    /**
     * Auto-detect sitemap for a domain
     */
    public static function detect_sitemap($domain) {
        $domain = self::normalize_domain($domain);
        
        if (!$domain) {
            return false;
        }
        
        // First check robots.txt
        $sitemap_from_robots = self::check_robots_txt($domain);
        if ($sitemap_from_robots) {
            return $sitemap_from_robots;
        }
        
        // Check common sitemap paths
        foreach (self::$common_sitemap_paths as $path) {
            $sitemap_url = $domain . $path;
            if (self::validate_sitemap($sitemap_url)) {
                return $sitemap_url;
            }
        }
        
        return false;
    }
    
    /**
     * Normalize domain URL
     */
    private static function normalize_domain($domain) {
        // Remove protocol if present
        $domain = preg_replace('#^https?://#', '', $domain);
        
        // Remove trailing slash
        $domain = rtrim($domain, '/');
        
        // Add https protocol (try https first, fallback to http)
        $https_domain = 'https://' . $domain;
        $http_domain = 'http://' . $domain;
        
        // Test if domain is reachable
        if (self::is_url_reachable($https_domain)) {
            return $https_domain;
        } elseif (self::is_url_reachable($http_domain)) {
            return $http_domain;
        }
        
        return false;
    }
    
    /**
     * Check if URL is reachable
     */
    private static function is_url_reachable($url) {
        $response = wp_remote_head($url, array(
            'timeout' => 10,
            'user-agent' => 'TeeqScraper/1.0 (+https://techteeq.com)'
        ));
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        return $status_code >= 200 && $status_code < 400;
    }
    
    /**
     * Check robots.txt for sitemap
     */
    private static function check_robots_txt($domain) {
        $robots_url = $domain . '/robots.txt';
        
        $response = wp_remote_get($robots_url, array(
            'timeout' => 10,
            'user-agent' => 'TeeqScraper/1.0 (+https://techteeq.com)'
        ));
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code !== 200) {
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        
        // Look for sitemap directive
        if (preg_match('/Sitemap:\s*(.+)/i', $body, $matches)) {
            $sitemap_url = trim($matches[1]);
            if (self::validate_sitemap($sitemap_url)) {
                return $sitemap_url;
            }
        }
        
        return false;
    }
    
    /**
     * Validate if URL is a valid sitemap
     */
    public static function validate_sitemap($url) {
        $response = wp_remote_get($url, array(
            'timeout' => 15,
            'user-agent' => 'TeeqScraper/1.0 (+https://techteeq.com)'
        ));
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code !== 200) {
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $content_type = wp_remote_retrieve_header($response, 'content-type');
        
        // Check if it's XML content
        if (strpos($content_type, 'xml') === false && strpos($body, '<?xml') !== 0) {
            return false;
        }
        
        // Check for sitemap elements
        $sitemap_patterns = array(
            '/<urlset[^>]*>/i',
            '/<sitemapindex[^>]*>/i',
            '/<sitemap[^>]*>/i'
        );
        
        foreach ($sitemap_patterns as $pattern) {
            if (preg_match($pattern, $body)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Parse sitemap and extract URLs
     */
    public static function parse_sitemap($sitemap_url) {
        $response = wp_remote_get($sitemap_url, array(
            'timeout' => 30,
            'user-agent' => 'TeeqScraper/1.0 (+https://techteeq.com)'
        ));
        
        if (is_wp_error($response)) {
            TeeqScraper_Database::add_log(null, 'sitemap_parse_error', 
                sprintf(__('Failed to fetch sitemap %s: %s', 'teeqscraper'), 
                $sitemap_url, $response->get_error_message()), 'error');
            return array();
        }
        
        $body = wp_remote_retrieve_body($response);
        
        // Parse XML
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body);
        
        if ($xml === false) {
            TeeqScraper_Database::add_log(null, 'sitemap_parse_error', 
                sprintf(__('Invalid XML in sitemap %s', 'teeqscraper'), $sitemap_url), 'error');
            return array();
        }
        
        $urls = array();
        
        // Handle sitemap index
        if (isset($xml->sitemap)) {
            foreach ($xml->sitemap as $sitemap) {
                if (isset($sitemap->loc)) {
                    $sub_urls = self::parse_sitemap((string)$sitemap->loc);
                    $urls = array_merge($urls, $sub_urls);
                }
            }
        }
        
        // Handle URL set
        if (isset($xml->url)) {
            foreach ($xml->url as $url) {
                if (isset($url->loc)) {
                    $url_data = array(
                        'url' => (string)$url->loc,
                        'lastmod' => isset($url->lastmod) ? (string)$url->lastmod : null,
                        'changefreq' => isset($url->changefreq) ? (string)$url->changefreq : null,
                        'priority' => isset($url->priority) ? (string)$url->priority : null
                    );
                    $urls[] = $url_data;
                }
            }
        }
        
        return $urls;
    }
    
    /**
     * Parse custom URLs from text input
     */
    public static function parse_custom_urls($custom_urls_text) {
        if (empty($custom_urls_text)) {
            return array();
        }
        
        $lines = explode("\n", $custom_urls_text);
        $urls = array();
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || strpos($line, '#') === 0) {
                continue; // Skip empty lines and comments
            }
            
            // Validate URL
            if (filter_var($line, FILTER_VALIDATE_URL)) {
                $urls[] = array(
                    'url' => $line,
                    'lastmod' => null,
                    'changefreq' => null,
                    'priority' => null
                );
            }
        }
        
        return $urls;
    }
    
    /**
     * Get meta information about a webpage
     */
    public static function get_page_meta($url) {
        $response = wp_remote_get($url, array(
            'timeout' => 15,
            'user-agent' => 'TeeqScraper/1.0 (+https://techteeq.com)'
        ));
        
        if (is_wp_error($response)) {
            return null;
        }
        
        $body = wp_remote_retrieve_body($response);
        
        $meta = array(
            'title' => '',
            'description' => '',
            'status_code' => wp_remote_retrieve_response_code($response)
        );
        
        // Extract title
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $body, $matches)) {
            $meta['title'] = trim(html_entity_decode(strip_tags($matches[1])));
        }
        
        // Extract meta description
        if (preg_match('/<meta[^>]*name=["\']description["\'][^>]*content=["\']([^"\']*)["\'][^>]*>/i', $body, $matches)) {
            $meta['description'] = trim(html_entity_decode($matches[1]));
        }
        
        return $meta;
    }
}
