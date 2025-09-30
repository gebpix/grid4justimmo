<?php
/**
 * Plugin Name: JustImmo Grid View
 * Plugin URI: https://wordpress.org/plugins/justimmo-grid-view/
 * Description: Display real estate properties from JustImmo API in a responsive grid layout with advanced filtering options. Perfect for real estate websites and property listings.
 * Version: 1.0.0
 * Author: Florian Schauer
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: justimmo-grid-view
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * Network: false
 *
 * JustImmo Grid View is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * any later version.
 *
 * JustImmo Grid View is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with JustImmo Grid View. If not, see https://www.gnu.org/licenses/gpl-2.0.html.
 */

// Prevent direct access to this file
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
if (!defined('JUSTIMMO_PLUGIN_URL')) {
    define('JUSTIMMO_PLUGIN_URL', plugin_dir_url(__FILE__));
}

if (!defined('JUSTIMMO_PLUGIN_PATH')) {
    define('JUSTIMMO_PLUGIN_PATH', plugin_dir_path(__FILE__));
}

define('JUSTIMMO_PLUGIN_VERSION', '1.0.0');

/**
 * Main class for the JustImmo Grid View Plugin
 * 
 * This class handles all plugin functionality including:
 * - JustImmo API integration
 * - Property grid display
 * - Filter system
 * - Admin settings
 * - Shortcode handling
 * 
 * @since 1.0.0
 */
class JustImmoGridView {
    
    /**
     * Constructor - Initialize plugin hooks and actions
     * 
     * Sets up all WordPress hooks, shortcodes, and plugin functionality
     * 
     * @since 1.0.0
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'admin_init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_action('wp_head', array($this, 'output_custom_css'));
        add_shortcode('justimmo_grid', array($this, 'shortcode_handler'));
        
        // Template handling for detail pages
        add_action('template_redirect', array($this, 'template_redirect'));
        add_filter('template_include', array($this, 'template_include'));
        
        // Plugin activation and deactivation
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Cron hooks for validation
        add_action('justimmo_validate_properties_activation', array($this, 'validate_all_properties'));
        add_action('justimmo_validate_properties_cache_refresh', array($this, 'validate_all_properties'));
        
        // Admin notices for validation results
        add_action('admin_notices', array($this, 'show_validation_notices'));
        
        // Test endpoint for validation
        add_action('init', array($this, 'handle_test_validation'));
        
        // Test endpoint for specific property IDs
        add_action('init', array($this, 'handle_test_property'));
    }
    
    /**
     * Plugin initialization
     */
    public function init() {
        // Load text domain for internationalization
        $this->load_textdomain();
    }
    
    /**
     * Load plugin text domain for internationalization
     * 
     * @since 1.0.0
     */
    public function load_textdomain() {
        $domain = 'justimmo-grid-view';
        $locale = apply_filters('plugin_locale', get_locale(), $domain);
        $languages_path = dirname(plugin_basename(__FILE__)) . '/languages';
        
        // Try to load the specific locale file
        $mo_file = $languages_path . '/' . $domain . '-' . $locale . '.mo';
        $loaded = load_plugin_textdomain($domain, false, $languages_path);
        
        // Fallback: try to load the .mo file directly if the above didn't work
        if (!$loaded) {
            $plugin_dir = plugin_dir_path(__FILE__);
            $mo_file_path = $plugin_dir . 'languages/' . $domain . '-' . $locale . '.mo';
            if (file_exists($mo_file_path)) {
                load_textdomain($domain, $mo_file_path);
            }
        }
    }
    
    /**
     * Plugin-activation
     */
    public function activate() {
        // Set default options
        add_option('justimmo_api_username', '');
        add_option('justimmo_api_password', '');
        add_option('justimmo_cache_duration', 3600); // 1 hour cache
        
        // Set default maximum values for sliders
        add_option('justimmo_price_max', 500000); // 500,000 Euro
        add_option('justimmo_area_max', 500); // 500 m²
        add_option('justimmo_rooms_max', 10); // 10 rooms
        
        // Set default color values
        add_option('justimmo_primary_color', '#007cba'); // WordPress default blue
        add_option('justimmo_secondary_color', '#005a87'); // Darker blue for hover
        add_option('justimmo_slider_color', '#007cba'); // Slider color
        add_option('justimmo_text_color', '#333333'); // Default text color
        add_option('justimmo_border_color', '#ddd'); // Default border color
        
        // Set default value for maximum number of properties
        add_option('justimmo_max_results', 0); // 0 = show all
        
        // Start validation of all properties in background
        // Only executed if API data is available
        $username = get_option('justimmo_api_username');
        $password = get_option('justimmo_api_password');
        
        if (!empty($username) && !empty($password)) {
            // Schedule validation as WordPress cron job (runs in background)
            wp_schedule_single_event(time() + 30, 'justimmo_validate_properties_activation');
        }
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clear cache
        delete_transient('justimmo_properties_cache');
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            __('JustImmo Settings', 'justimmo-grid-view'),
            __('JustImmo', 'justimmo-grid-view'),
            'manage_options',
            'justimmo-settings',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Initialize admin settings
     */
    public function admin_init() {
        register_setting('justimmo_settings', 'justimmo_api_username');
        register_setting('justimmo_settings', 'justimmo_api_password');
        register_setting('justimmo_settings', 'justimmo_cache_duration');
        register_setting('justimmo_settings', 'justimmo_price_max');
        register_setting('justimmo_settings', 'justimmo_area_max');
        register_setting('justimmo_settings', 'justimmo_rooms_max');
        register_setting('justimmo_settings', 'justimmo_max_results');
        
        add_settings_section(
            'justimmo_api_section',
            __('API Settings', 'justimmo-grid-view'),
            array($this, 'api_section_callback'),
            'justimmo_settings'
        );
        
        add_settings_field(
            'justimmo_api_username',
            __('API Username', 'justimmo-grid-view'),
            array($this, 'username_field_callback'),
            'justimmo_settings',
            'justimmo_api_section'
        );
        
        add_settings_field(
            'justimmo_api_password',
            __('API Password', 'justimmo-grid-view'),
            array($this, 'password_field_callback'),
            'justimmo_settings',
            'justimmo_api_section'
        );
        
        add_settings_field(
            'justimmo_cache_duration',
            __('Cache Duration (Seconds)', 'justimmo-grid-view'),
            array($this, 'cache_field_callback'),
            'justimmo_settings',
            'justimmo_api_section'
        );
        
        add_settings_section(
            'justimmo_slider_section',
            __('Filter Slider Settings', 'justimmo-grid-view'),
            array($this, 'slider_section_callback'),
            'justimmo_settings'
        );
        
        add_settings_field(
            'justimmo_price_max',
            __('Price Maximum (€)', 'justimmo-grid-view'),
            array($this, 'price_max_field_callback'),
            'justimmo_settings',
            'justimmo_slider_section'
        );
        
        add_settings_field(
            'justimmo_area_max',
            __('Area Maximum (m²)', 'justimmo-grid-view'),
            array($this, 'area_max_field_callback'),
            'justimmo_settings',
            'justimmo_slider_section'
        );
        
        add_settings_field(
            'justimmo_rooms_max',
            __('Rooms Maximum', 'justimmo-grid-view'),
            array($this, 'rooms_max_field_callback'),
            'justimmo_settings',
            'justimmo_slider_section'
        );
        
        add_settings_field(
            'justimmo_max_results',
            __('Maximum Number of Results', 'justimmo-grid-view'),
            array($this, 'max_results_field_callback'),
            'justimmo_settings',
            'justimmo_slider_section'
        );
        
        // Color settings section
        add_settings_section(
            'justimmo_color_section',
            __('Color Settings', 'justimmo-grid-view'),
            array($this, 'color_section_callback'),
            'justimmo_settings'
        );
        
        // Primary color (main color for buttons, active elements)
        register_setting('justimmo_settings', 'justimmo_primary_color');
        add_settings_field(
            'justimmo_primary_color',
            __('Primary Color (Buttons, Active Elements)', 'justimmo-grid-view'),
            array($this, 'primary_color_field_callback'),
            'justimmo_settings',
            'justimmo_color_section'
        );
        
        // Secondary color (hover effects, accents)
        register_setting('justimmo_settings', 'justimmo_secondary_color');
        add_settings_field(
            'justimmo_secondary_color',
            __('Secondary Color (Hover Effects)', 'justimmo-grid-view'),
            array($this, 'secondary_color_field_callback'),
            'justimmo_settings',
            'justimmo_color_section'
        );
        
        // Slider color
        register_setting('justimmo_settings', 'justimmo_slider_color');
        add_settings_field(
            'justimmo_slider_color',
            __('Slider Color', 'justimmo-grid-view'),
            array($this, 'slider_color_field_callback'),
            'justimmo_settings',
            'justimmo_color_section'
        );
        
        // Text color
        register_setting('justimmo_settings', 'justimmo_text_color');
        add_settings_field(
            'justimmo_text_color',
            __('Text Color', 'justimmo-grid-view'),
            array($this, 'text_color_field_callback'),
            'justimmo_settings',
            'justimmo_color_section'
        );
        
        // Border color
        register_setting('justimmo_settings', 'justimmo_border_color');
        add_settings_field(
            'justimmo_border_color',
            __('Border Color', 'justimmo-grid-view'),
            array($this, 'border_color_field_callback'),
            'justimmo_settings',
            'justimmo_color_section'
        );
        
        // Accent color (for badges, highlights)
        register_setting('justimmo_settings', 'justimmo_accent_color');
        add_settings_field(
            'justimmo_accent_color',
            __('Accent Color (Badges, Highlights)', 'justimmo-grid-view'),
            array($this, 'accent_color_field_callback'),
            'justimmo_settings',
            'justimmo_color_section'
        );
    }
    
    /**
     * API section description callback
     * 
     * Displays description text for the API settings section
     * 
     * @since 1.0.0
     */
    public function api_section_callback() {
        echo '<p>' . esc_html__('Enter your JustImmo API credentials here.', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Username field callback
     * 
     * Renders the API username input field
     * 
     * @since 1.0.0
     */
    public function username_field_callback() {
        $username = get_option('justimmo_api_username');
        echo '<input type="text" name="justimmo_api_username" value="' . esc_attr($username) . '" class="regular-text" />';
    }
    
    /**
     * Passwort-Feld
     */
    public function password_field_callback() {
        $password = get_option('justimmo_api_password');
        echo '<input type="password" name="justimmo_api_password" value="' . esc_attr($password) . '" class="regular-text" />';
    }
    
    /**
     * Cache duration field
     */
    public function cache_field_callback() {
        $cache_duration = get_option('justimmo_cache_duration', 3600);
        echo '<input type="number" name="justimmo_cache_duration" value="' . esc_attr($cache_duration) . '" class="small-text" />';
        echo '<p class="description">' . esc_html__('How long should the property data be cached? (Default: 3600 seconds = 1 hour)', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Slider section description callback
     * 
     * Displays description text for the filter slider settings section
     * 
     * @since 1.0.0
     */
    public function slider_section_callback() {
        echo '<p>' . esc_html__('Set the maximum values for the filter sliders here.', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Price maximum field callback
     * 
     * Renders the price maximum input field for the price filter slider
     * 
     * @since 1.0.0
     */
    public function price_max_field_callback() {
        $price_max = get_option('justimmo_price_max', 500000);
        echo '<input type="number" name="justimmo_price_max" value="' . esc_attr($price_max) . '" class="regular-text" step="1000" min="10000" />';
        echo '<p class="description">' . esc_html__('Maximum value for the price slider in Euro (Default: 500,000)', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Area maximum field callback
     * 
     * Renders the area maximum input field for the area filter slider
     * 
     * @since 1.0.0
     */
    public function area_max_field_callback() {
        $area_max = get_option('justimmo_area_max', 500);
        echo '<input type="number" name="justimmo_area_max" value="' . esc_attr($area_max) . '" class="regular-text" step="10" min="50" />';
        echo '<p class="description">' . esc_html__('Maximum value for the area slider in m² (Default: 500)', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Rooms maximum field callback
     * 
     * Renders the rooms maximum input field for the rooms filter slider
     * 
     * @since 1.0.0
     */
    public function rooms_max_field_callback() {
        $rooms_max = get_option('justimmo_rooms_max', 10);
        echo '<input type="number" name="justimmo_rooms_max" value="' . esc_attr($rooms_max) . '" class="regular-text" step="1" min="3" max="20" />';
        echo '<p class="description">' . esc_html__('Maximum value for the rooms slider (Default: 10)', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Maximum results field callback
     * 
     * Renders the maximum results input field to limit displayed properties after filtering
     * 
     * @since 1.0.0
     */
    public function max_results_field_callback() {
        $max_results = get_option('justimmo_max_results', 0);
        echo '<input type="number" name="justimmo_max_results" value="' . esc_attr($max_results) . '" class="regular-text" step="1" min="0" max="1000" />';
        echo '<p class="description">' . esc_html__('Maximum number of properties displayed after filtering (0 = show all, Default: 0)', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Color settings section description callback
     * 
     * Displays description text for the color settings section
     * 
     * @since 1.0.0
     */
    public function color_section_callback() {
        echo '<p>' . esc_html__('Customize the colors of the filter tool to match your design.', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Primary color field callback
     * 
     * Renders the primary color picker for buttons and active elements
     * 
     * @since 1.0.0
     */
    public function primary_color_field_callback() {
        $primary_color = get_option('justimmo_primary_color', '#007cba');
        echo '<input type="text" name="justimmo_primary_color" value="' . esc_attr($primary_color) . '" class="justimmo-color-picker" />';
        echo '<p class="description">' . esc_html__('Main color for buttons and active elements (Default: #007cba)', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Secondary color field callback
     * 
     * Renders the secondary color picker for hover effects and accents
     * 
     * @since 1.0.0
     */
    public function secondary_color_field_callback() {
        $secondary_color = get_option('justimmo_secondary_color', '#005a87');
        echo '<input type="text" name="justimmo_secondary_color" value="' . esc_attr($secondary_color) . '" class="justimmo-color-picker" />';
        echo '<p class="description">' . esc_html__('Color for hover effects and accents (Default: #005a87)', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Slider color field callback
     * 
     * Renders the slider color picker for range sliders
     * 
     * @since 1.0.0
     */
    public function slider_color_field_callback() {
        $slider_color = get_option('justimmo_slider_color', '#007cba');
        echo '<input type="text" name="justimmo_slider_color" value="' . esc_attr($slider_color) . '" class="justimmo-color-picker" />';
        echo '<p class="description">' . esc_html__('Color for the range sliders (Default: #007cba)', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Text color field callback
     * 
     * Renders the text color picker for main text elements
     * 
     * @since 1.0.0
     */
    public function text_color_field_callback() {
        $text_color = get_option('justimmo_text_color', '#333333');
        echo '<input type="text" name="justimmo_text_color" value="' . esc_attr($text_color) . '" class="justimmo-color-picker" />';
        echo '<p class="description">' . esc_html__('Main text color (Default: #333333)', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Border color field callback
     * 
     * Renders the border color picker for borders and dividers
     * 
     * @since 1.0.0
     */
    public function border_color_field_callback() {
        $border_color = get_option('justimmo_border_color', '#ddd');
        echo '<input type="text" name="justimmo_border_color" value="' . esc_attr($border_color) . '" class="justimmo-color-picker" />';
        echo '<p class="description">' . esc_html__('Color for borders and dividers (Default: #ddd)', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Accent color field callback
     * 
     * Renders the accent color picker for badges and highlight elements
     * 
     * @since 1.0.0
     */
    public function accent_color_field_callback() {
        $accent_color = get_option('justimmo_accent_color', '#007cba');
        echo '<input type="text" name="justimmo_accent_color" value="' . esc_attr($accent_color) . '" class="justimmo-color-picker" />';
        echo '<p class="description">' . esc_html__('Color for badges and highlight elements (Default: #007cba)', 'justimmo-grid-view') . '</p>';
    }
    
    /**
     * Display admin settings page
     * 
     * Renders the main plugin settings page in WordPress admin
     * 
     * @since 1.0.0
     */
    public function admin_page() {
        ?>
        <div class="wrap justimmo-settings-page">
            <h1><?php echo esc_html__('JustImmo Settings', 'justimmo-grid-view'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('justimmo_settings');
                do_settings_sections('justimmo_settings');
                submit_button();
                ?>
            </form>
            
            <h2><?php echo esc_html__('API Connection Test', 'justimmo-grid-view'); ?></h2>
            <p>
                <button type="button" id="test-api-connection" class="button"><?php echo esc_html__('Test API Connection', 'justimmo-grid-view'); ?></button>
                <span id="api-test-result"></span>
            </p>
            
            <h2><?php echo esc_html__('Cache Management', 'justimmo-grid-view'); ?></h2>
            <p>
                <button type="button" id="refresh-cache" class="button button-primary"><?php echo esc_html__('Refresh Cache', 'justimmo-grid-view'); ?></button>
                <span id="cache-refresh-result"></span>
            </p>
            <p><small><?php echo esc_html__('Refreshes the property cache and reloads all data from the JustImmo API.', 'justimmo-grid-view'); ?></small></p>
            
            <h2><?php echo esc_html__('Usage', 'justimmo-grid-view'); ?></h2>
            <p><?php echo esc_html__('Use the shortcode', 'justimmo-grid-view'); ?> <code>[justimmo_grid]</code> <?php echo esc_html__('to display the property grid view.', 'justimmo-grid-view'); ?></p>
            <p><?php echo esc_html__('Optional parameters:', 'justimmo-grid-view'); ?></p>
            <ul>
                <li><code>limit</code> - <?php echo esc_html__('Number of properties to display (Default: 12)', 'justimmo-grid-view'); ?></li>
                <li><code>columns</code> - <?php echo esc_html__('Number of columns (Default: 3)', 'justimmo-grid-view'); ?></li>
                <li><code>thumbnail_size</code> - <?php echo esc_html__('Image size (Default: medium)', 'justimmo-grid-view'); ?></li>
            </ul>
            <p><strong><?php echo esc_html__('Available image sizes:', 'justimmo-grid-view'); ?></strong></p>
            <ul>
                <li><code>small</code> - 100x300px</li>
                <li><code>x220x155</code> - 220x155px</li>
                <li><code>s312x208</code> - 312x208px</li>
                <li><code>medium</code> - 630x480px (<?php echo esc_html__('Default', 'justimmo-grid-view'); ?>)</li>
                <li><code>big</code> - 800x600px</li>
                <li><code>big2</code> - 950x713px</li>
                <li><code>fullhd</code> - 1920x1080px</li>
            </ul>
            <p><?php echo esc_html__('Examples:', 'justimmo-grid-view'); ?></p>
            <ul>
                <li><code>[justimmo_grid limit="6" columns="2"]</code></li>
                <li><code>[justimmo_grid thumbnail_size="big" columns="2"]</code></li>
                <li><code>[justimmo_grid limit="8" thumbnail_size="small" columns="4"]</code></li>
            </ul>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#test-api-connection').click(function() {
                var button = $(this);
                var result = $('#api-test-result');
                
                button.prop('disabled', true).text('<?php echo esc_js(__('Testing...', 'justimmo-grid-view')); ?>');
                result.html('');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'test_justimmo_api',
                        nonce: '<?php echo wp_create_nonce('test_justimmo_api'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            result.html('<span style="color: green;">✓ <?php echo esc_js(__('Connection successful!', 'justimmo-grid-view')); ?> ' + response.data.count + ' <?php echo esc_js(__('properties found.', 'justimmo-grid-view')); ?></span>');
                        } else {
                            result.html('<span style="color: red;">✗ <?php echo esc_js(__('Error:', 'justimmo-grid-view')); ?> ' + response.data + '</span>');
                        }
                    },
                    error: function() {
                        result.html('<span style="color: red;">✗ <?php echo esc_js(__('Unknown error occurred.', 'justimmo-grid-view')); ?></span>');
                    },
                    complete: function() {
                        button.prop('disabled', false).text('<?php echo esc_js(__('Test API Connection', 'justimmo-grid-view')); ?>');
                    }
                });
            });
            
            // Cache-Refresh-Button
            $('#refresh-cache').click(function() {
                var button = $(this);
                var result = $('#cache-refresh-result');
                
                button.prop('disabled', true).text('<?php echo esc_js(__('Refreshing cache...', 'justimmo-grid-view')); ?>');
                result.html('');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'refresh_justimmo_cache',
                        nonce: '<?php echo wp_create_nonce('refresh_justimmo_cache'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            result.html('<span style="color: green;">✓ <?php echo esc_js(__('Cache refreshed successfully!', 'justimmo-grid-view')); ?> ' + response.data.count + ' <?php echo esc_js(__('properties loaded.', 'justimmo-grid-view')); ?></span>');
                        } else {
                            result.html('<span style="color: red;">✗ <?php echo esc_js(__('Error:', 'justimmo-grid-view')); ?> ' + response.data + '</span>');
                        }
                    },
                    error: function() {
                        result.html('<span style="color: red;">✗ <?php echo esc_js(__('Unknown error occurred during cache refresh.', 'justimmo-grid-view')); ?></span>');
                    },
                    complete: function() {
                        button.prop('disabled', false).text('<?php echo esc_js(__('Refresh Cache', 'justimmo-grid-view')); ?>');
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Enqueue frontend scripts and styles
     * 
     * Loads all necessary CSS and JavaScript files for the frontend display
     * 
     * @since 1.0.0
     */
    public function enqueue_scripts() {
        wp_enqueue_style('justimmo-grid-style', JUSTIMMO_PLUGIN_URL . 'assets/style.css', array(), JUSTIMMO_PLUGIN_VERSION);
        wp_enqueue_style('justimmo-filters-style', JUSTIMMO_PLUGIN_URL . 'assets/css/justimmo-filters.css', array(), JUSTIMMO_PLUGIN_VERSION);
        wp_enqueue_style('plz-filter-style', JUSTIMMO_PLUGIN_URL . 'assets/css/plz-filter.css', array(), JUSTIMMO_PLUGIN_VERSION);
        
        // jQuery UI for range sliders
        wp_enqueue_script('jquery-ui-slider');
        wp_enqueue_style('jquery-ui-style', JUSTIMMO_PLUGIN_URL . 'assets/css/jquery-ui.css', array(), JUSTIMMO_PLUGIN_VERSION);
        
        wp_enqueue_script('justimmo-grid-script', JUSTIMMO_PLUGIN_URL . 'assets/script.js', array('jquery'), JUSTIMMO_PLUGIN_VERSION, true);
        wp_enqueue_script('justimmo-filters-script', JUSTIMMO_PLUGIN_URL . 'assets/js/justimmo-filters.js', array('jquery', 'jquery-ui-slider'), JUSTIMMO_PLUGIN_VERSION, true);
        
        // Make AJAX URL available to JavaScript
        wp_localize_script('justimmo-filters-script', 'justimmo_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('justimmo_filter_nonce')
        ));
    }
    
    /**
     * Enqueue admin scripts and styles
     * 
     * Loads admin-specific assets only on the plugin settings page
     * 
     * @since 1.0.0
     * @param string $hook The current admin page hook
     */
    public function admin_enqueue_scripts($hook) {
        // Only load on plugin settings page
        if ($hook !== 'settings_page_justimmo-settings') {
            return;
        }
        
        // Admin styles for proper label display
        wp_enqueue_style(
            'justimmo-admin-style',
            plugin_dir_url(__FILE__) . 'assets/admin-style.css',
            array(),
            '1.0.0'
        );
        
        // WordPress Color Picker
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        
        // Custom admin script for color picker initialization
        wp_add_inline_script('wp-color-picker', '
            jQuery(document).ready(function($) {
                $(".justimmo-color-picker").wpColorPicker({
                    defaultColor: false,
                    change: function(event, ui) {
                        // Optional: Immediate preview of color changes
                    },
                    clear: function() {
                        // Optional: Behavior when clearing color
                    },
                    hide: true,
                    palettes: true
                });
            });
        ');
     }
     
     /**
      * Output custom CSS variables
      * 
      * Overrides CSS variables in existing stylesheets with admin color settings
      * 
      * @since 1.0.0
      */
     public function output_custom_css() {
         // Get color values from settings
         $primary_color = get_option('justimmo_primary_color', '#007cba');
         $secondary_color = get_option('justimmo_secondary_color', '#005a87');
         $slider_color = get_option('justimmo_slider_color', '#007cba');
         $text_color = get_option('justimmo_text_color', '#333333');
         $border_color = get_option('justimmo_border_color', '#ddd');
         $accent_color = get_option('justimmo_accent_color', '#007cba');
         
         // Only output CSS variables to override defaults in existing stylesheets
         echo '<style type="text/css" id="justimmo-custom-colors">';
         echo ':root {';
         echo '--justimmo-primary-color: ' . esc_attr($primary_color) . ';';
         echo '--justimmo-secondary-color: ' . esc_attr($secondary_color) . ';';
         echo '--justimmo-slider-color: ' . esc_attr($slider_color) . ';';
         echo '--justimmo-text-color: ' . esc_attr($text_color) . ';';
         echo '--justimmo-border-color: ' . esc_attr($border_color) . ';';
         echo '--justimmo-accent-color: ' . esc_attr($accent_color) . ';';
         echo '}';
         echo '</style>';
     }
     
     /**
      * Shortcode-Handler
      */
    public function shortcode_handler($atts) {
        $atts = shortcode_atts(array(
            'limit' => 12,
            'columns' => 3,
            'thumbnail_size' => 'medium'
        ), $atts);
        
        // Alle Immobilien beim ersten Laden abrufen und cachen
        $properties = $this->get_properties($atts['thumbnail_size'], array(), true);
        
        if (empty($properties)) {
            return '<p>No properties found or API error.</p>';
        }
        
        return $this->render_filter_form() . $this->render_grid($properties, $atts);
    }
    
    /**
     * Filter-Formular rendern
     */
    private function render_filter_form() {
        // Maximum-Werte aus den Einstellungen abrufen
        $price_max = get_option('justimmo_price_max', 500000);
        $area_max = get_option('justimmo_area_max', 500);
        $rooms_max = get_option('justimmo_rooms_max', 10);
        
        // Formatierte Anzeige-Werte
        $price_max_display = number_format($price_max, 0, ',', '.');
        
        ob_start();
        ?>
        <div class="justimmo-filter-container">
            <form class="justimmo-filter-form" id="justimmo-filter-form">
                <input type="hidden" name="justimmo_filter_nonce" value="test_nonce_123">
                
                <!-- Slider-Konfiguration für JavaScript -->
                <script type="text/javascript">
                    window.justimmoSliderConfig = {
                        price_max: <?php echo $price_max; ?>,
                        area_max: <?php echo $area_max; ?>,
                        rooms_max: <?php echo $rooms_max; ?>
                    };
                </script>
                
                <div class="filter-row">
                    <!-- Price Range Slider -->
                    <div class="filter-group filter-group-price">
                        <label><?php echo esc_html__('Price', 'justimmo-grid-view'); ?></label>
                        <div class="range-slider-container">
                            <div class="range-slider" id="price-slider"></div>
                            <div class="range-values">
                                <span id="price-min-value">€ 0</span> - <span id="price-max-value">€ <?php echo $price_max_display; ?>+</span>
                            </div>
                            <input type="hidden" id="price-min" name="price_min" value="0">
                            <input type="hidden" id="price-max" name="price_max" value="<?php echo $price_max; ?>">
                        </div>
                    </div>
                    
                    <!-- Living Area Range Slider -->
                    <div class="filter-group filter-group-area">
                        <label><?php echo esc_html__('Living Area (m²)', 'justimmo-grid-view'); ?></label>
                        <div class="range-slider-container">
                            <div class="range-slider" id="area-slider"></div>
                            <div class="range-values">
                                <span id="area-min-value">0 m²</span> - <span id="area-max-value"><?php echo $area_max; ?> m²</span>
                            </div>
                            <input type="hidden" id="area-min" name="area_min" value="0">
                            <input type="hidden" id="area-max" name="area_max" value="<?php echo $area_max; ?>">
                        </div>
                    </div>
                    
                    <!-- Rooms -->
                    <div class="filter-group filter-group-rooms">
                        <label><?php echo esc_html__('Rooms', 'justimmo-grid-view'); ?></label>
                        <div class="range-slider-container">
                            <div class="range-slider" id="rooms-slider"></div>
                            <div class="range-values">
                                <span id="rooms-min-value">1</span> - <span id="rooms-max-value"><?php echo $rooms_max; ?>+</span>
                            </div>
                            <input type="hidden" id="rooms-min" name="rooms_min" value="1">
                            <input type="hidden" id="rooms-max" name="rooms_max" value="<?php echo $rooms_max; ?>">
                        </div>
                    </div>
                </div>
                
                <div class="filter-row">
                    <!-- Rent/Buy Toggle -->
                    <div class="filter-group filter-group-type">
                        <label>Vermarktungsart</label>
                        <div class="toggle-group">
                            <label class="toggle-option">
                                <input type="radio" name="vermarktungsart" value="" checked>
                                <span>Alle</span>
                            </label>
                            <label class="toggle-option">
                                <input type="radio" name="vermarktungsart" value="miete">
                                <span>Miete</span>
                            </label>
                            <label class="toggle-option">
                                <input type="radio" name="vermarktungsart" value="kauf">
                                <span>Kauf</span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- PLZ Filter -->
                    <div class="filter-group filter-group-region plz-filter-group">
                        <label>Region auswählen</label>
                        <div class="plz-filter-container">
                            <div class="plz-dropdown-wrapper">
                                <button type="button" class="plz-dropdown-toggle" id="plz-dropdown-toggle">
                                    <span class="plz-selected-text">Alle Regionen</span>
                                    <span class="plz-dropdown-arrow">▼</span>
                                </button>
                                <div class="plz-dropdown-menu" id="plz-dropdown-menu">
                                    <div class="plz-search-container">
                                        <input type="text" class="plz-search-input" placeholder="PLZ oder Stadt suchen..." id="plz-search-input">
                                    </div>
                                    <div class="plz-options-container">
                                        <div class="plz-option plz-all-option" data-value="">
                                            <label>
                                                <input type="checkbox" value="" checked>
                                                <span>Alle Regionen</span>
                                            </label>
                                        </div>
                                        <div class="plz-states-container" id="plz-states-container">
                                            <!-- States will be dynamically inserted here -->
                                        </div>
                                    </div>
                                    <div class="plz-actions">
                                        <button type="button" class="plz-clear-all">Alle abwählen</button>
                                        <button type="button" class="plz-apply">Anwenden</button>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" id="plz-selected" name="plz_filter" value="">
                        </div>
                    </div>
                    
                    <!-- Reset Button -->
                    <div class="filter-group filter-group-actions filter-actions-group">
                        <label>&nbsp;</label>
                        <div class="filter-actions">
                            <button type="button" class="filter-reset">Alle Filter zurücksetzen</button>
                        </div>
                    </div>
                </div>
            </form>
            
            <div class="filter-loading" style="display: none;">
                <div class="loading-spinner"></div>
                <span>Immobilien werden geladen...</span>
            </div>
        </div>
        
        <div class="justimmo-results-container">
        <?php
        return ob_get_clean();
    }
    
    /**
     * Cache für Immobilien löschen
     */
    public function clear_properties_cache() {
        global $wpdb;
        
        // Alle JustImmo-Cache-Einträge löschen
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_justimmo_%'");
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_justimmo_%'");
        
        error_log('JustImmo API Debug - All cache cleared');
        return true;
    }

    /**
     * Immobilien von der API abrufen
     */
    public function get_properties($thumbnail_size = 'medium', $filters = array(), $load_all = false) {
        // Cache-Key mit Filtern erweitern
        $cache_key = 'justimmo_properties_cache_' . $thumbnail_size . '_' . md5(serialize($filters));
        
        // Wenn load_all=true, verwende einen separaten Cache für alle Immobilien
        if ($load_all) {
            $cache_key = 'justimmo_all_properties_cache_' . $thumbnail_size;
        }
        
        $cached_data = get_transient($cache_key);
        
        // Cache verwenden wenn vorhanden (jetzt mit korrektem filter-spezifischem Cache-Key)
        if ($cached_data !== false) {
            error_log('JustImmo API Debug - Using cached data for filters: ' . print_r($filters, true));
            return $cached_data;
        }
        
        error_log('JustImmo API Debug - No cache found, making API request for filters: ' . print_r($filters, true));
        
        $username = get_option('justimmo_api_username');
        $password = get_option('justimmo_api_password');
        
        if (empty($username) || empty($password)) {
            return array();
        }
        
        $api_url = 'https://api.justimmo.at/rest/v1/objekt/list';
        
        // Filter-Parameter zur URL hinzufügen (korrekte JustImmo API Parameter)
        $query_params = array();
        
        // Limit setzen - bei load_all alle Immobilien laden (max 1000), sonst Standard-Limit
        if ($load_all) {
            $query_params['limit'] = '1000'; // Hoher Wert um alle Immobilien zu erhalten
        }
        
        if (!empty($filters['price_min']) && $filters['price_min'] != '0') {
            $query_params['filter[preis_von]'] = $filters['price_min'];
        }
        if (!empty($filters['price_max']) && $filters['price_max'] != '500000') {
            $query_params['filter[preis_bis]'] = $filters['price_max'];
        }
        if (!empty($filters['area_min']) && $filters['area_min'] != '0') {
            $query_params['filter[sort_flaeche_von]'] = $filters['area_min'];
        }
        if (!empty($filters['area_max']) && $filters['area_max'] != '500') {
            $query_params['filter[sort_flaeche_bis]'] = $filters['area_max'];
        }
        if (!empty($filters['rooms_min']) && $filters['rooms_min'] != '1') {
            $query_params['filter[zimmer_von]'] = $filters['rooms_min'];
        }
        if (!empty($filters['rooms_max']) && $filters['rooms_max'] != '10') {
            $query_params['filter[zimmer_bis]'] = $filters['rooms_max'];
        }
        if (!empty($filters['vermarktungsart']) && $filters['vermarktungsart'] != '') {
            // Vermarktungsart: kauf = 1, miete = 0 für filter[kauf] oder filter[miete]
            if ($filters['vermarktungsart'] === 'kauf') {
                $query_params['filter[kauf]'] = '1';
            } elseif ($filters['vermarktungsart'] === 'miete') {
                $query_params['filter[miete]'] = '1';
            }
        }
        
        // PLZ-Filter hinzufügen
        $all_plz_values = array();
        
        // Einzelne PLZ aus dem alten Filter
        if (!empty($filters['plz']) && $filters['plz'] != '') {
            $plz_values = explode(',', $filters['plz']);
            $plz_values = array_map('trim', $plz_values);
            $plz_values = array_filter($plz_values);
            $all_plz_values = array_merge($all_plz_values, $plz_values);
        }
        
        // Mehrere PLZ-Codes aus dem neuen PLZ-Filter
        if (!empty($filters['plz_codes']) && is_array($filters['plz_codes'])) {
            $all_plz_values = array_merge($all_plz_values, $filters['plz_codes']);
        }
        
        // PLZ-Werte deduplizieren und zur API hinzufügen
        if (!empty($all_plz_values)) {
            $all_plz_values = array_unique($all_plz_values);
            error_log('JustImmo API Debug - PLZ Values for API: ' . print_r($all_plz_values, true));
            
            // JustImmo API unterstützt PLZ-Filter über filter[plz][] Array-Notation für mehrere Werte
            if (count($all_plz_values) == 1) {
                // Einzelner PLZ-Wert
                $query_params['filter[plz]'] = $all_plz_values[0];
                error_log('JustImmo API Debug - Single PLZ Filter: filter[plz]=' . $all_plz_values[0]);
            } else {
                // Mehrere PLZ-Werte mit Array-Notation
                // PHP's http_build_query automatisch konvertiert Arrays zu [0], [1], etc.
                $query_params['filter[plz]'] = $all_plz_values;
                error_log('JustImmo API Debug - Multiple PLZ Filter: filter[plz][]=' . implode(',', $all_plz_values));
            }
        }
        
        if (!empty($query_params)) {
            $api_url .= '?' . http_build_query($query_params);
        }
        
        // Debug: API-URL und Parameter loggen
        error_log('JustImmo API Debug - URL: ' . $api_url);
        error_log('JustImmo API Debug - Query Params: ' . print_r($query_params, true));
        error_log('JustImmo API Debug - All Filters: ' . print_r($filters, true));
        
        // Zusätzliches Debug: Prüfen ob PLZ-Filter wirklich in der URL ist
        if (strpos($api_url, 'filter[plz]') !== false) {
            error_log('JustImmo API Debug - PLZ Filter ist in der URL enthalten');
        } else {
            error_log('JustImmo API Debug - WARNUNG: PLZ Filter ist NICHT in der URL enthalten!');
        }
        
        $response = wp_remote_get($api_url, array(
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode($username . ':' . $password)
            ),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            error_log('JustImmo API Debug - API Error: ' . $response->get_error_message());
            return array();
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        error_log('JustImmo API Debug - Response Code: ' . $response_code);
        
        $body = wp_remote_retrieve_body($response);
        error_log('JustImmo API Debug - Response Body Length: ' . strlen($body));
        
        // Debug: Bei PLZ-Filter die ersten 1000 Zeichen der API-Antwort loggen
        if (!empty($filters['plz_codes']) || !empty($filters['plz'])) {
            error_log('JustImmo API Debug - Response Body (first 1000 chars): ' . substr($body, 0, 1000));
        }
        
        $properties = $this->parse_xml_response($body, $thumbnail_size);
        error_log('JustImmo API Debug - Parsed Properties Count: ' . count($properties));
        
        // Debug: PLZ-Werte der zurückgegebenen Immobilien loggen
        if (!empty($properties) && !empty($filters)) {
            $returned_plz = array();
            foreach ($properties as $property) {
                if (!empty($property['plz'])) {
                    $returned_plz[] = $property['plz'];
                }
            }
            error_log('JustImmo API Debug - Returned PLZ values: ' . implode(', ', array_unique($returned_plz)));
        }
        
        // Cache immer speichern (mit filter-spezifischem Cache-Key)
        $cache_duration = get_option('justimmo_cache_duration', 3600);
        set_transient($cache_key, $properties, $cache_duration);
        error_log('JustImmo API Debug - Cached ' . count($properties) . ' properties with key: ' . $cache_key);
        
        // Bei Cache-Erneuerung automatische Validierung starten (nur bei load_all)
        if ($load_all && !empty($properties)) {
            // Validierung als Background-Task planen um Performance nicht zu beeinträchtigen
            wp_schedule_single_event(time() + 60, 'justimmo_validate_properties_cache_refresh');
            error_log('JustImmo: Scheduled property validation after cache refresh (' . count($properties) . ' properties)');
        }
        
        return $properties;
    }
    
    /**
     * Bild-URL zu gewünschter Größe konvertieren
     */
    private function convert_image_size($image_url, $size = 'medium') {
        if (empty($image_url)) {
            return $image_url;
        }
        
        // JustImmo Bild-URL Struktur: https://storage.justimmo.at/thumb/{hash}/{size}/{filename}
        // Beispiel: https://storage.justimmo.at/thumb/3d957ae85e843de400efe7d46765c6bf/fc_h300_w100/6hexxzdn2ahCKstfC5BmZZ.jpeg
        
        $size_mappings = array(
            'small' => 'fc_h300_w100',           // 100x300
            'x220x155' => 'fc_h155_w220',        // 220x155
            's312x208' => 'fc_h208_w312',        // 312x208
            'medium_unbranded' => 'fc_h480_w630', // 630x480
            'big_unbranded' => 'fc_h600_w800',   // 800x600
            'big2_unbranded' => 'fc_h713_w950',  // 950x713
            'fullhd' => 'fc_h1080_w1920',        // 1920x1080
            'fullhd_unbranded' => 'fc_h1080_w1920', // 1920x1080
            'fullhd_downscale' => 'fc_h1080_w1920', // 1920x1080
            'fullhd_unbranded_downscale' => 'fc_h1080_w1920', // 1920x1080
            'medium' => 'fc_h480_w630',          // 630x480 (branded)
            'big' => 'fc_h600_w800',             // 800x600 (branded)
            'big2' => 'fc_h713_w950',            // 950x713 (branded)
            'uhd' => 'fc_h2160_w3840',           // 3840x2160
            'uhd_unbranded' => 'fc_h2160_w3840', // 3840x2160
            'uhd_downscale' => 'fc_h2160_w3840', // 3840x2160
            'uhd_unbranded_downscale' => 'fc_h2160_w3840' // 3840x2160
        );
        
        $target_size = isset($size_mappings[$size]) ? $size_mappings[$size] : $size_mappings['medium'];
        
        // URL-Pattern prüfen und ersetzen
        if (preg_match('#^(https://storage\.justimmo\.at/thumb/[^/]+/)([^/]+)/(.+)$#', $image_url, $matches)) {
            return $matches[1] . $target_size . '/' . $matches[3];
        }
        
        // Falls das Pattern nicht passt, Original-URL zurückgeben
        return $image_url;
    }

    /**
     * Alle verfügbaren PLZ-Werte aus der API-Response extrahieren
     */
    public function extract_available_plz_codes() {
        // Cache-Key für PLZ-Daten
        $cache_key = 'justimmo_available_plz_codes';
        $cached_plz = get_transient($cache_key);
        
        if ($cached_plz !== false) {
            return $cached_plz;
        }
        
        // Alle Immobilien ohne Filter abrufen, um alle verfügbaren PLZ zu bekommen
        $all_properties = $this->get_properties('medium', array(), true);
        
        $plz_codes = array();
        
        foreach ($all_properties as $property) {
            if (!empty($property['plz'])) {
                $plz = trim($property['plz']);
                if (!in_array($plz, $plz_codes)) {
                    $plz_codes[] = $plz;
                }
            }
        }
        
        // PLZ-Codes sortieren
        sort($plz_codes);
        
        // Cache für 1 Stunde speichern
        set_transient($cache_key, $plz_codes, 3600);
        
        error_log('JustImmo PLZ Debug - Extracted PLZ codes: ' . implode(', ', $plz_codes));
        
        return $plz_codes;
    }
    
    /**
     * PLZ-Codes zu Regionen zuordnen basierend auf verfügbaren Daten
     */
    public function get_dynamic_plz_regions() {
        $available_plz = $this->extract_available_plz_codes();
        
        // Basis-Regionen-Mapping (kann erweitert werden)
        $region_mapping = array(
            'Wien' => array(),
            'Niederösterreich' => array(),
            'Oberösterreich' => array(),
            'Salzburg' => array(),
            'Tirol' => array(),
            'Vorarlberg' => array(),
            'Kärnten' => array(),
            'Steiermark' => array(),
            'Burgenland' => array()
        );
        
        // PLZ-Codes den Regionen zuordnen
        foreach ($available_plz as $plz) {
            $plz_int = intval($plz);
            
            if ($plz_int >= 1010 && $plz_int <= 1230) {
                $region_mapping['Wien'][] = $plz;
            } elseif ($plz_int >= 1000 && $plz_int <= 3999) {
                $region_mapping['Niederösterreich'][] = $plz;
            } elseif ($plz_int >= 4000 && $plz_int <= 4999) {
                $region_mapping['Oberösterreich'][] = $plz;
            } elseif ($plz_int >= 5000 && $plz_int <= 5999) {
                $region_mapping['Salzburg'][] = $plz;
            } elseif ($plz_int >= 6000 && $plz_int <= 6999) {
                $region_mapping['Tirol'][] = $plz;
            } elseif ($plz_int >= 6700 && $plz_int <= 6999) {
                $region_mapping['Vorarlberg'][] = $plz;
            } elseif ($plz_int >= 9000 && $plz_int <= 9999) {
                $region_mapping['Kärnten'][] = $plz;
            } elseif ($plz_int >= 8000 && $plz_int <= 8999) {
                $region_mapping['Steiermark'][] = $plz;
            } elseif ($plz_int >= 7000 && $plz_int <= 7999) {
                $region_mapping['Burgenland'][] = $plz;
            }
        }
        
        // Leere Regionen entfernen
        $filtered_regions = array();
        foreach ($region_mapping as $region => $plz_list) {
            if (!empty($plz_list)) {
                $filtered_regions[$region] = $plz_list;
            }
        }
        
        return $filtered_regions;
    }
    
    /**
     * XML-Response parsen
     */
    private function parse_xml_response($xml_string, $thumbnail_size = 'medium') {
        $properties = array();
        
        try {
            $xml = new SimpleXMLElement($xml_string);
            
            foreach ($xml->immobilie as $immobilie) {
                $erstes_bild = (string) $immobilie->erstes_bild;
                $zweites_bild = (string) $immobilie->zweites_bild;
                
                // Vermarktungsart (Kauf/Miete) extrahieren
                $vermarktungsart = $immobilie->objektkategorie->vermarktungsart;
                $ist_kauf = (string) $vermarktungsart['KAUF'] === '1';
                $ist_miete = (string) $vermarktungsart['MIETE_PACHT'] === '1';
                
                $property = array(
                    'id' => (string) $immobilie->id,
                    'objektnummer' => (string) $immobilie->objektnummer,
                    'titel' => (string) $immobilie->titel,
                    'beschreibung' => html_entity_decode((string) $immobilie->objektbeschreibung),
                    'zimmer' => (string) $immobilie->anzahl_zimmer,
                    'etage' => (string) $immobilie->etage,
                    'strasse' => (string) $immobilie->strasse,
                    'ort' => (string) $immobilie->ort,
                    'plz' => (string) $immobilie->plz,
                    'preis' => (string) $immobilie->preis,
                    'gesamtmiete' => (string) $immobilie->gesamtmiete,
                    'wohnflaeche' => (string) $immobilie->wohnflaeche,
                    'erstes_bild' => $this->convert_image_size($erstes_bild, $thumbnail_size),
                    'zweites_bild' => $this->convert_image_size($zweites_bild, $thumbnail_size),
                    'status' => (string) $immobilie->status,
                    'erstellt_am' => (string) $immobilie->erstellt_am,
                    'aktualisiert_am' => (string) $immobilie->aktualisiert_am,
                    'ist_kauf' => $ist_kauf,
                    'ist_miete' => $ist_miete,
                    'vermarktungsart' => $ist_kauf ? 'Kauf' : ($ist_miete ? 'Miete' : 'Sonstiges')
                );
                
                $properties[] = $property;
            }
        } catch (Exception $e) {
            error_log('JustImmo XML Parse Error: ' . $e->getMessage());
        }
        
        return $properties;
    }
    
    /**
     * Grid-Ansicht rendern
     */
    public function render_grid($properties, $atts) {
        $limit = intval($atts['limit']);
        $columns = intval($atts['columns']);
        
        if ($limit > 0) {
            $properties = array_slice($properties, 0, $limit);
        }
        
        ob_start();
        ?>
        <div class="justimmo-grid" data-columns="<?php echo esc_attr($columns); ?>">
            <?php foreach ($properties as $property): ?>
                <div class="justimmo-property">
                    <a href="<?php echo esc_url($this->get_property_url($property)); ?>" class="property-link">
                        <?php if (!empty($property['erstes_bild'])): ?>
                            <div class="property-image">
                                <img src="<?php echo esc_url($property['erstes_bild']); ?>" alt="<?php echo esc_attr($property['titel']); ?>" />
                                <div class="property-badge <?php echo esc_attr(strtolower($property['vermarktungsart'])); ?>">
                                    <?php echo esc_html($property['vermarktungsart']); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="property-content">
                        <h3 class="property-title"><?php echo esc_html($property['titel']); ?></h3>
                        
                        <div class="property-details">
                            <div class="property-location">
                                <strong><?php echo esc_html($property['ort']); ?></strong> (<?php echo esc_html($property['plz']); ?>)
                                <?php if (!empty($property['strasse'])): ?>
                                    <br><?php echo esc_html($property['strasse']); ?>
                                <?php endif; ?>
                            </div>
                            
                            <div class="property-specs">
                                <?php if (!empty($property['zimmer'])): ?>
                                    <span class="spec-item">🏠 <?php echo esc_html($property['zimmer']); ?> <?php echo esc_html__('Rooms', 'justimmo-grid-view'); ?></span>
                                <?php endif; ?>
                                
                                <?php if (!empty($property['wohnflaeche'])): ?>
                                    <span class="spec-item">📐 <?php echo esc_html($property['wohnflaeche']); ?> m²</span>
                                <?php endif; ?>
                                
                                <?php if (!empty($property['etage'])): ?>
                                    <span class="spec-item">🏢 <?php echo esc_html($property['etage']); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="property-price">
                                <strong>€ <?php echo number_format(floatval($property['preis']), 0, ',', '.'); ?>,-<?php echo $property['ist_miete'] ? ' ' . esc_html__('per month', 'justimmo-grid-view') : ''; ?></strong>
                                <?php if (!empty($property['gesamtmiete']) && $property['gesamtmiete'] != $property['preis']): ?>
                                    <small>(<?php echo esc_html__('Total rent:', 'justimmo-grid-view'); ?> € <?php echo number_format(floatval($property['gesamtmiete']), 0, ',', '.'); ?>,-<?php echo $property['ist_miete'] ? ' ' . esc_html__('per month', 'justimmo-grid-view') : ''; ?>)</small>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if (!empty($property['beschreibung'])): ?>
                            <div class="property-description">
                                <?php 
                                $description = wp_strip_all_tags($property['beschreibung']);
                                echo esc_html(wp_trim_words($description, 30, '...'));
                                ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="property-meta">
                            <small>Objekt-Nr: <?php echo esc_html($property['objektnummer']); ?></small>
                            <?php if (!empty($property['aktualisiert_am'])): ?>
                                <small>Aktualisiert: <?php echo esc_html(date('d.m.Y', strtotime($property['aktualisiert_am']))); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
        </div> <!-- End justimmo-results-container -->
        <?php
        return ob_get_clean();
    }
    
    /**
     * URL für Immobilien-Detailseite generieren
     */
    private function get_property_url($property) {
        // Prüfe ob wir in einem AJAX-Kontext sind
        if (defined('DOING_AJAX') && DOING_AJAX && isset($_POST['current_url'])) {
            // Verwende die vom JavaScript übermittelte aktuelle URL
            $current_url = esc_url_raw($_POST['current_url']);
        } else {
            // Verwende die aktuelle Seiten-URL
            $current_url = get_permalink();
        }
        
        // Entferne vorhandene Query-Parameter
        $base_url = strtok($current_url, '?');
        
        // Füge Property-ID als Parameter hinzu
        return add_query_arg(array(
            'property_id' => $property['id'],
            'view' => 'detail'
        ), $base_url);
     }
     
     /**
      * Template-Umleitung für Detailseiten
      */
     public function template_redirect() {
         if (isset($_GET['property_id']) && isset($_GET['view']) && $_GET['view'] === 'detail') {
             $property_id = sanitize_text_field($_GET['property_id']);
             
             // Immobilie abrufen und validieren
             $property = $this->get_single_property($property_id);
             
             if (!$property) {
                 // Property nicht gefunden oder unvollständig - 404 anzeigen
                 global $wp_query;
                 $wp_query->set_404();
                 status_header(404);
                 error_log('JustImmo Debug: Property ' . $property_id . ' not found or incomplete, showing 404');
                 include(get_404_template());
                 exit;
             }
             // Wenn Property gefunden wurde, wird das Template über template_include Hook geladen
         }
     }
     
     /**
      * Custom Template für Detailseiten laden
      */
     public function template_include($template) {
         if (isset($_GET['property_id']) && isset($_GET['view']) && $_GET['view'] === 'detail') {
             $custom_template = JUSTIMMO_PLUGIN_PATH . 'templates/property-detail.php';
             
             if (file_exists($custom_template)) {
                 return $custom_template;
             }
         }
         
         return $template;
     }
     
     /**
     * Einzelne Immobilie abrufen
     */
    public function get_single_property($property_id) {
        // Zuerst im vollständigen Cache suchen (alle Immobilien)
        $all_properties = get_transient('justimmo_all_properties_cache_medium');
        
        if ($all_properties !== false) {
            foreach ($all_properties as $property) {
                if ($property['id'] == $property_id) {
                    // Prüfen ob das Objekt vollständig ist
                    if ($this->is_property_complete($property)) {
                        return $property;
                    } else {
                        // Objekt ist unvollständig, Cache ignorieren und neue Anfrage machen
                        error_log('JustImmo Debug: Property ' . $property_id . ' found in cache but incomplete, fetching fresh data');
                        break;
                    }
                }
            }
        }
        
        // Fallback: In normalen gecachten Eigenschaften suchen
        $properties = $this->get_properties();
        
        foreach ($properties as $property) {
            if ($property['id'] == $property_id) {
                // Prüfen ob das Objekt vollständig ist
                if ($this->is_property_complete($property)) {
                    return $property;
                } else {
                    // Objekt ist unvollständig, Cache ignorieren und neue Anfrage machen
                    error_log('JustImmo Debug: Property ' . $property_id . ' found in normal cache but incomplete, fetching fresh data');
                    break;
                }
            }
        }
         
         // Wenn nicht gefunden, direkt von der API abrufen
         $username = get_option('justimmo_api_username');
         $password = get_option('justimmo_api_password');
         
         if (empty($username) || empty($password)) {
             return null;
         }
         
         $api_url = 'https://api.justimmo.at/rest/v1/objekt/detail?objekt_id=' . urlencode($property_id);
         
         $response = wp_remote_get($api_url, array(
             'headers' => array(
                 'Authorization' => 'Basic ' . base64_encode($username . ':' . $password)
             ),
             'timeout' => 30
         ));
         
         if (is_wp_error($response)) {
             return null;
         }
         
         $body = wp_remote_retrieve_body($response);
         $property = $this->parse_single_property_xml($body);
         
         // Prüfen ob das von der API abgerufene Objekt vollständig ist
         if ($property && $this->is_property_complete($property)) {
             return $property;
         } else {
             // Objekt ist unvollständig oder null
             if ($property) {
                 error_log('JustImmo Debug: Property ' . $property_id . ' retrieved from API but incomplete, returning null');
             } else {
                 error_log('JustImmo Debug: Property ' . $property_id . ' could not be retrieved from API');
             }
             return null;
         }
     }
     
     /**
      * XML-Response für einzelne Immobilie parsen
      */
     private function parse_single_property_xml($xml_string) {
         try {
             $xml = new SimpleXMLElement($xml_string);
             
             // Für Detail-API ist die Struktur etwas anders
             $immobilie = $xml->immobilie ?? $xml;
             
             if (!$immobilie) {
                 return null;
             }
             
             $erstes_bild = (string) $immobilie->erstes_bild;
             $zweites_bild = (string) $immobilie->zweites_bild;
             
             // Vermarktungsart (Kauf/Miete) extrahieren
             $vermarktungsart = $immobilie->objektkategorie->vermarktungsart;
             $ist_kauf = (string) $vermarktungsart['KAUF'] === '1';
             $ist_miete = (string) $vermarktungsart['MIETE_PACHT'] === '1';
             
             $property = array(
                 'id' => (string) $immobilie->id,
                 'objektnummer' => (string) $immobilie->objektnummer,
                 'titel' => (string) $immobilie->titel,
                 'beschreibung' => html_entity_decode((string) $immobilie->objektbeschreibung),
                 'zimmer' => (string) $immobilie->anzahl_zimmer,
                 'etage' => (string) $immobilie->etage,
                 'strasse' => (string) $immobilie->strasse,
                 'ort' => (string) $immobilie->ort,
                 'plz' => (string) $immobilie->plz,
                 'preis' => (string) $immobilie->preis,
                 'gesamtmiete' => (string) $immobilie->gesamtmiete,
                 'wohnflaeche' => (string) $immobilie->wohnflaeche,
                 'status' => (string) $immobilie->status,
                 'ist_kauf' => $ist_kauf,
                 'ist_miete' => $ist_miete,
                 'vermarktungsart' => $ist_kauf ? 'kauf' : ($ist_miete ? 'miete' : ''),
                 'erstes_bild' => $this->convert_image_size($erstes_bild, 'big'),
                 'zweites_bild' => $this->convert_image_size($zweites_bild, 'big'),
                 'aktualisiert_am' => (string) $immobilie->aktualisiert_am
             );
             
             return $property;
             
         } catch (Exception $e) {
             error_log('JustImmo XML Parse Error (Single Property): ' . $e->getMessage());
             return null;
         }
     }
     
     /**
     * Prüft ob eine Immobilie vollständig ist
     */
    private function is_property_complete($property) {
        // Grundlegende Felder prüfen - ID ist das wichtigste
        if (!isset($property['id']) || empty($property['id'])) {
            error_log('JustImmo Debug: Property missing ID');
            return false;
        }
        
        // Titel prüfen - weniger streng
        if (!isset($property['titel']) || $property['titel'] === '') {
            error_log('JustImmo Debug: Property ' . $property['id'] . ' has missing titel');
            return false;
        }
        
        // Preis prüfen - "Preis auf Anfrage" ist OK
        if (!isset($property['preis']) || $property['preis'] === '') {
            error_log('JustImmo Debug: Property ' . $property['id'] . ' has missing preis');
            return false;
        }
        
        // Wohnfläche prüfen - weniger streng, auch 0 ist OK
        if (!isset($property['wohnflaeche'])) {
            error_log('JustImmo Debug: Property ' . $property['id'] . ' has missing wohnflaeche');
            return false;
        }
        
        // Erstes Bild prüfen - optional
        if (!isset($property['erstes_bild']) || empty($property['erstes_bild'])) {
            error_log('JustImmo Debug: Property ' . $property['id'] . ' missing erstes_bild - but allowing it');
            // Nicht mehr als Fehler behandeln
        }
        
        // URL-Validierung für das erste Bild - nur wenn vorhanden
        if (isset($property['erstes_bild']) && !empty($property['erstes_bild']) && 
            !filter_var($property['erstes_bild'], FILTER_VALIDATE_URL)) {
            error_log('JustImmo Debug: Property ' . $property['id'] . ' has invalid erstes_bild URL: ' . $property['erstes_bild']);
            // Nicht mehr als Fehler behandeln
        }
        
        // Vermarktungsart prüfen - weniger streng
        if (!isset($property['ist_kauf']) && !isset($property['ist_miete'])) {
            error_log('JustImmo Debug: Property ' . $property['id'] . ' has no vermarktungsart info - but allowing it');
            // Nicht mehr als Fehler behandeln
        }
        
        return true;
    }
    
    /**
     * Validiert alle Immobilien durch Laden ihrer Detailseiten
     * Entfernt unvollständige Objekte aus dem Cache
     */
    public function validate_all_properties() {
        $start_time = microtime(true);
        $validated_count = 0;
        $removed_count = 0;
        $total_count = 0;
        
        // Status "läuft" setzen
        set_transient('justimmo_validation_running', true, 1800); // 30 Minuten
        
        error_log('JustImmo Validation: Starting comprehensive property validation...');
        
        // Alle gecachten Immobilien abrufen
        $all_properties = get_transient('justimmo_all_properties_cache_medium');
        
        if ($all_properties === false) {
            // Wenn kein Cache vorhanden, erst Immobilien laden
            $all_properties = $this->get_properties('medium', array(), true);
        }
        
        if (empty($all_properties)) {
            error_log('JustImmo Validation: No properties found to validate');
            return array(
                'validated' => 0,
                'removed' => 0,
                'total' => 0,
                'duration' => 0
            );
        }
        
        $total_count = count($all_properties);
        $valid_properties = array();
        
        error_log('JustImmo Validation: Found ' . $total_count . ' properties to validate');
        
        foreach ($all_properties as $property) {
            $property_id = $property['id'];
            
            // Detailseite für jede Immobilie laden und validieren
            $detailed_property = $this->get_single_property($property_id);
            
            if ($detailed_property && $this->is_property_complete($detailed_property)) {
                $valid_properties[] = $detailed_property;
                $validated_count++;
                
                // Alle 10 Immobilien Status loggen
                if ($validated_count % 10 == 0) {
                    error_log('JustImmo Validation: Validated ' . $validated_count . '/' . $total_count . ' properties');
                }
            } else {
                $removed_count++;
                error_log('JustImmo Validation: Removed incomplete property ID: ' . $property_id);
            }
            
            // Kleine Pause um Server nicht zu überlasten
            usleep(100000); // 0.1 Sekunden
        }
        
        // Nur vollständige Immobilien im Cache speichern
        if (!empty($valid_properties)) {
            $cache_duration = get_option('justimmo_cache_duration', 3600);
            set_transient('justimmo_all_properties_cache_medium', $valid_properties, $cache_duration);
            
            // Auch anderen Cache aktualisieren
            set_transient('justimmo_properties_cache_medium_' . md5(serialize(array())), $valid_properties, $cache_duration);
        }
        
        $duration = round(microtime(true) - $start_time, 2);
        
        error_log('JustImmo Validation: Completed! Validated: ' . $validated_count . ', Removed: ' . $removed_count . ', Duration: ' . $duration . 's');
        
        // Status "läuft" entfernen
        delete_transient('justimmo_validation_running');
        
        // Ergebnis für Admin-Notice speichern
        set_transient('justimmo_validation_result', array(
            'validated' => $validated_count,
            'removed' => $removed_count,
            'total' => $total_count,
            'duration' => $duration,
            'timestamp' => current_time('mysql')
        ), 300); // 5 Minuten
        
        return array(
            'validated' => $validated_count,
            'removed' => $removed_count,
            'total' => $total_count,
            'duration' => $duration
        );
     }
     
     /**
      * Admin-Notices für Validierungsergebnisse anzeigen
      */
     public function show_validation_notices() {
         // Nur auf JustImmo-Plugin-Seiten anzeigen
         $screen = get_current_screen();
         if (!$screen || strpos($screen->id, 'justimmo') === false) {
             return;
         }
         
         // Validierungsergebnis abrufen
         $validation_result = get_transient('justimmo_validation_result');
         
         if ($validation_result !== false) {
             $validated = $validation_result['validated'];
             $removed = $validation_result['removed'];
             $total = $validation_result['total'];
             $duration = $validation_result['duration'];
             $timestamp = $validation_result['timestamp'];
             
             $notice_class = $removed > 0 ? 'notice-warning' : 'notice-success';
             $icon = $removed > 0 ? '⚠️' : '✅';
             
             echo '<div class="notice ' . $notice_class . ' is-dismissible">';
             echo '<p><strong>' . $icon . ' JustImmo Validation Completed</strong></p>';
             echo '<p>';
             echo 'Timestamp: ' . $timestamp . '<br>';
             echo 'Total Properties: ' . $total . '<br>';
             echo 'Validated: ' . $validated . '<br>';
             if ($removed > 0) {
                 echo 'Removed (incomplete): <strong>' . $removed . '</strong><br>';
             }
             echo 'Duration: ' . $duration . ' seconds';
             echo '</p>';
             echo '</div>';
             
             // Show notice only once
             delete_transient('justimmo_validation_result');
         }
         
         // Check if validation is currently running
         $running_validation = get_transient('justimmo_validation_running');
         if ($running_validation !== false) {
             echo '<div class="notice notice-info">';
             echo '<p><strong>🔄 JustImmo Validation Running...</strong></p>';
             echo '<p>Properties are currently being validated. This may take several minutes.</p>';
             echo '</div>';
         }
      }
      
      /**
       * Test-Endpoint für manuelle Validierung
       */
      public function handle_test_validation() {
          if (isset($_GET['test_validation']) && $_GET['test_validation'] == '1') {
              // Nur für Administratoren
              if (!current_user_can('manage_options')) {
                  wp_die('Keine Berechtigung');
              }
              
              echo '<h2>JustImmo Validierung Test</h2>';
              echo '<p>Starte Validierung...</p>';
              
              // Validierung ausführen
              $result = $this->validate_all_properties();
              
              echo '<h3>Ergebnis:</h3>';
              echo '<ul>';
              echo '<li>Gesamte Immobilien: ' . $result['total'] . '</li>';
              echo '<li>Validiert: ' . $result['validated'] . '</li>';
              echo '<li>Entfernt: ' . $result['removed'] . '</li>';
              echo '<li>Dauer: ' . $result['duration'] . ' Sekunden</li>';
              echo '</ul>';
              
              if ($result['removed'] > 0) {
                  echo '<p style="color: orange;"><strong>Warnung:</strong> ' . $result['removed'] . ' unvollständige Immobilien wurden aus dem Cache entfernt.</p>';
              } else {
                  echo '<p style="color: green;"><strong>Erfolg:</strong> Alle Immobilien sind vollständig.</p>';
              }
              
              exit;
          }
      }
      
      /**
       * Test-Endpoint für spezifische Immobilien-IDs
       */
      public function handle_test_property() {
          if (isset($_GET['test_property_id'])) {
              $property_id = sanitize_text_field($_GET['test_property_id']);
              
              echo '<h1>JustImmo Property Test</h1>';
              echo '<h2>Testing Property ID: ' . esc_html($property_id) . '</h2>';
              
              // 1. Prüfe ob im Cache vorhanden
              echo '<h3>1. Cache Check</h3>';
              $all_properties = get_transient('justimmo_all_properties_cache_medium');
              $found_in_cache = false;
              
              if ($all_properties !== false) {
                  foreach ($all_properties as $property) {
                      if ($property['id'] == $property_id) {
                          $found_in_cache = true;
                          echo '<p style="color: green;">✓ Found in cache</p>';
                          echo '<pre>' . print_r($property, true) . '</pre>';
                          break;
                      }
                  }
              }
              
              if (!$found_in_cache) {
                  echo '<p style="color: orange;">⚠ Not found in cache</p>';
              }
              
              // 2. Direkte API-Anfrage
              echo '<h3>2. Direct API Request</h3>';
              $username = get_option('justimmo_api_username');
              $password = get_option('justimmo_api_password');
              
              if (empty($username) || empty($password)) {
                  echo '<p style="color: red;">✗ API credentials not configured</p>';
              } else {
                  $api_url = 'https://api.justimmo.at/rest/v1/objekt/' . $property_id;
                  
                  $response = wp_remote_get($api_url, array(
                      'headers' => array(
                          'Authorization' => 'Basic ' . base64_encode($username . ':' . $password)
                      ),
                      'timeout' => 30
                  ));
                  
                  if (is_wp_error($response)) {
                      echo '<p style="color: red;">✗ API Error: ' . $response->get_error_message() . '</p>';
                  } else {
                      $status_code = wp_remote_retrieve_response_code($response);
                      $body = wp_remote_retrieve_body($response);
                      
                      echo '<p>Status Code: ' . $status_code . '</p>';
                      
                      if ($status_code == 200) {
                          echo '<p style="color: green;">✓ Property found in API</p>';
                          
                          // Parse XML
                          $property = $this->parse_single_property_xml($body);
                          if ($property) {
                              echo '<h4>Parsed Property Data:</h4>';
                              echo '<pre>' . print_r($property, true) . '</pre>';
                              
                              // Validierung prüfen
                              echo '<h4>Validation Check:</h4>';
                              if ($this->is_property_complete($property)) {
                                  echo '<p style="color: green;">✓ Property is complete</p>';
                              } else {
                                  echo '<p style="color: red;">✗ Property is incomplete</p>';
                              }
                          } else {
                              echo '<p style="color: red;">✗ Failed to parse XML response</p>';
                              echo '<h4>Raw XML Response:</h4>';
                              echo '<pre>' . esc_html($body) . '</pre>';
                          }
                      } else {
                          echo '<p style="color: red;">✗ Property not found in API (Status: ' . $status_code . ')</p>';
                          echo '<pre>' . esc_html($body) . '</pre>';
                      }
                  }
              }
              
              // 3. Plugin-Methode testen
              echo '<h3>3. Plugin Method Test</h3>';
              $property = $this->get_single_property($property_id);
              
              if ($property) {
                  echo '<p style="color: green;">✓ get_single_property() returned data</p>';
                  echo '<pre>' . print_r($property, true) . '</pre>';
              } else {
                  echo '<p style="color: red;">✗ get_single_property() returned null</p>';
              }
              
              exit;
          }
      }
  }

// AJAX-Handler für API-Test
add_action('wp_ajax_test_justimmo_api', 'justimmo_test_api_connection');

// AJAX-Handler für Cache-Refresh
add_action('wp_ajax_refresh_justimmo_cache', 'justimmo_refresh_cache');

if (!function_exists('justimmo_test_api_connection')) {
function justimmo_test_api_connection() {
    check_ajax_referer('test_justimmo_api', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_die('Keine Berechtigung');
    }
    
    $username = get_option('justimmo_api_username');
    $password = get_option('justimmo_api_password');
    
    if (empty($username) || empty($password)) {
        wp_send_json_error('Username and password must be entered.');
        return;
    }
    
    $api_url = 'https://api.justimmo.at/rest/v1/objekt/list?limit=1000';
    
    $response = wp_remote_get($api_url, array(
        'headers' => array(
            'Authorization' => 'Basic ' . base64_encode($username . ':' . $password)
        ),
        'timeout' => 30
    ));
    
    if (is_wp_error($response)) {
        wp_send_json_error('Connection error: ' . $response->get_error_message());
        return;
    }
    
    $response_code = wp_remote_retrieve_response_code($response);
    
    if ($response_code !== 200) {
        wp_send_json_error('HTTP error: ' . $response_code);
        return;
    }
    
    $body = wp_remote_retrieve_body($response);
    
    try {
        $xml = new SimpleXMLElement($body);
        $count = (string) $xml->{'query-result'}->count;
        wp_send_json_success(array('count' => $count));
    } catch (Exception $e) {
        wp_send_json_error('XML parse error: ' . $e->getMessage());
    }
}
}

/**
 * Konvertiert Region-Keys zu PLZ-Codes
 * @param array $region_keys Array von Region-Keys
 * @return array Array von PLZ-Codes
 */
if (!function_exists('convert_region_keys_to_plz')) {
function convert_region_keys_to_plz($region_keys) {
    // Diese Funktion ist Legacy-Code und wird nicht mehr verwendet.
    // Das Plugin verwendet jetzt ausschließlich das dynamische PLZ-System.
    // Region-Keys werden vom Frontend nicht mehr gesendet.
    
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('JustImmo Debug: convert_region_keys_to_plz called with legacy region keys: ' . print_r($region_keys, true));
    }
    
    // Rückgabe eines leeren Arrays, da diese Funktion nicht mehr benötigt wird
    return array();
}
}

/**
 * AJAX Handler for Property Filtering
 * 
 * Handles AJAX requests for filtering properties based on user criteria.
 * Includes proper nonce verification, input sanitization, and data validation.
 * 
 * @since 1.0.0
 * @return void Sends JSON response and exits
 */
if (!function_exists('justimmo_filter_properties')) {
function justimmo_filter_properties() {
    // Verify nonce for security - prevents CSRF attacks
    if (!isset($_POST['justimmo_filter_nonce']) || !wp_verify_nonce($_POST['justimmo_filter_nonce'], 'justimmo_filter_nonce')) {
        wp_send_json_error(array(
            'message' => __('Security check failed. Please refresh the page and try again.', 'justimmo-grid-view')
        ));
        return;
    }
    
    // Check if user has permission to perform this action
    if (!current_user_can('read')) {
        wp_send_json_error(array(
            'message' => __('Insufficient permissions.', 'justimmo-grid-view')
        ));
        return;
    }
    
    global $justimmo_plugin;
    
    // Initialize plugin instance if not available
    if (!$justimmo_plugin) {
        $justimmo_plugin = new JustImmoGridView();
    }
    
    // Debug logging for development (remove in production)
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('JustImmo Filter Debug - POST Data: ' . print_r($_POST, true));
    }
    
    // Get configurable maximum values from plugin settings
    $price_max_setting = absint(get_option('justimmo_price_max', 500000));
    $area_max_setting = absint(get_option('justimmo_area_max', 500));
    $rooms_max_setting = absint(get_option('justimmo_rooms_max', 10));
    
    // Initialize filters array for API request
    $filters = array();
    
    // Sanitize and validate price minimum filter
    if (!empty($_POST['price_min']) && $_POST['price_min'] !== '0') {
        $price_min = absint($_POST['price_min']);
        if ($price_min > 0 && $price_min <= $price_max_setting) {
            $filters['price_min'] = $price_min;
        }
    }
    
    // Sanitize and validate price maximum filter
    // If slider is at maximum, include all properties above that value
    if (!empty($_POST['price_max'])) {
        $price_max_value = absint($_POST['price_max']);
        if ($price_max_value > 0 && $price_max_value < $price_max_setting) {
            // Slider not at maximum - apply normal filtering
            $filters['price_max'] = $price_max_value;
        }
        // If slider is at maximum, don't set price_max filter = show all properties above
    }
    
    // Sanitize and validate area minimum filter
    if (!empty($_POST['area_min']) && $_POST['area_min'] !== '0') {
        $area_min = absint($_POST['area_min']);
        if ($area_min > 0 && $area_min <= $area_max_setting) {
            $filters['area_min'] = $area_min;
        }
    }
    
    // Sanitize and validate area maximum filter
    // If slider is at maximum, include all properties above that value
    if (!empty($_POST['area_max'])) {
        $area_max_value = absint($_POST['area_max']);
        if ($area_max_value > 0 && $area_max_value < $area_max_setting) {
            // Slider not at maximum - apply normal filtering
            $filters['area_max'] = $area_max_value;
        }
        // If slider is at maximum, don't set area_max filter = show all properties above
    }
    
    // Sanitize and validate rooms minimum filter
    if (!empty($_POST['rooms_min']) && $_POST['rooms_min'] !== '1') {
        $rooms_min = absint($_POST['rooms_min']);
        if ($rooms_min > 0 && $rooms_min <= $rooms_max_setting) {
            $filters['rooms_min'] = $rooms_min;
        }
    }
    
    // Sanitize and validate rooms maximum filter
    // If slider is at maximum, include all properties above that value
    if (!empty($_POST['rooms_max'])) {
        $rooms_max_value = absint($_POST['rooms_max']);
        if ($rooms_max_value > 0 && $rooms_max_value < $rooms_max_setting) {
            // Slider not at maximum - apply normal filtering
            $filters['rooms_max'] = $rooms_max_value;
        }
        // If slider is at maximum, don't set rooms_max filter = show all properties above
    }
    // Sanitize and validate marketing type filter
    if (!empty($_POST['vermarktungsart']) && $_POST['vermarktungsart'] !== '') {
        $vermarktungsart = sanitize_text_field($_POST['vermarktungsart']);
        // Validate against allowed marketing types
        $allowed_types = array('miete', 'kauf', 'pacht');
        if (in_array(strtolower($vermarktungsart), $allowed_types, true)) {
            $filters['vermarktungsart'] = $vermarktungsart;
        }
    }
    
    // Sanitize and validate postal code filter from text input
    if (!empty($_POST['plz']) && $_POST['plz'] !== '') {
        $plz_input = sanitize_text_field($_POST['plz']);
        // Validate postal code format (Austrian postal codes: 4 digits)
        if (preg_match('/^[0-9,\s-]+$/', $plz_input)) {
            $filters['plz'] = $plz_input;
        }
    }
    
    // Process postal code filter from dropdown (convert region keys to postal codes or use direct codes)
    if (!empty($_POST['plz_filter']) && $_POST['plz_filter'] !== '') {
        $plz_filter_raw = sanitize_text_field($_POST['plz_filter']);
        
        // Debug logging for development (remove in production)
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('JustImmo PLZ Filter Debug - Raw PLZ Filter Data: ' . $plz_filter_raw);
        }
        
        $filter_values = explode(',', $plz_filter_raw);
        $filter_values = array_filter(array_map('trim', $filter_values));
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('JustImmo PLZ Filter Debug - Processed Filter Values: ' . print_r($filter_values, true));
        }
        
        if (!empty($filter_values)) {
            $plz_codes = array();
            
            foreach ($filter_values as $value) {
                $sanitized_value = sanitize_text_field($value);
                
                // Check if it's a direct postal code (4-digit number for Austria)
                if (preg_match('/^\d{4}$/', $sanitized_value)) {
                    if (defined('WP_DEBUG') && WP_DEBUG) {
                        error_log('JustImmo PLZ Filter Debug - Direct postal code detected: ' . $sanitized_value);
                    }
                    $plz_codes[] = $sanitized_value;
                } else {
                    // Treat as region key
                    if (defined('WP_DEBUG') && WP_DEBUG) {
                        error_log('JustImmo PLZ Filter Debug - Region key detected: ' . $sanitized_value);
                    }
                    
                    // Only call conversion function if it exists
                    if (function_exists('convert_region_keys_to_plz')) {
                        $converted_plz = convert_region_keys_to_plz(array($sanitized_value));
                        if (!empty($converted_plz) && is_array($converted_plz)) {
                            $plz_codes = array_merge($plz_codes, array_map('sanitize_text_field', $converted_plz));
                        }
                    }
                }
            }
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('JustImmo PLZ Filter Debug - Final PLZ Codes: ' . print_r($plz_codes, true));
            }
            
            if (!empty($plz_codes)) {
                $filters['plz_codes'] = array_unique($plz_codes);
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('JustImmo PLZ Filter Debug - PLZ Codes added to filters: ' . implode(',', $filters['plz_codes']));
                }
            } else {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('JustImmo PLZ Filter Debug - No PLZ codes received after conversion');
                }
            }
        } else {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('JustImmo PLZ Filter Debug - No valid filter values after processing');
            }
        }
    } else {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('JustImmo PLZ Filter Debug - No plz_filter parameter received or empty');
        }
    }
    
    // Debug logging for development (remove in production)
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('JustImmo Filter Debug - Filters: ' . print_r($filters, true));
    }
    
    // Retrieve properties with applied filters
    $properties = $justimmo_plugin->get_properties('medium', $filters);
    
    // Handle case when no properties are found
    if (empty($properties)) {
        wp_send_json_success(array(
            'html' => '<div class="no-properties">' . esc_html__('No properties found matching your criteria.', 'justimmo-grid-view') . '</div>',
            'count' => 0
        ));
        return;
    }
    
    // Get maximum number of results from plugin settings
    $max_results = absint(get_option('justimmo_max_results', 0));
    
    // Limit results if max_results > 0
    if ($max_results > 0 && count($properties) > $max_results) {
        $properties = array_slice($properties, 0, $max_results);
    }
    
    // Generate grid HTML with sanitized attributes
    $atts = array(
        'limit' => 0, // Show all filtered results
        'columns' => 3,
        'thumbnail_size' => 'medium'
    );
    
    $html = $justimmo_plugin->render_grid($properties, $atts);
    
    // Send successful response with sanitized data
    wp_send_json_success(array(
        'html' => wp_kses_post($html), // Sanitize HTML output
        'count' => absint(count($properties)) // Ensure count is a positive integer
    ));
}
}

add_action('wp_ajax_justimmo_filter_properties', 'justimmo_filter_properties');
add_action('wp_ajax_nopriv_justimmo_filter_properties', 'justimmo_filter_properties');

// AJAX-Handler für PLZ-Daten
if (!function_exists('justimmo_load_plz_data')) {
function justimmo_load_plz_data() {
    // Plugin-Instanz abrufen
    global $justimmo_plugin;
    if (!$justimmo_plugin) {
        $justimmo_plugin = new JustImmoGridView();
    }
    
    try {
        // Dynamische PLZ-Regionen abrufen
        $plz_regions = $justimmo_plugin->get_dynamic_plz_regions();
        
        if (empty($plz_regions)) {
            wp_send_json_error('No postal code data found.');
            return;
        }
        
        wp_send_json_success(array(
            'regions' => $plz_regions,
            'message' => 'Postal code data loaded successfully'
        ));
        
    } catch (Exception $e) {
        error_log('JustImmo PLZ Load Error: ' . $e->getMessage());
        wp_send_json_error('Error loading postal code data: ' . $e->getMessage());
    }
}
}

add_action('wp_ajax_justimmo_load_plz_data', 'justimmo_load_plz_data');
add_action('wp_ajax_nopriv_justimmo_load_plz_data', 'justimmo_load_plz_data');

if (!function_exists('justimmo_refresh_cache')) {
function justimmo_refresh_cache() {
    check_ajax_referer('refresh_justimmo_cache', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_die('Keine Berechtigung');
    }
    
    // Alle Cache-Einträge löschen
    $cache_keys = array(
        'justimmo_all_properties_cache_small',
        'justimmo_all_properties_cache_medium',
        'justimmo_all_properties_cache_big',
        'justimmo_all_properties_cache_big2',
        'justimmo_all_properties_cache_fullhd'
    );
    
    foreach ($cache_keys as $key) {
        delete_transient($key);
    }
    
    // Auch gefilterte Caches löschen (Pattern-basiert)
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_justimmo_properties_cache_%'");
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_justimmo_properties_cache_%'");
    
    // Plugin-Instanz abrufen und neue Daten laden
    global $justimmo_plugin;
    if (!$justimmo_plugin) {
        $justimmo_plugin = new JustImmoGridView();
    }
    
    $properties = $justimmo_plugin->get_properties('medium', array(), true);
    
    if (empty($properties)) {
        wp_send_json_error('Error loading properties from API.');
        return;
    }
    
    wp_send_json_success(array(
        'count' => count($properties),
        'message' => 'Cache refreshed successfully'
    ));
}
}

// Plugin initialisieren und global verfügbar machen
global $justimmo_plugin;
$justimmo_plugin = new JustImmoGridView();