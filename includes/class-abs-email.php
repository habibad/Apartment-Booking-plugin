<?php
/**
 * Email Notification Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class ABS_Email {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_filter('wp_mail_content_type', array($this, 'set_html_content_type'));
    }
    
    /**
     * Set email content type to HTML
     */
    public function set_html_content_type() {
        return 'text/html';
    }
    
    /**
     * Get email headers
     */
    private function get_headers() {
        $from_name = get_option('abs_email_from_name', get_bloginfo('name'));
        $from_email = get_option('abs_email_from_email', get_option('admin_email'));
        
        $headers = array();
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        $headers[] = sprintf('From: %s <%s>', $from_name, $from_email);
        
        return $headers;
    }
    
    /**
     * Get email template
     */
    private function get_template($content) {
        $template = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <style>
                body {
                    font-family: Arial, sans-serif;
                    line-height: 1.6;
                    color: #333;
                    background-color: #f4f4f4;
                    margin: 0;
                    padding: 0;
                }
                .email-container {
                    max-width: 600px;
                    margin: 20px auto;
                    background-color: #ffffff;
                    border-radius: 8px;
                    overflow: hidden;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                }
                .email-header {
                    background-color: #2c3e50;
                    color: #ffffff;
                    padding: 30px;
                    text-align: center;
                }
                .email-header h1 {
                    margin: 0;
                    font-size: 24px;
                }
                .email-body {
                    padding: 30px;
                }
                .email-footer {
                    background-color: #ecf0f1;
                    padding: 20px;
                    text-align: center;
                    font-size: 14px;
                    color: #7f8c8d;
                }
                .booking-details {
                    background-color: #f8f9fa;
                    border-left: 4px solid #3498db;
                    padding: 15px;
                    margin: 20px 0;
                }
                .booking-details table {
                    width: 100%;
                }
                .booking-details td {
                    padding: 8px 0;
                }
                .booking-details td:first-child {
                    font-weight: bold;
                    width: 40%;
                }
                .button {
                    display: inline-block;
                    padding: 12px 30px;
                    background-color: #3498db;
                    color: #ffffff;
                    text-decoration: none;
                    border-radius: 4px;
                    margin: 20px 0;
                }
            </style>
        </head>
        <body>
            <div class="email-container">
                <div class="email-header">
                    <h1>' . get_bloginfo('name') . '</h1>
                </div>
                <div class="email-body">
                    ' . $content . '
                </div>
                <div class="email-footer">
                    <p>&copy; ' . date('Y') . ' ' . get_bloginfo('name') . '. All rights reserved.</p>
                    <p>' . get_bloginfo('description') . '</p>
                </div>
            </div>
        </body>
        </html>';
        
        return $template;
    }
    
    /**
     * Get booking details HTML
     */
    private function get_booking_details_html($booking) {
        $apartment = get_post($booking->apartment_id);
        $check_in_time = get_option('abs_check_in_time', '14:30');
        $check_out_time = get_option('abs_check_out_time', '11:00');
        
        $html = '<div class="booking-details">';
        $html .= '<h3>' . __('Booking Details', 'apartment-booking') . '</h3>';
        $html .= '<table>';
        $html .= '<tr><td>' . __('Booking ID:', 'apartment-booking') . '</td><td>#' . $booking->id . '</td></tr>';
        $html .= '<tr><td>' . __('Apartment:', 'apartment-booking') . '</td><td>' . esc_html($apartment->post_title) . '</td></tr>';
        $html .= '<tr><td>' . __('Guest Name:', 'apartment-booking') . '</td><td>' . esc_html($booking->customer_name) . '</td></tr>';
        $html .= '<tr><td>' . __('Email:', 'apartment-booking') . '</td><td>' . esc_html($booking->customer_email) . '</td></tr>';
        $html .= '<tr><td>' . __('Phone:', 'apartment-booking') . '</td><td>' . esc_html($booking->customer_phone) . '</td></tr>';
        $html .= '<tr><td>' . __('Check-in:', 'apartment-booking') . '</td><td>' . date('F j, Y', strtotime($booking->check_in_date)) . ' at ' . $check_in_time . '</td></tr>';
        $html .= '<tr><td>' . __('Check-out:', 'apartment-booking') . '</td><td>' . date('F j, Y', strtotime($booking->check_out_date)) . ' at ' . $check_out_time . '</td></tr>';
        $html .= '<tr><td>' . __('Total Days:', 'apartment-booking') . '</td><td>' . $booking->total_days . '</td></tr>';
        $html .= '<tr><td>' . __('Guests:', 'apartment-booking') . '</td><td>' . $booking->guests . '</td></tr>';
        $html .= '<tr><td>' . __('Status:', 'apartment-booking') . '</td><td><strong>' . ucfirst($booking->status) . '</strong></td></tr>';
        
        if (!empty($booking->customer_message)) {
            $html .= '<tr><td>' . __('Message:', 'apartment-booking') . '</td><td>' . nl2br(esc_html($booking->customer_message)) . '</td></tr>';
        }
        
        $html .= '</table>';
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Send booking confirmation to customer
     */
    public function send_booking_confirmation($booking_id) {
        $booking = ABS_Booking::get_instance()->get_booking($booking_id);
        
        if (!$booking) {
            return false;
        }
        
        $subject = sprintf(__('Booking Request Received - #%d', 'apartment-booking'), $booking->id);
        
        $content = '<h2>' . __('Thank you for your booking request!', 'apartment-booking') . '</h2>';
        $content .= '<p>' . sprintf(__('Dear %s,', 'apartment-booking'), esc_html($booking->customer_name)) . '</p>';
        $content .= '<p>' . __('We have received your booking request. Our team will review it and get back to you shortly.', 'apartment-booking') . '</p>';
        $content .= $this->get_booking_details_html($booking);
        $content .= '<p>' . __('We will send you a confirmation email once your booking is approved.', 'apartment-booking') . '</p>';
        $content .= '<p>' . __('If you have any questions, please don\'t hesitate to contact us.', 'apartment-booking') . '</p>';
        $content .= '<p>' . __('Best regards,', 'apartment-booking') . '<br>' . get_bloginfo('name') . '</p>';
        
        $message = $this->get_template($content);
        
        return wp_mail($booking->customer_email, $subject, $message, $this->get_headers());
    }
    
    /**
     * Send admin notification for new booking
     */
    public function send_admin_notification($booking_id) {
        $booking = ABS_Booking::get_instance()->get_booking($booking_id);
        
        if (!$booking) {
            return false;
        }
        
        $admin_email = get_option('abs_admin_email', get_option('admin_email'));
        $subject = sprintf(__('New Booking Request - #%d', 'apartment-booking'), $booking->id);
        
        $admin_url = admin_url('admin.php?page=abs-bookings&action=view&booking_id=' . $booking->id);
        
        $content = '<h2>' . __('New Booking Request Received', 'apartment-booking') . '</h2>';
        $content .= '<p>' . __('A new booking request has been submitted and is awaiting your approval.', 'apartment-booking') . '</p>';
        $content .= $this->get_booking_details_html($booking);
        $content .= '<p><a href="' . esc_url($admin_url) . '" class="button">' . __('View Booking in Admin', 'apartment-booking') . '</a></p>';
        
        $message = $this->get_template($content);
        
        return wp_mail($admin_email, $subject, $message, $this->get_headers());
    }
    
    /**
     * Send booking approval notification to customer
     */
    public function send_booking_approved($booking_id) {
        $booking = ABS_Booking::get_instance()->get_booking($booking_id);
        
        if (!$booking) {
            return false;
        }
        
        $subject = sprintf(__('Booking Confirmed - #%d', 'apartment-booking'), $booking->id);
        
        $content = '<h2>' . __('Your booking has been confirmed!', 'apartment-booking') . '</h2>';
        $content .= '<p>' . sprintf(__('Dear %s,', 'apartment-booking'), esc_html($booking->customer_name)) . '</p>';
        $content .= '<p>' . __('Great news! Your booking has been approved and confirmed.', 'apartment-booking') . '</p>';
        $content .= $this->get_booking_details_html($booking);
        $content .= '<p>' . __('We look forward to hosting you!', 'apartment-booking') . '</p>';
        $content .= '<p>' . __('Check-in instructions will be sent to you closer to your arrival date.', 'apartment-booking') . '</p>';
        $content .= '<p>' . __('If you have any questions, please don\'t hesitate to contact us.', 'apartment-booking') . '</p>';
        $content .= '<p>' . __('Best regards,', 'apartment-booking') . '<br>' . get_bloginfo('name') . '</p>';
        
        $message = $this->get_template($content);
        
        return wp_mail($booking->customer_email, $subject, $message, $this->get_headers());
    }
    
    /**
     * Send booking cancellation notification to customer
     */
    public function send_booking_cancelled($booking_id) {
        $booking = ABS_Booking::get_instance()->get_booking($booking_id);
        
        if (!$booking) {
            return false;
        }
        
        $subject = sprintf(__('Booking Cancelled - #%d', 'apartment-booking'), $booking->id);
        
        $content = '<h2>' . __('Booking Cancelled', 'apartment-booking') . '</h2>';
        $content .= '<p>' . sprintf(__('Dear %s,', 'apartment-booking'), esc_html($booking->customer_name)) . '</p>';
        $content .= '<p>' . __('We regret to inform you that your booking has been cancelled.', 'apartment-booking') . '</p>';
        $content .= $this->get_booking_details_html($booking);
        $content .= '<p>' . __('If you have any questions or would like to make a new booking, please contact us.', 'apartment-booking') . '</p>';
        $content .= '<p>' . __('Best regards,', 'apartment-booking') . '<br>' . get_bloginfo('name') . '</p>';
        
        $message = $this->get_template($content);
        
        return wp_mail($booking->customer_email, $subject, $message, $this->get_headers());
    }
}
