<?php
/**
 * Domains list view
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php _e('Domains', 'teeqscraper'); ?></h1>
    <a href="<?php echo esc_url(admin_url('admin.php?page=teeqscraper&action=add')); ?>" class="page-title-action"><?php _e('Add New', 'teeqscraper'); ?></a>
    
    <?php if (isset($_GET['message'])): ?>
        <div class="notice notice-<?php echo $_GET['message'] === 'success' ? 'success' : 'error'; ?> is-dismissible">
            <p><?php echo esc_html(urldecode($_GET['text'])); ?></p>
        </div>
    <?php endif; ?>
    
    <div class="teeqscraper-stats">
        <div class="stats-grid">
            <?php 
            $stats = TeeqScraper_URL_Monitor::get_monitoring_stats();
            ?>
            <div class="stat-box">
                <h3><?php echo esc_html($stats['total_domains']); ?></h3>
                <p><?php _e('Total Domains', 'teeqscraper'); ?></p>
            </div>
            <div class="stat-box">
                <h3><?php echo esc_html($stats['active_domains']); ?></h3>
                <p><?php _e('Active Domains', 'teeqscraper'); ?></p>
            </div>
            <div class="stat-box">
                <h3><?php echo esc_html($stats['total_urls']); ?></h3>
                <p><?php _e('Total URLs', 'teeqscraper'); ?></p>
            </div>
            <div class="stat-box">
                <h3><?php echo esc_html($stats['pending_urls']); ?></h3>
                <p><?php _e('Pending URLs', 'teeqscraper'); ?></p>
            </div>
        </div>
    </div>
    
    <?php if (empty($domains)): ?>
        <div class="notice notice-info">
            <p><?php _e('No domains added yet.', 'teeqscraper'); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=teeqscraper&action=add')); ?>"><?php _e('Add your first domain', 'teeqscraper'); ?></a></p>
        </div>
    <?php else: ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php _e('Domain', 'teeqscraper'); ?></th>
                    <th><?php _e('Sitemap Type', 'teeqscraper'); ?></th>
                    <th><?php _e('Status', 'teeqscraper'); ?></th>
                    <th><?php _e('Last Checked', 'teeqscraper'); ?></th>
                    <th><?php _e('URLs Found', 'teeqscraper'); ?></th>
                    <th><?php _e('Actions', 'teeqscraper'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($domains as $domain): ?>
                    <tr>
                        <td>
                            <strong><?php echo esc_html($domain->domain); ?></strong>
                            <?php if ($domain->sitemap_url): ?>
                                <br><small><a href="<?php echo esc_url($domain->sitemap_url); ?>" target="_blank"><?php _e('View Sitemap', 'teeqscraper'); ?></a></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $sitemap_types = array(
                                'auto' => __('Auto-detected', 'teeqscraper'),
                                'custom_sitemap' => __('Custom Sitemap', 'teeqscraper'),
                                'custom_urls' => __('Custom URLs', 'teeqscraper')
                            );
                            echo esc_html($sitemap_types[$domain->sitemap_type] ?? $domain->sitemap_type);
                            ?>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo esc_attr($domain->status); ?>">
                                <?php echo esc_html(ucfirst($domain->status)); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($domain->last_checked): ?>
                                <?php 
                                $timezone = wp_timezone();
                                echo esc_html(wp_date('Y-m-d H:i:s', strtotime($domain->last_checked), $timezone)); 
                                ?>
                            <?php else: ?>
                                <span class="text-muted"><?php _e('Never', 'teeqscraper'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            global $wpdb;
                            $url_count = $wpdb->get_var($wpdb->prepare(
                                "SELECT COUNT(*) FROM {$wpdb->prefix}teeqscraper_urls WHERE domain_id = %d",
                                $domain->id
                            ));
                            echo esc_html($url_count);
                            ?>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=teeqscraper-urls&domain_id=' . $domain->id)); ?>" class="button button-small"><?php _e('View', 'teeqscraper'); ?></a>
                        </td>
                        <td>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=teeqscraper&action=edit&domain_id=' . $domain->id)); ?>" class="button button-small"><?php _e('Edit', 'teeqscraper'); ?></a>
                            <button type="button" class="button button-small test-domain" data-domain-id="<?php echo esc_attr($domain->id); ?>"><?php _e('Test', 'teeqscraper'); ?></button>
                            <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=teeqscraper_delete_domain&domain_id=' . $domain->id), 'teeqscraper_delete_domain')); ?>" class="button button-small button-link-delete" onclick="return confirm('<?php esc_attr_e('Are you sure you want to delete this domain?', 'teeqscraper'); ?>')"><?php _e('Delete', 'teeqscraper'); ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    
    <div class="teeqscraper-actions">
        <button type="button" class="button button-primary" id="run-monitoring"><?php _e('Run Monitoring Now', 'teeqscraper'); ?></button>
        <a href="<?php echo esc_url(admin_url('admin.php?page=teeqscraper-settings')); ?>" class="button"><?php _e('Settings', 'teeqscraper'); ?></a>
    </div>
    
    <div id="test-results" class="notice" style="display: none;">
        <h4><?php _e('Test Results', 'teeqscraper'); ?></h4>
        <div id="test-results-content"></div>
    </div>
</div>
