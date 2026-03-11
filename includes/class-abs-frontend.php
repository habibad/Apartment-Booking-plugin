<?php
/**
 * Frontend Display Class - UPDATED VERSION WITH AVAILABILITY CALENDAR
 */

if (!defined('ABSPATH')) {
    exit;
}

class ABS_Frontend {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_filter('template_include', array($this, 'apartment_template'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_shortcode('apartment_booking', array($this, 'booking_shortcode'));
        add_shortcode('apartment_filter', array($this, 'filter_shortcode'));
        add_shortcode('apartment_availability', array($this, 'availability_shortcode')); // NEW
    }
    
    /**
     * Include custom template for apartment single page
     */
    public function apartment_template($template) {
        if (is_singular('abs_apartment')) {
            $custom_template = ABS_PLUGIN_DIR . 'templates/single-apartment.php';
            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }
        return $template;
    }
    
    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_scripts() {
        $post_content = get_post() ? get_post()->post_content : '';
        
        if (is_singular('abs_apartment') || 
            has_shortcode($post_content, 'apartment_booking') || 
            has_shortcode($post_content, 'apartment_filter') ||
            has_shortcode($post_content, 'apartment_availability')) {
            
            // Enqueue styles
            wp_enqueue_style('abs-frontend-css', ABS_PLUGIN_URL . 'assets/css/frontend.css', array(), ABS_VERSION);
            
            // Enqueue scripts
            wp_enqueue_script('abs-frontend-js', ABS_PLUGIN_URL . 'assets/js/frontend.js', array('jquery'), ABS_VERSION, true);
            
            // Localize script
            wp_localize_script('abs-frontend-js', 'absData', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('abs_ajax_nonce'),
                'check_in_time' => get_option('abs_check_in_time', '14:30'),
                'check_out_time' => get_option('abs_check_out_time', '11:00'),
                'strings' => array(
                    'select_dates' => __('Please select check-in and check-out dates', 'apartment-booking'),
                    'select_guests' => __('Please select number of guests', 'apartment-booking'),
                    'invalid_dates' => __('Check-out date must be after check-in date', 'apartment-booking'),
                    'not_available' => __('Sorry, the apartment is not available for selected dates. Please choose different dates.', 'apartment-booking'),
                    'fill_details' => __('Please fill in all required details', 'apartment-booking'),
                    'booking_success' => __('Booking request submitted successfully!', 'apartment-booking'),
                    'booking_error' => __('An error occurred. Please try again.', 'apartment-booking'),
                )
            ));
        }
    }
    
    /**
     * Booking form shortcode
     */
    public function booking_shortcode($atts) {
        $atts = shortcode_atts(array(
            'apartment_id' => 0,
            'style' => 'default', // 'default' or 'compact'
        ), $atts);
        
        $apartment_id = intval($atts['apartment_id']);
        $style = sanitize_text_field($atts['style']);
        
        ob_start();
        
        if ($style === 'compact') {
            $this->render_compact_booking_form($apartment_id);
        } else {
            $this->render_booking_form($apartment_id);
        }
        
        return ob_get_clean();
    }
    
    /**
     * Apartment filter shortcode
     */
    public function filter_shortcode($atts) {
        $atts = shortcode_atts(array(
            'apartment_id' => 0,
            'style' => 'default',
        ), $atts);

        $apartment_id = intval($atts['apartment_id']);

        ob_start();
        $this->render_filter_form($apartment_id);
        return ob_get_clean();
    }
    
    /**
     * Availability calendar shortcode - NEW
     * Usage: [apartment_availability apartment_id="123"]
     */
    public function availability_shortcode($atts) {
        $atts = shortcode_atts(array(
            'apartment_id' => 0,
        ), $atts);
        
        $apartment_id = intval($atts['apartment_id']);
        
        ob_start();
        $this->render_availability_calendar($apartment_id);
        return ob_get_clean();
    }
    
    /**
     * Render availability calendar - NEW
     */
    public function render_availability_calendar($apartment_id = 0) {
        ?>
        <div class="abs-availability-calendar-wrapper">
            <div class="abs-availability-header">
                <h3><span class="abs-calendar-icon">☑</span> <?php _e('Availability', 'apartment-booking'); ?></h3>
                <div class="abs-availability-legend">
                    <span class="abs-legend-item">
                        <span class="abs-legend-box abs-available"></span>
                        <?php _e('Available', 'apartment-booking'); ?>
                    </span>
                    <span class="abs-legend-item">
                        <span class="abs-legend-box abs-past"></span>
                        <?php _e('Past', 'apartment-booking'); ?>
                    </span>
                    <span class="abs-legend-item">
                        <span class="abs-legend-box abs-booked"></span>
                        <?php _e('Booked', 'apartment-booking'); ?>
                    </span>
                    <span class="abs-legend-item">
                        <span class="abs-legend-box abs-today"></span>
                        <?php _e('Today', 'apartment-booking'); ?>
                    </span>
                </div>
            </div>
            
            <div class="abs-calendar-navigation">
                <button type="button" class="abs-nav-btn abs-prev-btn" id="abs-calendar-prev">
                    <span class="abs-nav-arrow">‹</span>
                </button>
                <button type="button" class="abs-nav-btn abs-next-btn" id="abs-calendar-next">
                    <span class="abs-nav-arrow">›</span>
                </button>
            </div>
            
            <div class="abs-calendar-container" id="abs-calendar-container" data-apartment-id="<?php echo esc_attr($apartment_id); ?>">
                <!-- Calendar months will be rendered here by JavaScript -->
            </div>
        </div>
        <?php
    }
    
    /**
     * Render compact booking form (for shortcode)
     */
    public function render_compact_booking_form($apartment_id = 0) {
        ?>
        <div class="abs-compact-booking-wrapper">
            <form id="abs-compact-booking-form" class="abs-compact-booking-form">
                <input type="hidden" name="apartment_id" value="<?php echo esc_attr($apartment_id); ?>">
                
                <div class="abs-compact-form-row">
                    <div class="abs-compact-form-field">
                        <label for="abs-compact-check-in"><?php _e('Check in', 'apartment-booking'); ?></label>
                        <input type="date" id="abs-compact-check-in" name="check_in" required min="<?php echo date('Y-m-d'); ?>">
                        <small class="abs-field-helper"><?php _e('Select Date', 'apartment-booking'); ?></small>
                    </div>
                    
                    <div class="abs-compact-form-field">
                        <label for="abs-compact-check-out"><?php _e('Check out', 'apartment-booking'); ?></label>
                        <input type="date" id="abs-compact-check-out" name="check_out" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                        <small class="abs-field-helper"><?php _e('Select Date', 'apartment-booking'); ?></small>
                    </div>
                    
                    <div class="abs-compact-form-field">
                        <label for="abs-compact-guests"><?php _e('Person', 'apartment-booking'); ?></label>
                        <?php
                            // Determine default guest count from apartment or fallback to 2
                            $default_guests = 1;
                            if ($apartment_id) {
                                $sleeps_meta = get_post_meta($apartment_id, '_abs_sleeps', true);
                                if ($sleeps_meta) {
                                    $default_guests = intval($sleeps_meta);
                                }
                            }
                        ?>
                        <select id="abs-compact-guests" name="guests" required>
                            <option value=""><?php _e('Select', 'apartment-booking'); ?></option>
                            <?php for ($i = 1; $i <= 10; $i++) : ?>
                                <option value="<?php echo $i; ?>" <?php selected($i, $default_guests); ?>><?php echo $i; ?> <?php echo $i == 1 ? __('Person', 'apartment-booking') : __('Person', 'apartment-booking'); ?></option>
                            <?php endfor; ?>
                        </select>
                        <small class="abs-field-helper"><?php echo esc_html($default_guests . ' ' . _x('Person', 'singular/plural', 'apartment-booking')); ?></small>
                    </div>
                    
                    <div class="abs-compact-form-field abs-compact-submit-field">
                        <button type="submit" class="abs-compact-button">
                            <?php _e('Book Now', 'apartment-booking'); ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
        <?php
    }
    
    /**
     * Render filter form (shortcode)
     */
    public function render_filter_form($apartment_id = 0) {
        // Determine default guests from apartment if provided
        $default_guests = 2;
        if ($apartment_id) {
            $sleeps_meta = get_post_meta($apartment_id, '_abs_sleeps', true);
            if ($sleeps_meta) {
                $default_guests = intval($sleeps_meta);
            }
        }
        ?>
        <div class="abs-filter-form-wrapper">
            <form id="abs-filter-form" class="abs-filter-form">
                <input type="hidden" name="apartment_id" value="<?php echo esc_attr($apartment_id); ?>">

                <div class="abs-filter-row">
                    <div class="abs-filter-field">
                        <label for="abs-filter-check-in"><?php _e('Check in', 'apartment-booking'); ?></label>
                        <input type="date" id="abs-filter-check-in" name="check_in" required min="<?php echo date('Y-m-d'); ?>">
                        <small class="abs-field-helper"><?php _e('Select Date', 'apartment-booking'); ?></small>
                    </div>

                    <div class="abs-filter-field">
                        <label for="abs-filter-check-out"><?php _e('Check out', 'apartment-booking'); ?></label>
                        <input type="date" id="abs-filter-check-out" name="check_out" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                        <small class="abs-field-helper"><?php _e('Select Date', 'apartment-booking'); ?></small>
                    </div>

                    <div class="abs-filter-field">
                        <label for="abs-filter-guests"><?php _e('Person', 'apartment-booking'); ?></label>
                        <select id="abs-filter-guests" name="guests" required>
                            <option value=""><?php _e('Select', 'apartment-booking'); ?></option>
                            <?php for ($i = 1; $i <= 3; $i++) : ?>
                                <option value="<?php echo $i; ?>" <?php selected($i, $default_guests); ?>><?php echo $i; ?> <?php echo $i == 1 ? __('Person', 'apartment-booking') : __('Person', 'apartment-booking'); ?></option>
                            <?php endfor; ?>
                        </select>
                        <small class="abs-field-helper"><?php echo esc_html($default_guests . ' ' . _x('Person', 'singular/plural', 'apartment-booking')); ?></small>
                    </div>

                    <div class="abs-filter-field abs-filter-submit">
                        <button type="submit" class="abs-filter-button">
                            <?php _e('Book Now', 'apartment-booking'); ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
        <?php
    }

    /**
     * Render booking form
     */
    public function render_booking_form($apartment_id) {
        $sleeps = get_post_meta($apartment_id, '_abs_sleeps', true);
        
        ?>
        <div class="abs-booking-form-wrapper">
            <div class="abs-booking-form">
                <h3><?php _e('Check Availability', 'apartment-booking'); ?></h3>
                
                <form id="abs-availability-form">
                    <input type="hidden" name="apartment_id" value="<?php echo esc_attr($apartment_id); ?>">
                    
                    <div class="abs-form-row">
                        <div class="abs-form-group">
                            <label for="abs-check-in"><?php _e('Check-in', 'apartment-booking'); ?></label>
                            <input type="date" id="abs-check-in" name="check_in" required min="<?php echo date('Y-m-d'); ?>">
                            <small class="abs-time-info"><?php printf(__('Time: %s', 'apartment-booking'), get_option('abs_check_in_time', '14:30')); ?></small>
                        </div>
                        
                        <div class="abs-form-group">
                            <label for="abs-check-out"><?php _e('Check-out', 'apartment-booking'); ?></label>
                            <input type="date" id="abs-check-out" name="check_out" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                            <small class="abs-time-info"><?php printf(__('Time: %s', 'apartment-booking'), get_option('abs_check_out_time', '11:00')); ?></small>
                        </div>
                    </div>
                    
                    <div class="abs-form-group">
                        <label for="abs-guests"><?php _e('Guests', 'apartment-booking'); ?></label>
                        <select id="abs-guests" name="guests" required>
                            <?php for ($i = 1; $i <= $sleeps; $i++) : ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?> <?php echo $i == 1 ? __('Guest', 'apartment-booking') : __('Guests', 'apartment-booking'); ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="abs-button abs-button-primary">
                        <?php _e('Check Availability', 'apartment-booking'); ?>
                    </button>
                    
                    <div class="abs-availability-result"></div>
                </form>
            </div>
        </div>
        
        <!-- Booking Modal -->
        <div id="abs-booking-modal" class="abs-modal" style="display: none;">
            <div class="abs-modal-content">
                <span class="abs-modal-close">&times;</span>
                <h2><?php _e('Complete Your Booking', 'apartment-booking'); ?></h2>
                
                <form id="abs-booking-form">
                    <input type="hidden" name="apartment_id" value="<?php echo esc_attr($apartment_id); ?>">
                    <input type="hidden" name="check_in" id="modal-check-in">
                    <input type="hidden" name="check_out" id="modal-check-out">
                    <input type="hidden" name="guests" id="modal-guests">
                    
                    <div class="abs-booking-summary">
                        <h3><?php _e('Booking Summary', 'apartment-booking'); ?></h3>
                        <p><strong><?php _e('Check-in:', 'apartment-booking'); ?></strong> <span id="summary-check-in"></span></p>
                        <p><strong><?php _e('Check-out:', 'apartment-booking'); ?></strong> <span id="summary-check-out"></span></p>
                        <p><strong><?php _e('Guests:', 'apartment-booking'); ?></strong> <span id="summary-guests"></span></p>
                        <p><strong><?php _e('Total Days:', 'apartment-booking'); ?></strong> <span id="summary-days"></span></p>
                    </div>
                    
                    <h3><?php _e('Personal Details', 'apartment-booking'); ?></h3>
                    
                    <div class="abs-form-group">
                        <label for="customer-name"><?php _e('Full Name', 'apartment-booking'); ?> *</label>
                        <input type="text" id="customer-name" name="customer_name" required>
                    </div>
                    
                    <div class="abs-form-group">
                        <label for="customer-email"><?php _e('Email Address', 'apartment-booking'); ?> *</label>
                        <input type="email" id="customer-email" name="customer_email" required>
                    </div>
                    
                    <div class="abs-form-group">
                        <label for="customer-phone"><?php _e('Phone Number', 'apartment-booking'); ?> *</label>
                        <input type="tel" id="customer-phone" name="customer_phone" required>
                    </div>
                    
                    <div class="abs-form-group">
                        <label for="customer-message"><?php _e('Special Requests (Optional)', 'apartment-booking'); ?></label>
                        <textarea id="customer-message" name="customer_message" rows="4"></textarea>
                    </div>
                    
                    <button type="submit" class="abs-button abs-button-primary abs-button-large">
                        <?php _e('Submit Booking Request', 'apartment-booking'); ?>
                    </button>
                </form>
            </div>
        </div>
        <?php
    }
    
    /**
     * Get apartment details HTML
     */
    public static function get_apartment_details($apartment_id) {
        $bedrooms = get_post_meta($apartment_id, '_abs_bedrooms', true);
        $bathrooms = get_post_meta($apartment_id, '_abs_bathrooms', true);
        $sleeps = get_post_meta($apartment_id, '_abs_sleeps', true);
        
        ?>
        <div class="abs-apartment-meta">
            <?php if ($bedrooms) : ?>
                <span class="abs-meta-item">
                    <i class="abs-icon-bed"></i>
                    <?php echo $bedrooms; ?> <?php echo $bedrooms == 1 ? __('Bedroom', 'apartment-booking') : __('Bedrooms', 'apartment-booking'); ?>
                </span>
            <?php endif; ?>
            
            <?php if ($bathrooms) : ?>
                <span class="abs-meta-item">
                    <i class="abs-icon-bath"></i>
                    <?php echo $bathrooms; ?> <?php echo $bathrooms == 1 ? __('Bathroom', 'apartment-booking') : __('Bathrooms', 'apartment-booking'); ?>
                </span>
            <?php endif; ?>
            
            <?php if ($sleeps) : ?>
                <span class="abs-meta-item">
                    <i class="abs-icon-users"></i>
                    <?php _e('Sleeps', 'apartment-booking'); ?> <?php echo $sleeps; ?>
                </span>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Get apartment features HTML
     */
    public static function get_apartment_features($apartment_id) {
        $features = get_post_meta($apartment_id, '_abs_features', true);
        
        if (empty($features) || !is_array($features)) {
            return;
        }
        
        $feature_labels = array(
            'wifi' => __('Free WiFi', 'apartment-booking'),
            'parking' => __('Free Parking', 'apartment-booking'),
            'kitchen' => __('Kitchen', 'apartment-booking'),
            'breakfast' => __('Breakfast', 'apartment-booking'),
            'heating' => __('Heating', 'apartment-booking'),
            'air_conditioning' => __('Air Conditioning', 'apartment-booking'),
            'hair_dryer' => __('Hair Dryer', 'apartment-booking'),
            'washer' => __('Washer', 'apartment-booking'),
            'dryer' => __('Dryer', 'apartment-booking'),
            'tv' => __('Television', 'apartment-booking'),
            'iron' => __('Iron & Ironing Board', 'apartment-booking'),
            'shampoo' => __('Shampoo', 'apartment-booking'),
            'hangers' => __('Hangers', 'apartment-booking'),
            'workspace' => __('Dedicated Workspace', 'apartment-booking'),
            'bathtub' => __('Bathtub', 'apartment-booking'),
            'paid_parking' => __('Paid Parking on Premises', 'apartment-booking'),
        );
        
        ?>
        <div class="abs-features">
            <h3><?php _e('Features & Amenities', 'apartment-booking'); ?></h3>
            <ul class="abs-features-list">
                <?php foreach ($features as $feature) : ?>
                    <?php if (isset($feature_labels[$feature])) : ?>
                        <li>
                            <i class="abs-icon-check"></i>
                            <?php echo esc_html($feature_labels[$feature]); ?>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php
    }
    
    /**
     * Get apartment gallery HTML
     */
    public static function get_apartment_gallery($apartment_id) {
        $gallery = get_post_meta($apartment_id, '_abs_gallery', true);
        
        if (empty($gallery)) {
            return;
        }
        
        $image_ids = explode(',', $gallery);
        
        ?>
        <div class="abs-gallery">
            <div class="abs-gallery-main">
                <?php
                $main_image_id = $image_ids[0];
                $main_image_url = wp_get_attachment_image_url($main_image_id, 'large');
                ?>
                <img src="<?php echo esc_url($main_image_url); ?>" alt="<?php echo esc_attr(get_the_title($apartment_id)); ?>">
            </div>
            
            <?php if (count($image_ids) > 1) : ?>
                <div class="abs-gallery-thumbnails">
                    <?php foreach ($image_ids as $image_id) : ?>
                        <?php $thumb_url = wp_get_attachment_image_url($image_id, 'medium'); ?>
                        <img src="<?php echo esc_url($thumb_url); ?>" alt="" class="abs-gallery-thumb">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Get apartment location HTML
     */
    public static function get_apartment_location($apartment_id) {
        $address = get_post_meta($apartment_id, '_abs_address', true);
        $city = get_post_meta($apartment_id, '_abs_city', true);
        $state = get_post_meta($apartment_id, '_abs_state', true);
        $country = get_post_meta($apartment_id, '_abs_country', true);
        
        if (empty($address) && empty($city)) {
            return;
        }
        
        ?>
        <div class="abs-location">
            <h3><?php _e('Location', 'apartment-booking'); ?></h3>
            <address>
                <?php if ($address) : ?>
                    <?php echo esc_html($address); ?><br>
                <?php endif; ?>
                <?php if ($city || $state) : ?>
                    <?php echo esc_html($city); ?><?php echo $city && $state ? ', ' : ''; ?><?php echo esc_html($state); ?><br>
                <?php endif; ?>
                <?php if ($country) : ?>
                    <?php echo esc_html($country); ?>
                <?php endif; ?>
            </address>
        </div>
        <?php
    }
}