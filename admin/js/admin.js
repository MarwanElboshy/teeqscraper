/**
 * TeeqScraper Admin JavaScript
 */

(function($) {
    'use strict';
    
    var TeeqScraperAdmin = {
        
        init: function() {
            this.bindEvents();
            this.initTooltips();
        },
        
        bindEvents: function() {
            // Global run monitoring button
            $(document).on('click', '#run-monitoring', this.runMonitoring);
            
            // Test domain functionality
            $(document).on('click', '.test-domain, #test-domain', this.testDomain);
            
            // Auto-detect sitemap
            $(document).on('click', '#detect-sitemap', this.detectSitemap);
            
            // Test scheduler
            $(document).on('click', '#test-scheduler', this.testScheduler);
            
            // Clear logs
            $(document).on('click', '#clear-logs', this.clearLogs);
            
            // Form validations
            $(document).on('submit', '#domain-form', this.validateDomainForm);
            
            // Sitemap type change handler
            $(document).on('change', '#sitemap_type', this.handleSitemapTypeChange);
            
            // Bulk actions
            $(document).on('click', '#doaction, #doaction2', this.handleBulkActions);
            
            // Select all functionality
            $(document).on('change', '#cb-select-all-1', this.handleSelectAll);
            
            // Individual URL status updates
            $(document).on('click', '.update-status', this.updateUrlStatus);
        },
        
        initTooltips: function() {
            // Add tooltips to status badges and other elements
            $('.status-badge, .log-level').each(function() {
                var $this = $(this);
                if (!$this.attr('title')) {
                    var status = $this.text().toLowerCase();
                    var tooltips = {
                        'active': teeqscraper_ajax.strings.status_active || 'Domain is actively being monitored',
                        'inactive': teeqscraper_ajax.strings.status_inactive || 'Domain monitoring is disabled',
                        'pending': teeqscraper_ajax.strings.status_pending || 'URL discovered but not yet processed',
                        'processed': teeqscraper_ajax.strings.status_processed || 'URL has been processed',
                        'info': teeqscraper_ajax.strings.log_info || 'Informational message',
                        'warning': teeqscraper_ajax.strings.log_warning || 'Warning message',
                        'error': teeqscraper_ajax.strings.log_error || 'Error message'
                    };
                    if (tooltips[status]) {
                        $this.attr('title', tooltips[status]);
                    }
                }
            });
        },
        
        runMonitoring: function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var originalText = $button.text();
            
            $button.text(teeqscraper_ajax.strings.running_monitoring).prop('disabled', true);
            
            $.ajax({
                url: teeqscraper_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'teeqscraper_run_monitoring',
                    nonce: teeqscraper_ajax.nonce
                },
                success: function(response) {
                    $button.text(originalText).prop('disabled', false);
                    
                    if (response.success) {
                        TeeqScraperAdmin.showNotice('success', response.data.message);
                        // Refresh the page after a short delay
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    } else {
                        TeeqScraperAdmin.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    $button.text(originalText).prop('disabled', false);
                    TeeqScraperAdmin.showNotice('error', teeqscraper_ajax.strings.error);
                }
            });
        },
        
        testDomain: function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var domainId = $button.data('domain-id');
            var originalText = $button.text();
            
            if (!domainId) {
                alert('No domain ID specified');
                return;
            }
            
            $button.text(teeqscraper_ajax.strings.testing_domain).prop('disabled', true);
            
            $.ajax({
                url: teeqscraper_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'teeqscraper_test_domain',
                    nonce: teeqscraper_ajax.nonce,
                    domain_id: domainId
                },
                success: function(response) {
                    $button.text(originalText).prop('disabled', false);
                    
                    var $results = $('#test-results');
                    var $content = $('#test-results-content');
                    
                    if (response.success) {
                        var html = '<ul>';
                        response.data.messages.forEach(function(message) {
                            html += '<li>' + message + '</li>';
                        });
                        html += '</ul>';
                        
                        $results.removeClass('notice-error').addClass('notice-success').show();
                        $content.html(html);
                    } else {
                        $results.removeClass('notice-success').addClass('notice-error').show();
                        $content.html('<p>' + (response.data.message || 'Test failed') + '</p>');
                    }
                    
                    // Scroll to results
                    $('html, body').animate({
                        scrollTop: $results.offset().top - 100
                    }, 500);
                },
                error: function() {
                    $button.text(originalText).prop('disabled', false);
                    TeeqScraperAdmin.showNotice('error', teeqscraper_ajax.strings.error);
                }
            });
        },
        
        detectSitemap: function(e) {
            e.preventDefault();
            
            var domain = $('#domain').val().trim();
            if (!domain) {
                alert('Please enter a domain first');
                return;
            }
            
            var $button = $(this);
            var originalText = $button.text();
            
            $button.text(teeqscraper_ajax.strings.detecting_sitemap).prop('disabled', true);
            
            $.ajax({
                url: teeqscraper_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'teeqscraper_detect_sitemap',
                    nonce: teeqscraper_ajax.nonce,
                    domain: domain
                },
                success: function(response) {
                    $button.text(originalText).prop('disabled', false);
                    
                    var $results = $('#detection-results');
                    var $content = $('#detection-results-content');
                    
                    if (response.success) {
                        $('#sitemap_url').val(response.data.sitemap_url);
                        $('#sitemap_type').val('auto').trigger('change');
                        
                        $results.removeClass('notice-error').addClass('notice-success').show();
                        $content.html('<p>' + response.data.message + '</p><p><strong>Sitemap URL:</strong> ' + response.data.sitemap_url + '</p>');
                    } else {
                        $results.removeClass('notice-success').addClass('notice-error').show();
                        $content.html('<p>' + response.data.message + '</p>');
                    }
                    
                    // Scroll to results
                    $('html, body').animate({
                        scrollTop: $results.offset().top - 100
                    }, 500);
                },
                error: function() {
                    $button.text(originalText).prop('disabled', false);
                    TeeqScraperAdmin.showNotice('error', 'An error occurred while detecting the sitemap');
                }
            });
        },
        
        testScheduler: function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var originalText = $button.text();
            
            $button.text('Testing...').prop('disabled', true);
            
            $.ajax({
                url: teeqscraper_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'teeqscraper_test_scheduler',
                    nonce: teeqscraper_ajax.nonce
                },
                success: function(response) {
                    $button.text(originalText).prop('disabled', false);
                    
                    var $results = $('#test-results');
                    var $content = $('#test-results-content');
                    
                    var html = '<ul>';
                    if (response.data && response.data.messages) {
                        response.data.messages.forEach(function(message) {
                            html += '<li>' + message + '</li>';
                        });
                    }
                    html += '</ul>';
                    
                    $results.removeClass('notice-error notice-success')
                        .addClass(response.success ? 'notice-success' : 'notice-error')
                        .show();
                    $content.html(html);
                },
                error: function() {
                    $button.text(originalText).prop('disabled', false);
                    TeeqScraperAdmin.showNotice('error', 'An error occurred while testing the scheduler');
                }
            });
        },
        
        clearLogs: function(e) {
            e.preventDefault();
            
            if (!confirm('Are you sure you want to clear all logs?')) {
                return;
            }
            
            var $button = $(this);
            var originalText = $button.text();
            
            $button.text('Clearing...').prop('disabled', true);
            
            $.ajax({
                url: teeqscraper_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'teeqscraper_clear_logs',
                    nonce: teeqscraper_ajax.nonce
                },
                success: function(response) {
                    $button.text(originalText).prop('disabled', false);
                    
                    if (response.success) {
                        location.reload();
                    } else {
                        TeeqScraperAdmin.showNotice('error', response.data.message || 'Failed to clear logs');
                    }
                },
                error: function() {
                    $button.text(originalText).prop('disabled', false);
                    TeeqScraperAdmin.showNotice('error', 'An error occurred while clearing logs');
                }
            });
        },
        
        validateDomainForm: function(e) {
            var domain = $('#domain').val().trim();
            var sitemapType = $('#sitemap_type').val();
            
            if (!domain) {
                alert('Please enter a domain');
                e.preventDefault();
                return false;
            }
            
            if (sitemapType === 'custom_sitemap') {
                var sitemapUrl = $('#sitemap_url').val().trim();
                if (!sitemapUrl) {
                    alert('Please enter a sitemap URL or change the sitemap type');
                    e.preventDefault();
                    return false;
                }
            }
            
            if (sitemapType === 'custom_urls') {
                var customUrls = $('#custom_urls').val().trim();
                if (!customUrls) {
                    alert('Please enter custom URLs or change the sitemap type');
                    e.preventDefault();
                    return false;
                }
            }
            
            return true;
        },
        
        handleSitemapTypeChange: function() {
            var type = $(this).val();
            
            if (type === 'custom_urls') {
                $('#sitemap-url-row').hide();
                $('#custom-urls-row').show();
            } else {
                $('#sitemap-url-row').show();
                $('#custom-urls-row').hide();
            }
        },
        
        handleBulkActions: function(e) {
            e.preventDefault();
            
            var actionSelector = $(this).attr('id') === 'doaction' ? 
                '#bulk-action-selector-top' : '#bulk-action-selector-bottom';
            var action = $(actionSelector).val();
            
            if (!action) {
                alert('Please select an action');
                return;
            }
            
            var checkedBoxes = $('input[name="url_ids[]"]:checked');
            if (checkedBoxes.length === 0) {
                alert('Please select at least one URL');
                return;
            }
            
            if (!confirm('Are you sure you want to update the selected URLs?')) {
                return;
            }
            
            var urlIds = [];
            checkedBoxes.each(function() {
                urlIds.push($(this).val());
            });
            
            var newStatus = action === 'mark-processed' ? 'processed' : 'pending';
            
            TeeqScraperAdmin.updateMultipleUrlStatus(urlIds, newStatus);
        },
        
        handleSelectAll: function() {
            var checked = $(this).prop('checked');
            $('input[name="url_ids[]"]').prop('checked', checked);
        },
        
        updateUrlStatus: function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var urlId = $button.data('url-id');
            var status = $button.data('status');
            var originalText = $button.text();
            
            $button.text('Updating...').prop('disabled', true);
            
            $.ajax({
                url: teeqscraper_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'teeqscraper_update_url_status',
                    nonce: teeqscraper_ajax.nonce,
                    url_id: urlId,
                    status: status
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        $button.text(originalText).prop('disabled', false);
                        TeeqScraperAdmin.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    $button.text(originalText).prop('disabled', false);
                    TeeqScraperAdmin.showNotice('error', 'An error occurred');
                }
            });
        },
        
        updateMultipleUrlStatus: function(urlIds, status) {
            var completed = 0;
            var total = urlIds.length;
            
            TeeqScraperAdmin.showNotice('info', 'Updating ' + total + ' URLs...');
            
            urlIds.forEach(function(urlId) {
                $.ajax({
                    url: teeqscraper_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'teeqscraper_update_url_status',
                        nonce: teeqscraper_ajax.nonce,
                        url_id: urlId,
                        status: status
                    },
                    success: function() {
                        completed++;
                        if (completed === total) {
                            location.reload();
                        }
                    },
                    error: function() {
                        completed++;
                        if (completed === total) {
                            TeeqScraperAdmin.showNotice('warning', 'Some URLs could not be updated');
                            setTimeout(function() {
                                location.reload();
                            }, 2000);
                        }
                    }
                });
            });
        },
        
        showNotice: function(type, message) {
            var noticeClass = 'notice-' + type;
            var notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p>' + message + '</p></div>');
            
            $('.wrap h1').after(notice);
            
            // Auto-dismiss after 5 seconds
            setTimeout(function() {
                notice.fadeOut(function() {
                    notice.remove();
                });
            }, 5000);
        }
    };
    
    // Initialize when document is ready
    $(document).ready(function() {
        TeeqScraperAdmin.init();
    });
    
})(jQuery);
