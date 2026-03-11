<?php
/**
 * Booking Management Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class ABS_Booking {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // No hooks needed here, methods are called directly
    }
    
    /**
     * Create a new booking
     */
    public function create_booking($data) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'abs_bookings';
        
        // Validate required fields
        $required_fields = array('apartment_id', 'customer_name', 'customer_email', 'customer_phone', 'check_in_date', 'check_out_date', 'guests');
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                return new WP_Error('missing_field', sprintf(__('Required field %s is missing', 'apartment-booking'), $field));
            }
        }
        
        // Validate email
        if (!is_email($data['customer_email'])) {
            return new WP_Error('invalid_email', __('Invalid email address', 'apartment-booking'));
        }
        
        // Check if apartment is available
        if (!$this->is_available($data['apartment_id'], $data['check_in_date'], $data['check_out_date'])) {
            return new WP_Error('not_available', __('Apartment is not available for the selected dates', 'apartment-booking'));
        }
        
        // Calculate total days
        try {
            $check_in = new DateTime($data['check_in_date']);
            $check_out = new DateTime($data['check_out_date']);
        } catch (Exception $e) {
            return new WP_Error('invalid_date_format', __('Invalid date format', 'apartment-booking'));
        }
        $interval = $check_in->diff($check_out);
        $total_days = $interval->days;
        
        if ($total_days < 1) {
            return new WP_Error('invalid_dates', __('Check-out date must be after check-in date', 'apartment-booking'));
        }
        
        // Acquire lock for this specific apartment to prevent race conditions
        $lock_name = 'abs_booking_apt_' . intval($data['apartment_id']);
        $lock_acquired = $wpdb->get_var($wpdb->prepare("SELECT GET_LOCK(%s, 5)", $lock_name));
        
        if (!$lock_acquired) {
            return new WP_Error('system_busy', __('System is busy, please try again', 'apartment-booking'));
        }
        
        try {
            // Double check availability inside the lock
            if (!$this->is_available($data['apartment_id'], $data['check_in_date'], $data['check_out_date'])) {
                $wpdb->query($wpdb->prepare("SELECT RELEASE_LOCK(%s)", $lock_name));
                return new WP_Error('not_available', __('Apartment is not available for the selected dates', 'apartment-booking'));
            }
            
            // Insert booking
            $result = $wpdb->insert(
                $table_name,
                array(
                    'apartment_id' => absint($data['apartment_id']),
                    'customer_name' => sanitize_text_field($data['customer_name']),
                    'customer_email' => sanitize_email($data['customer_email']),
                    'customer_phone' => sanitize_text_field($data['customer_phone']),
                    'customer_message' => isset($data['customer_message']) ? sanitize_textarea_field($data['customer_message']) : '',
                    'check_in_date' => sanitize_text_field($data['check_in_date']),
                    'check_out_date' => sanitize_text_field($data['check_out_date']),
                    'total_days' => $total_days,
                    'guests' => absint($data['guests']),
                    'status' => 'pending',
                ),
                array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s')
            );
            
            // Release lock
            $wpdb->query($wpdb->prepare("SELECT RELEASE_LOCK(%s)", $lock_name));
            
            if ($result === false) {
                return new WP_Error('db_error', __('Failed to create booking', 'apartment-booking'));
            }
            
            $booking_id = $wpdb->insert_id;
            
            // Send emails
            ABS_Email::get_instance()->send_booking_confirmation($booking_id);
            ABS_Email::get_instance()->send_admin_notification($booking_id);
            
            return $booking_id;
            
        } catch (Exception $e) {
            // Ensure lock is released even if exception occurs
            $wpdb->query($wpdb->prepare("SELECT RELEASE_LOCK(%s)", $lock_name));
            return new WP_Error('error', $e->getMessage());
        }
    }
    
    /**
     * Get booking by ID
     */
    public function get_booking($booking_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'abs_bookings';
        
        $booking = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d",
            $booking_id
        ));
        
        return $booking;
    }
    
    /**
     * Get all bookings for an apartment
     */
    public function get_apartment_bookings($apartment_id, $status = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'abs_bookings';
        
        if ($status) {
            $bookings = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table_name WHERE apartment_id = %d AND status = %s ORDER BY check_in_date DESC",
                $apartment_id,
                $status
            ));
        } else {
            $bookings = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table_name WHERE apartment_id = %d ORDER BY check_in_date DESC",
                $apartment_id
            ));
        }
        
        return $bookings;
    }
    
    /**
     * Get all bookings
     */
    public function get_all_bookings($args = array()) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'abs_bookings';
        
        $defaults = array(
            'status' => null,
            'orderby' => 'booking_date',
            'order' => 'DESC',
            'limit' => -1,
            'offset' => 0,
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = array('1=1');
        
        if ($args['status']) {
            $where[] = $wpdb->prepare("status = %s", $args['status']);
        }
        
        $where_sql = implode(' AND ', $where);
        
        $orderby_sql = sprintf("ORDER BY %s %s", sanitize_sql_orderby($args['orderby']), $args['order']);
        
        $limit_sql = '';
        if ($args['limit'] > 0) {
            $limit_sql = $wpdb->prepare("LIMIT %d OFFSET %d", $args['limit'], $args['offset']);
        }
        
        $bookings = $wpdb->get_results("SELECT * FROM $table_name WHERE $where_sql $orderby_sql $limit_sql");
        
        return $bookings;
    }
    
    /**
     * Update booking status
     */
    public function update_booking_status($booking_id, $status) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'abs_bookings';
        
        $allowed_statuses = array('pending', 'confirmed', 'cancelled', 'completed');
        
        if (!in_array($status, $allowed_statuses)) {
            return new WP_Error('invalid_status', __('Invalid booking status', 'apartment-booking'));
        }
        
        $result = $wpdb->update(
            $table_name,
            array('status' => $status),
            array('id' => $booking_id),
            array('%s'),
            array('%d')
        );
        
        if ($result === false) {
            return new WP_Error('db_error', __('Failed to update booking status', 'apartment-booking'));
        }
        
        // Send email notification for status change
        if ($status === 'confirmed') {
            ABS_Email::get_instance()->send_booking_approved($booking_id);
        } elseif ($status === 'cancelled') {
            ABS_Email::get_instance()->send_booking_cancelled($booking_id);
        }
        
        return true;
    }
    
    /**
     * Delete booking
     */
    public function delete_booking($booking_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'abs_bookings';
        
        $result = $wpdb->delete(
            $table_name,
            array('id' => $booking_id),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Check if apartment is available for given dates
     */
    public function is_available($apartment_id, $check_in, $check_out, $exclude_booking_id = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'abs_bookings';
        
        // Check for overlapping bookings
        $query = $wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name 
            WHERE apartment_id = %d 
            AND status IN ('pending', 'confirmed')
            AND (
                (check_in_date <= %s AND check_out_date > %s)
                OR (check_in_date < %s AND check_out_date >= %s)
                OR (check_in_date >= %s AND check_out_date <= %s)
            )",
            $apartment_id,
            $check_in,
            $check_in,
            $check_out,
            $check_out,
            $check_in,
            $check_out
        );
        
        if ($exclude_booking_id) {
            $query .= $wpdb->prepare(" AND id != %d", $exclude_booking_id);
        }
        
        $count = $wpdb->get_var($query);
        
        return $count == 0;
    }
    
    /**
     * Get booked dates for an apartment
     */
    public function get_booked_dates($apartment_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'abs_bookings';
        
        $bookings = $wpdb->get_results($wpdb->prepare(
            "SELECT check_in_date, check_out_date FROM $table_name 
            WHERE apartment_id = %d 
            AND status IN ('pending', 'confirmed')
            ORDER BY check_in_date",
            $apartment_id
        ));
        
        $booked_dates = array();
        
        foreach ($bookings as $booking) {
            $check_in = new DateTime($booking->check_in_date);
            $check_out = new DateTime($booking->check_out_date);
            
            $period = new DatePeriod(
                $check_in,
                new DateInterval('P1D'),
                $check_out
            );
            
            foreach ($period as $date) {
                $booked_dates[] = $date->format('Y-m-d');
            }
        }
        
        return array_unique($booked_dates);
    }
    
    /**
     * Get booking count
     */
    public function get_booking_count($status = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'abs_bookings';
        
        if ($status) {
            $count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE status = %s",
                $status
            ));
        } else {
            $count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        }
        
        return (int) $count;
    }
}
