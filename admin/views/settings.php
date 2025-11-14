<?php
/**
 * Settings view
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php _e('TeeqScraper Settings', 'teeqscraper'); ?></h1>
    
    <?php if (isset($_GET['message'])): ?>
        <div class="notice notice-<?php echo $_GET['message'] === 'success' ? 'success' : 'error'; ?> is-dismissible">
            <p><?php echo esc_html(urldecode($_GET['text'])); ?></p>
        </div>
    <?php endif; ?>
    
    <div class="teeqscraper-settings-grid">
        <!-- Monitoring Settings -->
        <div class="teeqscraper-settings-section">
            <h2><?php _e('Monitoring Settings', 'teeqscraper'); ?></h2>
            
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('teeqscraper_save_settings'); ?>
                <input type="hidden" name="action" value="teeqscraper_save_settings">
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Enable Monitoring', 'teeqscraper'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="monitoring_enabled" value="1" <?php checked(get_option('teeqscraper_monitoring_enabled', 'yes'), 'yes'); ?>>
                                <?php _e('Automatically monitor domains for new URLs', 'teeqscraper'); ?>
                            </label>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Monitoring Interval', 'teeqscraper'); ?></th>
                        <td>
                            <select name="monitoring_interval">
                                <?php foreach ($available_intervals as $interval => $label): ?>
                                    <option value="<?php echo esc_attr($interval); ?>" <?php selected($monitoring_status['interval'], $interval); ?>>
                                        <?php echo esc_html($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description"><?php _e('How often should TeeqScraper check for new URLs', 'teeqscraper'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Fetch Meta Data', 'teeqscraper'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="fetch_meta_data" value="1" <?php checked(get_option('teeqscraper_fetch_meta_data', 'no'), 'yes'); ?>>
                                <?php _e('Fetch page titles and meta descriptions for new URLs', 'teeqscraper'); ?>
                            </label>
                            <p class="description"><?php _e('This will slow down the monitoring process but provides more information', 'teeqscraper'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <h3><?php _e('Cleanup Settings', 'teeqscraper'); ?></h3>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Enable Cleanup', 'teeqscraper'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="cleanup_enabled" value="1" <?php checked(get_option('teeqscraper_cleanup_enabled', 'yes'), 'yes'); ?>>
                                <?php _e('Automatically clean up old processed URLs', 'teeqscraper'); ?>
                            </label>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Cleanup After Days', 'teeqscraper'); ?></th>
                        <td>
                            <input type="number" name="cleanup_days" value="<?php echo esc_attr(get_option('teeqscraper_cleanup_days', 30)); ?>" min="1" max="365" class="small-text">
                            <p class="description"><?php _e('Delete processed URLs older than this many days', 'teeqscraper'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <input type="submit" name="submit" class="button-primary" value="<?php esc_attr_e('Save Settings', 'teeqscraper'); ?>">
                </p>
            </form>
        </div>
        
        <!-- System Status -->
        <div class="teeqscraper-settings-section">
            <h2><?php _e('System Status', 'teeqscraper'); ?></h2>
            
            <div class="teeqscraper-status-grid">
                <div class="status-item">
                    <h4><?php _e('Monitoring Status', 'teeqscraper'); ?></h4>
                    <p class="status-indicator status-<?php echo $monitoring_status['enabled'] ? 'active' : 'inactive'; ?>">
                        <?php echo $monitoring_status['enabled'] ? __('Active', 'teeqscraper') : __('Inactive', 'teeqscraper'); ?>
                    </p>
                    <?php if ($monitoring_status['next_run']): ?>
                        <p><small><?php printf(__('Next run: %s', 'teeqscraper'), $monitoring_status['next_run_formatted']); ?></small></p>
                    <?php endif; ?>
                </div>
                
                <div class="status-item">
                    <h4><?php _e('Cleanup Status', 'teeqscraper'); ?></h4>
                    <p class="status-indicator status-<?php echo $cleanup_status['enabled'] ? 'active' : 'inactive'; ?>">
                        <?php echo $cleanup_status['enabled'] ? __('Active', 'teeqscraper') : __('Inactive', 'teeqscraper'); ?>
                    </p>
                    <?php if ($cleanup_status['next_run']): ?>
                        <p><small><?php printf(__('Next run: %s', 'teeqscraper'), $cleanup_status['next_run_formatted']); ?></small></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="teeqscraper-actions">
                <button type="button" class="button" id="test-scheduler"><?php _e('Test Scheduler', 'teeqscraper'); ?></button>
                <button type="button" class="button button-secondary" id="force-reschedule"><?php _e('Force Reschedule', 'teeqscraper'); ?></button>
                <button type="button" class="button button-secondary" id="force-run-cron"><?php _e('Force Run Cron', 'teeqscraper'); ?></button>
                <button type="button" class="button button-primary" id="run-monitoring-now"><?php _e('Run Monitoring Now', 'teeqscraper'); ?></button>
            </div>
            
            <div id="test-results" class="notice" style="display: none;">
                <h4><?php _e('Test Results', 'teeqscraper'); ?></h4>
                <div id="test-results-content"></div>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="teeqscraper-settings-section">
            <h2><?php _e('Statistics', 'teeqscraper'); ?></h2>
            
            <div class="teeqscraper-stats-grid">
                <div class="stat-item">
                    <h3><?php echo esc_html($stats['total_domains']); ?></h3>
                    <p><?php _e('Total Domains', 'teeqscraper'); ?></p>
                </div>
                <div class="stat-item">
                    <h3><?php echo esc_html($stats['active_domains']); ?></h3>
                    <p><?php _e('Active Domains', 'teeqscraper'); ?></p>
                </div>
                <div class="stat-item">
                    <h3><?php echo esc_html($stats['total_urls']); ?></h3>
                    <p><?php _e('Total URLs', 'teeqscraper'); ?></p>
                </div>
                <div class="stat-item">
                    <h3><?php echo esc_html($stats['pending_urls']); ?></h3>
                    <p><?php _e('Pending URLs', 'teeqscraper'); ?></p>
                </div>
                <div class="stat-item">
                    <h3><?php echo esc_html($stats['urls_today']); ?></h3>
                    <p><?php _e('URLs Today', 'teeqscraper'); ?></p>
                </div>
                <div class="stat-item">
                    <h3><?php echo esc_html($stats['urls_this_week']); ?></h3>
                    <p><?php _e('URLs This Week', 'teeqscraper'); ?></p>
                </div>
            </div>
            
            <?php if ($stats['last_monitoring']): ?>
                <p class="description">
                    <?php 
                    $timezone = wp_timezone();
                    $formatted_time = wp_date('Y-m-d H:i:s', strtotime($stats['last_monitoring']), $timezone);
                    printf(__('Last monitoring run: %s', 'teeqscraper'), $formatted_time); 
                    ?>
                </p>
            <?php endif; ?>
        </div>
        
        <!-- System Information -->
        <div class="teeqscraper-settings-section">
            <h2><?php _e('System Information', 'teeqscraper'); ?></h2>
            
            <table class="widefat">
                <tbody>
                    <tr>
                        <td><strong><?php _e('Plugin Version', 'teeqscraper'); ?></strong></td>
                        <td><?php echo esc_html(TEEQSCRAPER_VERSION); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php _e('WordPress Version', 'teeqscraper'); ?></strong></td>
                        <td><?php echo esc_html(get_bloginfo('version')); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php _e('PHP Version', 'teeqscraper'); ?></strong></td>
                        <td><?php echo esc_html(PHP_VERSION); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php _e('WP-Cron Status', 'teeqscraper'); ?></strong></td>
                        <td>
                            <?php if (defined('DISABLE_WP_CRON') && constant('DISABLE_WP_CRON')): ?>
                                <span class="status-indicator status-error"><?php _e('Disabled', 'teeqscraper'); ?></span>
                            <?php else: ?>
                                <span class="status-indicator status-active"><?php _e('Enabled', 'teeqscraper'); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong><?php _e('Database Version', 'teeqscraper'); ?></strong></td>
                        <td><?php echo esc_html(get_option('teeqscraper_db_version', 'Unknown')); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Test scheduler
    $('#test-scheduler').on('click', function() {
        var button = $(this);
        button.text('<?php echo esc_js(__('Testing...', 'teeqscraper')); ?>').prop('disabled', true);
        
        $.post(teeqscraper_ajax.ajax_url, {
            action: 'teeqscraper_test_scheduler',
            nonce: teeqscraper_ajax.nonce
        }, function(response) {
            button.text('<?php echo esc_js(__('Test Scheduler', 'teeqscraper')); ?>').prop('disabled', false);
            
            var resultsHtml = '<ul>';
            response.data.messages.forEach(function(message) {
                resultsHtml += '<li>' + message + '</li>';
            });
            resultsHtml += '</ul>';
            
            $('#test-results').removeClass('notice-error notice-success')
                .addClass(response.success ? 'notice-success' : 'notice-error')
                .show();
            $('#test-results-content').html(resultsHtml);
        }).fail(function() {
            button.text('<?php echo esc_js(__('Test Scheduler', 'teeqscraper')); ?>').prop('disabled', false);
            alert('<?php echo esc_js(__('An error occurred while testing the scheduler', 'teeqscraper')); ?>');
        });
    });
    
    // Force reschedule
    $('#force-reschedule').on('click', function() {
        if (!confirm('<?php echo esc_js(__('This will clear and reschedule all cron events. Continue?', 'teeqscraper')); ?>')) {
            return;
        }
        
        var button = $(this);
        button.text('<?php echo esc_js(__('Rescheduling...', 'teeqscraper')); ?>').prop('disabled', true);
        
        $.post(teeqscraper_ajax.ajax_url, {
            action: 'teeqscraper_force_reschedule',
            nonce: teeqscraper_ajax.nonce
        }, function(response) {
            button.text('<?php echo esc_js(__('Force Reschedule', 'teeqscraper')); ?>').prop('disabled', false);
            
            if (response.success) {
                $('#test-results').removeClass('notice-error').addClass('notice-success').show();
                $('#test-results-content').html('<p>' + response.data.message + '</p>');
                
                // Auto-refresh scheduler test after reschedule
                setTimeout(function() {
                    $('#test-scheduler').click();
                }, 1000);
            } else {
                $('#test-results').removeClass('notice-success').addClass('notice-error').show();
                $('#test-results-content').html('<p>' + response.data.message + '</p>');
            }
        }).fail(function() {
            button.text('<?php echo esc_js(__('Force Reschedule', 'teeqscraper')); ?>').prop('disabled', false);
            alert('<?php echo esc_js(__('An error occurred while rescheduling', 'teeqscraper')); ?>');
        });
    });
    
    // Force run cron
    $('#force-run-cron').on('click', function() {
        if (!confirm('<?php echo esc_js(__('This will manually execute all scheduled cron jobs. Continue?', 'teeqscraper')); ?>')) {
            return;
        }
        
        var button = $(this);
        button.text('<?php echo esc_js(__('Running...', 'teeqscraper')); ?>').prop('disabled', true);
        
        $.post(teeqscraper_ajax.ajax_url, {
            action: 'teeqscraper_force_run_cron',
            nonce: teeqscraper_ajax.nonce
        }, function(response) {
            button.text('<?php echo esc_js(__('Force Run Cron', 'teeqscraper')); ?>').prop('disabled', false);
            
            if (response.success) {
                var resultsHtml = '<h4><?php echo esc_js(__('Cron Execution Results', 'teeqscraper')); ?></h4><ul>';
                response.data.results.messages.forEach(function(message) {
                    resultsHtml += '<li>' + message + '</li>';
                });
                resultsHtml += '</ul>';
                
                $('#test-results').removeClass('notice-error').addClass('notice-success').show();
                $('#test-results-content').html(resultsHtml);
                
                // Auto-refresh page after successful execution
                setTimeout(function() {
                    location.reload();
                }, 2000);
            } else {
                $('#test-results').removeClass('notice-success').addClass('notice-error').show();
                $('#test-results-content').html('<p>' + response.data.message + '</p>');
            }
        }).fail(function() {
            button.text('<?php echo esc_js(__('Force Run Cron', 'teeqscraper')); ?>').prop('disabled', false);
            alert('<?php echo esc_js(__('An error occurred while running cron jobs', 'teeqscraper')); ?>');
        });
    });
    
    // Run monitoring now
    $('#run-monitoring-now').on('click', function() {
        var button = $(this);
        button.text('<?php echo esc_js(__('Running...', 'teeqscraper')); ?>').prop('disabled', true);
        
        $.post(teeqscraper_ajax.ajax_url, {
            action: 'teeqscraper_run_monitoring',
            nonce: teeqscraper_ajax.nonce
        }, function(response) {
            button.text('<?php echo esc_js(__('Run Monitoring Now', 'teeqscraper')); ?>').prop('disabled', false);
            
            if (response.success) {
                alert(response.data.message);
                location.reload();
            } else {
                alert(response.data.message);
            }
        }).fail(function() {
            button.text('<?php echo esc_js(__('Run Monitoring Now', 'teeqscraper')); ?>').prop('disabled', false);
            alert('<?php echo esc_js(__('An error occurred while running monitoring', 'teeqscraper')); ?>');
        });
    });
});
</script>
