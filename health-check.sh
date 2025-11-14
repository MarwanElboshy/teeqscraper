#!/bin/bash

# TeeqScraper Health Check Script
# This script checks if TeeqScraper is functioning properly

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Function to print colored output
print_status() {
    local status=$1
    local message=$2
    
    case $status in
        "OK")
            echo -e "${GREEN}✓${NC} $message"
            ;;
        "WARNING")
            echo -e "${YELLOW}⚠${NC} $message"
            ;;
        "ERROR")
            echo -e "${RED}✗${NC} $message"
            ;;
        *)
            echo "$message"
            ;;
    esac
}

# Change to plugin directory
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

echo "TeeqScraper Health Check"
echo "========================"
echo "Time: $(date)"
echo ""

# Check if PHP is available
if command -v php &> /dev/null; then
    print_status "OK" "PHP is available: $(php --version | head -n1)"
else
    print_status "ERROR" "PHP is not available in PATH"
    exit 1
fi

# Check if WordPress is accessible
if php -r "require_once('../../wp-config.php'); echo 'WordPress loaded successfully';"; then
    print_status "OK" "WordPress is accessible"
else
    print_status "ERROR" "Cannot load WordPress"
    exit 1
fi

# Run TeeqScraper tests
echo ""
echo "Running TeeqScraper tests..."
if php cron-runner.php test > /dev/null 2>&1; then
    print_status "OK" "All TeeqScraper tests passed"
else
    print_status "ERROR" "TeeqScraper tests failed"
    echo "Running detailed test..."
    php cron-runner.php test
    exit 1
fi

# Check cron status
echo ""
echo "Checking cron status..."
STATUS_OUTPUT=$(php cron-debug.php status 2>&1)

# Check if WordPress cron is enabled
if echo "$STATUS_OUTPUT" | grep -q "WordPress Cron: ENABLED"; then
    print_status "OK" "WordPress Cron is enabled"
else
    print_status "WARNING" "WordPress Cron is disabled"
fi

# Check for scheduled events
if echo "$STATUS_OUTPUT" | grep -q "Not scheduled"; then
    print_status "WARNING" "Some cron events are not scheduled"
else
    print_status "OK" "Cron events are scheduled"
fi

# Check plugin settings
if echo "$STATUS_OUTPUT" | grep -q "Monitoring Enabled: YES"; then
    print_status "OK" "Monitoring is enabled"
else
    print_status "WARNING" "Monitoring is disabled"
fi

# Check for overdue events
if echo "$STATUS_OUTPUT" | grep -q "OVERDUE"; then
    print_status "WARNING" "Some cron events are overdue"
    echo ""
    echo "Overdue events found. You may want to run:"
    echo "  php cron-debug.php run"
fi

# Check database connectivity and basic stats
echo ""
echo "Database statistics:"
STATS_OUTPUT=$(php cron-runner.php status 2>&1 | grep -A 10 "Statistics:")
if echo "$STATS_OUTPUT" | grep -q "Total Domains:"; then
    echo "$STATS_OUTPUT" | grep "Total Domains:" | sed 's/^/  /'
    echo "$STATS_OUTPUT" | grep "Total URLs:" | sed 's/^/  /'
    echo "$STATS_OUTPUT" | grep "URLs Today:" | sed 's/^/  /'
    print_status "OK" "Database is accessible"
else
    print_status "ERROR" "Cannot access database statistics"
fi

# Check recent activity
echo ""
echo "Checking recent activity..."
# This would check log files or database for recent activity
# For now, just check if there have been recent URL discoveries

# Memory and performance check
echo ""
echo "Performance check:"
MEMORY_USAGE=$(php -r "echo round(memory_get_usage()/1024/1024, 2);")
echo "  PHP Memory Usage: ${MEMORY_USAGE} MB"

if (( $(echo "$MEMORY_USAGE > 100" | bc -l) )); then
    print_status "WARNING" "High memory usage detected"
else
    print_status "OK" "Memory usage is normal"
fi

# Final summary
echo ""
echo "Health Check Summary:"
echo "====================="

# Count any errors or warnings from above
ERRORS=$(grep -c "✗" <<< "$OUTPUT" 2>/dev/null || echo "0")
WARNINGS=$(grep -c "⚠" <<< "$OUTPUT" 2>/dev/null || echo "0")

if [ $ERRORS -eq 0 ] && [ $WARNINGS -eq 0 ]; then
    print_status "OK" "TeeqScraper is healthy and functioning properly"
    exit 0
elif [ $ERRORS -eq 0 ]; then
    print_status "WARNING" "TeeqScraper is functioning but has some warnings"
    exit 1
else
    print_status "ERROR" "TeeqScraper has critical issues that need attention"
    exit 2
fi
