# TeeqScraper Installation & Setup Guide

## Quick Start

TeeqScraper is designed to work out-of-the-box with minimal configuration:

1. **Activate the plugin** - Database tables and cron jobs are set up automatically
2. **Configure basic settings** - Go to TeeqScraper → Settings
3. **Add domains to monitor** - Go to TeeqScraper → Domains → Add New

That's it! The plugin will start monitoring your domains automatically.

## Basic Setup Steps

### 1. Configure Settings
Go to **TeeqScraper → Settings**:

- **Enable Monitoring**: Should be enabled by default
- **Monitoring Interval**: Choose how often to check for new URLs (hourly recommended)
- **Enable Cleanup**: Keeps database clean (recommended: enabled)
- **Cleanup After Days**: Remove old processed URLs (default: 30 days)

### 2. Add Domains
Go to **TeeqScraper → Domains** → **Add New Domain**:

- **Domain Name**: Enter domain to monitor (e.g., example.com)
- **Sitemap URLs**: Auto-detected or add manually
- **Status**: Set to "Active" to start monitoring
- **Auto-posting**: Enable for AI content generation (optional)

### 3. Optional: OpenAI Integration
For AI-powered auto-posting:

1. Get OpenAI API key from https://platform.openai.com/
2. Go to **TeeqScraper → Auto-Posting**
3. Enter API key and configure settings
4. Enable auto-posting for specific domains

## Automatic Features

When activated, TeeqScraper automatically:
- ✅ Creates database tables for domains, URLs, and logs
- ✅ Schedules monitoring, cleanup, and auto-posting tasks
- ✅ Sets up default monitoring intervals
- ✅ Begins monitoring active domains

## Advanced Configuration (Optional)

### System Cron Setup
For high-traffic sites or better reliability, you can use system cron instead of WordPress cron:

1. **Add to wp-config.php**:
   ```php
   define('DISABLE_WP_CRON', true);
   ```

2. **Set up system cron** (Linux/Mac):
   ```bash
   crontab -e
   # Add these lines:
   */30 * * * * cd /path/to/plugin && php cron-runner.php monitor
   0 2 * * * cd /path/to/plugin && php cron-runner.php cleanup
   ```

3. **Windows Task Scheduler**: Create scheduled tasks to run the cron-runner.php script

### Performance Optimization
For large sites monitoring many domains:
- Increase monitoring intervals (hourly instead of every few minutes)
- Adjust PHP memory limit if needed
- Monitor database size and adjust cleanup frequency

## Monitoring and Maintenance

### Built-in Tools
- **Settings Page**: System status and manual controls
- **Test Scheduler**: Verify cron functionality
- **Run Monitoring Now**: Manual monitoring execution
- **Force Reschedule**: Reset cron schedules

### Command Line Tools
For advanced users:
```bash
# Check status
php cron-runner.php status

# Run tasks manually
php cron-runner.php monitor
php cron-runner.php cleanup
php cron-runner.php autopost

# Test functionality
php cron-runner.php test
```

## Troubleshooting

### Common Issues

**Monitoring not working:**
1. Check domain status is "Active"
2. Verify sitemap URLs are correct
3. Use "Test Scheduler" button in settings
4. Try "Run Monitoring Now" to test manually

**Auto-posting not working:**
1. Verify OpenAI API key is correct
2. Check auto-posting is enabled for domains
3. Test OpenAI connection in Auto-Posting settings

**Performance issues:**
1. Reduce monitoring frequency
2. Check PHP memory and execution time limits
3. Consider system cron for better performance

### Getting Help
1. Check **TeeqScraper → Logs** for error messages
2. Use built-in test tools in Settings page
3. Run command line diagnostics if available
4. Contact support with specific error messages

## Support

The plugin includes comprehensive logging and diagnostic tools. Most issues can be resolved using the built-in troubleshooting features in the WordPress admin interface.
