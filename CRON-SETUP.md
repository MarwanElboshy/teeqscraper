# TeeqScraper Production Cron Setup

This directory contains several tools for debugging and managing TeeqScraper cron jobs in production.

## Cron Debug Tools

### 1. cron-debug.php
A comprehensive debugging script for checking cron status and running individual tasks.

**Usage:**
```bash
# Check current status
php cron-debug.php status

# Test functionality
php cron-debug.php test

# Force run all cron jobs
php cron-debug.php run

# Run individual tasks
php cron-debug.php monitor
php cron-debug.php cleanup
php cron-debug.php autopost

# Reschedule all events
php cron-debug.php schedule
```

### 2. cron-runner.php
A standalone cron runner that works independently of WordPress cron system.

**Usage:**
```bash
# Run all tasks
php cron-runner.php

# Run specific task
php cron-runner.php monitor
php cron-runner.php cleanup
php cron-runner.php autopost

# Check status
php cron-runner.php status

# Test functionality
php cron-runner.php test

# Verbose output
php cron-runner.php monitor --verbose
```

### 3. WP-CLI Commands (if WP-CLI is installed)
```bash
# Check status
wp teeqscraper status

# Run tasks
wp teeqscraper monitor
wp teeqscraper cleanup
wp teeqscraper autopost
wp teeqscraper run

# Test functionality
wp teeqscraper test

# Reschedule events
wp teeqscraper reschedule

# Force trigger WordPress cron
wp teeqscraper cron
```

## Production Setup

### System Cron Setup (Recommended)

For reliable production execution, set up system cron jobs instead of relying on WordPress cron:

1. **Open crontab:**
   ```bash
   crontab -e
   ```

2. **Add cron jobs:**
   ```bash
   # Run monitoring every 2 minutes
   */2 * * * * cd /path/to/wordpress/wp-content/plugins/teeqscraper && php cron-runner.php monitor >> /var/log/teeqscraper-monitor.log 2>&1

   # Run cleanup daily at 2 AM
   0 2 * * * cd /path/to/wordpress/wp-content/plugins/teeqscraper && php cron-runner.php cleanup >> /var/log/teeqscraper-cleanup.log 2>&1

   # Run auto-posting every hour
   0 * * * * cd /path/to/wordpress/wp-content/plugins/teeqscraper && php cron-runner.php autopost >> /var/log/teeqscraper-autopost.log 2>&1
   ```

3. **Windows Task Scheduler (Windows Server):**
   ```batch
   # Create batch files for each task
   echo cd /d "C:\path\to\wordpress\wp-content\plugins\teeqscraper" > monitor.bat
   echo C:\php\php.exe cron-runner.php monitor >> monitor.bat

   # Schedule using schtasks
   schtasks /create /tn "TeeqScraper Monitor" /tr "C:\path\to\monitor.bat" /sc minute /mo 2
   schtasks /create /tn "TeeqScraper Cleanup" /tr "C:\path\to\cleanup.bat" /sc daily /st 02:00
   ```

### WordPress Cron + Manual Triggers

If you prefer to keep WordPress cron enabled:

1. **Add to wp-config.php for more reliable cron:**
   ```php
   // Make WordPress cron more reliable
   define('ALTERNATE_WP_CRON', true);
   ```

2. **Set up external cron trigger:**
   ```bash
   # Trigger WordPress cron every minute
   * * * * * curl -s http://yoursite.com/wp-cron.php > /dev/null 2>&1
   ```

3. **Use manual triggers when needed:**
   ```bash
   # Force run overdue tasks
   php cron-debug.php run
   ```

## Monitoring and Logging

### Log Files
- WordPress logs: Check your WordPress debug log
- TeeqScraper logs: Available in WordPress admin -> TeeqScraper -> Logs
- System logs: Use the log files created by your cron jobs

### Monitoring Commands
```bash
# Check if cron jobs are running
php cron-runner.php status

# Test all functionality
php cron-runner.php test

# View last few log entries
tail -f /var/log/teeqscraper-monitor.log
```

### Health Checks
```bash
# Basic health check script
#!/bin/bash
cd /path/to/teeqscraper
php cron-runner.php test
if [ $? -eq 0 ]; then
    echo "TeeqScraper: OK"
else
    echo "TeeqScraper: FAILED"
    # Send alert email/notification
fi
```

## Troubleshooting

### Common Issues

1. **Cron jobs not running:**
   ```bash
   # Check WordPress cron status
   php cron-debug.php status
   
   # Force reschedule
   php cron-debug.php schedule
   ```

2. **Memory or timeout issues:**
   ```bash
   # Check PHP settings
   php -i | grep memory_limit
   php -i | grep max_execution_time
   ```

3. **Database issues:**
   ```bash
   # Test database connectivity
   php cron-runner.php test
   ```

4. **Permission issues:**
   ```bash
   # Check file permissions
   ls -la cron-runner.php
   
   # Check PHP executable
   which php
   php --version
   ```

### Debug Mode
For debugging, you can enable verbose output:
```bash
# Verbose monitoring
php cron-runner.php monitor --verbose

# Check detailed status
php cron-debug.php status
```

## Security Considerations

1. **File Permissions:**
   - Make sure cron scripts are not web-accessible
   - Set appropriate file permissions (644 for scripts, 755 for directories)

2. **Log Rotation:**
   - Set up log rotation for cron log files
   - Monitor disk space usage

3. **Error Handling:**
   - All scripts include proper error handling
   - Failed executions are logged
   - Use `|| echo "FAILED"` in cron entries for notification

## Performance Tips

1. **Optimize intervals:**
   - Don't run monitoring too frequently for large sites
   - Adjust cleanup frequency based on data volume

2. **Monitor resource usage:**
   - Check memory and CPU usage during cron execution
   - Adjust PHP memory limits if needed

3. **Database optimization:**
   - Regularly optimize database tables
   - Monitor slow queries

## Support

For issues with the cron system:

1. Run the test command: `php cron-runner.php test`
2. Check the status: `php cron-debug.php status`
3. Review logs in WordPress admin or system log files
4. Contact support with the output of the above commands
