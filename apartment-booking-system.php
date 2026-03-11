<?php
/**
 * Plugin Name: Apartment Booking System
 * Plugin URI: https://yourwebsite.com
 * Description: A comprehensive apartment booking system with calendar availability, booking management, and email notifications
 * Version: 1.0.0
 * Author: Md Anikur Rahaman
 * Author URI: https://yourwebsite.com
 * Text Domain: apartment-booking
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('ABS_VERSION', '1.0.0');
define('ABS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ABS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ABS_PLUGIN_FILE', __FILE__);

// Include required files
require_once ABS_PLUGIN_DIR . 'includes/class-abs-post-type.php';
require_once ABS_PLUGIN_DIR . 'includes/class-abs-booking.php';
require_once ABS_PLUGIN_DIR . 'includes/class-abs-email.php';
require_once ABS_PLUGIN_DIR . 'includes/class-abs-admin.php';
require_once ABS_PLUGIN_DIR . 'includes/class-abs-frontend.php';
require_once ABS_PLUGIN_DIR . 'includes/class-abs-ajax.php';

/**
 * Main plugin class
 */
class Apartment_Booking_System {
    
    /**
     * Single instance of the class
     */
    private static $instance = null;
    
    /**
     * Get instance
     */
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        // Initialize components
        add_action('plugins_loaded', array($this, 'init'));
        
        // Activation hook
        register_activation_hook(__FILE__, array($this, 'activate'));
        
        // Deactivation hook
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain
        load_plugin_textdomain('apartment-booking', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Initialize classes
        ABS_Post_Type::get_instance();
        ABS_Booking::get_instance();
        ABS_Email::get_instance();
        ABS_Admin::get_instance();
        ABS_Frontend::get_instance();
        ABS_Ajax::get_instance();
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create database tables
        $this->create_tables();
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Set default options
        $this->set_default_options();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Create database tables
     */
    private function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Bookings table
        $bookings_table = $wpdb->prefix . 'abs_bookings';
        
        $sql = "CREATE TABLE IF NOT EXISTS $bookings_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            apartment_id bigint(20) NOT NULL,
            customer_name varchar(255) NOT NULL,
            customer_email varchar(255) NOT NULL,
            customer_phone varchar(50) NOT NULL,
            customer_message text,
            check_in_date date NOT NULL,
            check_out_date date NOT NULL,
            total_days int(11) NOT NULL,
            guests int(11) NOT NULL,
            status varchar(50) DEFAULT 'pending',
            booking_date datetime DEFAULT CURRENT_TIMESTAMP,
            updated_date datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY apartment_id (apartment_id),
            KEY status (status),
            KEY check_in_date (check_in_date),
            KEY check_out_date (check_out_date)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Set default options
     */
    private function set_default_options() {
        $default_options = array(
            'abs_check_in_time' => '14:30',
            'abs_check_out_time' => '11:00',
            'abs_admin_email' => get_option('admin_email'),
            'abs_email_from_name' => get_bloginfo('name'),
            'abs_email_from_email' => get_option('admin_email'),
        );
        
        foreach ($default_options as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
            }
        }
    }
}

// Initialize the plugin
function abs_init() {
    return Apartment_Booking_System::get_instance();
}

// Start the plugin
abs_init();
