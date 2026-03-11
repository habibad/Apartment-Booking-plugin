/**
 * Apartment Booking System - Admin JavaScript
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        // Media uploader for gallery is already handled in the PHP file
        // Add any additional admin JavaScript functionality here
        
        // Confirm delete actions
        $('.abs-delete-booking').on('click', function(e) {
            if (!confirm('Are you sure you want to delete this booking?')) {
                e.preventDefault();
                return false;
            }
        });
        
        // Status update confirmation
        $('form[action*="abs_update_booking_status"]').on('submit', function(e) {
            const status = $(this).find('button[type="submit"]:focus').attr('name');
            const statusText = $(this).find('button[type="submit"]:focus').text();
            
            if (!confirm('Are you sure you want to ' + statusText.toLowerCase() + '?')) {
                e.preventDefault();
                return false;
            }
        });
        
        // Auto-hide success/error messages after 5 seconds
        setTimeout(function() {
            $('.notice.is-dismissible').fadeOut();
        }, 5000);
    });
    
})(jQuery);
