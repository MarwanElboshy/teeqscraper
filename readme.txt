=== TeeqScraper ===
Contributors: techteeq
Donate link: https://techteeq.com/donate
Tags: sitemap, monitoring, scraping, automation, seo, urls
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automated domain sitemap detection and URL monitoring plugin with AI-powered auto-posting capabilities.

== Description ==

TeeqScraper is a powerful WordPress plugin designed for automated domain monitoring and URL discovery. It provides comprehensive sitemap detection, intelligent URL monitoring, and AI-powered content generation capabilities.

= Key Features =

* **Automated Sitemap Detection**: Automatically detects and analyzes XML sitemaps from any domain
* **URL Monitoring**: Continuously monitors domains for new URLs and content changes
* **Smart Scheduling**: Flexible scheduling system with custom intervals (2 minutes to daily)
* **AI-Powered Auto-Posting**: Generate and publish content automatically using OpenAI GPT integration
* **Comprehensive Logging**: Detailed activity logs with filtering and search capabilities
* **Advanced Admin Interface**: Clean, intuitive dashboard with real-time monitoring
* **WordPress Cron Integration**: Reliable scheduling with manual execution options
* **Database Optimization**: Efficient database structure with automated cleanup
* **Developer Friendly**: Clean code architecture with extensive hooks and filters

= Perfect For =

* Content marketers monitoring competitor websites
* SEO professionals tracking new content opportunities
* Website administrators managing multiple domains
* Developers building automated content workflows
* Agencies providing monitoring services to clients

= AI Integration =

TeeqScraper includes optional OpenAI GPT integration for:
* Automatic content generation from discovered URLs
* AI-powered title and meta description creation
* Intelligent content categorization and tagging
* Customizable posting schedules and content filters

= Technical Requirements =

* WordPress 5.0 or higher
* PHP 7.4 or higher
* MySQL 5.6 or higher
* cURL support for HTTP requests
* WordPress Cron functionality

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/teeqscraper` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Use the TeeqScraper menu item to configure your settings
4. Add domains to monitor and configure your monitoring intervals
5. (Optional) Configure OpenAI API settings for auto-posting features

== Frequently Asked Questions ==

= Do I need an OpenAI API key? =

OpenAI integration is optional. The core monitoring and URL discovery features work without any external APIs. You only need an OpenAI API key if you want to use the AI-powered auto-posting features.

= How often does the plugin check for new URLs? =

You can configure monitoring intervals from every 2 minutes to daily. The actual frequency depends on your WordPress cron settings and server configuration.

= Will this affect my site's performance? =

TeeqScraper is designed to be lightweight and efficient. All monitoring tasks run in the background using WordPress cron, and the plugin includes built-in optimization features and cleanup routines.

= Can I monitor multiple domains? =

Yes! You can add unlimited domains to monitor. Each domain can have its own configuration including sitemap URLs, monitoring intervals, and auto-posting settings.

= Does it work with any sitemap format? =

TeeqScraper supports standard XML sitemaps, including sitemap index files and nested sitemaps. It automatically detects common sitemap locations and can handle custom sitemap URLs.

= Can I export the discovered URLs? =

Yes, all discovered URLs are stored in the WordPress database and can be viewed, filtered, and exported through the admin interface.

== Screenshots ==

1. Dashboard overview with monitoring status and statistics
2. Domain management interface with sitemap detection
3. URL monitoring results with filtering options
4. Auto-posting configuration with AI settings
5. Comprehensive logging and debugging tools
6. System status and cron management

== Changelog ==

= 1.0.0 =
* Initial release
* Core sitemap detection functionality
* URL monitoring and discovery
* WordPress cron integration
* Admin interface with AJAX functionality
* Database optimization and cleanup
* OpenAI GPT integration for auto-posting
* Comprehensive logging system
* Manual cron execution capabilities
* Force reschedule functionality
* Multi-domain support
* Flexible scheduling intervals
* Setup wizard and configuration helpers

== Upgrade Notice ==

= 1.0.0 =
Initial release of TeeqScraper. Fresh installation recommended.

== Privacy Policy ==

TeeqScraper does not collect, store, or transmit any personal data from your website visitors. The plugin only processes:

* Domain URLs that you configure for monitoring
* Sitemap data from external websites (publicly available)
* OpenAI API communications (only if you enable AI features)

All data is stored locally in your WordPress database. No information is sent to external servers except for:
* HTTP requests to fetch sitemaps from configured domains
* Optional OpenAI API requests (only when auto-posting is enabled)

== Support ==

For support, documentation, and updates, visit [TechTeeq.com](https://techteeq.com) or use the WordPress.org support forums.

== Contributing ==

TeeqScraper is open source! Contribute on [GitHub](https://github.com/techteeq/teeqscraper).
