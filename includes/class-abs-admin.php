<?php
/**
 * Admin Panel Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class ABS_Admin {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('admin_post_abs_update_booking_status', array($this, 'handle_status_update'));
        add_action('admin_post_abs_delete_booking', array($this, 'handle_delete_booking'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('Apartment Bookings', 'apartment-booking'),
            __('Bookings', 'apartment-booking'),
            'manage_options',
            'abs-bookings',
            array($this, 'render_bookings_page'),
            'dashicons-calendar-alt',
            26
        );
        
        add_submenu_page(
            'abs-bookings',
            __('All Bookings', 'apartment-booking'),
            __('All Bookings', 'apartment-booking'),
            'manage_options',
            'abs-bookings',
            array($this, 'render_bookings_page')
        );
        
        add_submenu_page(
            'abs-bookings',
            __('Settings', 'apartment-booking'),
            __('Settings', 'apartment-booking'),
            'manage_options',
            'abs-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'abs-') !== false || get_post_type() === 'abs_apartment') {
            wp_enqueue_media();
            wp_enqueue_style('abs-admin-css', ABS_PLUGIN_URL . 'assets/css/admin.css', array(), ABS_VERSION);
            wp_enqueue_script('abs-admin-js', ABS_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), ABS_VERSION, true);
        }
    }
    
    /**
     * Render bookings page
     */
    public function render_bookings_page() {
        $action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : 'list';
        
        if ($action === 'view' && isset($_GET['booking_id'])) {
            $this->render_booking_details(intval($_GET['booking_id']));
        } else {
            $this->render_bookings_list();
        }
    }
    
    /**
     * Render bookings list
     */
    private function render_bookings_list() {
        $status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : null;
        
        $args = array();
        if ($status_filter) {
            $args['status'] = $status_filter;
        }
        
        $bookings = ABS_Booking::get_instance()->get_all_bookings($args);
        
        $pending_count = ABS_Booking::get_instance()->get_booking_count('pending');
        $confirmed_count = ABS_Booking::get_instance()->get_booking_count('confirmed');
        $cancelled_count = ABS_Booking::get_instance()->get_booking_count('cancelled');
        $completed_count = ABS_Booking::get_instance()->get_booking_count('completed');
        $total_count = ABS_Booking::get_instance()->get_booking_count();
        
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php _e('Apartment Bookings', 'apartment-booking'); ?></h1>
            
            <ul class="subsubsub">
                <li><a href="<?php echo admin_url('admin.php?page=abs-bookings'); ?>" <?php echo !$status_filter ? 'class="current"' : ''; ?>><?php printf(__('All (%d)', 'apartment-booking'), $total_count); ?></a> |</li>
                <li><a href="<?php echo admin_url('admin.php?page=abs-bookings&status=pending'); ?>" <?php echo $status_filter === 'pending' ? 'class="current"' : ''; ?>><?php printf(__('Pending (%d)', 'apartment-booking'), $pending_count); ?></a> |</li>
                <li><a href="<?php echo admin_url('admin.php?page=abs-bookings&status=confirmed'); ?>" <?php echo $status_filter === 'confirmed' ? 'class="current"' : ''; ?>><?php printf(__('Confirmed (%d)', 'apartment-booking'), $confirmed_count); ?></a> |</li>
                <li><a href="<?php echo admin_url('admin.php?page=abs-bookings&status=cancelled'); ?>" <?php echo $status_filter === 'cancelled' ? 'class="current"' : ''; ?>><?php printf(__('Cancelled (%d)', 'apartment-booking'), $cancelled_count); ?></a> |</li>
                <li><a href="<?php echo admin_url('admin.php?page=abs-bookings&status=completed'); ?>" <?php echo $status_filter === 'completed' ? 'class="current"' : ''; ?>><?php printf(__('Completed (%d)', 'apartment-booking'), $completed_count); ?></a></li>
            </ul>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('ID', 'apartment-booking'); ?></th>
                        <th><?php _e('Apartment', 'apartment-booking'); ?></th>
                        <th><?php _e('Customer', 'apartment-booking'); ?></th>
                        <th><?php _e('Check-in', 'apartment-booking'); ?></th>
                        <th><?php _e('Check-out', 'apartment-booking'); ?></th>
                        <th><?php _e('Guests', 'apartment-booking'); ?></th>
                        <th><?php _e('Status', 'apartment-booking'); ?></th>
                        <th><?php _e('Booking Date', 'apartment-booking'); ?></th>
                        <th><?php _e('Actions', 'apartment-booking'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bookings)) : ?>
                        <tr>
                            <td colspan="9"><?php _e('No bookings found.', 'apartment-booking'); ?></td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($bookings as $booking) : ?>
                            <?php $apartment = get_post($booking->apartment_id); ?>
                            <tr>
                                <td>#<?php echo $booking->id; ?></td>
                                <td><?php echo esc_html($apartment ? $apartment->post_title : __('N/A', 'apartment-booking')); ?></td>
                                <td>
                                    <?php echo esc_html($booking->customer_name); ?><br>
                                    <small><?php echo esc_html($booking->customer_email); ?></small>
                                </td>
                                <td><?php echo date_i18n(get_option('date_format'), strtotime($booking->check_in_date)); ?></td>
                                <td><?php echo date_i18n(get_option('date_format'), strtotime($booking->check_out_date)); ?></td>
                                <td><?php echo $booking->guests; ?></td>
                                <td>
                                    <span class="abs-status abs-status-<?php echo esc_attr($booking->status); ?>">
                                        <?php echo ucfirst($booking->status); ?>
                                    </span>
                                </td>
                                <td><?php echo date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($booking->booking_date)); ?></td>
                                <td>
                                    <a href="<?php echo admin_url('admin.php?page=abs-bookings&action=view&booking_id=' . $booking->id); ?>" class="button button-small">
                                        <?php _e('View', 'apartment-booking'); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <style>
            .abs-status {
                display: inline-block;
                padding: 3px 10px;
                border-radius: 3px;
                font-size: 12px;
                font-weight: 600;
            }
            .abs-status-pending {
                background-color: #fff3cd;
                color: #856404;
            }
            .abs-status-confirmed {
                background-color: #d4edda;
                color: #155724;
            }
            .abs-status-cancelled {
                background-color: #f8d7da;
                color: #721c24;
            }
            .abs-status-completed {
                background-color: #d1ecf1;
                color: #0c5460;
            }
        </style>
        <?php
    }
    
    /**
     * Render booking details
     */
    private function render_booking_details($booking_id) {
        $booking = ABS_Booking::get_instance()->get_booking($booking_id);
        
        if (!$booking) {
            echo '<div class="wrap"><h1>' . __('Booking not found', 'apartment-booking') . '</h1></div>';
            return;
        }
        
        $apartment = get_post($booking->apartment_id);
        $check_in_time = get_option('abs_check_in_time', '14:30');
        $check_out_time = get_option('abs_check_out_time', '11:00');
        
        ?>
        <div class="wrap">
            <h1><?php printf(__('Booking #%d', 'apartment-booking'), $booking->id); ?></h1>
            
            <div style="background: white; padding: 20px; margin-top: 20px; border: 1px solid #ccc;">
                <h2><?php _e('Booking Information', 'apartment-booking'); ?></h2>
                
                <table class="form-table">
                    <tr>
                        <th><?php _e('Booking ID:', 'apartment-booking'); ?></th>
                        <td>#<?php echo $booking->id; ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Apartment:', 'apartment-booking'); ?></th>
                        <td>
                            <?php if ($apartment) : ?>
                                <a href="<?php echo get_edit_post_link($apartment->ID); ?>" target="_blank">
                                    <?php echo esc_html($apartment->post_title); ?>
                                </a>
                            <?php else : ?>
                                <?php _e('N/A', 'apartment-booking'); ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th><?php _e('Customer Name:', 'apartment-booking'); ?></th>
                        <td><?php echo esc_html($booking->customer_name); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Email:', 'apartment-booking'); ?></th>
                        <td><a href="mailto:<?php echo esc_attr($booking->customer_email); ?>"><?php echo esc_html($booking->customer_email); ?></a></td>
                    </tr>
                    <tr>
                        <th><?php _e('Phone:', 'apartment-booking'); ?></th>
                        <td><?php echo esc_html($booking->customer_phone); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Check-in:', 'apartment-booking'); ?></th>
                        <td><?php echo date_i18n(get_option('date_format'), strtotime($booking->check_in_date)); ?> at <?php echo esc_html($check_in_time); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Check-out:', 'apartment-booking'); ?></th>
                        <td><?php echo date_i18n(get_option('date_format'), strtotime($booking->check_out_date)); ?> at <?php echo esc_html($check_out_time); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Total Days:', 'apartment-booking'); ?></th>
                        <td><?php echo $booking->total_days; ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Guests:', 'apartment-booking'); ?></th>
                        <td><?php echo $booking->guests; ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Status:', 'apartment-booking'); ?></th>
                        <td>
                            <span class="abs-status abs-status-<?php echo esc_attr($booking->status); ?>">
                                <?php echo ucfirst($booking->status); ?>
                            </span>
                        </td>
                    </tr>
                    <?php if (!empty($booking->customer_message)) : ?>
                        <tr>
                            <th><?php _e('Message:', 'apartment-booking'); ?></th>
                            <td><?php echo nl2br(esc_html($booking->customer_message)); ?></td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th><?php _e('Booking Date:', 'apartment-booking'); ?></th>
                        <td><?php echo date('F j, Y g:i A', strtotime($booking->booking_date)); ?></td>
                    </tr>
                </table>
                
                <h3><?php _e('Actions', 'apartment-booking'); ?></h3>
                
                <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display: inline;">
                    <?php wp_nonce_field('abs_update_status_' . $booking->id); ?>
                    <input type="hidden" name="action" value="abs_update_booking_status">
                    <input type="hidden" name="booking_id" value="<?php echo $booking->id; ?>">
                    
                    <?php if ($booking->status === 'pending') : ?>
                        <button type="submit" name="status" value="confirmed" class="button button-primary">
                            <?php _e('Confirm Booking', 'apartment-booking'); ?>
                        </button>
                        <button type="submit" name="status" value="cancelled" class="button">
                            <?php _e('Cancel Booking', 'apartment-booking'); ?>
                        </button>
                    <?php elseif ($booking->status === 'confirmed') : ?>
                        <button type="submit" name="status" value="completed" class="button button-primary">
                            <?php _e('Mark as Completed', 'apartment-booking'); ?>
                        </button>
                        <button type="submit" name="status" value="cancelled" class="button">
                            <?php _e('Cancel Booking', 'apartment-booking'); ?>
                        </button>
                    <?php endif; ?>
                </form>
                
                <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display: inline; margin-left: 10px;" onsubmit="return confirm('<?php _e('Are you sure you want to delete this booking?', 'apartment-booking'); ?>');">
                    <?php wp_nonce_field('abs_delete_booking_' . $booking->id); ?>
                    <input type="hidden" name="action" value="abs_delete_booking">
                    <input type="hidden" name="booking_id" value="<?php echo $booking->id; ?>">
                    <button type="submit" class="button button-link-delete">
                        <?php _e('Delete Booking', 'apartment-booking'); ?>
                    </button>
                </form>
                
                <p>
                    <a href="<?php echo admin_url('admin.php?page=abs-bookings'); ?>" class="button">
                        <?php _e('Back to Bookings', 'apartment-booking'); ?>
                    </a>
                </p>
            </div>
        </div>
        <?php
    }
    
    /**
     * Handle status update
     */
    public function handle_status_update() {
        if (!isset($_POST['booking_id']) || !isset($_POST['status'])) {
            wp_die(__('Invalid request', 'apartment-booking'));
        }
        
        $booking_id = intval($_POST['booking_id']);
        check_admin_referer('abs_update_status_' . $booking_id);
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized', 'apartment-booking'));
        }
        
        $status = sanitize_text_field($_POST['status']);
        $result = ABS_Booking::get_instance()->update_booking_status($booking_id, $status);
        
        if (is_wp_error($result)) {
            wp_redirect(add_query_arg(array(
                'page' => 'abs-bookings',
                'action' => 'view',
                'booking_id' => $booking_id,
                'message' => 'error'
            ), admin_url('admin.php')));
        } else {
            wp_redirect(add_query_arg(array(
                'page' => 'abs-bookings',
                'action' => 'view',
                'booking_id' => $booking_id,
                'message' => 'updated'
            ), admin_url('admin.php')));
        }
        exit;
    }
    
    /**
     * Handle delete booking
     */
    public function handle_delete_booking() {
        if (!isset($_POST['booking_id'])) {
            wp_die(__('Invalid request', 'apartment-booking'));
        }
        
        $booking_id = intval($_POST['booking_id']);
        check_admin_referer('abs_delete_booking_' . $booking_id);
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized', 'apartment-booking'));
        }
        
        ABS_Booking::get_instance()->delete_booking($booking_id);
        
        wp_redirect(add_query_arg(array(
            'page' => 'abs-bookings',
            'message' => 'deleted'
        ), admin_url('admin.php')));
        exit;
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        if (isset($_POST['abs_save_settings'])) {
            check_admin_referer('abs_settings_nonce');
            
            update_option('abs_check_in_time', sanitize_text_field($_POST['abs_check_in_time']));
            update_option('abs_check_out_time', sanitize_text_field($_POST['abs_check_out_time']));
            update_option('abs_admin_email', sanitize_email($_POST['abs_admin_email']));
            update_option('abs_email_from_name', sanitize_text_field($_POST['abs_email_from_name']));
            update_option('abs_email_from_email', sanitize_email($_POST['abs_email_from_email']));
            
            echo '<div class="notice notice-success"><p>' . __('Settings saved successfully.', 'apartment-booking') . '</p></div>';
        }
        
        $check_in_time = get_option('abs_check_in_time', '14:30');
        $check_out_time = get_option('abs_check_out_time', '11:00');
        $admin_email = get_option('abs_admin_email', get_option('admin_email'));
        $email_from_name = get_option('abs_email_from_name', get_bloginfo('name'));
        $email_from_email = get_option('abs_email_from_email', get_option('admin_email'));
        
        ?>
        <div class="wrap">
            <h1><?php _e('Apartment Booking Settings', 'apartment-booking'); ?></h1>
            
            <form method="post" action="">
                <?php wp_nonce_field('abs_settings_nonce'); ?>
                
                <h2><?php _e('Check-in/Check-out Times', 'apartment-booking'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th><label for="abs_check_in_time"><?php _e('Check-in Time', 'apartment-booking'); ?></label></th>
                        <td><input type="time" id="abs_check_in_time" name="abs_check_in_time" value="<?php echo esc_attr($check_in_time); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="abs_check_out_time"><?php _e('Check-out Time', 'apartment-booking'); ?></label></th>
                        <td><input type="time" id="abs_check_out_time" name="abs_check_out_time" value="<?php echo esc_attr($check_out_time); ?>" class="regular-text"></td>
                    </tr>
                </table>
                
                <h2><?php _e('Email Settings', 'apartment-booking'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th><label for="abs_admin_email"><?php _e('Admin Email', 'apartment-booking'); ?></label></th>
                        <td>
                            <input type="email" id="abs_admin_email" name="abs_admin_email" value="<?php echo esc_attr($admin_email); ?>" class="regular-text">
                            <p class="description"><?php _e('Email address to receive booking notifications', 'apartment-booking'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="abs_email_from_name"><?php _e('From Name', 'apartment-booking'); ?></label></th>
                        <td><input type="text" id="abs_email_from_name" name="abs_email_from_name" value="<?php echo esc_attr($email_from_name); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="abs_email_from_email"><?php _e('From Email', 'apartment-booking'); ?></label></th>
                        <td><input type="email" id="abs_email_from_email" name="abs_email_from_email" value="<?php echo esc_attr($email_from_email); ?>" class="regular-text"></td>
                    </tr>
                </table>
                
                <?php submit_button(__('Save Settings', 'apartment-booking'), 'primary', 'abs_save_settings'); ?>
            </form>
        </div>
        <?php
    }
}
