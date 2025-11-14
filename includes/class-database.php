<?php
/**
 * Database handler for TeeqScraper
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * TeeqScraper Database Class
 */
class TeeqScraper_Database {
    
    /**
     * Create plugin tables
     */
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Domains table
        $domains_table = $wpdb->prefix . 'teeqscraper_domains';
        $domains_sql = "CREATE TABLE $domains_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            domain varchar(255) NOT NULL,
            sitemap_url varchar(500) DEFAULT NULL,
            custom_urls text DEFAULT NULL,
            sitemap_type varchar(50) DEFAULT 'auto',
            status varchar(20) DEFAULT 'active',
            last_checked datetime DEFAULT NULL,
            auto_post_enabled varchar(10) DEFAULT 'no',
            auto_post_type varchar(50) DEFAULT 'post',
            auto_post_status varchar(20) DEFAULT 'draft',
            auto_post_author int(11) DEFAULT NULL,
            auto_post_categories text DEFAULT NULL,
            auto_post_tags text DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY domain (domain)
        ) $charset_collate;";
        
        // URLs table
        $urls_table = $wpdb->prefix . 'teeqscraper_urls';
        $urls_sql = "CREATE TABLE $urls_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            domain_id mediumint(9) NOT NULL,
            url varchar(500) NOT NULL,
            status varchar(20) DEFAULT 'pending',
            auto_post_status varchar(20) DEFAULT 'pending',
            auto_post_id bigint(20) DEFAULT NULL,
            discovered_at datetime DEFAULT CURRENT_TIMESTAMP,
            processed_at datetime DEFAULT NULL,
            meta_data text DEFAULT NULL,
            PRIMARY KEY (id),
            KEY domain_id (domain_id),
            KEY status (status),
            KEY auto_post_status (auto_post_status),
            KEY discovered_at (discovered_at),
            FOREIGN KEY (domain_id) REFERENCES $domains_table(id) ON DELETE CASCADE
        ) $charset_collate;";
        
        // Logs table
        $logs_table = $wpdb->prefix . 'teeqscraper_logs';
        $logs_sql = "CREATE TABLE $logs_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            domain_id mediumint(9) DEFAULT NULL,
            action varchar(100) NOT NULL,
            message text DEFAULT NULL,
            level varchar(20) DEFAULT 'info',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY domain_id (domain_id),
            KEY level (level),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        dbDelta($domains_sql);
        dbDelta($urls_sql);
        dbDelta($logs_sql);
        
        // Save database version
        add_option('teeqscraper_db_version', TEEQSCRAPER_VERSION);
    }
    
    /**
     * Get all domains
     */
    public static function get_domains($status = null) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'teeqscraper_domains';
        $sql = "SELECT * FROM $table";
        
        if ($status) {
            $sql .= $wpdb->prepare(" WHERE status = %s", $status);
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        return $wpdb->get_results($sql);
    }
    
    /**
     * Get domain by ID
     */
    public static function get_domain($id) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'teeqscraper_domains';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $id
        ));
    }
    
    /**
     * Add or update domain
     */
    public static function save_domain($data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'teeqscraper_domains';
        
        $domain_data = array(
            'domain' => sanitize_text_field($data['domain']),
            'sitemap_url' => sanitize_url($data['sitemap_url']),
            'custom_urls' => sanitize_textarea_field($data['custom_urls']),
            'sitemap_type' => sanitize_text_field($data['sitemap_type']),
            'status' => sanitize_text_field($data['status']),
            'auto_post_enabled' => sanitize_text_field($data['auto_post_enabled'] ?? 'no'),
            'auto_post_type' => sanitize_text_field($data['auto_post_type'] ?? 'post'),
            'auto_post_status' => sanitize_text_field($data['auto_post_status'] ?? 'draft'),
            'auto_post_author' => isset($data['auto_post_author']) ? intval($data['auto_post_author']) : null,
            'auto_post_categories' => sanitize_text_field($data['auto_post_categories'] ?? ''),
            'auto_post_tags' => sanitize_text_field($data['auto_post_tags'] ?? '')
        );
        
        $data_types = array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s');
        
        if (isset($data['id']) && $data['id']) {
            // Update existing domain
            $result = $wpdb->update(
                $table,
                $domain_data,
                array('id' => intval($data['id'])),
                $data_types,
                array('%d')
            );
            
            return $result !== false ? $data['id'] : false;
        } else {
            // Insert new domain
            $result = $wpdb->insert(
                $table,
                $domain_data,
                $data_types
            );
            
            return $result ? $wpdb->insert_id : false;
        }
    }
    
    /**
     * Delete domain
     */
    public static function delete_domain($id) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'teeqscraper_domains';
        
        return $wpdb->delete(
            $table,
            array('id' => intval($id)),
            array('%d')
        );
    }
    
    /**
     * Get URLs for domain
     */
    public static function get_urls($domain_id = null, $status = null, $limit = 50, $offset = 0) {
        global $wpdb;
        
        $urls_table = $wpdb->prefix . 'teeqscraper_urls';
        $domains_table = $wpdb->prefix . 'teeqscraper_domains';
        
        $sql = "SELECT u.*, d.domain 
                FROM $urls_table u 
                LEFT JOIN $domains_table d ON u.domain_id = d.id 
                WHERE 1=1";
        
        $params = array();
        
        if ($domain_id) {
            $sql .= " AND u.domain_id = %d";
            $params[] = $domain_id;
        }
        
        if ($status) {
            $sql .= " AND u.status = %s";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY u.discovered_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT %d OFFSET %d";
            $params[] = $limit;
            $params[] = $offset;
        }
        
        if (!empty($params)) {
            $sql = $wpdb->prepare($sql, $params);
        }
        
        return $wpdb->get_results($sql);
    }
    
    /**
     * Add URL
     */
    public static function add_url($domain_id, $url, $meta_data = null) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'teeqscraper_urls';
        
        // Check if URL already exists
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE domain_id = %d AND url = %s",
            $domain_id,
            $url
        ));
        
        if ($existing) {
            return false; // URL already exists
        }
        
        $result = $wpdb->insert(
            $table,
            array(
                'domain_id' => intval($domain_id),
                'url' => sanitize_url($url),
                'meta_data' => $meta_data ? wp_json_encode($meta_data) : null
            ),
            array('%d', '%s', '%s')
        );
        
        return $result ? $wpdb->insert_id : false;
    }
    
    /**
     * Update URL status
     */
    public static function update_url_status($id, $status) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'teeqscraper_urls';
        
        return $wpdb->update(
            $table,
            array(
                'status' => sanitize_text_field($status),
                'processed_at' => current_time('mysql')
            ),
            array('id' => intval($id)),
            array('%s', '%s'),
            array('%d')
        );
    }
    
    /**
     * Add log entry
     */
    public static function add_log($domain_id, $action, $message, $level = 'info') {
        global $wpdb;
        
        $table = $wpdb->prefix . 'teeqscraper_logs';
        
        return $wpdb->insert(
            $table,
            array(
                'domain_id' => $domain_id ? intval($domain_id) : null,
                'action' => sanitize_text_field($action),
                'message' => sanitize_textarea_field($message),
                'level' => sanitize_text_field($level)
            ),
            array('%d', '%s', '%s', '%s')
        );
    }
    
    /**
     * Get logs
     */
    public static function get_logs($domain_id = null, $level = null, $limit = 100) {
        global $wpdb;
        
        $logs_table = $wpdb->prefix . 'teeqscraper_logs';
        $domains_table = $wpdb->prefix . 'teeqscraper_domains';
        
        $sql = "SELECT l.*, d.domain 
                FROM $logs_table l 
                LEFT JOIN $domains_table d ON l.domain_id = d.id 
                WHERE 1=1";
        
        $params = array();
        
        if ($domain_id) {
            $sql .= " AND l.domain_id = %d";
            $params[] = $domain_id;
        }
        
        if ($level) {
            $sql .= " AND l.level = %s";
            $params[] = $level;
        }
        
        $sql .= " ORDER BY l.created_at DESC LIMIT %d";
        $params[] = $limit;
        
        return $wpdb->get_results($wpdb->prepare($sql, $params));
    }
}
