<?php
/**
 * Auto Posting settings view
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php _e('Auto Posting Settings', 'teeqscraper'); ?></h1>
    
    <?php if (isset($_GET['message'])): ?>
        <div class="notice notice-<?php echo $_GET['message'] === 'success' ? 'success' : 'error'; ?> is-dismissible">
            <p><?php echo esc_html(urldecode($_GET['text'])); ?></p>
        </div>
    <?php endif; ?>
    
    <div class="teeqscraper-auto-posting-grid">
        <!-- Auto Posting Settings -->
        <div class="teeqscraper-settings-section">
            <h2><?php _e('Auto Posting Configuration', 'teeqscraper'); ?></h2>
            
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('teeqscraper_save_auto_posting'); ?>
                <input type="hidden" name="action" value="teeqscraper_save_auto_posting">
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Enable Auto Posting', 'teeqscraper'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="auto_post_enabled" value="1" <?php checked(get_option('teeqscraper_auto_post_enabled', 'no'), 'yes'); ?>>
                                <?php _e('Automatically create posts from discovered URLs', 'teeqscraper'); ?>
                            </label>
                            <p class="description"><?php _e('When enabled, new URLs will be automatically converted to WordPress posts', 'teeqscraper'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Posting Interval', 'teeqscraper'); ?></th>
                        <td>
                            <select name="auto_post_interval">
                                <?php foreach ($available_intervals as $interval => $label): ?>
                                    <option value="<?php echo esc_attr($interval); ?>" <?php selected(get_option('teeqscraper_auto_post_interval', 'hourly'), $interval); ?>>
                                        <?php echo esc_html($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description"><?php _e('How often to check for new URLs to post', 'teeqscraper'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Batch Size', 'teeqscraper'); ?></th>
                        <td>
                            <input type="number" name="auto_post_batch_size" value="<?php echo esc_attr(get_option('teeqscraper_auto_post_batch_size', 5)); ?>" min="1" max="50" class="small-text">
                            <p class="description"><?php _e('Maximum number of posts to create per run', 'teeqscraper'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Max Posts Per Domain', 'teeqscraper'); ?></th>
                        <td>
                            <input type="number" name="auto_post_max_per_domain" value="<?php echo esc_attr(get_option('teeqscraper_auto_post_max_per_domain', 2)); ?>" min="1" max="10" class="small-text">
                            <p class="description"><?php _e('Maximum posts to create per domain per run', 'teeqscraper'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <h3><?php _e('OpenAI Integration', 'teeqscraper'); ?></h3>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Enable OpenAI', 'teeqscraper'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="openai_enabled" value="1" <?php checked(get_option('teeqscraper_openai_enabled', 'no'), 'yes'); ?>>
                                <?php _e('Use OpenAI to generate content and titles', 'teeqscraper'); ?>
                            </label>
                            <p class="description"><?php _e('Enable AI-powered content generation for better quality posts', 'teeqscraper'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('OpenAI API Key', 'teeqscraper'); ?></th>
                        <td>
                            <input type="password" name="openai_api_key" value="<?php echo esc_attr(get_option('teeqscraper_openai_api_key')); ?>" class="regular-text">
                            <button type="button" id="test-openai" class="button button-secondary"><?php _e('Test Connection', 'teeqscraper'); ?></button>
                            <p class="description">
                                <?php printf(__('Get your API key from %s', 'teeqscraper'), '<a href="https://platform.openai.com/api-keys" target="_blank">OpenAI Platform</a>'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('OpenAI Model', 'teeqscraper'); ?></th>
                        <td>
                            <select name="openai_model">
                                <option value="gpt-3.5-turbo" <?php selected(get_option('teeqscraper_openai_model', 'gpt-3.5-turbo'), 'gpt-3.5-turbo'); ?>>GPT-3.5 Turbo</option>
                                <option value="gpt-4" <?php selected(get_option('teeqscraper_openai_model'), 'gpt-4'); ?>>GPT-4</option>
                                <option value="gpt-4-turbo-preview" <?php selected(get_option('teeqscraper_openai_model'), 'gpt-4-turbo-preview'); ?>>GPT-4 Turbo</option>
                            </select>
                            <p class="description"><?php _e('Choose the OpenAI model to use for content generation', 'teeqscraper'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Generate Title', 'teeqscraper'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="openai_generate_title" value="1" <?php checked(get_option('teeqscraper_openai_generate_title', 'yes'), 'yes'); ?>>
                                <?php _e('Generate new titles using AI', 'teeqscraper'); ?>
                            </label>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Generate Content', 'teeqscraper'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="openai_generate_content" value="1" <?php checked(get_option('teeqscraper_openai_generate_content', 'yes'), 'yes'); ?>>
                                <?php _e('Generate new content using AI', 'teeqscraper'); ?>
                            </label>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Content Style', 'teeqscraper'); ?></th>
                        <td>
                            <select name="openai_content_style">
                                <option value="rewrite" <?php selected(get_option('teeqscraper_openai_content_style', 'rewrite'), 'rewrite'); ?>><?php _e('Rewrite Original', 'teeqscraper'); ?></option>
                                <option value="summarize" <?php selected(get_option('teeqscraper_openai_content_style'), 'summarize'); ?>><?php _e('Summarize', 'teeqscraper'); ?></option>
                                <option value="expand" <?php selected(get_option('teeqscraper_openai_content_style'), 'expand'); ?>><?php _e('Expand Content', 'teeqscraper'); ?></option>
                            </select>
                            <p class="description"><?php _e('How AI should process the original content', 'teeqscraper'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <h3><?php _e('Basic Content Settings', 'teeqscraper'); ?></h3>
                <p class="description"><?php _e('These settings apply when OpenAI is disabled or as fallback options', 'teeqscraper'); ?></p>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Title Prefix', 'teeqscraper'); ?></th>
                        <td>
                            <input type="text" name="auto_post_title_prefix" value="<?php echo esc_attr(get_option('teeqscraper_auto_post_title_prefix')); ?>" class="regular-text">
                            <p class="description"><?php _e('Text to add before the original title', 'teeqscraper'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Content Prefix', 'teeqscraper'); ?></th>
                        <td>
                            <textarea name="auto_post_content_prefix" rows="3" class="large-text"><?php echo esc_textarea(get_option('teeqscraper_auto_post_content_prefix')); ?></textarea>
                            <p class="description"><?php _e('Text to add at the beginning of the post content', 'teeqscraper'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Content Suffix', 'teeqscraper'); ?></th>
                        <td>
                            <textarea name="auto_post_content_suffix" rows="3" class="large-text"><?php echo esc_textarea(get_option('teeqscraper_auto_post_content_suffix')); ?></textarea>
                            <p class="description"><?php _e('Text to add at the end of the post content', 'teeqscraper'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <input type="submit" name="submit" class="button-primary" value="<?php esc_attr_e('Save Auto Posting Settings', 'teeqscraper'); ?>">
                </p>
            </form>
        </div>
        
        <!-- System Status -->
        <div class="teeqscraper-settings-section">
            <h2><?php _e('Auto Posting Status', 'teeqscraper'); ?></h2>
            
            <div class="teeqscraper-status-grid">
                <div class="status-item">
                    <h4><?php _e('Auto Posting', 'teeqscraper'); ?></h4>
                    <p class="status-indicator status-<?php echo $auto_posting_status['enabled'] ? 'active' : 'inactive'; ?>">
                        <?php echo $auto_posting_status['enabled'] ? __('Active', 'teeqscraper') : __('Inactive', 'teeqscraper'); ?>
                    </p>
                    <?php if ($auto_posting_status['next_run']): ?>
                        <p><small><?php printf(__('Next run: %s', 'teeqscraper'), $auto_posting_status['next_run_formatted']); ?></small></p>
                    <?php endif; ?>
                </div>
                
                <div class="status-item">
                    <h4><?php _e('OpenAI Status', 'teeqscraper'); ?></h4>
                    <p class="status-indicator status-<?php echo get_option('teeqscraper_openai_enabled', 'no') === 'yes' ? 'active' : 'inactive'; ?>">
                        <?php echo get_option('teeqscraper_openai_enabled', 'no') === 'yes' ? __('Enabled', 'teeqscraper') : __('Disabled', 'teeqscraper'); ?>
                    </p>
                </div>
            </div>
            
            <div class="teeqscraper-actions">
                <button type="button" class="button button-primary" id="run-auto-posting"><?php _e('Run Auto Posting Now', 'teeqscraper'); ?></button>
                <button type="button" class="button button-secondary" id="test-ajax-connection"><?php _e('Test AJAX Connection', 'teeqscraper'); ?></button>
                <button type="button" class="button button-secondary" id="debug-auto-posting"><?php _e('Debug Domain Config', 'teeqscraper'); ?></button>
            </div>
            
            <!-- Statistics -->
            <h3><?php _e('Auto Posting Statistics', 'teeqscraper'); ?></h3>
            
            <?php
            global $wpdb;
            $urls_table = $wpdb->prefix . 'teeqscraper_urls';
            
            $auto_post_stats = array(
                'pending' => $wpdb->get_var("SELECT COUNT(*) FROM $urls_table WHERE auto_post_status = 'pending'"),
                'posted' => $wpdb->get_var("SELECT COUNT(*) FROM $urls_table WHERE auto_post_status = 'posted'"),
                'failed' => $wpdb->get_var("SELECT COUNT(*) FROM $urls_table WHERE auto_post_status = 'failed'"),
                'today' => $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM $urls_table WHERE auto_post_status = 'posted' AND DATE(processed_at) = %s",
                    current_time('Y-m-d')
                ))
            );
            ?>
            
            <div class="teeqscraper-stats-grid">
                <div class="stat-item">
                    <h3><?php echo esc_html($auto_post_stats['pending']); ?></h3>
                    <p><?php _e('Pending URLs', 'teeqscraper'); ?></p>
                </div>
                <div class="stat-item">
                    <h3><?php echo esc_html($auto_post_stats['posted']); ?></h3>
                    <p><?php _e('Posted URLs', 'teeqscraper'); ?></p>
                </div>
                <div class="stat-item">
                    <h3><?php echo esc_html($auto_post_stats['failed']); ?></h3>
                    <p><?php _e('Failed URLs', 'teeqscraper'); ?></p>
                </div>
                <div class="stat-item">
                    <h3><?php echo esc_html($auto_post_stats['today']); ?></h3>
                    <p><?php _e('Posted Today', 'teeqscraper'); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <div id="test-results" class="notice" style="display: none;">
        <h4><?php _e('Test Results', 'teeqscraper'); ?></h4>
        <div id="test-results-content"></div>
    </div>
</div>

<style>
.teeqscraper-auto-posting-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
    margin-top: 20px;
}

@media (max-width: 1024px) {
    .teeqscraper-auto-posting-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Test OpenAI connection
    $('#test-openai').on('click', function() {
        var button = $(this);
        var apiKey = $('input[name="openai_api_key"]').val();
        var model = $('select[name="openai_model"]').val();
        
        if (!apiKey) {
            alert('<?php echo esc_js(__('Please enter an API key first', 'teeqscraper')); ?>');
            return;
        }
        
        button.text('<?php echo esc_js(__('Testing...', 'teeqscraper')); ?>').prop('disabled', true);
        
        $.post(teeqscraper_ajax.ajax_url, {
            action: 'teeqscraper_test_openai',
            nonce: teeqscraper_ajax.nonce,
            api_key: apiKey,
            model: model
        }, function(response) {
            button.text('<?php echo esc_js(__('Test Connection', 'teeqscraper')); ?>').prop('disabled', false);
            
            if (response.success) {
                $('#test-results').removeClass('notice-error').addClass('notice-success').show();
                $('#test-results-content').html('<p>' + response.data.message + '</p><p><strong>AI Response:</strong> ' + response.data.response + '</p>');
            } else {
                $('#test-results').removeClass('notice-success').addClass('notice-error').show();
                $('#test-results-content').html('<p>' + response.data.message + '</p>');
            }
        }).fail(function() {
            button.text('<?php echo esc_js(__('Test Connection', 'teeqscraper')); ?>').prop('disabled', false);
            alert('<?php echo esc_js(__('An error occurred while testing the connection', 'teeqscraper')); ?>');
        });
    });
    
    // Test AJAX connection
    $('#test-ajax-connection').on('click', function() {
        var button = $(this);
        button.text('<?php echo esc_js(__('Testing...', 'teeqscraper')); ?>').prop('disabled', true);
        
        $.post(teeqscraper_ajax.ajax_url, {
            action: 'teeqscraper_test_ajax',
            nonce: teeqscraper_ajax.nonce
        }, function(response) {
            button.text('<?php echo esc_js(__('Test AJAX Connection', 'teeqscraper')); ?>').prop('disabled', false);
            
            if (response.success) {
                alert('AJAX Test Success: ' + response.data.message);
            } else {
                alert('AJAX Test Failed: ' + (response.data ? response.data.message : 'Unknown error'));
            }
        }).fail(function(xhr, status, error) {
            button.text('<?php echo esc_js(__('Test AJAX Connection', 'teeqscraper')); ?>').prop('disabled', false);
            alert('AJAX Request Failed: ' + error + ' (Status: ' + xhr.status + ')');
        });
    });
    
    // Debug auto-posting configuration
    $('#debug-auto-posting').on('click', function() {
        var button = $(this);
        button.text('<?php echo esc_js(__('Checking...', 'teeqscraper')); ?>').prop('disabled', true);
        
        $.post(teeqscraper_ajax.ajax_url, {
            action: 'teeqscraper_debug_auto_posting',
            nonce: teeqscraper_ajax.nonce
        }, function(response) {
            button.text('<?php echo esc_js(__('Debug Domain Config', 'teeqscraper')); ?>').prop('disabled', false);
            
            if (response.success) {
                var debug_info = response.data.debug_info;
                var details = '<h4>Domain Configuration Details:</h4>';
                details += '<p><strong>Total Domains:</strong> ' + debug_info.total_domains + '</p>';
                details += '<p><strong>Active Domains:</strong> ' + debug_info.active_domains + '</p>';
                details += '<p><strong>Auto-posting Enabled:</strong> ' + debug_info.auto_post_enabled_domains + '</p>';
                
                if (debug_info.domains && debug_info.domains.length > 0) {
                    details += '<h5>Domain Details:</h5><ul>';
                    debug_info.domains.forEach(function(domain) {
                        details += '<li><strong>' + domain.domain + '</strong> - Status: ' + domain.status + ', Auto-posting: ' + domain.auto_post_enabled + '</li>';
                    });
                    details += '</ul>';
                }
                
                if (debug_info.auto_post_enabled_domains === 0) {
                    details += '<p style="color: #d63638;"><strong>Issue:</strong> No domains have auto-posting enabled. Go to TeeqScraper → Domains and edit your domains to enable auto-posting.</p>';
                }
                
                $('#test-results').removeClass('notice-error').addClass('notice-success').show();
                $('#test-results-content').html('<p>' + response.data.message + '</p>' + details);
            } else {
                $('#test-results').removeClass('notice-success').addClass('notice-error').show();
                $('#test-results-content').html('<p>' + response.data.message + '</p>');
            }
        }).fail(function(xhr, status, error) {
            button.text('<?php echo esc_js(__('Debug Domain Config', 'teeqscraper')); ?>').prop('disabled', false);
            alert('Debug Request Failed: ' + error + ' (Status: ' + xhr.status + ')');
        });
    });
    
    // Run auto posting manually
    $('#run-auto-posting').on('click', function() {
        var button = $(this);
        button.text('<?php echo esc_js(__('Running...', 'teeqscraper')); ?>').prop('disabled', true);
        
        $.post(teeqscraper_ajax.ajax_url, {
            action: 'teeqscraper_run_auto_posting',
            nonce: teeqscraper_ajax.nonce
        }, function(response) {
            button.text('<?php echo esc_js(__('Run Auto Posting Now', 'teeqscraper')); ?>').prop('disabled', false);
            
            if (response.success) {
                alert(response.data.message);
                location.reload();
            } else {
                alert(response.data.message);
            }
        }).fail(function() {
            button.text('<?php echo esc_js(__('Run Auto Posting Now', 'teeqscraper')); ?>').prop('disabled', false);
            alert('<?php echo esc_js(__('An error occurred while running auto posting', 'teeqscraper')); ?>');
        });
    });
});
</script>
