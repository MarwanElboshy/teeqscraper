<?php
/**
 * URLs list view
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

$current_domain = $domain_id ? TeeqScraper_Database::get_domain($domain_id) : null;
$total_urls = count($urls);
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php _e('URLs', 'teeqscraper'); ?></h1>
    
    <div class="teeqscraper-filters">
        <form method="get" action="">
            <input type="hidden" name="page" value="teeqscraper-urls">
            
            <select name="domain_id" onchange="this.form.submit()">
                <option value=""><?php _e('All Domains', 'teeqscraper'); ?></option>
                <?php foreach ($domains as $domain): ?>
                    <option value="<?php echo esc_attr($domain->id); ?>" <?php selected($domain_id, $domain->id); ?>>
                        <?php echo esc_html($domain->domain); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <select name="status" onchange="this.form.submit()">
                <option value=""><?php _e('All Statuses', 'teeqscraper'); ?></option>
                <option value="pending" <?php selected($status, 'pending'); ?>><?php _e('Pending', 'teeqscraper'); ?></option>
                <option value="processed" <?php selected($status, 'processed'); ?>><?php _e('Processed', 'teeqscraper'); ?></option>
            </select>
            
            <button type="submit" class="button"><?php _e('Filter', 'teeqscraper'); ?></button>
        </form>
    </div>
    
    <?php if ($current_domain): ?>
        <div class="notice notice-info">
            <p><?php printf(__('Showing URLs for domain: %s', 'teeqscraper'), '<strong>' . esc_html($current_domain->domain) . '</strong>'); ?></p>
        </div>
    <?php endif; ?>
    
    <?php if (empty($urls)): ?>
        <div class="notice notice-info">
            <p><?php _e('No URLs found with the current filters.', 'teeqscraper'); ?></p>
        </div>
    <?php else: ?>
        <div class="tablenav top">
            <div class="alignleft actions bulkactions">
                <select name="bulk-action" id="bulk-action-selector-top">
                    <option value=""><?php _e('Bulk Actions', 'teeqscraper'); ?></option>
                    <option value="mark-processed"><?php _e('Mark as Processed', 'teeqscraper'); ?></option>
                    <option value="mark-pending"><?php _e('Mark as Pending', 'teeqscraper'); ?></option>
                </select>
                <button type="button" class="button action" id="doaction"><?php _e('Apply', 'teeqscraper'); ?></button>
            </div>
            <div class="tablenav-pages">
                <span class="displaying-num"><?php printf(_n('%s item', '%s items', $total_urls, 'teeqscraper'), number_format_i18n($total_urls)); ?></span>
            </div>
        </div>
        
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <td class="manage-column column-cb check-column">
                        <input type="checkbox" id="cb-select-all-1">
                    </td>
                    <th><?php _e('URL', 'teeqscraper'); ?></th>
                    <th><?php _e('Domain', 'teeqscraper'); ?></th>
                    <th><?php _e('Status', 'teeqscraper'); ?></th>
                    <th><?php _e('Discovered', 'teeqscraper'); ?></th>
                    <th><?php _e('Meta Data', 'teeqscraper'); ?></th>
                    <th><?php _e('Actions', 'teeqscraper'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($urls as $url): ?>
                    <tr>
                        <th scope="row" class="check-column">
                            <input type="checkbox" name="url_ids[]" value="<?php echo esc_attr($url->id); ?>">
                        </th>
                        <td>
                            <a href="<?php echo esc_url($url->url); ?>" target="_blank" title="<?php esc_attr_e('Open URL in new tab', 'teeqscraper'); ?>">
                                <?php echo esc_html(strlen($url->url) > 60 ? substr($url->url, 0, 60) . '...' : $url->url); ?>
                            </a>
                        </td>
                        <td><?php echo esc_html($url->domain ?? __('Unknown', 'teeqscraper')); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo esc_attr($url->status); ?>">
                                <?php echo esc_html(ucfirst($url->status)); ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            $timezone = wp_timezone();
                            echo esc_html(wp_date('Y-m-d H:i:s', strtotime($url->discovered_at), $timezone)); 
                            ?>
                        </td>
                        <td>
                            <?php if ($url->meta_data): ?>
                                <?php 
                                $meta = json_decode($url->meta_data, true);
                                if ($meta && isset($meta['title'])):
                                ?>
                                    <strong><?php echo esc_html(substr($meta['title'], 0, 50) . (strlen($meta['title']) > 50 ? '...' : '')); ?></strong>
                                    <?php if (isset($meta['status_code'])): ?>
                                        <br><small><?php printf(__('Status: %d', 'teeqscraper'), $meta['status_code']); ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted"><?php _e('No meta data', 'teeqscraper'); ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted"><?php _e('No meta data', 'teeqscraper'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($url->status === 'pending'): ?>
                                <button type="button" class="button button-small update-status" data-url-id="<?php echo esc_attr($url->id); ?>" data-status="processed"><?php _e('Mark Processed', 'teeqscraper'); ?></button>
                            <?php else: ?>
                                <button type="button" class="button button-small update-status" data-url-id="<?php echo esc_attr($url->id); ?>" data-status="pending"><?php _e('Mark Pending', 'teeqscraper'); ?></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="tablenav bottom">
            <div class="alignleft actions bulkactions">
                <select name="bulk-action2" id="bulk-action-selector-bottom">
                    <option value=""><?php _e('Bulk Actions', 'teeqscraper'); ?></option>
                    <option value="mark-processed"><?php _e('Mark as Processed', 'teeqscraper'); ?></option>
                    <option value="mark-pending"><?php _e('Mark as Pending', 'teeqscraper'); ?></option>
                </select>
                <button type="button" class="button action" id="doaction2"><?php _e('Apply', 'teeqscraper'); ?></button>
            </div>
        </div>
    <?php endif; ?>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Update single URL status
    $('.update-status').on('click', function() {
        var button = $(this);
        var urlId = button.data('url-id');
        var status = button.data('status');
        var originalText = button.text();
        
        button.text('<?php echo esc_js(__('Updating...', 'teeqscraper')); ?>').prop('disabled', true);
        
        $.post(teeqscraper_ajax.ajax_url, {
            action: 'teeqscraper_update_url_status',
            nonce: teeqscraper_ajax.nonce,
            url_id: urlId,
            status: status
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.data.message);
                button.text(originalText).prop('disabled', false);
            }
        }).fail(function() {
            alert('<?php echo esc_js(__('An error occurred', 'teeqscraper')); ?>');
            button.text(originalText).prop('disabled', false);
        });
    });
    
    // Bulk actions
    $('#doaction, #doaction2').on('click', function() {
        var action = $(this).attr('id') === 'doaction' ? 
            $('#bulk-action-selector-top').val() : 
            $('#bulk-action-selector-bottom').val();
            
        if (!action) {
            alert('<?php echo esc_js(__('Please select an action', 'teeqscraper')); ?>');
            return;
        }
        
        var checkedBoxes = $('input[name="url_ids[]"]:checked');
        if (checkedBoxes.length === 0) {
            alert('<?php echo esc_js(__('Please select at least one URL', 'teeqscraper')); ?>');
            return;
        }
        
        var urlIds = [];
        checkedBoxes.each(function() {
            urlIds.push($(this).val());
        });
        
        var newStatus = action === 'mark-processed' ? 'processed' : 'pending';
        
        if (confirm('<?php echo esc_js(__('Are you sure you want to update the selected URLs?', 'teeqscraper')); ?>')) {
            // Update each URL
            var completed = 0;
            var total = urlIds.length;
            
            urlIds.forEach(function(urlId) {
                $.post(teeqscraper_ajax.ajax_url, {
                    action: 'teeqscraper_update_url_status',
                    nonce: teeqscraper_ajax.nonce,
                    url_id: urlId,
                    status: newStatus
                }, function() {
                    completed++;
                    if (completed === total) {
                        location.reload();
                    }
                });
            });
        }
    });
    
    // Select all checkbox
    $('#cb-select-all-1').on('change', function() {
        $('input[name="url_ids[]"]').prop('checked', this.checked);
    });
});
</script>
