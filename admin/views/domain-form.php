<?php
/**
 * Domain form view
 *
 * @package TeeqScraper
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

$is_edit = $domain && $domain->id;
$page_title = $is_edit ? __('Edit Domain', 'teeqscraper') : __('Add New Domain', 'teeqscraper');
?>

<div class="wrap">
    <h1><?php echo esc_html($page_title); ?></h1>
    
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="domain-form">
        <?php wp_nonce_field('teeqscraper_save_domain'); ?>
        <input type="hidden" name="action" value="teeqscraper_save_domain">
        <?php if ($is_edit): ?>
            <input type="hidden" name="domain_id" value="<?php echo esc_attr($domain->id); ?>">
        <?php endif; ?>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="domain"><?php _e('Domain', 'teeqscraper'); ?> <span class="required">*</span></label>
                </th>
                <td>
                    <input type="text" name="domain" id="domain" value="<?php echo esc_attr($domain->domain ?? ''); ?>" class="regular-text" required>
                    <p class="description"><?php _e('Enter the domain name (e.g., example.com or https://example.com)', 'teeqscraper'); ?></p>
                    <button type="button" id="detect-sitemap" class="button button-secondary"><?php _e('Auto-detect Sitemap', 'teeqscraper'); ?></button>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="sitemap_type"><?php _e('Sitemap Type', 'teeqscraper'); ?></label>
                </th>
                <td>
                    <select name="sitemap_type" id="sitemap_type">
                        <option value="auto" <?php selected($domain->sitemap_type ?? 'auto', 'auto'); ?>><?php _e('Auto-detect', 'teeqscraper'); ?></option>
                        <option value="custom_sitemap" <?php selected($domain->sitemap_type ?? '', 'custom_sitemap'); ?>><?php _e('Custom Sitemap URL', 'teeqscraper'); ?></option>
                        <option value="custom_urls" <?php selected($domain->sitemap_type ?? '', 'custom_urls'); ?>><?php _e('Custom URLs List', 'teeqscraper'); ?></option>
                    </select>
                    <p class="description"><?php _e('Choose how to get URLs for this domain', 'teeqscraper'); ?></p>
                </td>
            </tr>
            
            <tr id="sitemap-url-row" style="<?php echo ($domain->sitemap_type ?? 'auto') === 'custom_urls' ? 'display: none;' : ''; ?>">
                <th scope="row">
                    <label for="sitemap_url"><?php _e('Sitemap URL', 'teeqscraper'); ?></label>
                </th>
                <td>
                    <input type="url" name="sitemap_url" id="sitemap_url" value="<?php echo esc_attr($domain->sitemap_url ?? ''); ?>" class="regular-text">
                    <p class="description"><?php _e('Full URL to the sitemap (will be auto-detected if using auto-detect mode)', 'teeqscraper'); ?></p>
                </td>
            </tr>
            
            <tr id="custom-urls-row" style="<?php echo ($domain->sitemap_type ?? 'auto') !== 'custom_urls' ? 'display: none;' : ''; ?>">
                <th scope="row">
                    <label for="custom_urls"><?php _e('Custom URLs', 'teeqscraper'); ?></label>
                </th>
                <td>
                    <textarea name="custom_urls" id="custom_urls" rows="10" class="large-text code"><?php echo esc_textarea($domain->custom_urls ?? ''); ?></textarea>
                    <p class="description">
                        <?php _e('Enter one URL per line. Lines starting with # will be ignored.', 'teeqscraper'); ?><br>
                        <?php _e('Example:', 'teeqscraper'); ?><br>
                        <code>https://example.com/page1<br>https://example.com/page2<br># This is a comment</code>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="status"><?php _e('Status', 'teeqscraper'); ?></label>
                </th>
                <td>
                    <select name="status" id="status">
                        <option value="active" <?php selected($domain->status ?? 'active', 'active'); ?>><?php _e('Active', 'teeqscraper'); ?></option>
                        <option value="inactive" <?php selected($domain->status ?? '', 'inactive'); ?>><?php _e('Inactive', 'teeqscraper'); ?></option>
                    </select>
                    <p class="description"><?php _e('Only active domains will be monitored', 'teeqscraper'); ?></p>
                </td>
            </tr>
        </table>
        
        <h3><?php _e('Auto Posting Settings', 'teeqscraper'); ?></h3>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="auto_post_enabled"><?php _e('Enable Auto Posting', 'teeqscraper'); ?></label>
                </th>
                <td>
                    <label>
                        <input type="checkbox" name="auto_post_enabled" id="auto_post_enabled" value="1" <?php checked($domain->auto_post_enabled ?? 0, 1); ?>>
                        <?php _e('Automatically create posts from new URLs', 'teeqscraper'); ?>
                    </label>
                    <p class="description"><?php _e('When enabled, new URLs discovered for this domain will be automatically converted to WordPress posts', 'teeqscraper'); ?></p>
                </td>
            </tr>
            
            <tr class="auto-post-settings" style="<?php echo ($domain->auto_post_enabled ?? 0) ? '' : 'display: none;'; ?>">
                <th scope="row">
                    <label for="auto_post_type"><?php _e('Post Type', 'teeqscraper'); ?></label>
                </th>
                <td>
                    <select name="auto_post_type" id="auto_post_type">
                        <option value="post" <?php selected($domain->auto_post_type ?? 'post', 'post'); ?>><?php _e('Post', 'teeqscraper'); ?></option>
                        <option value="page" <?php selected($domain->auto_post_type ?? '', 'page'); ?>><?php _e('Page', 'teeqscraper'); ?></option>
                        <?php
                        $post_types = get_post_types(array('public' => true, '_builtin' => false), 'objects');
                        foreach ($post_types as $post_type):
                        ?>
                            <option value="<?php echo esc_attr($post_type->name); ?>" <?php selected($domain->auto_post_type ?? '', $post_type->name); ?>><?php echo esc_html($post_type->label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            
            <tr class="auto-post-settings" style="<?php echo ($domain->auto_post_enabled ?? 0) ? '' : 'display: none;'; ?>">
                <th scope="row">
                    <label for="auto_post_status"><?php _e('Post Status', 'teeqscraper'); ?></label>
                </th>
                <td>
                    <select name="auto_post_status" id="auto_post_status">
                        <option value="draft" <?php selected($domain->auto_post_status ?? 'draft', 'draft'); ?>><?php _e('Draft', 'teeqscraper'); ?></option>
                        <option value="publish" <?php selected($domain->auto_post_status ?? '', 'publish'); ?>><?php _e('Published', 'teeqscraper'); ?></option>
                        <option value="pending" <?php selected($domain->auto_post_status ?? '', 'pending'); ?>><?php _e('Pending Review', 'teeqscraper'); ?></option>
                    </select>
                </td>
            </tr>
            
            <tr class="auto-post-settings" style="<?php echo ($domain->auto_post_enabled ?? 0) ? '' : 'display: none;'; ?>">
                <th scope="row">
                    <label for="auto_post_author"><?php _e('Post Author', 'teeqscraper'); ?></label>
                </th>
                <td>
                    <select name="auto_post_author" id="auto_post_author">
                        <option value=""><?php _e('Current User', 'teeqscraper'); ?></option>
                        <?php
                        $authors = get_users(array('who' => 'authors'));
                        foreach ($authors as $author):
                        ?>
                            <option value="<?php echo esc_attr($author->ID); ?>" <?php selected($domain->auto_post_author ?? '', $author->ID); ?>><?php echo esc_html($author->display_name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            
            <tr class="auto-post-settings" style="<?php echo ($domain->auto_post_enabled ?? 0) ? '' : 'display: none;'; ?>">
                <th scope="row">
                    <label for="auto_post_categories"><?php _e('Categories', 'teeqscraper'); ?></label>
                </th>
                <td>
                    <?php
                    $categories = get_categories(array('hide_empty' => false));
                    $selected_categories = !empty($domain->auto_post_categories) ? explode(',', $domain->auto_post_categories) : array();
                    ?>
                    <div class="categorydiv">
                        <div class="tabs-panel">
                            <ul class="categorychecklist form-no-clear">
                                <?php foreach ($categories as $category): ?>
                                    <li>
                                        <label>
                                            <input type="checkbox" name="auto_post_categories[]" value="<?php echo esc_attr($category->term_id); ?>" <?php checked(in_array($category->term_id, $selected_categories)); ?>>
                                            <?php echo esc_html($category->name); ?>
                                        </label>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </td>
            </tr>
            
            <tr class="auto-post-settings" style="<?php echo ($domain->auto_post_enabled ?? 0) ? '' : 'display: none;'; ?>">
                <th scope="row">
                    <label for="auto_post_tags"><?php _e('Tags', 'teeqscraper'); ?></label>
                </th>
                <td>
                    <input type="text" name="auto_post_tags" id="auto_post_tags" value="<?php echo esc_attr($domain->auto_post_tags ?? ''); ?>" class="regular-text">
                    <p class="description"><?php _e('Comma-separated list of tags to add to auto-generated posts', 'teeqscraper'); ?></p>
                </td>
            </tr>
        </table>
        
        <div class="teeqscraper-form-actions">
            <p class="submit">
                <input type="submit" name="submit" id="submit" class="button-primary" value="<?php echo $is_edit ? esc_attr__('Update Domain', 'teeqscraper') : esc_attr__('Add Domain', 'teeqscraper'); ?>">
                <a href="<?php echo esc_url(admin_url('admin.php?page=teeqscraper')); ?>" class="button"><?php _e('Cancel', 'teeqscraper'); ?></a>
            </p>
            
            <?php if ($is_edit): ?>
                <button type="button" id="test-domain" class="button button-secondary" data-domain-id="<?php echo esc_attr($domain->id); ?>"><?php _e('Test Configuration', 'teeqscraper'); ?></button>
            <?php endif; ?>
        </div>
    </form>
    
    <div id="detection-results" class="notice" style="display: none;">
        <h4><?php _e('Auto-detection Results', 'teeqscraper'); ?></h4>
        <div id="detection-results-content"></div>
    </div>
    
    <div id="test-results" class="notice" style="display: none;">
        <h4><?php _e('Test Results', 'teeqscraper'); ?></h4>
        <div id="test-results-content"></div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Toggle form fields based on sitemap type
    $('#sitemap_type').on('change', function() {
        var type = $(this).val();
        
        if (type === 'custom_urls') {
            $('#sitemap-url-row').hide();
            $('#custom-urls-row').show();
        } else {
            $('#sitemap-url-row').show();
            $('#custom-urls-row').hide();
        }
    });
    
    // Toggle auto-posting settings visibility
    $('#auto_post_enabled').on('change', function() {
        if ($(this).is(':checked')) {
            $('.auto-post-settings').show();
        } else {
            $('.auto-post-settings').hide();
        }
    });
    
    // Auto-detect sitemap
    $('#detect-sitemap').on('click', function() {
        var domain = $('#domain').val();
        
        if (!domain) {
            alert('<?php echo esc_js(__('Please enter a domain first', 'teeqscraper')); ?>');
            return;
        }
        
        var button = $(this);
        button.text('<?php echo esc_js(__('Detecting...', 'teeqscraper')); ?>').prop('disabled', true);
        
        $.post(teeqscraper_ajax.ajax_url, {
            action: 'teeqscraper_detect_sitemap',
            nonce: teeqscraper_ajax.nonce,
            domain: domain
        }, function(response) {
            button.text('<?php echo esc_js(__('Auto-detect Sitemap', 'teeqscraper')); ?>').prop('disabled', false);
            
            if (response.success) {
                $('#sitemap_url').val(response.data.sitemap_url);
                $('#sitemap_type').val('auto');
                $('#sitemap-url-row').show();
                $('#custom-urls-row').hide();
                
                $('#detection-results').removeClass('notice-error').addClass('notice-success').show();
                $('#detection-results-content').html('<p>' + response.data.message + '</p><p><strong>Sitemap URL:</strong> ' + response.data.sitemap_url + '</p>');
            } else {
                $('#detection-results').removeClass('notice-success').addClass('notice-error').show();
                $('#detection-results-content').html('<p>' + response.data.message + '</p>');
            }
        }).fail(function() {
            button.text('<?php echo esc_js(__('Auto-detect Sitemap', 'teeqscraper')); ?>').prop('disabled', false);
            alert('<?php echo esc_js(__('An error occurred while detecting the sitemap', 'teeqscraper')); ?>');
        });
    });
});
</script>
