<?php
/**
 * Single Apartment Template WITH AVAILABILITY CALENDAR
 * 
 * This is an EXAMPLE template showing how to integrate the availability calendar
 * Copy this to your theme's folder:
 * yourtheme/apartment-booking-system/single-apartment.php
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

// Get query parameters if redirected from compact form
$check_in = isset($_GET['check_in']) ? sanitize_text_field($_GET['check_in']) : '';
$check_out = isset($_GET['check_out']) ? sanitize_text_field($_GET['check_out']) : '';
$guests = isset($_GET['guests']) ? intval($_GET['guests']) : 0;

// Add script to auto-populate form and show modal if parameters exist
if ($check_in && $check_out && $guests) {
    ?>
    <script>
    jQuery(document).ready(function($) {
        // Pre-fill the form
        $('#abs-check-in').val('<?php echo esc_js($check_in); ?>');
        $('#abs-check-out').val('<?php echo esc_js($check_out); ?>');
        $('#abs-guests').val('<?php echo esc_js($guests); ?>');
        
        // Trigger the availability check form submission
        setTimeout(function() {
            $('#abs-availability-form').trigger('submit');
        }, 500);
    });
    </script>
    <?php
}
?>

<div class="abs-apartment-wrapper">
    <?php while (have_posts()) : the_post(); ?>
        
        <article id="apartment-<?php the_ID(); ?>" <?php post_class('abs-apartment-single'); ?>>
            
            <!-- Apartment Gallery -->
            <?php ABS_Frontend::get_apartment_gallery(get_the_ID()); ?>
            
            <div class="abs-apartment-content">
                <div class="abs-content-main">
                    
                    <!-- Apartment Title -->
                    <h1 class="abs-apartment-title"><?php the_title(); ?></h1>
                    
                    <!-- Apartment Meta -->
                    <?php ABS_Frontend::get_apartment_details(get_the_ID()); ?>
                    
                    <!-- Apartment Location -->
                    <?php ABS_Frontend::get_apartment_location(get_the_ID()); ?>
                    
                    <!-- Apartment Description -->
                    <div class="abs-apartment-description">
                        <h2><?php _e('Description', 'apartment-booking'); ?></h2>
                        <?php the_content(); ?>
                    </div>
                    
                    <!-- Apartment Features -->
                    <?php ABS_Frontend::get_apartment_features(get_the_ID()); ?>
                    
                    <!-- ============================================
                         AVAILABILITY CALENDAR - NEW ADDITION
                         ============================================ -->
                    <?php 
                    // Display the 4-month availability calendar
                    ABS_Frontend::get_instance()->render_availability_calendar(get_the_ID()); 
                    ?>
                    <!-- ============================================ -->
                    
                </div>
                
                <div class="abs-content-sidebar">
                    <!-- Booking Form -->
                    <?php ABS_Frontend::get_instance()->render_booking_form(get_the_ID()); ?>
                </div>
            </div>
            
        </article>
        
    <?php endwhile; ?>
</div>

<?php
get_footer();