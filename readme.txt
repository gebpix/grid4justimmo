=== Grid for JustImmo ===
Contributors: pluginbro
Tags: real estate, justimmo, grid, filter, listings
Requires at least: 5.0
Tested up to: 6.4
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
 
Display real estate properties from JustImmo API in a responsive grid layout with advanced filtering options.
 
== Description ==
 
Grid View for JustImmo is a powerful WordPress plugin that seamlessly integrates with the JustImmo API to display real estate properties in an attractive, responsive grid layout. Perfect for real estate agencies, property developers, and real estate websites.
 
= Key Features =
 
* **Responsive Grid Layout**: Properties are displayed in a clean, mobile-friendly grid
* **Advanced Filtering**: Filter by price, area, rooms, marketing type, and location
* **JustImmo API Integration**: Direct connection to JustImmo's comprehensive property database
* **Customizable Colors**: Match your website's design with customizable color schemes
* **Property Detail Pages**: Dedicated detail pages for each property with full information
* **Caching System**: Built-in caching for optimal performance
* **Easy Setup**: Simple configuration through WordPress admin panel
 
= Shortcode Usage =
 
Use the `[justimmo_grid]` shortcode to display properties anywhere on your site:
 
* `[justimmo_grid]` - Display all properties with default settings
* `[justimmo_grid limit="12"]` - Limit the number of properties shown
* `[justimmo_grid columns="4"]` - Set the number of columns (1-4)
* `[justimmo_grid thumbnail_size="large"]` - Set image size (small, medium, large)
 
= Filter Options =
 
The plugin includes a comprehensive filter system allowing visitors to search by:
 
* Price range (customizable maximum)
* Living area in square meters
* Number of rooms
* Marketing type (rent/sale)
* Postal code/region
 
= Customization =
 
* Customize primary and secondary colors
* Adjust slider colors and text colors
* Set maximum values for price, area, and room filters
* Configure cache duration for optimal performance
* Limit maximum search results
 
= Requirements =
 
* JustImmo API credentials (username and password)
* PHP 7.4 or higher
* WordPress 5.0 or higher
 
== Installation ==
 
1. Upload the plugin files to the `/wp-content/plugins/justimmo-grid-view` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Navigate to Settings > JustImmo Grid View to configure the plugin.
4. Enter your JustImmo API credentials (username and password).
5. Configure your preferred settings (colors, maximum values, cache duration).
6. Test the API connection using the "Test API Connection" button.
7. Use the `[justimmo_grid]` shortcode on any page or post to display properties.
 
== Frequently Asked Questions ==
 
= Do I need JustImmo API credentials? =
 
Yes, you need valid JustImmo API credentials (username and password) to use this plugin. Contact JustImmo to obtain your API access.
 
= Can I customize the appearance? =
 
Absolutely! The plugin provides extensive customization options including colors, maximum filter values, and grid layout settings through the WordPress admin panel.
 
= How does caching work? =
 
The plugin includes a built-in caching system that stores API responses for a configurable duration (default: 1 hour). This improves performance and reduces API calls.
 
= Can I limit the number of search results? =
 
Yes, you can set a maximum number of properties to display after filtering. Set to 0 to show all results.
 
= Is the plugin responsive? =
 
Yes, the plugin is fully responsive and works perfectly on desktop, tablet, and mobile devices.
 
= Can I translate the plugin? =
 
The plugin is translation-ready with the text domain 'justimmo-grid-view'. Translation files can be added to the /languages directory.
 
== Screenshots ==
 
1. Plugin settings page in WordPress admin - Configure API credentials, filter settings, and color customization
2. Frontend property grid view - Responsive property listings with advanced filtering options including price, area, and rooms
3. Mobile responsive design - Optimized display for all screen sizes with touch-friendly filters and property cards
 
== Changelog ==
 
= 1.0.0 =
* Initial release
* JustImmo API integration
* Responsive grid layout
* Advanced filtering system
* Property detail pages
* Customizable colors and settings
* Caching system
* Admin configuration panel
 
== Upgrade Notice ==
 
= 1.0.0 =
Initial release of JustImmo Grid View plugin.
 
== Third-party Services ==
 
This plugin connects to the JustImmo API service to retrieve property data:
 
* **Service**: JustImmo API
* **Purpose**: Retrieve real estate property listings
* **Data transmitted**: API credentials, filter parameters
* **Privacy**: No personal user data is transmitted to JustImmo
* **Terms of Service**: https://www.justimmo.at/
* **Privacy Policy**: https://www.justimmo.at/datenschutz
 
The plugin only transmits the necessary API credentials and search parameters to retrieve property listings. No personal information about your website visitors is shared with JustImmo.