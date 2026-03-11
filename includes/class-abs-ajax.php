<?php
/**
 * AJAX Handler Class - UPDATED WITH CALENDAR SUPPORT
 */

if (!defined('ABSPATH')) {
    exit;
}

class ABS_Ajax {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Public AJAX actions
        add_action('wp_ajax_abs_check_availability', array($this, 'check_availability'));
        add_action('wp_ajax_nopriv_abs_check_availability', array($this, 'check_availability'));
        
        add_action('wp_ajax_abs_submit_booking', array($this, 'submit_booking'));
        add_action('wp_ajax_nopriv_abs_submit_booking', array($this, 'submit_booking'));
        
        add_action('wp_ajax_abs_get_booked_dates', array($this, 'get_booked_dates'));
        add_action('wp_ajax_nopriv_abs_get_booked_dates', array($this, 'get_booked_dates'));
        
        add_action('wp_ajax_abs_get_apartment_url', array($this, 'get_apartment_url'));
        add_action('wp_ajax_nopriv_abs_get_apartment_url', array($this, 'get_apartment_url'));

        // Find an available apartment when no specific apartment_id is provided
        add_action('wp_ajax_abs_find_available_apartment', array($this, 'find_available_apartment'));
        add_action('wp_ajax_nopriv_abs_find_available_apartment', array($this, 'find_available_apartment'));
        
        // Calendar data - NEW
        add_action('wp_ajax_abs_get_calendar_data', array($this, 'get_calendar_data'));
        add_action('wp_ajax_nopriv_abs_get_calendar_data', array($this, 'get_calendar_data'));
    }
    
    /**
     * Check availability AJAX handler
     */
    public function check_availability() {
        check_ajax_referer('abs_ajax_nonce', 'nonce');
        
        $apartment_id = isset($_POST['apartment_id']) ? intval($_POST['apartment_id']) : 0;
        $check_in = isset($_POST['check_in']) ? sanitize_text_field($_POST['check_in']) : '';
        $check_out = isset($_POST['check_out']) ? sanitize_text_field($_POST['check_out']) : '';
        
        if (!$apartment_id || !$check_in || !$check_out) {
            wp_send_json_error(array(
                'message' => __('Invalid request', 'apartment-booking')
            ));
        }
        
        // Validate dates
        try {
            $check_in_date = new DateTime($check_in);
            $check_out_date = new DateTime($check_out);
            $today = new DateTime();
            $today->setTime(0, 0, 0);
        } catch (Exception $e) {
             wp_send_json_error(array(
                'message' => __('Invalid date format', 'apartment-booking')
            ));
            return; // Ensure execution stops
        }
        
        if ($check_in_date < $today) {
            wp_send_json_error(array(
                'message' => __('Check-in date cannot be in the past', 'apartment-booking')
            ));
        }
        
        if ($check_out_date <= $check_in_date) {
            wp_send_json_error(array(
                'message' => __('Check-out date must be after check-in date', 'apartment-booking')
            ));
        }
        
        // Check availability
        $is_available = ABS_Booking::get_instance()->is_available($apartment_id, $check_in, $check_out);
        
        if ($is_available) {
            $interval = $check_in_date->diff($check_out_date);
            $days = $interval->days;
            
            wp_send_json_success(array(
                'available' => true,
                'message' => sprintf(__('Great! The apartment is available for %d %s.', 'apartment-booking'), $days, $days == 1 ? __('day', 'apartment-booking') : __('days', 'apartment-booking')),
                'days' => $days
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Sorry, the apartment is not available for the selected dates. Please choose different dates.', 'apartment-booking')
            ));
        }
    }
    
    /**
     * Submit booking AJAX handler
     */
    public function submit_booking() {
        check_ajax_referer('abs_ajax_nonce', 'nonce');
        
        // Get and sanitize form data
        $data = array(
            'apartment_id' => isset($_POST['apartment_id']) ? intval($_POST['apartment_id']) : 0,
            'customer_name' => isset($_POST['customer_name']) ? sanitize_text_field($_POST['customer_name']) : '',
            'customer_email' => isset($_POST['customer_email']) ? sanitize_email($_POST['customer_email']) : '',
            'customer_phone' => isset($_POST['customer_phone']) ? sanitize_text_field($_POST['customer_phone']) : '',
            'customer_message' => isset($_POST['customer_message']) ? sanitize_textarea_field($_POST['customer_message']) : '',
            'check_in_date' => isset($_POST['check_in']) ? sanitize_text_field($_POST['check_in']) : '',
            'check_out_date' => isset($_POST['check_out']) ? sanitize_text_field($_POST['check_out']) : '',
            'guests' => isset($_POST['guests']) ? intval($_POST['guests']) : 1,
        );
        
        // Create booking
        $result = ABS_Booking::get_instance()->create_booking($data);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array(
                'message' => $result->get_error_message()
            ));
        } else {
            wp_send_json_success(array(
                'message' => __('Your booking request has been submitted successfully! We will contact you shortly.', 'apartment-booking'),
                'booking_id' => $result
            ));
        }
    }
    
    /**
     * Get booked dates for calendar
     */
    public function get_booked_dates() {
        check_ajax_referer('abs_ajax_nonce', 'nonce');
        
        $apartment_id = isset($_POST['apartment_id']) ? intval($_POST['apartment_id']) : 0;
        
        if (!$apartment_id) {
            wp_send_json_error(array(
                'message' => __('Invalid request', 'apartment-booking')
            ));
        }
        
        $booked_dates = ABS_Booking::get_instance()->get_booked_dates($apartment_id);
        
        wp_send_json_success(array(
            'booked_dates' => $booked_dates
        ));
    }
    
    /**
     * Find first available apartment for given dates and guest count
     */
    public function find_available_apartment() {
        check_ajax_referer('abs_ajax_nonce', 'nonce');

        $check_in = isset($_POST['check_in']) ? sanitize_text_field($_POST['check_in']) : '';
        $check_out = isset($_POST['check_out']) ? sanitize_text_field($_POST['check_out']) : '';
        $guests = isset($_POST['guests']) ? intval($_POST['guests']) : 1;

        if (!$check_in || !$check_out) {
            wp_send_json_error(array(
                'message' => __('Please provide check-in and check-out dates', 'apartment-booking')
            ));
        }

        try {
            $check_in_date = new DateTime($check_in);
            $check_out_date = new DateTime($check_out);
            $today = new DateTime();
            $today->setTime(0, 0, 0);

            if ($check_in_date < $today) {
                wp_send_json_error(array(
                    'message' => __('Check-in date cannot be in the past', 'apartment-booking')
                ));
            }

            if ($check_out_date <= $check_in_date) {
                wp_send_json_error(array(
                    'message' => __('Check-out date must be after check-in date', 'apartment-booking')
                ));
            }
        } catch (Exception $e) {
            wp_send_json_error(array('message' => __('Invalid dates provided', 'apartment-booking')));
        }

        // Query first available apartment using direct SQL for performance
        global $wpdb;
        $bookings_table = $wpdb->prefix . 'abs_bookings';

        // Check for capacity and availability in one query
        $sql = $wpdb->prepare(
            "SELECT p.ID 
            FROM {$wpdb->posts} p
            LEFT JOIN {$wpdb->postmeta} pm_sleeps ON (p.ID = pm_sleeps.post_id AND pm_sleeps.meta_key = '_abs_sleeps')
            WHERE p.post_type = 'abs_apartment' 
            AND p.post_status = 'publish'
            AND CAST(pm_sleeps.meta_value AS UNSIGNED) >= %d
            AND p.ID NOT IN (
                SELECT apartment_id FROM $bookings_table
                WHERE status IN ('pending', 'confirmed')
                AND (
                    (check_in_date < %s AND check_out_date > %s)
                )
            )
            LIMIT 1",
            $guests,
            $check_out,
            $check_in
        );

        $apartment_id = $wpdb->get_var($sql);

        if ($apartment_id) {
            wp_send_json_success(array('url' => get_permalink($apartment_id)));
        }

        wp_send_json_error(array('message' => __('Sorry, no apartments are available for the selected dates and guest count.', 'apartment-booking')));
    }

    /**
     * Get apartment URL
     */
    public function get_apartment_url() {
        check_ajax_referer('abs_ajax_nonce', 'nonce');
        
        $apartment_id = isset($_POST['apartment_id']) ? intval($_POST['apartment_id']) : 0;
        
        if (!$apartment_id) {
            wp_send_json_error(array(
                'message' => __('Invalid apartment ID', 'apartment-booking')
            ));
        }
        
        $apartment_url = get_permalink($apartment_id);
        
        if (!$apartment_url) {
            wp_send_json_error(array(
                'message' => __('Apartment not found', 'apartment-booking')
            ));
        }
        
        wp_send_json_success(array(
            'url' => $apartment_url
        ));
    }
    
    /**
     * Get calendar data (booked dates) for availability calendar - NEW
     */
    public function get_calendar_data() {
        check_ajax_referer('abs_ajax_nonce', 'nonce');
        
        $apartment_id = isset($_POST['apartment_id']) ? intval($_POST['apartment_id']) : 0;
        
        if (!$apartment_id) {
            wp_send_json_error(array(
                'message' => __('Invalid apartment ID', 'apartment-booking')
            ));
        }
        
        // Get all booked dates for this apartment
        $booked_dates = ABS_Booking::get_instance()->get_booked_dates($apartment_id);
        
        wp_send_json_success(array(
            'booked_dates' => $booked_dates,
            'apartment_id' => $apartment_id
        ));
    }
}