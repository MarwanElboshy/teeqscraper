<?php
/**
 * Logs view
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

$current_domain = $domain_id ? TeeqScraper_Database::get_domain($domain_id) : null;
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php _e('Logs', 'teeqscraper'); ?></h1>
    
    <div class="teeqscraper-filters">
        <form method="get" action="">
            <input type="hidden" name="page" value="teeqscraper-logs">
            
            <select name="domain_id" onchange="this.form.submit()">
                <option value=""><?php _e('All Domains', 'teeqscraper'); ?></option>
                <?php foreach ($domains as $domain): ?>
                    <option value="<?php echo esc_attr($domain->id); ?>" <?php selected($domain_id, $domain->id); ?>>
                        <?php echo esc_html($domain->domain); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <select name="level" onchange="this.form.submit()">
                <option value=""><?php _e('All Levels', 'teeqscraper'); ?></option>
                <option value="info" <?php selected($level, 'info'); ?>><?php _e('Info', 'teeqscraper'); ?></option>
                <option value="warning" <?php selected($level, 'warning'); ?>><?php _e('Warning', 'teeqscraper'); ?></option>
                <option value="error" <?php selected($level, 'error'); ?>><?php _e('Error', 'teeqscraper'); ?></option>
            </select>
            
            <button type="submit" class="button"><?php _e('Filter', 'teeqscraper'); ?></button>
            <button type="button" class="button" id="clear-logs"><?php _e('Clear Logs', 'teeqscraper'); ?></button>
            <button type="button" class="button" id="refresh-logs"><?php _e('Refresh', 'teeqscraper'); ?></button>
        </form>
    </div>
    
    <?php if ($current_domain): ?>
        <div class="notice notice-info">
            <p><?php printf(__('Showing logs for domain: %s', 'teeqscraper'), '<strong>' . esc_html($current_domain->domain) . '</strong>'); ?></p>
        </div>
    <?php endif; ?>
    
    <?php if (empty($logs)): ?>
        <div class="notice notice-info">
            <p><?php _e('No logs found with the current filters.', 'teeqscraper'); ?></p>
        </div>
    <?php else: ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th width="150"><?php _e('Date/Time', 'teeqscraper'); ?></th>
                    <th width="80"><?php _e('Level', 'teeqscraper'); ?></th>
                    <th width="200"><?php _e('Domain', 'teeqscraper'); ?></th>
                    <th width="150"><?php _e('Action', 'teeqscraper'); ?></th>
                    <th><?php _e('Message', 'teeqscraper'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td>
                            <span title="<?php echo esc_attr(get_date_from_gmt($log->created_at, 'Y-m-d H:i:s')); ?>">
                                <?php echo esc_html(human_time_diff(strtotime(get_date_from_gmt($log->created_at)), current_time('timestamp')) . ' ago'); ?>
                            </span>
                        </td>
                        <td>
                            <span class="log-level log-level-<?php echo esc_attr($log->level); ?>">
                                <?php echo esc_html(ucfirst($log->level)); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($log->domain): ?>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=teeqscraper-logs&domain_id=' . $log->domain_id)); ?>">
                                    <?php echo esc_html($log->domain); ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted"><?php _e('System', 'teeqscraper'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <code><?php echo esc_html($log->action); ?></code>
                        </td>
                        <td>
                            <?php echo esc_html($log->message); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    
    <div class="teeqscraper-log-info">
        <p class="description">
            <?php _e('Logs are automatically cleaned up after 30 days. Only the latest 100 entries are shown.', 'teeqscraper'); ?>
        </p>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Refresh logs
    $('#refresh-logs').on('click', function() {
        location.reload();
    });
    
    // Clear logs
    $('#clear-logs').on('click', function() {
        if (confirm('<?php echo esc_js(__('Are you sure you want to clear all logs?', 'teeqscraper')); ?>')) {
            $.post(teeqscraper_ajax.ajax_url, {
                action: 'teeqscraper_clear_logs',
                nonce: teeqscraper_ajax.nonce
            }, function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data.message || '<?php echo esc_js(__('Failed to clear logs', 'teeqscraper')); ?>');
                }
            }).fail(function() {
                alert('<?php echo esc_js(__('An error occurred while clearing logs', 'teeqscraper')); ?>');
            });
        }
    });
    
    // Auto-refresh every 30 seconds if on logs page
    setInterval(function() {
        var currentPage = new URLSearchParams(window.location.search).get('page');
        if (currentPage === 'teeqscraper-logs') {
            // Only refresh if no filters are applied to avoid losing user's selection
            var hasFilters = new URLSearchParams(window.location.search).get('domain_id') || 
                           new URLSearchParams(window.location.search).get('level');
            if (!hasFilters) {
                location.reload();
            }
        }
    }, 30000);
});
</script>
